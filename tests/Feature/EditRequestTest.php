<?php

use App\Models\Evaluation;
use App\Models\EvaluationEditRequest;
use App\Models\User;

it('lets a penilai submit an edit request that only changes data after HRD approves', function () {
    $penilai  = User::factory()->create(['role' => 'pejabat']);
    $employee = User::factory()->create(['role' => 'pegawai', 'supervisor_id' => $penilai->id]);
    $hrd      = User::factory()->create(['role' => 'hrd']);

    $evaluation = Evaluation::forceCreate([
        'employee_id' => $employee->id,
        'official_id' => $penilai->id,
        'tahun'       => \App\Support\ActivePeriod::year(),
        'feedback'    => 'Catatan lama yang cukup panjang.',
        'recommendation' => 'tidak_ada',
    ]);

    $this->actingAs($penilai)
        ->post(route('edit-requests.store', ['penilai_pegawai', $employee->id]), [
            'feedback'       => 'Catatan baru yang sudah direvisi.',
            'recommendation' => ['kenaikan_gaji'],
            'kenaikan_gaji_amount' => 500000,
            'alasan'         => 'Ada koreksi dari hasil pertemuan.',
        ])
        ->assertRedirect();

    $request = EvaluationEditRequest::firstOrFail();
    expect($request->status)->toBe('pending');
    expect($evaluation->fresh()->feedback)->toBe('Catatan lama yang cukup panjang.');

    $this->actingAs($hrd)
        ->post(route('admin.edit-requests.approve', $request->id))
        ->assertRedirect();

    $evaluation->refresh();
    expect($evaluation->feedback)->toBe('Catatan baru yang sudah direvisi.');
    expect($evaluation->recommendation)->toBe('kenaikan_gaji');
    expect((int) $evaluation->kenaikan_gaji_amount)->toBe(500000);
    expect($request->fresh()->status)->toBe('approved');
});

it('keeps the data unchanged when HRD rejects the request', function () {
    $penilai  = User::factory()->create(['role' => 'pejabat']);
    $employee = User::factory()->create(['role' => 'pegawai', 'supervisor_id' => $penilai->id]);
    $hrd      = User::factory()->create(['role' => 'hrd']);

    $evaluation = Evaluation::forceCreate([
        'employee_id' => $employee->id,
        'official_id' => $penilai->id,
        'tahun'       => \App\Support\ActivePeriod::year(),
        'feedback'    => 'Catatan lama yang cukup panjang.',
        'recommendation' => 'tidak_ada',
    ]);

    $this->actingAs($penilai)->post(route('edit-requests.store', ['penilai_pegawai', $employee->id]), [
        'feedback' => 'Catatan baru yang sudah direvisi.',
        'alasan'   => 'Ada koreksi dari hasil pertemuan.',
    ]);

    $request = EvaluationEditRequest::firstOrFail();

    $this->actingAs($hrd)
        ->post(route('admin.edit-requests.reject', $request->id), ['decision_note' => 'Tidak sesuai'])
        ->assertRedirect();

    expect($evaluation->fresh()->feedback)->toBe('Catatan lama yang cukup panjang.');
    expect($request->fresh()->status)->toBe('rejected');
});

it('forbids someone who does not own the evaluation from requesting an edit', function () {
    $penilai  = User::factory()->create(['role' => 'pejabat']);
    $other    = User::factory()->create(['role' => 'pejabat']);
    $employee = User::factory()->create(['role' => 'pegawai', 'supervisor_id' => $penilai->id]);

    Evaluation::forceCreate([
        'employee_id' => $employee->id,
        'official_id' => $penilai->id,
        'tahun'       => \App\Support\ActivePeriod::year(),
        'feedback'    => 'Catatan lama yang cukup panjang.',
        'recommendation' => 'tidak_ada',
    ]);

    $this->actingAs($other)
        ->get(route('edit-requests.create', ['penilai_pegawai', $employee->id]))
        ->assertForbidden();
});
