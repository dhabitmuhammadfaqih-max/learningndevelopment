<?php

use App\Models\Evaluation;
use App\Models\Feedback;
use App\Models\KorelasiAssignment;
use App\Models\User;

/**
 * Penilai boleh MELIHAT status korelasi (siapa yang belum menanggapi) sebelum
 * syarat minimal terpenuhi, tapi tetap TIDAK boleh menilai.
 */
function statusKorelasiSetup(): array
{
    $penilai = User::factory()->create(['role' => 'pejabat', 'name' => 'Penilai Utama']);
    $pegawai = User::factory()->create(['role' => 'pegawai', 'name' => 'Pegawai Dinilai', 'supervisor_id' => $penilai->id]);

    $sudah  = User::factory()->create(['role' => 'pegawai', 'name' => 'Rekan Sudah']);
    $belum1 = User::factory()->create(['role' => 'pegawai', 'name' => 'Rekan Belum Satu']);
    $belum2 = User::factory()->create(['role' => 'pegawai', 'name' => 'Rekan Belum Dua']);

    foreach ([$sudah, $belum1, $belum2] as $reviewer) {
        KorelasiAssignment::create([
            'reviewer_id' => $reviewer->id,
            'target_id'   => $pegawai->id,
            'assigned_by' => $penilai->id,
        ]);
    }

    Feedback::create(['employee_id' => $pegawai->id, 'reviewer_id' => $sudah->id, 'feedback' => 'Disiplin dan rajin']);

    return compact('penilai', 'pegawai', 'sudah', 'belum1', 'belum2');
}

it('shows the penilai who has and has not responded, before the minimum is reached', function () {
    ['penilai' => $penilai, 'pegawai' => $pegawai] = statusKorelasiSetup();

    $this->actingAs($penilai)
        ->get(route('official.employee', $pegawai->id))
        ->assertOk()
        ->assertSee('Status Korelasi')
        ->assertSee('1 / 3 tanggapan')
        ->assertSee('Rekan Sudah')
        ->assertSee('Rekan Belum Satu')
        ->assertSee('Rekan Belum Dua')
        ->assertSee('Belum menanggapi')
        ->assertSee('Salin nama yang belum menanggapi (2)');
});

it('offers a Lihat Korelasi link on the dashboard instead of a dead button', function () {
    ['penilai' => $penilai] = statusKorelasiSetup();

    $this->actingAs($penilai)
        ->get(route('official.dashboard'))
        ->assertOk()
        ->assertSee('Lihat Korelasi')
        ->assertDontSee('Belum Bisa Dinilai');
});

it('still refuses to save an evaluation until the minimum correlations have responded', function () {
    ['penilai' => $penilai, 'pegawai' => $pegawai] = statusKorelasiSetup();

    expect($pegawai->fresh()->siapDinilaiPenilai())->toBeFalse();

    $this->actingAs($penilai)->post(route('official.evaluate', $pegawai->id), [
        'pengetahuan_kerja' => 80, 'penguasaan_peralatan' => 80, 'volume_kerja' => 80,
        'mutu_tanggung_jawab' => 80, 'disiplin_dedikasi_loyalitas' => 80, 'prakarsa' => 80,
        'daya_serap' => 80, 'kerajinan' => 80, 'kerjasama' => 80,
        'recommendation' => 'tidak_ada', 'feedback' => 'ok',
    ]);

    expect(Evaluation::where('employee_id', $pegawai->id)->count())->toBe(0);
});

it('keeps the page closed to someone who is not the employee\'s penilai', function () {
    ['pegawai' => $pegawai] = statusKorelasiSetup();
    $stranger = User::factory()->create(['role' => 'pejabat']);

    $this->actingAs($stranger)
        ->get(route('official.employee', $pegawai->id))
        ->assertForbidden();
});

/**
 * Sisi atasan -> pejabat binaan (SupervisorController::showOfficial()).
 */
function statusKorelasiPejabatSetup(): array
{
    $atasan = User::factory()->create(['role' => 'pejabat', 'name' => 'Atasan Pejabat']);
    $pejabat = User::factory()->create(['role' => 'pejabat', 'name' => 'Pejabat Dinilai', 'supervisor_id' => $atasan->id]);

    $sudah  = User::factory()->create(['role' => 'pegawai', 'name' => 'Penanggap Sudah']);
    $belum1 = User::factory()->create(['role' => 'pejabat', 'name' => 'Penanggap Belum Satu']);
    $belum2 = User::factory()->create(['role' => 'pegawai', 'name' => 'Penanggap Belum Dua']);

    foreach ([$sudah, $belum1, $belum2] as $reviewer) {
        KorelasiAssignment::create([
            'reviewer_id' => $reviewer->id,
            'target_id'   => $pejabat->id,
            'assigned_by' => $atasan->id,
        ]);
    }

    Feedback::create(['employee_id' => $pejabat->id, 'reviewer_id' => $sudah->id, 'feedback' => 'Pemimpin yang baik']);

    return compact('atasan', 'pejabat');
}

it('shows the atasan who has and has not responded for a pejabat binaan', function () {
    ['atasan' => $atasan, 'pejabat' => $pejabat] = statusKorelasiPejabatSetup();

    $this->actingAs($atasan)
        ->get(route('supervisor.official', $pejabat->id))
        ->assertOk()
        ->assertSee('Status Korelasi')
        ->assertSee('1 / 3 tanggapan')
        ->assertSee('Penanggap Sudah')
        ->assertSee('Penanggap Belum Satu')
        ->assertSee('Penanggap Belum Dua')
        ->assertSee('Belum menanggapi')
        ->assertSee('Salin nama yang belum menanggapi (2)')
        ->assertSee('Atur Korelasi');
});

it('offers Lihat Korelasi for a pejabat binaan on the atasan dashboard', function () {
    ['atasan' => $atasan] = statusKorelasiPejabatSetup();

    $this->actingAs($atasan)
        ->get(route('official.dashboard'))
        ->assertOk()
        ->assertSee('Lihat Korelasi')
        ->assertDontSee('Belum Bisa Dinilai');
});

it('still refuses to save a pejabat evaluation before the minimum has responded', function () {
    ['atasan' => $atasan, 'pejabat' => $pejabat] = statusKorelasiPejabatSetup();

    expect($pejabat->fresh()->siapDinilaiPenilaiPejabat())->toBeFalse();

    $this->actingAs($atasan)->post(route('supervisor.official.evaluate', $pejabat->id), [
        'recommendation' => 'tidak_ada', 'feedback' => 'ok',
    ]);

    expect(\App\Models\OfficialEvaluation::where('official_id', $pejabat->id)->count())->toBe(0);
});

it('keeps the pejabat page closed to someone who is not the supervisor', function () {
    ['pejabat' => $pejabat] = statusKorelasiPejabatSetup();
    $stranger = User::factory()->create(['role' => 'pejabat']);

    $this->actingAs($stranger)
        ->get(route('supervisor.official', $pejabat->id))
        ->assertForbidden();
});
