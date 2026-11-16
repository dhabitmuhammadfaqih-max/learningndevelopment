<?php

use App\Models\AuditLog;
use App\Models\User;

function seedForcePdfScenario(): array
{
    static $seq = 0;
    $seq++;

    $hrd = User::create([
        'name' => 'HRD Force', 'username' => "hrd_force_{$seq}", 'nik' => "9100{$seq}",
        'role' => 'hrd', 'email' => "hrd_force_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
    ]);

    // Pegawai non-SPG tanpa korelasi, penilaian, tanggapan atasan, dan
    // checklist pertemuan -> semua syarat PDF belum terpenuhi.
    $pegawai = User::create([
        'name' => 'Pegawai Force', 'username' => "pegawai_force_{$seq}", 'nik' => "9101{$seq}",
        'role' => 'pegawai', 'email' => "pegawai_force_{$seq}@pegawai.local", 'password' => bcrypt('secret'),
        'kehadiran_diisi_at' => now(),
    ]);

    return compact('hrd', 'pegawai');
}

it('shows the PDF requirement checklist and force download form on the HRD detail page', function () {
    ['hrd' => $hrd, 'pegawai' => $pegawai] = seedForcePdfScenario();

    $this->actingAs($hrd)
        ->get(route('admin.employee', $pegawai->id))
        ->assertOk()
        ->assertSeeText('Checklist Syarat PDF')
        ->assertSeeText('Force Download PDF')
        ->assertSee('name="bypass[]" value="korelasi"', false)
        ->assertSee('name="bypass[]" value="checklist"', false);
});

it('still blocks the PDF without force', function () {
    ['hrd' => $hrd, 'pegawai' => $pegawai] = seedForcePdfScenario();

    $this->actingAs($hrd)
        ->get(route('admin.pdf', ['id' => $pegawai->id]))
        ->assertRedirect()
        ->assertSessionHas('error');
});

it('only bypasses the requirements that were ticked', function () {
    ['hrd' => $hrd, 'pegawai' => $pegawai] = seedForcePdfScenario();

    $this->actingAs($hrd)
        ->get(route('admin.pdf', ['id' => $pegawai->id, 'force' => 1, 'bypass' => ['korelasi']]))
        ->assertRedirect()
        ->assertSessionHas('error');
});

it('ignores bypass keys when force is not set', function () {
    ['hrd' => $hrd, 'pegawai' => $pegawai] = seedForcePdfScenario();

    $this->actingAs($hrd)
        ->get(route('admin.pdf', [
            'id' => $pegawai->id,
            'bypass' => ['korelasi', 'penilaian', 'tanggapan_atasan', 'checklist'],
        ]))
        ->assertRedirect()
        ->assertSessionHas('error');
});

it('downloads the PDF and writes an audit log entry when every unmet requirement is bypassed', function () {
    ['hrd' => $hrd, 'pegawai' => $pegawai] = seedForcePdfScenario();

    $this->actingAs($hrd)
        ->get(route('admin.pdf', [
            'id' => $pegawai->id,
            'force' => 1,
            'bypass' => ['korelasi', 'penilaian', 'tanggapan_atasan', 'checklist'],
        ]))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect(AuditLog::where('description', 'like', '%FORCE%')->exists())->toBeTrue();
});
