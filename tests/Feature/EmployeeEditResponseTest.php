<?php

use App\Models\Evaluation;
use App\Models\SupervisorFeedback;
use App\Models\User;
use App\Support\ActivePeriod;
use Illuminate\Support\Facades\Storage;

function seedEditResponseScenario(): array
{
    static $seq = 0;
    $seq++;

    Storage::fake('private');
    Storage::disk('private')->put('signatures/akun.png', 'png');

    $penilai = User::create([
        'name' => 'Penilai Edit', 'username' => "penilai_edit_{$seq}", 'nik' => "9400{$seq}",
        'role' => 'pejabat', 'email' => "penilai_edit_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
    ]);

    $pegawai = User::create([
        'name' => 'Pegawai Edit', 'username' => "pegawai_edit_{$seq}", 'nik' => "9401{$seq}",
        'role' => 'pegawai', 'email' => "pegawai_edit_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
        'supervisor_id' => $penilai->id, 'signature_path' => 'signatures/akun.png',
    ]);

    $tahun = ActivePeriod::year();

    SupervisorFeedback::create([
        'employee_id' => $pegawai->id, 'supervisor_id' => $penilai->id, 'tahun' => $tahun,
        'feedback' => 'Baik', 'recommendation' => 'tidak_ada',
    ]);

    $evaluation = Evaluation::create([
        'employee_id' => $pegawai->id, 'official_id' => $penilai->id, 'tahun' => $tahun,
        'pengetahuan_kerja' => 80, 'penguasaan_peralatan' => 80, 'volume_kerja' => 80,
        'mutu_tanggung_jawab' => 80, 'disiplin_dedikasi_loyalitas' => 80, 'prakarsa' => 80,
        'daya_serap' => 80, 'kerajinan' => 80, 'kerjasama' => 80,
        'recommendation' => 'tidak_ada', 'score' => 80, 'feedback' => 'Bagus',
    ]);

    return compact('pegawai', 'evaluation');
}

it('lets the pegawai send and then edit the response while HRD has not signed', function () {
    ['pegawai' => $pegawai, 'evaluation' => $evaluation] = seedEditResponseScenario();

    $this->actingAs($pegawai)
        ->post(route('employee.evaluation.respond', $evaluation->id), ['employee_response' => 'Tanggapan pertama saya'])
        ->assertSessionHas('success');

    $this->actingAs($pegawai)
        ->post(route('employee.evaluation.respond', $evaluation->id), ['employee_response' => 'Tanggapan yang sudah diperbaiki'])
        ->assertSessionHas('success');

    expect($evaluation->fresh()->employee_response)->toBe('Tanggapan yang sudah diperbaiki');
});

it('locks the response once HRD has signed', function () {
    ['pegawai' => $pegawai, 'evaluation' => $evaluation] = seedEditResponseScenario();

    $this->actingAs($pegawai)
        ->post(route('employee.evaluation.respond', $evaluation->id), ['employee_response' => 'Tanggapan pertama saya']);

    $evaluation->forceFill(['hrd_signature' => 'signatures/hrd.png', 'hrd_signed_at' => now()])->save();

    $this->actingAs($pegawai)
        ->post(route('employee.evaluation.respond', $evaluation->id), ['employee_response' => 'Mau saya ubah lagi'])
        ->assertSessionHas('error');

    expect($evaluation->fresh()->employee_response)->toBe('Tanggapan pertama saya');
});

it('locks the response once the pegawai has ticked the meeting checklist', function () {
    ['pegawai' => $pegawai, 'evaluation' => $evaluation] = seedEditResponseScenario();

    $this->actingAs($pegawai)
        ->post(route('employee.evaluation.respond', $evaluation->id), ['employee_response' => 'Tanggapan pertama saya'])
        ->assertSessionHas('success');

    $pegawai->forceFill([
        'pegawai_konfirmasi_pertemuan_at'    => now(),
        'pegawai_konfirmasi_pertemuan_tahun' => ActivePeriod::year(),
    ])->save();

    $this->actingAs($pegawai->fresh())
        ->post(route('employee.evaluation.respond', $evaluation->id), ['employee_response' => 'Mau saya ubah lagi'])
        ->assertSessionHas('error');

    expect($evaluation->fresh()->employee_response)->toBe('Tanggapan pertama saya');
});

it('only treats the penilaian response as complete after the pegawai has responded', function () {
    ['pegawai' => $pegawai, 'evaluation' => $evaluation] = seedEditResponseScenario();

    expect($pegawai->tanggapanPenilaianLengkap())->toBeFalse();

    $this->actingAs($pegawai)
        ->post(route('employee.evaluation.respond', $evaluation->id), ['employee_response' => 'Tanggapan pertama saya']);

    expect($pegawai->fresh()->tanggapanPenilaianLengkap())->toBeTrue();
});
