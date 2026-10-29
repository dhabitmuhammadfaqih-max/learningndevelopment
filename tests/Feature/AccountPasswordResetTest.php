<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('resets an account password back to its NIK', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create([
        'role' => 'pegawai', 'name' => 'Lupa Password', 'nik' => '3201999900001111',
        'password' => bcrypt('password-rahasia-baru'),
    ]);

    $this->actingAs($hrd)
        ->post(route('admin.account.resetPassword', $pegawai->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Hash::check('3201999900001111', $pegawai->fresh()->password))->toBeTrue();
    expect(Hash::check('password-rahasia-baru', $pegawai->fresh()->password))->toBeFalse();
});

it('lets the person log in with the NIK after a reset', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create([
        'role' => 'pegawai', 'username' => 'lupa_pw', 'nik' => '3201999900002222',
        'password' => bcrypt('lama'),
    ]);

    $this->actingAs($hrd)->post(route('admin.account.resetPassword', $pegawai->id));

    auth()->logout();

    $this->post('/login', ['username' => 'lupa_pw', 'password' => '3201999900002222']);

    $this->assertAuthenticatedAs($pegawai->fresh());
});

it('refuses to reset an account that has no NIK', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create(['role' => 'pegawai', 'nik' => '', 'password' => bcrypt('tetap')]);

    $this->actingAs($hrd)
        ->post(route('admin.account.resetPassword', $pegawai->id))
        ->assertSessionHas('error');

    expect(Hash::check('tetap', $pegawai->fresh()->password))->toBeTrue();
});

it('does not let a non-HRD account reset passwords', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $other = User::factory()->create(['role' => 'pegawai', 'nik' => '3201999900003333', 'password' => bcrypt('aman')]);

    $this->actingAs($pegawai)
        ->post(route('admin.account.resetPassword', $other->id))
        ->assertForbidden();

    expect(Hash::check('aman', $other->fresh()->password))->toBeTrue();
});
