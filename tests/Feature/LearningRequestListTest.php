<?php

use App\Models\LearningRequest;
use App\Models\User;

function listRequest(User $proposer, array $overrides = []): LearningRequest
{
    return LearningRequest::create(array_merge([
        'training_id' => null,
        'type' => 'external',
        'is_registration' => false,
        'candidate_name' => 'Budi Peserta',
        'proposer_id' => $proposer->id,
        'proposer_nik' => '123456',
        'training_title' => 'Pelatihan Public Speaking',
        'proposal_note' => 'Butuh untuk presentasi ke klien.',
        'proposed_start_date' => '2026-12-20',
        'unit_kerja' => 'Produksi',
        'estimated_price' => 2500000,
        'status' => LearningRequest::STATUS_SUBMITTED,
    ], $overrides));
}

function listPegawai(): User
{
    return User::factory()->create(['role' => 'pegawai']);
}

it('pegawai hanya melihat pengajuan miliknya sendiri', function () {
    $saya = listPegawai();
    $lain = listPegawai();

    listRequest($saya, ['training_title' => 'Usulan Milik Saya']);
    listRequest($lain, ['training_title' => 'Usulan Orang Lain']);

    $this->actingAs($saya)
        ->get(route('learning.requests'))
        ->assertOk()
        ->assertSee('Usulan Milik Saya')
        ->assertDontSee('Usulan Orang Lain');
});

it('hrd melihat semua usulan external tetapi bukan pendaftaran peserta', function () {
    $pegawai = listPegawai();

    listRequest($pegawai, ['training_title' => 'Usulan External A']);
    listRequest($pegawai, ['training_title' => 'Usulan External B']);
    listRequest($pegawai, [
        'training_title' => 'Pendaftaran Internal',
        'type' => 'internal',
        'is_registration' => true,
        'status' => LearningRequest::STATUS_PENDING,
    ]);

    $this->actingAs(User::factory()->create(['role' => 'hrd']))
        ->get(route('admin.learning.requests'))
        ->assertOk()
        ->assertSee('Usulan External A')
        ->assertSee('Usulan External B')
        ->assertDontSee('Pendaftaran Internal');
});

it('menghitung jumlah pengajuan per tab dengan benar', function () {
    $pegawai = listPegawai();

    listRequest($pegawai); // diajukan -> menunggu
    listRequest($pegawai, ['status' => LearningRequest::STATUS_PENDING]); // menunggu
    listRequest($pegawai, ['status' => LearningRequest::STATUS_APPROVED]); // disetujui
    listRequest($pegawai, ['status' => LearningRequest::STATUS_REJECTED]); // ditolak

    $this->actingAs($pegawai)
        ->get(route('learning.requests'))
        ->assertOk()
        ->assertViewHas('counts', [
            'all' => 4,
            'menunggu' => 2,
            'disetujui' => 1,
            'ditolak' => 1,
        ]);

    $this->actingAs(User::factory()->create(['role' => 'hrd']))
        ->get(route('admin.learning.requests'))
        ->assertOk()
        ->assertViewHas('counts', function ($counts) {
            return $counts['all'] === 4 && $counts['menunggu'] === 2 && $counts['disetujui'] === 1 && $counts['ditolak'] === 1;
        });
});

it('menampilkan aksi setujui dan tolak hanya untuk hrd pada pengajuan diajukan', function () {
    $pegawai = listPegawai();
    $menunggu = listRequest($pegawai, ['training_title' => 'Masih Diajukan']);
    $disetujui = listRequest($pegawai, ['training_title' => 'Sudah Disetujui', 'status' => LearningRequest::STATUS_APPROVED]);
    $hrd = User::factory()->create(['role' => 'hrd']);

    $this->actingAs($hrd)
        ->get(route('admin.learning.requests'))
        ->assertOk()
        ->assertSee(route('admin.learning.requests.approve', $menunggu), false)
        ->assertSee(route('admin.learning.requests.reject', $menunggu), false)
        ->assertDontSee(route('admin.learning.requests.approve', $disetujui), false);

    $this->actingAs($pegawai)
        ->get(route('learning.requests'))
        ->assertOk()
        ->assertDontSee(route('admin.learning.requests.approve', $menunggu), false)
        ->assertDontSee(route('admin.learning.requests.reject', $menunggu), false);
});

it('hrd melihat pengajuan diajukan sebelum yang sudah diputuskan', function () {
    $pegawai = listPegawai();

    listRequest($pegawai, ['training_title' => 'Sudah Diputuskan', 'status' => LearningRequest::STATUS_REJECTED]);
    listRequest($pegawai, ['training_title' => 'Butuh Keputusan']);

    $this->actingAs(User::factory()->create(['role' => 'hrd']))
        ->get(route('admin.learning.requests'))
        ->assertOk()
        ->assertSeeInOrder(['Butuh Keputusan', 'Sudah Diputuskan']);
});

it('menolak role yang tidak berhak membuka halaman pengajuan', function () {
    $this->get(route('learning.requests'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['role' => 'hrd']))
        ->get(route('learning.requests'))
        ->assertForbidden();

    $this->actingAs(listPegawai())
        ->get(route('admin.learning.requests'))
        ->assertForbidden();
});
