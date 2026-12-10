<?php

use App\Models\User;

it('mengizinkan HRD membuka dashboard learning', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);

    $this->actingAs($hrd)
        ->get(route('admin.learning.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Learning');
});

it('menolak role selain HRD dari dashboard learning', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('admin.learning.dashboard'))
        ->assertForbidden();
})->with(['pegawai', 'pejabat']);
