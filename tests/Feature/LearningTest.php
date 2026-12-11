<?php

use App\Models\LearningFeedback;
use App\Models\LearningMaterial;
use App\Models\LearningRequest;
use App\Models\LearningTraining;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

function makeTraining(array $overrides = []): LearningTraining
{
    $hrd = User::factory()->create(['role' => 'hrd']);

    return LearningTraining::create(array_merge([
        'created_by' => $hrd->id,
        'type' => 'internal',
        'title' => 'Pelatihan Internal Dasar',
        'start_date' => now()->addWeek()->toDateString(),
        'location' => 'Ruang Meeting',
        'quota' => 20,
    ], $overrides));
}

function makeExternalPayload(array $overrides = []): array
{
    return array_merge([
        'candidate_name' => 'Budi Santoso',
        'training_title' => 'Sertifikasi Manajemen Proyek',
        'proposed_start_date' => now()->addMonth()->toDateString(),
        'proposed_end_date' => now()->addMonth()->addDays(2)->toDateString(),
        'unit_kerja' => 'HRD',
        'proposal_note' => 'Dibutuhkan untuk pengembangan kompetensi.',
        'estimated_price' => 2500000,
    ], $overrides);
}

it('menampilkan daftar pelatihan internal dan external untuk pegawai', function () {
    makeTraining();
    makeTraining(['type' => 'external', 'title' => 'Pelatihan External']);

    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)
        ->get(route('learning.index'))
        ->assertOk()
        ->assertSee('Pelatihan Internal Dasar')
        ->assertSee('Pelatihan External');
});

it('mendaftarkan pegawai ke pelatihan internal dengan status menunggu approval HRD', function () {
    $training = makeTraining();
    $pegawai = User::factory()->create(['role' => 'pegawai', 'nik' => '320101', 'unit_kerja' => 'Produksi']);

    $this->actingAs($pegawai)
        ->post(route('learning.requests.store', $training), [
            'candidate_name' => 'Budi Santoso',
            'proposed_start_date' => now()->addWeek()->toDateString(),
            'unit_kerja' => 'Produksi',
        ])
        ->assertRedirect(route('learning.requests'));

    $request = LearningRequest::firstOrFail();

    expect($request->type)->toBe('internal')
        ->and($request->status)->toBe('menunggu')
        ->and($request->training_id)->toBe($training->id)
        ->and($request->proposer_nik)->toBe('320101')
        ->and($request->proposed_end_date)->toBeNull();
});

it('mendaftarkan pegawai ke pelatihan external dengan estimasi harga', function () {
    $training = makeTraining(['type' => 'external', 'title' => 'Pelatihan External Terjadwal']);
    $pegawai = User::factory()->create(['role' => 'pegawai', 'nik' => '320102']);

    $this->actingAs($pegawai)
        ->post(route('learning.requests.store', $training), [
            'candidate_name' => $pegawai->name,
            'proposed_start_date' => $training->start_date->toDateString(),
            'unit_kerja' => 'Produksi',
            'estimated_price' => 1750000,
        ])
        ->assertRedirect(route('learning.requests'));

    $request = LearningRequest::firstOrFail();

    expect($request->type)->toBe('external')
        ->and($request->status)->toBe('menunggu')
        ->and($request->training_id)->toBe($training->id)
        ->and($request->estimated_price)->toBe(1750000);
});

it('mengajukan pelatihan external dengan estimasi harga dan memberi notifikasi ke HRD', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai', 'nik' => '320102']);
    $hrd = User::factory()->create(['role' => 'hrd']);

    $this->actingAs($pegawai)
        ->post(route('learning.requests.external'), makeExternalPayload())
        ->assertRedirect(route('learning.requests'));

    $request = LearningRequest::firstOrFail();

    expect($request->type)->toBe('external')
        ->and($request->status)->toBe('diajukan')
        ->and($request->estimated_price)->toBe(2500000);

    expect(Notification::where('user_id', $hrd->id)->count())->toBe(1);
});

it('menolak usulan external tanpa estimasi harga', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)
        ->post(route('learning.requests.external'), makeExternalPayload(['estimated_price' => null]))
        ->assertSessionHasErrors('estimated_price');

    expect(LearningRequest::count())->toBe(0);
});

it('menolak estimasi harga yang bukan angka', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)
        ->post(route('learning.requests.external'), makeExternalPayload(['estimated_price' => 'dua juta']))
        ->assertSessionHasErrors('estimated_price');
});

it('membiarkan HRD menyetujui pengajuan lalu menyiapkan form training external', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $hrd = User::factory()->create(['role' => 'hrd']);

    $request = LearningRequest::create(makeExternalPayload([
        'proposer_id' => $pegawai->id,
        'type' => 'external',
        'status' => 'diajukan',
    ]));

    $this->actingAs($hrd)
        ->post(route('admin.learning.requests.approve', $request))
        ->assertRedirect(route('admin.learning.edit', $request->fresh()->training_id));

    expect($request->fresh()->status)->toBe('disetujui')
        ->and(Notification::where('user_id', $pegawai->id)->count())->toBe(1);

    $this->actingAs($hrd)
        ->get(route('admin.learning.create-from-request', $request->id))
        ->assertRedirect(route('admin.learning.edit', $request->fresh()->training_id));

    $this->actingAs($hrd)
        ->get(route('admin.learning.edit', $request->fresh()->training_id))
        ->assertOk()
        ->assertSee('Sertifikasi Manajemen Proyek');
});

it('mewajibkan alasan saat HRD menolak pengajuan', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $hrd = User::factory()->create(['role' => 'hrd']);

    $request = LearningRequest::create(makeExternalPayload([
        'proposer_id' => $pegawai->id,
        'type' => 'external',
        'status' => 'diajukan',
    ]));

    $this->actingAs($hrd)
        ->post(route('admin.learning.requests.reject', $request), ['decision_note' => ''])
        ->assertSessionHasErrors('decision_note');

    expect($request->fresh()->status)->toBe('diajukan');
});

it('menolak pengajuan dengan alasan dan mengirim notifikasi ke pengaju', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $hrd = User::factory()->create(['role' => 'hrd']);

    $request = LearningRequest::create(makeExternalPayload([
        'proposer_id' => $pegawai->id,
        'type' => 'external',
        'status' => 'diajukan',
    ]));

    $this->actingAs($hrd)
        ->post(route('admin.learning.requests.reject', $request), ['decision_note' => 'Anggaran tidak tersedia'])
        ->assertRedirect();

    expect($request->fresh()->status)->toBe('ditolak')
        ->and($request->fresh()->decision_note)->toBe('Anggaran tidak tersedia')
        ->and(Notification::where('user_id', $pegawai->id)->count())->toBe(1);
});

it('mengizinkan HRD mengubah dan menghapus training', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);

    $this->actingAs($hrd)->post(route('admin.learning.store'), [
        'type' => 'external',
        'title' => 'Training Awal',
        'start_date' => now()->addWeek()->toDateString(),
    ]);

    $training = LearningTraining::firstOrFail();

    $this->actingAs($hrd)->put(route('admin.learning.update', $training), [
        'type' => 'external',
        'title' => 'Training Revisi',
        'start_date' => now()->addWeek()->toDateString(),
    ])->assertRedirect(route('admin.learning.index'));

    expect($training->fresh()->title)->toBe('Training Revisi');

    $this->actingAs($hrd)
        ->delete(route('admin.learning.destroy', $training))
        ->assertRedirect();

    expect(LearningTraining::count())->toBe(0);
});

it('mengizinkan pejabat mengajukan pelatihan external', function () {
    $pejabat = User::factory()->create(['role' => 'pejabat', 'nik' => '320103']);

    $this->actingAs($pejabat)
        ->post(route('learning.requests.external'), makeExternalPayload())
        ->assertRedirect(route('learning.requests'));

    expect(LearningRequest::firstOrFail()->proposer_id)->toBe($pejabat->id);
});

it('menolak pegawai dan pejabat mengakses halaman kelola HRD', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $pejabat = User::factory()->create(['role' => 'pejabat']);

    $this->actingAs($pegawai)->get(route('admin.learning.index'))->assertForbidden();
    $this->actingAs($pejabat)->get(route('admin.learning.requests'))->assertForbidden();
});

it('menghitung badge pengajuan baru untuk HRD', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    LearningRequest::create(makeExternalPayload([
        'proposer_id' => $pegawai->id,
        'type' => 'external',
        'status' => 'diajukan',
    ]));

    expect(\App\Support\PendingActions::forUser(User::factory()->create(['role' => 'hrd']))['admin.learning.requests'])->toBe(1);
});

it('memfilter pelatihan berdasarkan jenis dan mencari judul', function () {
    makeTraining(['title' => 'Leadership Dasar']);
    makeTraining(['type' => 'external', 'title' => 'Excel Lanjutan']);
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)
        ->get(route('learning.index', ['type' => 'internal']))
        ->assertOk()
        ->assertSee('Leadership Dasar')
        ->assertDontSee('Excel Lanjutan');

    $this->actingAs($pegawai)
        ->get(route('learning.index', ['q' => 'Excel']))
        ->assertOk()
        ->assertSee('Excel Lanjutan')
        ->assertDontSee('Leadership Dasar');
});

it('menampilkan jadwal training yang diikuti per bulan', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $training = makeTraining(['title' => 'Training Maret', 'start_date' => '2026-03-10']);

    LearningRequest::create([
        'training_id' => $training->id,
        'type' => 'internal',
        'is_registration' => true,
        'candidate_name' => $pegawai->name,
        'proposer_id' => $pegawai->id,
        'training_title' => $training->title,
        'proposed_start_date' => '2026-03-10',
        'status' => 'disetujui',
    ]);

    $lain = User::factory()->create(['role' => 'pegawai']);
    $trainingLain = makeTraining(['title' => 'Training Orang Lain', 'start_date' => '2026-04-10']);
    LearningRequest::create([
        'training_id' => $trainingLain->id,
        'type' => 'internal',
        'is_registration' => true,
        'candidate_name' => $lain->name,
        'proposer_id' => $lain->id,
        'training_title' => $trainingLain->title,
        'proposed_start_date' => '2026-04-10',
        'status' => 'disetujui',
    ]);

    $this->actingAs($pegawai)
        ->get(route('learning.schedule'))
        ->assertOk()
        ->assertSee('Maret')
        ->assertSee('Training Maret')
        ->assertDontSee('Training Orang Lain');
});

it('memfilter jadwal berdasarkan jenis training dan rentang tanggal', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $date = now()->addDays(3)->toDateString();
    $internal = makeTraining(['title' => 'Jadwal Internal', 'type' => 'internal', 'start_date' => $date]);
    $external = makeTraining(['title' => 'Jadwal External', 'type' => 'external', 'start_date' => $date]);

    foreach ([$internal, $external] as $training) {
        LearningRequest::create([
            'training_id' => $training->id, 'type' => $training->type, 'is_registration' => true,
            'candidate_name' => $pegawai->name, 'proposer_id' => $pegawai->id,
            'training_title' => $training->title, 'proposed_start_date' => $date,
            'status' => LearningRequest::STATUS_APPROVED,
        ]);
    }

    $this->actingAs($pegawai)
        ->get(route('learning.schedule', ['type' => 'external', 'range' => 'week']))
        ->assertOk()
        ->assertSee('Jadwal External')
        ->assertDontSee('Jadwal Internal');
});

it('menyembunyikan draft training dari pegawai', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);
    $draft = LearningTraining::create([
        'created_by' => $hrd->id,
        'type' => 'external',
        'title' => 'Draft Rahasia',
        'start_date' => '2026-05-01',
        'is_draft' => true,
    ]);
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)->get(route('learning.index'))->assertDontSee('Draft Rahasia');
    $this->actingAs($pegawai)->get(route('learning.show', $draft))->assertNotFound();
});

it('menampilkan peserta training dan menyetujui pendaftaran dari HRD', function () {
    $training = makeTraining();
    $pegawai = User::factory()->create(['role' => 'pegawai', 'nik' => '320103', 'unit_kerja' => 'Produksi']);
    $hrd = User::factory()->create(['role' => 'hrd']);

    $request = LearningRequest::create([
        'training_id' => $training->id,
        'type' => 'internal',
        'is_registration' => true,
        'candidate_name' => $pegawai->name,
        'proposer_id' => $pegawai->id,
        'training_title' => $training->title,
        'proposed_start_date' => $training->start_date,
        'status' => 'menunggu',
    ]);

    $this->actingAs($hrd)
        ->get(route('admin.learning.training.participants', $training))
        ->assertOk()
        ->assertSee($pegawai->name);

    $this->actingAs($hrd)
        ->post(route('admin.learning.training.participants.approve', [$training, $request]))
        ->assertRedirect();

    expect($request->fresh()->status)->toBe('disetujui')
        ->and(Notification::where('user_id', $pegawai->id)->count())->toBe(1);
});

it('mewajibkan alasan saat HRD menolak peserta training', function () {
    $training = makeTraining();
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $hrd = User::factory()->create(['role' => 'hrd']);

    $request = LearningRequest::create([
        'training_id' => $training->id,
        'type' => 'internal',
        'is_registration' => true,
        'candidate_name' => $pegawai->name,
        'proposer_id' => $pegawai->id,
        'training_title' => $training->title,
        'proposed_start_date' => $training->start_date,
        'status' => 'menunggu',
    ]);

    $this->actingAs($hrd)
        ->post(route('admin.learning.training.participants.reject', [$training, $request]), ['decision_note' => ''])
        ->assertSessionHasErrors('decision_note');

    expect($request->fresh()->status)->toBe('menunggu');

    $this->actingAs($hrd)
        ->post(route('admin.learning.training.participants.reject', [$training, $request]), ['decision_note' => 'Kuota penuh'])
        ->assertRedirect();

    expect($request->fresh()->status)->toBe('ditolak')
        ->and($request->fresh()->decision_note)->toBe('Kuota penuh');
});

it('menolak pegawai membuka halaman peserta training HRD', function () {
    $training = makeTraining();
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)
        ->get(route('admin.learning.training.participants', $training))
        ->assertForbidden();
});

it('menampilkan pengajuan learning bawahan ke atasan', function () {
    $atasan = User::factory()->create(['role' => 'pejabat']);
    $pegawai = User::factory()->create(['role' => 'pegawai', 'supervisor_id' => $atasan->id]);
    $lain = User::factory()->create(['role' => 'pegawai']);
    $training = makeTraining();

    LearningRequest::create([
        'training_id' => $training->id,
        'type' => 'internal',
        'is_registration' => true,
        'candidate_name' => $pegawai->name,
        'proposer_id' => $pegawai->id,
        'training_title' => $training->title,
        'proposed_start_date' => $training->start_date,
        'status' => 'menunggu',
    ]);
    LearningRequest::create([
        'training_id' => $training->id,
        'type' => 'internal',
        'is_registration' => true,
        'candidate_name' => $lain->name,
        'proposer_id' => $lain->id,
        'training_title' => $training->title,
        'proposed_start_date' => $training->start_date,
        'status' => 'menunggu',
    ]);

    $this->actingAs($atasan)
        ->get(route('learning.subordinates'))
        ->assertOk()
        ->assertSee($pegawai->name)
        ->assertDontSee($lain->name);
});

it('mengirim notifikasi ke atasan saat bawahan mendaftar training', function () {
    $atasan = User::factory()->create(['role' => 'pejabat']);
    $pegawai = User::factory()->create(['role' => 'pegawai', 'supervisor_id' => $atasan->id]);
    $training = makeTraining();

    $this->actingAs($pegawai)
        ->post(route('learning.requests.store', $training), [
            'candidate_name' => $pegawai->name,
            'proposed_start_date' => $training->start_date->toDateString(),
            'unit_kerja' => 'Produksi',
        ]);

    expect(Notification::where('user_id', $atasan->id)->count())->toBe(1);
});

it('menampilkan training sesuai target visibility', function () {
    $produksi = User::factory()->create(['role' => 'pegawai', 'departemen' => 'Produksi']);
    $keuangan = User::factory()->create(['role' => 'pegawai', 'departemen' => 'Keuangan']);

    makeTraining(['title' => 'Untuk Semua']);
    $khusus = makeTraining(['title' => 'Khusus Keuangan', 'visibility_type' => 'person']);
    $khusus->targetUsers()->sync([$keuangan->id]);
    makeTraining(['title' => 'Departemen Produksi', 'visibility_type' => 'department', 'visibility_departments' => ['Produksi']]);

    $this->actingAs($produksi)
        ->get(route('learning.index'))
        ->assertOk()
        ->assertSee('Untuk Semua')
        ->assertSee('Departemen Produksi')
        ->assertDontSee('Khusus Keuangan');

    $this->actingAs($keuangan)
        ->get(route('learning.index'))
        ->assertOk()
        ->assertSee('Untuk Semua')
        ->assertSee('Khusus Keuangan')
        ->assertDontSee('Departemen Produksi');

    $this->actingAs($produksi)->get(route('learning.show', $khusus))->assertNotFound();
});

it('menyimpan target pegawai tertentu dari form HRD', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);
    $target = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($hrd)
        ->post(route('admin.learning.store'), [
            'type' => 'internal',
            'title' => 'Training Pilihan',
            'start_date' => now()->addWeek()->toDateString(),
            'visibility_type' => 'person',
            'target_user_ids' => [$target->id],
        ])
        ->assertRedirect(route('admin.learning.index'));

    $training = LearningTraining::where('title', 'Training Pilihan')->firstOrFail();

    expect($training->visibility_type)->toBe('person')
        ->and($training->targetUsers()->pluck('users.id')->all())->toBe([$target->id]);

    $this->actingAs($hrd)
        ->get(route('admin.learning.edit', $training))
        ->assertOk()
        ->assertSee('Munculkan untuk');
});

it('membatasi materi untuk peserta approved dan menyimpan evaluasi', function () {
    Storage::fake('private');
    $training = makeTraining(['start_date' => now()->subDay()->toDateString()]);
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $lain = User::factory()->create(['role' => 'pegawai']);

    LearningRequest::create([
        'training_id' => $training->id, 'type' => 'internal', 'is_registration' => true,
        'candidate_name' => $pegawai->name, 'proposer_id' => $pegawai->id,
        'training_title' => $training->title, 'proposed_start_date' => $training->start_date,
        'status' => LearningRequest::STATUS_APPROVED,
    ]);
    $material = LearningMaterial::create([
        'learning_training_id' => $training->id, 'title' => 'Modul PDF', 'type' => 'file',
        'file_path' => 'learning/materials/1/modul.pdf', 'file_name' => 'modul.pdf',
    ]);
    Storage::disk('private')->put($material->file_path, 'isi');

    $this->actingAs($lain)->get(route('learning.materials.download', [$training, $material]))->assertForbidden();
    $this->actingAs($pegawai)->post(route('learning.feedback.store', $training), [
        'rating_material' => 5, 'rating_trainer' => 4, 'comment' => 'Bagus',
    ])->assertRedirect();

    expect(LearningFeedback::where('user_id', $pegawai->id)->first()->rating_material)->toBe(5);
});

it('menolak pendaftaran saat kuota penuh', function () {
    $training = makeTraining(['quota' => 1]);
    $sudah = User::factory()->create(['role' => 'pegawai']);
    LearningRequest::create([
        'training_id' => $training->id, 'type' => 'internal', 'is_registration' => true,
        'candidate_name' => $sudah->name, 'proposer_id' => $sudah->id,
        'training_title' => $training->title, 'proposed_start_date' => $training->start_date,
        'status' => LearningRequest::STATUS_APPROVED,
    ]);

    $baru = User::factory()->create(['role' => 'pegawai', 'nik' => '999001']);

    $this->actingAs($baru)
        ->post(route('learning.requests.store', $training), [
            'candidate_name' => $baru->name,
            'proposed_start_date' => $training->start_date->toDateString(),
            'unit_kerja' => 'Produksi',
        ])
        ->assertSessionHas('error');

    expect(LearningRequest::where('proposer_id', $baru->id)->count())->toBe(0);
});

it('menolak approval peserta saat kuota penuh', function () {
    $training = makeTraining(['quota' => 1]);
    $hrd = User::factory()->create(['role' => 'hrd']);
    $approved = User::factory()->create(['role' => 'pegawai']);
    $pending = User::factory()->create(['role' => 'pegawai']);

    foreach ([[$approved, LearningRequest::STATUS_APPROVED], [$pending, LearningRequest::STATUS_PENDING]] as [$user, $status]) {
        LearningRequest::create([
            'training_id' => $training->id, 'type' => 'internal', 'is_registration' => true,
            'candidate_name' => $user->name, 'proposer_id' => $user->id,
            'training_title' => $training->title, 'proposed_start_date' => $training->start_date,
            'status' => $status,
        ]);
    }

    $this->actingAs($hrd)
        ->post(route('admin.learning.training.participants.approve', [$training, LearningRequest::where('proposer_id', $pending->id)->first()]))
        ->assertSessionHas('error');

    expect(LearningRequest::where('proposer_id', $pending->id)->first()->status)->toBe(LearningRequest::STATUS_PENDING);
});

it('mengizinkan peserta membatalkan pendaftaran sendiri', function () {
    $training = makeTraining();
    $hrd = User::factory()->create(['role' => 'hrd']);
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $request = LearningRequest::create([
        'training_id' => $training->id, 'type' => 'internal', 'is_registration' => true,
        'candidate_name' => $pegawai->name, 'proposer_id' => $pegawai->id,
        'training_title' => $training->title, 'proposed_start_date' => $training->start_date,
        'status' => LearningRequest::STATUS_PENDING,
    ]);

    $this->actingAs($pegawai)
        ->post(route('learning.requests.cancel', $request))
        ->assertRedirect();

    expect($request->fresh()->status)->toBe(LearningRequest::STATUS_CANCELLED)
        ->and(Notification::where('user_id', $hrd->id)->count())->toBe(1);
});

it('menolak pembatalan pendaftaran milik orang lain', function () {
    $training = makeTraining();
    $pemilik = User::factory()->create(['role' => 'pegawai']);
    $lain = User::factory()->create(['role' => 'pegawai']);
    $request = LearningRequest::create([
        'training_id' => $training->id, 'type' => 'internal', 'is_registration' => true,
        'candidate_name' => $pemilik->name, 'proposer_id' => $pemilik->id,
        'training_title' => $training->title, 'proposed_start_date' => $training->start_date,
        'status' => LearningRequest::STATUS_PENDING,
    ]);

    $this->actingAs($lain)->post(route('learning.requests.cancel', $request))->assertNotFound();
    expect($request->fresh()->status)->toBe(LearningRequest::STATUS_PENDING);
});

it('menolak pendaftaran untuk training yang sudah lewat', function () {
    $training = makeTraining(['start_date' => now()->subWeek()->toDateString()]);
    $pegawai = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($pegawai)
        ->post(route('learning.requests.store', $training), [
            'candidate_name' => $pegawai->name,
            'proposed_start_date' => $training->start_date->toDateString(),
            'unit_kerja' => 'Produksi',
        ])
        ->assertSessionHas('error');

    expect(LearningRequest::count())->toBe(0);
});

it('HRD menandai peserta hadir dan tidak hadir', function () {
    $training = makeTraining(['start_date' => now()->subDay()->toDateString()]);
    $hrd = User::factory()->create(['role' => 'hrd']);
    $peserta = User::factory()->create(['role' => 'pegawai']);
    $request = LearningRequest::create([
        'training_id' => $training->id, 'type' => 'internal', 'is_registration' => true,
        'candidate_name' => $peserta->name, 'proposer_id' => $peserta->id,
        'training_title' => $training->title, 'proposed_start_date' => $training->start_date,
        'status' => LearningRequest::STATUS_APPROVED,
    ]);

    $this->actingAs($hrd)
        ->post(route('admin.learning.training.participants.attendance', [$training, $request]), ['hadir' => 1])
        ->assertRedirect();

    expect($request->fresh()->status)->toBe(LearningRequest::STATUS_PRESENT)
        ->and($request->fresh()->attended_at)->not->toBeNull();

    $this->actingAs($hrd)
        ->post(route('admin.learning.training.participants.attendance', [$training, $request]), ['hadir' => 0])
        ->assertRedirect();

    expect($request->fresh()->status)->toBe(LearningRequest::STATUS_ABSENT)
        ->and($request->fresh()->attended_at)->toBeNull();
});

it('menolak absensi sebelum tanggal training', function () {
    $training = makeTraining();
    $hrd = User::factory()->create(['role' => 'hrd']);
    $peserta = User::factory()->create(['role' => 'pegawai']);
    $request = LearningRequest::create([
        'training_id' => $training->id, 'type' => 'internal', 'is_registration' => true,
        'candidate_name' => $peserta->name, 'proposer_id' => $peserta->id,
        'training_title' => $training->title, 'proposed_start_date' => $training->start_date,
        'status' => LearningRequest::STATUS_APPROVED,
    ]);

    $this->actingAs($hrd)
        ->post(route('admin.learning.training.participants.attendance', [$training, $request]), ['hadir' => 1])
        ->assertSessionHas('error');

    expect($request->fresh()->status)->toBe(LearningRequest::STATUS_APPROVED);
});

it('mengirim pengingat jadwal sekali per hari lewat command', function () {
    $training = makeTraining(['start_date' => now()->addDay()->toDateString()]);
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $request = LearningRequest::create([
        'training_id' => $training->id, 'type' => 'internal', 'is_registration' => true,
        'candidate_name' => $pegawai->name, 'proposer_id' => $pegawai->id,
        'training_title' => $training->title, 'proposed_start_date' => $training->start_date,
        'status' => LearningRequest::STATUS_APPROVED,
    ]);

    $this->artisan('learning:remind')->assertSuccessful();

    expect(Notification::where('user_id', $pegawai->id)->count())->toBe(1)
        ->and($request->fresh()->last_reminder_at)->not->toBeNull();

    $this->artisan('learning:remind')->assertSuccessful();

    expect(Notification::where('user_id', $pegawai->id)->count())->toBe(1);
});

it('membatalkan training, memberi notifikasi peserta, dan menutup pendaftaran', function () {
    $training = makeTraining(['quota' => 5]);
    $hrd = User::factory()->create(['role' => 'hrd']);
    $peserta = User::factory()->create(['role' => 'pegawai', 'nik' => '888001']);

    LearningRequest::create([
        'training_id' => $training->id, 'type' => 'internal', 'is_registration' => true,
        'candidate_name' => $peserta->name, 'proposer_id' => $peserta->id,
        'training_title' => $training->title, 'proposed_start_date' => $training->start_date,
        'status' => LearningRequest::STATUS_APPROVED,
    ]);

    $this->actingAs($hrd)
        ->post(route('admin.learning.cancel', $training), ['cancel_reason' => 'Instruktur berhalangan'])
        ->assertRedirect();

    expect($training->fresh()->cancelled_at)->not->toBeNull()
        ->and($training->fresh()->isRegistrationOpen())->toBeFalse()
        ->and(Notification::where('user_id', $peserta->id)->count())->toBe(1);

    $this->actingAs($hrd)->get(route('admin.learning.index'))->assertOk()->assertSee('Instruktur berhalangan');

    $this->actingAs($peserta)
        ->post(route('learning.requests.store', $training), [
            'candidate_name' => $peserta->name,
            'proposed_start_date' => $training->start_date->toDateString(),
            'unit_kerja' => 'Produksi',
        ])
        ->assertSessionHas('error');

    expect(LearningRequest::where('training_id', $training->id)->count())->toBe(1);
});

it('menolak hapus training yang sudah punya peserta dan menyediakan export CSV', function () {
    $training = makeTraining();
    $hrd = User::factory()->create(['role' => 'hrd']);
    $peserta = User::factory()->create(['role' => 'pegawai', 'nik' => '888002']);

    LearningRequest::create([
        'training_id' => $training->id, 'type' => 'internal', 'is_registration' => true,
        'candidate_name' => $peserta->name, 'proposer_id' => $peserta->id,
        'proposer_nik' => '888002', 'unit_kerja' => 'Produksi',
        'training_title' => $training->title, 'proposed_start_date' => $training->start_date,
        'status' => LearningRequest::STATUS_APPROVED,
    ]);

    $this->actingAs($hrd)->delete(route('admin.learning.destroy', $training))->assertSessionHas('error');

    expect(LearningTraining::whereKey($training->id)->exists())->toBeTrue();

    $this->actingAs($hrd)
        ->get(route('admin.learning.training.participants.export', $training))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertSee($peserta->name);
});

it('hanya menampilkan pengajuan milik pengguna yang login', function () {
    $pegawai = User::factory()->create(['role' => 'pegawai']);
    $lain = User::factory()->create(['role' => 'pegawai']);

    LearningRequest::create(makeExternalPayload([
        'proposer_id' => $lain->id,
        'type' => 'external',
        'status' => 'diajukan',
        'training_title' => 'Pelatihan Milik Orang Lain',
    ]));

    $this->actingAs($pegawai)
        ->get(route('learning.requests'))
        ->assertOk()
        ->assertDontSee('Pelatihan Milik Orang Lain');
});

it('membuat training hanya dengan tahun dan bulan rencana', function () {
    $hrd = User::factory()->create(['role' => 'hrd']);

    $this->actingAs($hrd)->post(route('admin.learning.store'), [
        'type' => 'external',
        'title' => 'Training Bulan Depan',
        'planned_year' => 2026,
        'planned_month' => 8,
    ])->assertRedirect(route('admin.learning.index'));

    $training = LearningTraining::where('title', 'Training Bulan Depan')->firstOrFail();

    expect($training->hasFixedDate())->toBeFalse()
        ->and($training->start_date->toDateString())->toBe('2026-08-01')
        ->and($training->dateLabel())->toContain('2026');

    $this->actingAs($hrd)->get(route('admin.learning.edit', $training))
        ->assertOk()
        ->assertSee('Bulan rencana');
});
