<?php

use App\Models\Notification;
use App\Models\User;

it('returns notification links as relative paths even when stored as absolute URLs', function () {
    $user = User::factory()->create(['role' => 'pejabat']);

    $n = Notification::create([
        'user_id' => $user->id,
        'title'   => 'Tes',
        'body'    => 'Tes',
        'url'     => 'http://localhost/pejabat/pegawai/12/tanggapan?x=1#kartu',
    ]);

    expect($n->fresh()->url)->toBe('/pejabat/pegawai/12/tanggapan?x=1#kartu');
});

it('keeps a null url null', function () {
    $user = User::factory()->create(['role' => 'pegawai']);

    $n = Notification::create(['user_id' => $user->id, 'title' => 'Tanpa tujuan', 'body' => 'x']);

    expect($n->fresh()->url)->toBeNull();
});

it('renders the inbox for a pejabat without the old submit-to-JSON hack', function () {
    $user = User::factory()->create(['role' => 'pejabat']);

    Notification::create([
        'user_id' => $user->id, 'title' => 'Penilaian Baru', 'body' => 'x',
        'url'     => 'http://localhost/pejabat/dashboard',
    ]);

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('openNotification')
        ->assertSee('data-url="/pejabat/dashboard"', false);
});
