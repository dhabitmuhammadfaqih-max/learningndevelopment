<?php

use App\Models\LearningTraining;
use App\Models\User;
use Illuminate\Support\Carbon;

function groupingTraining(array $overrides = []): LearningTraining
{
    $hrd = User::factory()->create(['role' => 'hrd']);

    return LearningTraining::create(array_merge([
        'created_by' => $hrd->id,
        'type' => 'internal',
        'title' => 'Pelatihan Uji',
        'start_date' => '2026-12-15',
        'quota' => 20,
    ], $overrides));
}

function groupingPegawai(): User
{
    return User::factory()->create(['role' => 'pegawai']);
}

it('mengelompokkan pelatihan ke bulan tanggal pelaksanaannya', function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:00:00'));

    groupingTraining(['title' => 'Awal Desember', 'start_date' => '2026-12-01']);
    groupingTraining(['title' => 'Akhir Desember', 'start_date' => '2026-12-31']);
    groupingTraining(['title' => 'Awal Januari', 'start_date' => '2027-01-01']);

    $this->actingAs(groupingPegawai())
        ->get(route('learning.index'))
        ->assertOk()
        ->assertSeeInOrder(['Desember 2026', 'Awal Desember', 'Akhir Desember', 'Januari 2027', 'Awal Januari']);
});

it('menandai kelompok bulan ini terbuka dan bulan lain tertutup', function () {
    $this->travelTo(Carbon::parse('2026-12-17 09:00:00'));

    groupingTraining(['start_date' => '2026-12-20']);
    groupingTraining(['start_date' => '2027-02-10']);

    $this->actingAs(groupingPegawai())
        ->get(route('learning.index'))
        ->assertOk()
        ->assertSee('data-group="2026-12" data-open="true"', false)
        ->assertSee('data-group="2027-02" data-open="false"', false);
});

it('tetap menampilkan kelompok bulan ini walau belum ada pelatihan', function () {
    $this->travelTo(Carbon::parse('2026-12-17 09:00:00'));

    groupingTraining(['start_date' => '2027-03-05']);

    $this->actingAs(groupingPegawai())
        ->get(route('learning.index'))
        ->assertOk()
        ->assertSee('data-group="2026-12" data-open="true"', false)
        ->assertSee('Belum ada pelatihan bulan ini');
});

it('mengurutkan kelompok tab aktif dari bulan terdekat', function () {
    $this->travelTo(Carbon::parse('2026-12-17 09:00:00'));

    groupingTraining(['start_date' => '2027-03-01']);
    groupingTraining(['start_date' => '2027-01-05']);
    groupingTraining(['start_date' => '2026-12-20']);

    $this->actingAs(groupingPegawai())
        ->get(route('learning.index'))
        ->assertOk()
        ->assertSeeInOrder(['Desember 2026', 'Januari 2027', 'Maret 2027']);
});

it('mengurutkan kelompok tab selesai dari bulan terbaru', function () {
    $this->travelTo(Carbon::parse('2026-12-17 09:00:00'));

    groupingTraining(['start_date' => '2026-09-05']);
    groupingTraining(['start_date' => '2025-12-31']);
    groupingTraining(['start_date' => '2026-11-10']);

    $this->actingAs(groupingPegawai())
        ->get(route('learning.index', ['status' => 'completed']))
        ->assertOk()
        ->assertSeeInOrder(['November 2026', 'September 2026', 'Desember 2025']);
});

it('menempatkan pelatihan tanpa tanggal di kelompok tersendiri', function () {
    $this->travelTo(Carbon::parse('2026-12-17 09:00:00'));

    groupingTraining(['title' => 'Belum Bertanggal', 'start_date' => null]);

    $this->actingAs(groupingPegawai())
        ->get(route('learning.index'))
        ->assertOk()
        ->assertSee('Tanggal belum ditentukan')
        ->assertSee('Belum Bertanggal');
});

it('membuka semua kelompok yang punya hasil saat mencari', function () {
    $this->travelTo(Carbon::parse('2026-12-17 09:00:00'));

    groupingTraining(['title' => 'Leadership Dasar', 'start_date' => '2026-12-20']);
    groupingTraining(['title' => 'Excel Lanjutan', 'start_date' => '2027-01-10']);

    $this->actingAs(groupingPegawai())
        ->get(route('learning.index', ['q' => 'Excel']))
        ->assertOk()
        ->assertSee('Excel Lanjutan')
        ->assertDontSee('Leadership Dasar')
        ->assertSee('data-open="true"', false)
        ->assertDontSee('data-open="false"', false);
});

it('menolak role yang tidak berhak membuka daftar pelatihan', function () {
    $this->get(route('learning.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['role' => 'hrd']))
        ->get(route('learning.index'))
        ->assertForbidden();
});

it('mengelompokkan daftar kelola training HRD per bulan', function () {
    $this->travelTo(Carbon::parse('2026-12-17 09:00:00'));

    groupingTraining(['title' => 'HRD Desember', 'start_date' => '2026-12-20']);
    groupingTraining(['title' => 'HRD Januari', 'start_date' => '2027-01-15']);

    $this->actingAs(User::factory()->create(['role' => 'hrd']))
        ->get(route('admin.learning.index'))
        ->assertOk()
        ->assertSee('data-group="2026-12" data-open="true"', false)
        ->assertSeeInOrder(['Desember 2026', 'HRD Desember', 'Januari 2027', 'HRD Januari']);
});

it('menolak pegawai membuka daftar kelola training HRD', function () {
    $this->actingAs(groupingPegawai())
        ->get(route('admin.learning.index'))
        ->assertForbidden();
});
