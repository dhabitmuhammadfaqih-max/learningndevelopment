<?php

use App\Models\Evaluation;
use App\Models\Feedback;
use App\Models\KorelasiAssignment;
use App\Models\User;

/**
 * Reset korelasi ke 0 dari halaman Atur Korelasi
 * (Concerns\ManagesKorelasi::performKorelasiReset()).
 */
function korelasiSetup(): array
{
    $penilai = User::factory()->create(['role' => 'pejabat']);
    $pegawai = User::factory()->create(['role' => 'pegawai', 'supervisor_id' => $penilai->id]);
    $a = User::factory()->create(['role' => 'pegawai']);   // sudah menanggapi
    $b = User::factory()->create(['role' => 'pegawai']);   // belum menanggapi
    $c = User::factory()->create(['role' => 'pejabat']);   // belum menanggapi

    foreach ([$a, $b, $c] as $reviewer) {
        KorelasiAssignment::create([
            'reviewer_id' => $reviewer->id,
            'target_id'   => $pegawai->id,
            'assigned_by' => $penilai->id,
        ]);
    }

    Feedback::create([
        'employee_id' => $pegawai->id,
        'reviewer_id' => $a->id,
        'feedback'    => 'Kerja bagus',
    ]);

    return compact('penilai', 'pegawai', 'a', 'b', 'c');
}

it('removes only the correlations that have not responded by default', function () {
    ['penilai' => $penilai, 'pegawai' => $pegawai, 'a' => $a] = korelasiSetup();

    $this->actingAs($penilai)
        ->delete(route('official.employee.korelasi.reset', $pegawai->id))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    // Yang sudah menanggapi tetap tinggal, sisanya dicabut.
    expect(KorelasiAssignment::where('target_id', $pegawai->id)->pluck('reviewer_id')->all())->toBe([$a->id]);
    expect(Feedback::where('employee_id', $pegawai->id)->count())->toBe(1);
});

it('resets to a true zero when asked to delete the responses too', function () {
    ['penilai' => $penilai, 'pegawai' => $pegawai] = korelasiSetup();

    $this->actingAs($penilai)
        ->delete(route('official.employee.korelasi.reset', $pegawai->id), ['hapus_tanggapan' => 1])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(KorelasiAssignment::where('target_id', $pegawai->id)->count())->toBe(0);
    expect(Feedback::where('employee_id', $pegawai->id)->count())->toBe(0);
});

it('refuses to delete responses once the employee already has an evaluation', function () {
    ['penilai' => $penilai, 'pegawai' => $pegawai] = korelasiSetup();

    Evaluation::create([
        'employee_id' => $pegawai->id, 'official_id' => $penilai->id, 'tahun' => (int) date('Y'),
        'pengetahuan_kerja' => 80, 'penguasaan_peralatan' => 80, 'volume_kerja' => 80,
        'mutu_tanggung_jawab' => 80, 'disiplin_dedikasi_loyalitas' => 80, 'prakarsa' => 80,
        'daya_serap' => 80, 'kerajinan' => 80, 'kerjasama' => 80,
        'recommendation' => 'tidak_ada', 'score' => 80, 'feedback' => 'ok',
    ]);

    $this->actingAs($penilai)
        ->delete(route('official.employee.korelasi.reset', $pegawai->id), ['hapus_tanggapan' => 1])
        ->assertSessionHasErrors('reset');

    expect(Feedback::where('employee_id', $pegawai->id)->count())->toBe(1);
    expect(KorelasiAssignment::where('target_id', $pegawai->id)->count())->toBe(3);
});

it('only lets the employee\'s own penilai reset the correlations', function () {
    ['pegawai' => $pegawai] = korelasiSetup();
    $stranger = User::factory()->create(['role' => 'pejabat']);

    $this->actingAs($stranger)
        ->delete(route('official.employee.korelasi.reset', $pegawai->id))
        ->assertForbidden();

    expect(KorelasiAssignment::where('target_id', $pegawai->id)->count())->toBe(3);
});

it('shows the reset card on the korelasi page', function () {
    ['penilai' => $penilai, 'pegawai' => $pegawai] = korelasiSetup();

    $this->actingAs($penilai)
        ->get(route('official.employee.korelasi', $pegawai->id))
        ->assertOk()
        ->assertSee('ke 0')
        ->assertSee('3 korelasi ditunjuk')
        ->assertSee('1 sudah memberi tanggapan');
});
