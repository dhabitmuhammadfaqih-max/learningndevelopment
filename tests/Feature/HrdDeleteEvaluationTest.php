<?php

use App\Models\Evaluation;
use App\Models\User;

function seedDeleteEvaluationScenario(): array
{
    static $seq = 0;
    $seq++;

    $hrd = User::create([
        'name' => 'HRD Hapus', 'username' => "hrd_hapus_{$seq}", 'nik' => "9200{$seq}",
        'role' => 'hrd', 'email' => "hrd_hapus_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
    ]);

    $penilai = User::create([
        'name' => 'Penilai Hapus', 'username' => "penilai_hapus_{$seq}", 'nik' => "9201{$seq}",
        'role' => 'pejabat', 'email' => "penilai_hapus_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
    ]);

    $pegawai = User::create([
        'name' => 'Pegawai Hapus', 'username' => "pegawai_hapus_{$seq}", 'nik' => "9202{$seq}",
        'role' => 'pegawai', 'email' => "pegawai_hapus_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
        'supervisor_id' => $penilai->id,
    ]);

    $base = [
        'employee_id' => $pegawai->id, 'official_id' => $penilai->id,
        'pengetahuan_kerja' => 80, 'penguasaan_peralatan' => 80, 'volume_kerja' => 80,
        'mutu_tanggung_jawab' => 80, 'disiplin_dedikasi_loyalitas' => 80, 'prakarsa' => 80,
        'daya_serap' => 80, 'kerajinan' => 80, 'kerjasama' => 80,
        'recommendation' => 'tidak_ada', 'score' => 80,
    ];

    $e2025 = Evaluation::create($base + ['tahun' => 2025, 'feedback' => 'Nilai 2025']);
    $e2026 = Evaluation::create($base + ['tahun' => 2026, 'feedback' => 'Nilai 2026']);

    return compact('hrd', 'penilai', 'pegawai', 'e2025', 'e2026');
}

it('shows the delete button on the HRD detail page when an evaluation exists', function () {
    ['hrd' => $hrd, 'pegawai' => $pegawai] = seedDeleteEvaluationScenario();

    $this->actingAs($hrd)
        ->get(route('admin.employee', ['id' => $pegawai->id, 'tahun' => 2026]))
        ->assertOk()
        ->assertSeeText('Hapus Penilaian');
});

it('deletes only the evaluation of the selected year', function () {
    ['hrd' => $hrd, 'pegawai' => $pegawai, 'e2025' => $e2025, 'e2026' => $e2026] = seedDeleteEvaluationScenario();

    $this->actingAs($hrd)
        ->delete(route('admin.employee.evaluation.destroy', ['id' => $pegawai->id, 'jenis' => 'penilai', 'tahun' => 2025]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Evaluation::find($e2025->id))->toBeNull();
    expect(Evaluation::find($e2026->id))->not->toBeNull();
});

it('refuses a jenis that does not match the account role', function () {
    ['hrd' => $hrd, 'pegawai' => $pegawai, 'e2026' => $e2026] = seedDeleteEvaluationScenario();

    $this->actingAs($hrd)
        ->delete(route('admin.employee.evaluation.destroy', ['id' => $pegawai->id, 'jenis' => 'atasan-pejabat', 'tahun' => 2026]))
        ->assertNotFound();

    expect(Evaluation::find($e2026->id))->not->toBeNull();
});

it('does not let a non-HRD account delete evaluations', function () {
    ['penilai' => $penilai, 'pegawai' => $pegawai, 'e2026' => $e2026] = seedDeleteEvaluationScenario();

    $this->actingAs($penilai)
        ->delete(route('admin.employee.evaluation.destroy', ['id' => $pegawai->id, 'jenis' => 'penilai', 'tahun' => 2026]));

    expect(Evaluation::find($e2026->id))->not->toBeNull();
});
