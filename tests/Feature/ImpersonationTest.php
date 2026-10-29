<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Route;

it('lets HRD enter a pegawai account without knowing the password', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create(['role' => 'pegawai', 'name' => 'Budi Pegawai']);

    $this->actingAs($hrd)
        ->post(route('admin.account.impersonate', $pegawai->id))
        ->assertRedirect(route('employee.dashboard'))
        ->assertSessionHas('impersonator_id', $hrd->id);

    $this->assertAuthenticatedAs($pegawai);

    // Tercatat di Audit Log atas nama HRD.
    expect(AuditLog::where('description', 'like', '%masuk sebagai akun Budi Pegawai%')->exists())->toBeTrue();
});

it('sends a pejabat to the pejabat dashboard', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);
    $pejabat = User::factory()->create(['role' => 'pejabat']);

    $this->actingAs($hrd)
        ->post(route('admin.account.impersonate', $pejabat->id))
        ->assertRedirect(route('official.dashboard'));
});

it('refuses to enter an HRD account, including your own', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);
    $otherHrd = User::factory()->create(['role' => 'hrd']);

    $this->actingAs($hrd)->post(route('admin.account.impersonate', $otherHrd->id))->assertSessionHas('error');
    $this->assertAuthenticatedAs($hrd);

    $this->actingAs($hrd)->post(route('admin.account.impersonate', $hrd->id))->assertSessionHas('error');
    $this->assertAuthenticatedAs($hrd);
});

it('does not let a non-HRD account use it', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $other = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)
        ->post(route('admin.account.impersonate', $other->id))
        ->assertForbidden();
});

it('returns to the HRD account and clears the impersonation flag', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)
        ->withSession(['impersonator_id' => $hrd->id])
        ->post(route('impersonate.leave'))
        ->assertRedirect(route('admin.accounts'))
        ->assertSessionMissing('impersonator_id');

    $this->assertAuthenticatedAs($hrd);
});

it('404s the leave route when no impersonation is in progress', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)->post(route('impersonate.leave'))->assertNotFound();
});

it('blocks data-changing requests while impersonating but allows viewing', function () {
    Route::middleware('web')->post('/__probe', fn () => 'ok');
    Route::middleware('web')->get('/__probe', fn () => 'ok');

    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $session = ['impersonator_id' => $hrd->id];

    $this->actingAs($pegawai)->withSession($session)->get('/__probe')->assertOk();

    $this->actingAs($pegawai)->withSession($session)->post('/__probe')
        ->assertRedirect()
        ->assertSessionHas('impersonate_blocked');

    // Tanpa impersonation, aksi biasa tidak terganggu.
    $this->actingAs($pegawai)->post('/__probe')->assertOk();
});

it('can be switched to allow actions via config', function () {
    config(['impersonate.readonly' => false]);

    Route::middleware('web')->post('/__probe', fn () => 'ok');

    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)->withSession(['impersonator_id' => $hrd->id])->post('/__probe')->assertOk();
});

it('shows the banner with a way back while impersonating', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create(['role' => 'pegawai', 'name' => 'Siti Pegawai']);

    $this->actingAs($pegawai)
        ->withSession(['impersonator_id' => $hrd->id])
        ->get(route('employee.dashboard'))
        ->assertOk()
        ->assertSee('Kembali ke akun HRD')
        ->assertSee('Siti Pegawai');
});

it('still blocks changing the account signature and registering push devices when edits are allowed', function () {
    config(['impersonate.readonly' => false]);

    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $session = ['impersonator_id' => $hrd->id];

    $this->actingAs($pegawai)->withSession($session)
        ->post(route('account-signature.store'))
        ->assertRedirect()
        ->assertSessionHas('impersonate_blocked');

    $this->actingAs($pegawai)->withSession($session)
        ->post(route('fcm.token.store'))
        ->assertRedirect()
        ->assertSessionHas('impersonate_blocked');
});

it('never attaches an account signature while impersonating, even when edits are allowed', function () {
    config(['impersonate.readonly' => false]);

    Route::middleware('web')->post('/__sig', fn () => \App\Support\AccountSignature::copyFor(auth()->user(), 'uji'));

    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)->withSession(['impersonator_id' => $hrd->id])
        ->post('/__sig')
        ->assertRedirect()
        ->assertSessionHas('impersonate_blocked');
});
