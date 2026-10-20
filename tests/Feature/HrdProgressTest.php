<?php

use App\Models\KorelasiAssignment;
use App\Models\User;

it('shows penilaian progress for pegawai and pejabat on the HRD progress page', function () {
    $hrd = User::factory()->create(['role' => 'hrd', 'name' => 'HRD Test']);
    $penilai = User::factory()->create(['role' => 'pejabat', 'name' => 'Penilai Test']);

    $agus = User::factory()->create([
        'role'          => 'pegawai',
        'name'          => 'Agus Progress',
        'supervisor_id' => $penilai->id,
    ]);

    $aceng = User::factory()->create(['role' => 'pegawai', 'name' => 'Aceng Korelasi']);

    KorelasiAssignment::create([
        'reviewer_id' => $aceng->id,
        'target_id'   => $agus->id,
        'assigned_by' => $penilai->id,
    ]);

    $this->actingAs($hrd)
        ->get(route('admin.progress'))
        ->assertOk()
        ->assertSee('Progress Penilaian')
        ->assertSee('Agus Progress')
        ->assertSee('Penilai Test')
        ->assertSee('1/3');
});

it('blocks non-HRD accounts from the progress page', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)
        ->get(route('admin.progress'))
        ->assertForbidden();
});
