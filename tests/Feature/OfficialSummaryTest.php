<?php

use App\Models\Evaluation;
use App\Models\Feedback;
use App\Models\User;
use App\Support\ActivePeriod;

function seedSummaryScenario(): array
{
    static $seq = 0;
    $seq++;

    $penilai = User::create([
        'name' => 'Penilai Ringkas', 'username' => "penilai_ringkas_{$seq}", 'nik' => "9300{$seq}",
        'role' => 'pejabat', 'email' => "penilai_ringkas_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
    ]);

    $lain = User::create([
        'name' => 'Pejabat Lain', 'username' => "pejabat_lain_{$seq}", 'nik' => "9301{$seq}",
        'role' => 'pejabat', 'email' => "pejabat_lain_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
    ]);

    $pegawai = User::create([
        'name' => 'Pegawai Ringkas', 'username' => "pegawai_ringkas_{$seq}", 'nik' => "9302{$seq}",
        'role' => 'pegawai', 'email' => "pegawai_ringkas_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
        'supervisor_id' => $penilai->id,
    ]);

    $rekan = User::create([
        'name' => 'Rekan Kerja', 'username' => "rekan_ringkas_{$seq}", 'nik' => "9303{$seq}",
        'role' => 'pegawai', 'email' => "rekan_ringkas_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
    ]);

    Feedback::create([
        'employee_id' => $pegawai->id, 'reviewer_id' => $rekan->id, 'feedback' => 'Rekan yang kooperatif',
    ]);

    Evaluation::create([
        'employee_id' => $pegawai->id, 'official_id' => $penilai->id, 'tahun' => ActivePeriod::year(),
        'pengetahuan_kerja' => 80, 'penguasaan_peralatan' => 80, 'volume_kerja' => 80,
        'mutu_tanggung_jawab' => 80, 'disiplin_dedikasi_loyalitas' => 80, 'prakarsa' => 80,
        'daya_serap' => 80, 'kerajinan' => 80, 'kerjasama' => 80,
        'recommendation' => 'tidak_ada', 'score' => 80, 'feedback' => 'Kinerja baik sepanjang tahun',
    ]);

    return compact('penilai', 'lain', 'pegawai');
}

it('shows the full assessment summary to the assigned penilai', function () {
    ['penilai' => $penilai, 'pegawai' => $pegawai] = seedSummaryScenario();

    $this->actingAs($penilai)
        ->get(route('official.employee.summary', $pegawai->id))
        ->assertOk()
        ->assertSeeText('Ringkasan Penilaian')
        ->assertSeeText('Progres Penilaian')
        ->assertSeeText('Rekan yang kooperatif')
        ->assertSeeText('Kinerja baik sepanjang tahun')
        ->assertSeeText('Rekomendasi');
});

it('forbids a pejabat who is not the penilai of that pegawai', function () {
    ['lain' => $lain, 'pegawai' => $pegawai] = seedSummaryScenario();

    $this->actingAs($lain)
        ->get(route('official.employee.summary', $pegawai->id))
        ->assertForbidden();
});

it('links to the summary from the evaluation page', function () {
    ['penilai' => $penilai, 'pegawai' => $pegawai] = seedSummaryScenario();

    $this->actingAs($penilai)
        ->get(route('official.employee', $pegawai->id))
        ->assertOk()
        ->assertSee(route('official.employee.summary', $pegawai->id), false);
});

it('does not let the penilai\'s own supervisor (atasan dari atasan) view or evaluate the pegawai', function () {
    ['penilai' => $penilai, 'pegawai' => $pegawai] = seedSummaryScenario();

    $atasanDariPenilai = User::create([
        'name' => 'Atasan Dari Penilai', 'username' => 'atasan_dari_penilai_' . $pegawai->id, 'nik' => '9390' . $pegawai->id,
        'role' => 'pejabat', 'email' => 'atasan_dari_penilai_' . $pegawai->id . '@pegawai.local', 'password' => bcrypt('secret'),
    ]);

    $penilai->forceFill(['supervisor_id' => $atasanDariPenilai->id])->save();

    $this->actingAs($atasanDariPenilai)
        ->get(route('official.employee', $pegawai->id))
        ->assertForbidden();

    $this->actingAs($atasanDariPenilai)
        ->get(route('official.employee.summary', $pegawai->id))
        ->assertForbidden();

    $this->actingAs($atasanDariPenilai)
        ->get(route('official.dashboard'))
        ->assertOk()
        ->assertDontSeeText($pegawai->name);
});
