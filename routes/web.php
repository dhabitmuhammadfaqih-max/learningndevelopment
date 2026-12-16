<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\OfficialController;
use App\Http\Controllers\SupervisorController;
use App\Http\Controllers\HrdController;
use App\Http\Controllers\EditRequestController;
use App\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\FcmController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\LearningEvaluationController;
use App\Http\Controllers\LearningTrainingImportController;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| ROOT REDIRECT
|--------------------------------------------------------------------------
| Arahkan user ke dashboard sesuai role masing-masing.
| Kalau belum login, arahkan ke halaman login.
*/

Route::get('/', function () {
    if (!auth::check()) {
        return redirect('/login');
    }

    return match (auth::user()->role) {
        'pegawai' => redirect()->route('employee.dashboard'),
        'pejabat' => redirect()->route('official.dashboard'),
        'hrd'     => redirect()->route('admin.dashboard'),
        default   => redirect('/login'),
    };
});

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | FILE PRIVATE (foto bukti & tanda tangan)
    |--------------------------------------------------------------------------
    | File disimpan di storage/app/private-files (disk 'private'), tidak
    | bisa dibuka langsung lewat URL. Hanya user yang SUDAH LOGIN yang
    | bisa melihatnya lewat route ini. URL dari Storage::disk('private')
    | ->url() otomatis mengarah ke /files/... ini.
    |
    | Nama path sengaja /files/ (bukan /storage/) karena /storage/ diblokir
    | oleh security module hosting.
    */
    Route::get('/files/{path}', function (string $path) {
        // Hanya dua folder ini yang boleh dilayani.
        if (! str_starts_with($path, 'checklist-selfies/') && ! str_starts_with($path, 'signatures/')) {
            abort(404);
        }

        // Cegah akses ke folder lain lewat "../"
        if (str_contains($path, '..')) {
            abort(404);
        }

        if (! Storage::disk('private')->exists($path)) {
            abort(404);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $mimeMap = [
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
        ];

        return response(
            Storage::disk('private')->get($path),
            200,
            [
                'Content-Type'  => $mimeMap[$extension] ?? 'application/octet-stream',
                // 'private' = jangan disimpan di cache bersama (proxy/CDN)
                'Cache-Control' => 'private, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    })->where('path', '.*')->name('files.fallback');


    // File bukti catatan penilaian pejabat - otorisasi di controller.
    Route::get('/penilaian-pejabat/catatan/{note}', [SupervisorController::class, 'catatanFile'])
        ->name('official-evaluation.note.file');

    // File bukti catatan penilaian - otorisasi di controller.
    Route::get('/evaluasi/catatan/{note}', [OfficialController::class, 'catatanFile'])
        ->name('evaluation.note.file');

    /*
    |--------------------------------------------------------------------------
    | NOTIFIKASI IN-APP (semua role yang login)
    |--------------------------------------------------------------------------
    */
    Route::prefix('notifikasi')
        ->name('notifications.')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\NotificationController::class, 'index'])
                ->name('index');
            Route::get('/preview', [\App\Http\Controllers\NotificationController::class, 'preview'])
                ->name('preview');
            Route::post('/{notification}/baca', [\App\Http\Controllers\NotificationController::class, 'markRead'])
                ->name('read');
            Route::post('/baca-semua', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])
                ->name('read-all');
        });

    /*
    |--------------------------------------------------------------------------
    | KEMBALI DARI "MASUK SEBAGAI" (semua role yang login)
    |--------------------------------------------------------------------------
    | Sengaja di luar grup role:hrd - saat tombol ini diklik, yang sedang
    | login adalah pegawai/pejabat yang dimasuki. Controller memeriksa sendiri
    | bahwa sesi ini memang hasil "masuk sebagai" (404 kalau bukan).
    */
    Route::post('/masuk-sebagai/keluar', [\App\Http\Controllers\ImpersonationController::class, 'leave'])
        ->name('impersonate.leave');

    /*
    |--------------------------------------------------------------------------
    | TANDA TANGAN AKUN (semua role yang login)
    |--------------------------------------------------------------------------
    | Disimpan sekali per akun, lalu dipakai ulang otomatis di semua alur
    | tanda tangan (tanggapan, penilaian, pengesahan HRD, dsb) - lihat
    | AccountSignatureController & App\Support\AccountSignature.
    */
    Route::post('/akun/tanda-tangan', [\App\Http\Controllers\AccountSignatureController::class, 'store'])
        ->name('account-signature.store');

    Route::get('/akun/password', [\App\Http\Controllers\AccountPasswordController::class, 'edit'])
        ->name('account.password.edit');

    Route::put('/akun/password', [\App\Http\Controllers\AccountPasswordController::class, 'update'])
        ->name('account.password.update');

    /*
    |--------------------------------------------------------------------------
    | PEGAWAI
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:pegawai')
        ->prefix('pegawai')
        ->name('employee.')
        ->group(function () {

            Route::get(
                '/dashboard',
                [EmployeeController::class, 'index']
            )->name('dashboard');

            // Endpoint ringan untuk AJAX polling - dicek berkala dari
            // dashboard.blade.php buat tahu apakah status penilaian/
            // tanggapan atasan berubah sejak halaman dimuat, tanpa perlu
            // pegawai refresh manual. Lihat EmployeeController::statusVersion().
            Route::get(
                '/dashboard/status-version',
                [EmployeeController::class, 'statusVersion']
            )->name('dashboard.status-version');

            Route::post(
                '/feedback',
                [EmployeeController::class, 'feedback']
            )->name('feedback');

            // Ubah / hapus tanggapan korelasi yang SAYA berikan. Hapus ditolak
            // kalau Atasan Penilai target sudah menanggapi (lihat
            // EmployeeController::destroyGivenFeedback()).
            Route::put(
                '/feedback/{feedback}',
                [EmployeeController::class, 'updateGivenFeedback']
            )->whereNumber('feedback')->name('feedback.update');

            Route::delete(
                '/feedback/{feedback}',
                [EmployeeController::class, 'destroyGivenFeedback']
            )->whereNumber('feedback')->name('feedback.destroy');

            Route::post(
                '/penilaian/{evaluation}/tanggapan',
                [EmployeeController::class, 'respondEvaluation']
            )->name('evaluation.respond');

            // Checklist "sudah bertemu & evaluasi" milik pegawai sendiri -
            // independen dari form tanggapan di atas, bisa
            // dicentang/dibatalkan kapan saja. Lihat
            // User::pegawaiSudahKonfirmasiPertemuan().
            Route::post(
                '/checklist-pertemuan',
                [EmployeeController::class, 'toggleChecklistPertemuan']
            )->name('checklist-pertemuan.toggle');
        });


    /*
    |--------------------------------------------------------------------------
    | LEARNING (PEGAWAI & PEJABAT)
    |--------------------------------------------------------------------------
    | Daftar pelatihan internal/external, detail, pendaftaran peserta
    | (menunggu approval HRD), dan usulan pelatihan external.
    */

    Route::middleware('role:pegawai,pejabat')
        ->prefix('learning')
        ->name('learning.')
        ->group(function () {
            Route::get('/', [LearningController::class, 'index'])->name('index');
            Route::get('/pengajuan-saya', [LearningController::class, 'requests'])->name('requests');
            Route::get('/pengajuan-external/baru', [LearningController::class, 'externalCreate'])->name('external.create');
            Route::get('/jadwal', [LearningController::class, 'schedule'])->name('schedule');
            Route::post('/pengajuan-external', [LearningController::class, 'storeRequest'])->name('requests.external');
            Route::get('/{training}', [LearningController::class, 'show'])->whereNumber('training')->name('show');
            Route::post('/{training}/daftar', [LearningController::class, 'storeRequest'])->whereNumber('training')->name('requests.store');
            Route::get('/{training}/materi/{material}', [LearningController::class, 'downloadMaterial'])->whereNumber(['training', 'material'])->name('materials.download');
            Route::post('/{training}/evaluasi', [LearningController::class, 'storeFeedback'])->whereNumber('training')->name('feedback.store');
            Route::get('/evaluasi-pelatihan', [LearningEvaluationController::class, 'index'])->name('evaluations.index');
            Route::get('/evaluasi-pelatihan/{training}', [LearningEvaluationController::class, 'form'])->whereNumber('training')->name('evaluations.form');
            Route::post('/evaluasi-pelatihan/{training}', [LearningEvaluationController::class, 'store'])->whereNumber('training')->name('evaluations.store');
            Route::get('/evaluasi-pelatihan/atasan/{evaluation}', [LearningEvaluationController::class, 'supervisor'])->whereNumber('evaluation')->name('evaluations.supervisor');
            Route::post('/evaluasi-pelatihan/atasan/{evaluation}', [LearningEvaluationController::class, 'supervisorStore'])->whereNumber('evaluation')->name('evaluations.supervisor.store');
            Route::get('/{training}/post-test', [LearningController::class, 'postTest'])->whereNumber('training')->name('post-test');
            Route::post('/{training}/post-test', [LearningController::class, 'submitPostTest'])->whereNumber('training')->name('post-test.submit');
            Route::post('/pengajuan/{learningRequest}/batalkan', [LearningController::class, 'cancelRegistration'])->whereNumber('learningRequest')->name('requests.cancel');
        });

    // Atasan (siapa pun yang ditunjuk sebagai users.supervisor_id) melihat
    // pengajuan learning bawahannya. Keputusan tetap di HRD.
    Route::middleware('role:pegawai,pejabat,hrd')
        ->get('/learning/pengajuan-bawahan', [LearningController::class, 'supervisorRequests'])
        ->name('learning.subordinates');


    /*
    |--------------------------------------------------------------------------
    | PEJABAT
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:pejabat')
    ->prefix('pejabat')
    ->name('official.')
    ->group(function () {

        Route::get('/dashboard', [OfficialController::class, 'index'])
            ->name('dashboard');

        // AJAX polling status - lihat pola & alasan di
        // EmployeeController::statusVersion(); versi pejabat ini
        // dilingkupi ke data yang tampil di official.dashboard.
        Route::get('/dashboard/status-version', [OfficialController::class, 'statusVersion'])
            ->name('dashboard.status-version');

        Route::get('/nilai-saya', [OfficialController::class, 'myEvaluations'])
            ->name('my-evaluations');

        Route::post('/nilai-saya/{evaluation}/tanggapan', [OfficialController::class, 'respondEvaluation'])
            ->name('evaluation.respond');

        // Checklist "sudah bertemu & evaluasi" milik pejabat sendiri, untuk
        // siklus penilaian PEJABAT (OfficialEvaluation) - independen dari
        // form tanggapan di atas, bisa dicentang/dibatalkan kapan saja
        // (dengan syarat awal, lihat User::checklistPertemuanPejabatBolehDiisi()).
        // Versi pejabat dari 'employee.checklist-pertemuan.toggle'.
        Route::post('/checklist-pertemuan-saya', [OfficialController::class, 'toggleChecklistPertemuanSaya'])
            ->name('checklist-pertemuan-saya.toggle');

        // Tanggapan (korelasi) antar pejabat yang satu unit kerja.
        Route::post('/tanggapan', [OfficialController::class, 'feedback'])
            ->name('feedback');

        // Ubah / hapus tanggapan korelasi yang SAYA berikan. Hapus ditolak
        // kalau Atasan Penilai target sudah menanggapi (lihat
        // OfficialController::destroyGivenFeedback()).
        Route::put('/tanggapan/{feedback}', [OfficialController::class, 'updateGivenFeedback'])
            ->whereNumber('feedback')
            ->name('feedback.update');

        Route::delete('/tanggapan/{feedback}', [OfficialController::class, 'destroyGivenFeedback'])
            ->whereNumber('feedback')
            ->name('feedback.destroy');

        Route::put('/pegawai/{id}', [OfficialController::class, 'updateEmployee'])
            ->name('employee.update');

        // Tanggapan Atasan untuk pegawai (khusus Atasan Penilai,
        // users.atasan_pejabat_id) - sengaja berdiri sendiri di bawah
        // prefix 'pejabat', TIDAK memakai route/controller 'supervisor.*'
        // (SupervisorController/prefix 'atasan') sama sekali, supaya
        // pejabat cukup lewat /pejabat/dashboard tanpa perlu tahu URL
        // dashboard lain. Lihat OfficialController::showTanggapanPegawai()
        // & giveTanggapanPegawai().
        Route::get('/pegawai/{id}/tanggapan', [OfficialController::class, 'showTanggapanPegawai'])
            ->name('employee.tanggapan');

        // AJAX polling status - lihat pola & alasan di
        // EmployeeController::statusVersion(). Dilingkupi ke satu pegawai
        // ({id}) yang sedang dibuka, karena halaman ini nunggu $evaluation
        // (penilaian dari Penilai) muncul supaya form Tanggapan Atasan
        // ke-unlock (lihat OfficialController::showTanggapanPegawai()).
        Route::get('/pegawai/{id}/tanggapan/status-version', [OfficialController::class, 'tanggapanPegawaiStatusVersion'])
            ->name('employee.tanggapan.status-version');

        Route::post('/pegawai/{id}/tanggapan', [OfficialController::class, 'giveTanggapanPegawai'])
            ->name('employee.tanggapan.store');

        // Atasan Penilai membuka/menutup tanggapan & rekomendasinya dari Penilai.
        Route::patch('/pegawai/{id}/tanggapan/visibilitas', [OfficialController::class, 'toggleTanggapanVisibility'])
            ->whereNumber('id')
            ->name('employee.tanggapan.visibility');

        // Tanggapan Atasan untuk pejabat (khusus Atasan Penilai,
        // users.atasan_penilai_pejabat_id) - versi employee.tanggapan di
        // atas, tapi untuk pejabat->pejabat. Lihat
        // OfficialController::showTanggapanPejabat() &
        // giveTanggapanPejabat().
        Route::get('/pejabat-dinilai/{id}/tanggapan', [OfficialController::class, 'showTanggapanPejabat'])
            ->name('pejabat.tanggapan');

        // AJAX polling status - lihat pola & alasan di
        // OfficialController::tanggapanPegawaiStatusVersion() (versi
        // pegawai) - ini versi pejabat->pejabat-nya.
        Route::get('/pejabat-dinilai/{id}/tanggapan/status-version', [OfficialController::class, 'tanggapanPejabatStatusVersion'])
            ->name('pejabat.tanggapan.status-version');

        Route::post('/pejabat-dinilai/{id}/tanggapan', [OfficialController::class, 'giveTanggapanPejabat'])
            ->name('pejabat.tanggapan.store');
    });

    /*
    |--------------------------------------------------------------------------
    | PENILAIAN PEGAWAI (oleh penilai yang ditugaskan: pejabat/hrd)
    |--------------------------------------------------------------------------
    | Dulu hanya role pejabat yang bisa menilai pegawai, dan bisa menilai
    | siapa saja. Sekarang HRD menugaskan satu "Atasan Penilai" per
    | pegawai lewat users.supervisor_id (bisa akun pejabat/hrd), dan
    | hanya akun itu (Penilai langsung) yang boleh menilai (dicek lagi
    | per-akun di OfficialController::canEvaluate()). Nama route
    | tetap 'official.*' supaya seluruh view yang sudah ada tidak perlu
    | diubah.
    */

    Route::middleware('role:pejabat,hrd,pegawai')
        ->prefix('pejabat')
        ->name('official.')
        ->group(function () {

            Route::get('/pegawai/{id}', [OfficialController::class, 'show'])
                ->name('employee');

            // Ringkasan SELURUH penilaian pegawai (korelasi, penilaian,
            // rekomendasi, tanggapan atasan, checklist) - read-only untuk
            // Penilai. Lihat OfficialController::summary().
            Route::get('/pegawai/{id}/ringkasan', [OfficialController::class, 'summary'])
                ->whereNumber('id')
                ->name('employee.summary');

            Route::post('/pegawai/{id}/nilai', [OfficialController::class, 'evaluate'])
                ->name('evaluate');

            Route::put('/pegawai/{id}/nilai', [OfficialController::class, 'updateEvaluation'])
                ->name('evaluate.update');

            // Tambahan: kalau ada yang akses /nilai lewat GET, redirect balik
            Route::get('/pegawai/{id}/nilai', function ($id) {
                return redirect()->route('official.employee', $id);
            });

            // Checklist "sudah bertemu & evaluasi" milik PENILAI (khusus
            // akun yang ditugaskan sebagai users.supervisor_id pegawai
            // ini, bukan Atasan Penilai) - independen dari form
            // Penilaian di atas, bisa dicentang/dibatalkan kapan saja.
            // Lihat User::penilaiSudahKonfirmasiPertemuan().
            Route::post(
                '/pegawai/{id}/checklist-pertemuan',
                [OfficialController::class, 'toggleChecklistPertemuanPegawai']
            )->name('employee.checklist-pertemuan.toggle');

            // Alur kode pertemuan lewat HRD: hanya PENILAI yang menekan
            // "Minta Kode" untuk pegawai ini, lalu HRD men-generate
            // kodenya (lihat App\Models\MeetingCode). Setelah itu
            // pegawai ('employee.checklist-pertemuan.toggle') dan
            // Penilai (route toggle di atas, evidence_type=kode) sama-
            // sama menekan "Sudah Bertemu", masing-masing mencentang
            // checklist-nya sendiri.
            Route::post(
                '/pegawai/{id}/kode-pertemuan/minta',
                [OfficialController::class, 'requestMeetingCodePegawai']
            )->name('employee.meeting-code.request');

            // Atur Korelasi: PENILAI menentukan rekan kerja mana saja
            // yang boleh ditanggapi pegawai binaannya. Lihat
            // App\Models\KorelasiAssignment.
            Route::get('/pegawai/{id}/korelasi', [OfficialController::class, 'korelasi'])
                ->name('employee.korelasi');
            Route::put('/pegawai/{id}/korelasi', [OfficialController::class, 'updateKorelasi'])
                ->name('employee.korelasi.update');
            // Reset korelasi pegawai ke 0 (kartu "Reset" di halaman Atur Korelasi).
            Route::delete('/pegawai/{id}/korelasi', [OfficialController::class, 'resetKorelasi'])
                ->name('employee.korelasi.reset');
            // Penilai: hapus SATU tanggapan korelasi (bukan penunjukannya).
            Route::delete('/pegawai/{id}/korelasi/tanggapan/{reviewer}', [OfficialController::class, 'destroyKorelasiTanggapan'])
                ->whereNumber(['id', 'reviewer'])
                ->name('employee.korelasi.tanggapan.destroy');
        });

    // Catatan: role 'pegawai' ditambahkan ke middleware grup 'official.*'
    // di atas supaya SATU akun pegawai tertentu yang ditugaskan HRD lewat
    // users.supervisor_id (sama seperti mekanisme "Atasan Penilai" biasa
    // untuk pejabat/hrd) juga bisa menilai pegawai lain. Otorisasi
    // sebenarnya TETAP dijaga per-akun oleh OfficialController::canEvaluate()
    // (cek supervisor_id === Auth::id()), jadi menambah 'pegawai' di sini
    // TIDAK membuka akses ke semua pegawai - hanya akun yang memang
    // ditunjuk sebagai supervisor_id pegawai tsb yang lolos.


    /*
    |--------------------------------------------------------------------------
    | ATASAN PEJABAT
    |--------------------------------------------------------------------------
    | Role "atasan_pejabat" sudah digabung ke role "pejabat" (lihat migration
    | merge_atasan_pejabat_role_into_pejabat). Dashboard & fitur di bawah ini
    | tetap ada, sekarang diakses oleh akun ber-role pejabat yang berperan
    | sebagai atasan dari pejabat lain.
    */

    // Dashboard Atasan (index/show/feedback) sudah dihapus - fitur ini
    // duplikat dengan section "Pegawai yang Perlu Tanggapan Anda (Atasan
    // Penilai)" yang sudah ada di /pejabat/dashboard (lihat
    // OfficialController::showTanggapanPegawai() & giveTanggapanPegawai()),
    // jadi pejabat cukup lewat satu dashboard saja.

    /*
    |--------------------------------------------------------------------------
    | PERMINTAAN PERUBAHAN TANGGAPAN PENILAIAN
    |--------------------------------------------------------------------------
    | Penilai / Atasan Penilai mengajukan perubahan tanggapannya (rekomendasi,
    | catatan, teguran). Perubahan baru diterapkan setelah HRD menyetujui.
    | Otorisasi per-akun dicek di EditRequestController (harus pemilik
    | tanggapan tahun berjalan), jadi role pegawai ikut diizinkan di sini
    | untuk pegawai yang ditugaskan menilai pegawai lain.
    */
    Route::middleware('role:pejabat,hrd,pegawai')
        ->prefix('permintaan-edit')
        ->name('edit-requests.')
        ->group(function () {
            Route::get('/{type}/{subject}', [EditRequestController::class, 'create'])
                ->whereIn('type', ['penilai_pegawai', 'atasan_pegawai', 'penilai_pejabat', 'atasan_pejabat'])
                ->whereNumber('subject')
                ->name('create');

            Route::post('/{type}/{subject}', [EditRequestController::class, 'store'])
                ->whereIn('type', ['penilai_pegawai', 'atasan_pegawai', 'penilai_pejabat', 'atasan_pejabat'])
                ->whereNumber('subject')
                ->name('store');
        });

    /*
    |--------------------------------------------------------------------------
    | PENILAIAN PEJABAT (oleh atasan penilai: pejabat/hrd)
    |--------------------------------------------------------------------------
    | Dulu hanya role atasan_pejabat yang bisa menilai pejabat lain (role
    | itu sekarang sudah digabung ke role pejabat). Siapa pun yang
    | ditugaskan lewat users.supervisor_id boleh menilai, selama role-nya
    | pejabat/hrd (dicek di sini via middleware, lalu dicek lagi per-akun
    | di SupervisorController). Tetap pakai prefix 'atasan' & nama
    | 'supervisor.' supaya konsisten dengan route yang sudah dipakai di
    | view (route('supervisor.official', ...)).
    */

    Route::middleware('role:pejabat,hrd')
        ->prefix('atasan')
        ->name('supervisor.')
        ->group(function () {

            Route::get(
                '/pejabat/{id}',
                [SupervisorController::class, 'showOfficial']
            )->name('official');

            // AJAX polling status - lihat pola & alasan di
            // EmployeeController::statusVersion(); versi ini dilingkupi
            // ke satu pejabat ({id}) yang sedang dibuka.
            Route::get(
                '/pejabat/{id}/status-version',
                [SupervisorController::class, 'statusVersion']
            )->name('official.status-version');

            Route::post(
                '/pejabat/{id}/nilai',
                [SupervisorController::class, 'evaluateOfficial']
            )->name('official.evaluate');

            Route::put(
                '/pejabat/{id}/nilai',
                [SupervisorController::class, 'updateOfficialEvaluation']
            )->name('official.evaluate.update');

            // Checklist "sudah bertemu & evaluasi" milik ATASAN (khusus
            // akun yang ditugaskan sebagai users.supervisor_id pejabat
            // ini) - independen dari form Penilaian di atas dan dari
            // Tanggapan Atasan, bisa dicentang/dibatalkan kapan saja.
            // Setiap kali DICENTANG wajib disertai selfie kamera. Versi
            // pejabat dari 'official.employee.checklist-pertemuan.toggle'.
            Route::post(
                '/pejabat/{id}/checklist-pertemuan',
                [SupervisorController::class, 'toggleChecklistPertemuanPejabat']
            )->name('official.checklist-pertemuan.toggle');

            // Versi pejabat dari 'official.employee.meeting-code.request'
            // - hanya ATASAN yang menekan "Minta Kode" untuk pejabat
            // binaannya.
            Route::post(
                '/pejabat/{id}/kode-pertemuan/minta',
                [SupervisorController::class, 'requestMeetingCodePejabat']
            )->name('official.meeting-code.request');

            // Atur Korelasi untuk PEJABAT binaan - versi pejabat dari
            // 'official.employee.korelasi'. Lihat
            // SupervisorController::korelasi().
            Route::get('/pejabat/{id}/korelasi', [SupervisorController::class, 'korelasi'])
                ->name('official.korelasi');
            Route::put('/pejabat/{id}/korelasi', [SupervisorController::class, 'updateKorelasi'])
                ->name('official.korelasi.update');
            Route::delete('/pejabat/{id}/korelasi', [SupervisorController::class, 'resetKorelasi'])
                ->name('official.korelasi.reset');
            // Atasan: hapus SATU tanggapan korelasi pejabat (bukan penunjukannya).
            Route::delete('/pejabat/{id}/korelasi/tanggapan/{reviewer}', [SupervisorController::class, 'destroyKorelasiTanggapan'])
                ->whereNumber(['id', 'reviewer'])
                ->name('official.korelasi.tanggapan.destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | HRD
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:hrd')
        ->prefix('hrd')
        ->name('admin.')
        ->group(function () {

            Route::get(
                '/dashboard',
                [HrdController::class, 'index']
            )->name('dashboard');

            Route::get('/learning-dashboard', [LearningController::class, 'learningDashboard'])->name('learning.dashboard');
            Route::get('/learning', [LearningController::class, 'adminIndex'])->name('learning.index');
            Route::get('/learning/import', [LearningTrainingImportController::class, 'create'])->name('learning.import');
            Route::post('/learning/import/preview', [LearningTrainingImportController::class, 'preview'])->name('learning.import.preview');
            Route::post('/learning/import', [LearningTrainingImportController::class, 'store'])->name('learning.import.store');
            Route::post('/learning/import/batal', [LearningTrainingImportController::class, 'cancel'])->name('learning.import.cancel');
            Route::get('/learning/import/template', [LearningTrainingImportController::class, 'template'])->name('learning.import.template');
            Route::get('/learning/buat', [LearningController::class, 'createTraining'])->name('learning.create');
            Route::get('/learning/buat/{learningRequest}', [LearningController::class, 'createTrainingFromRequest'])->name('learning.create-from-request');
            Route::post('/learning', [LearningController::class, 'storeTraining'])->name('learning.store');
            Route::get('/learning/{training}/edit', [LearningController::class, 'editTraining'])->name('learning.edit');
            Route::get('/learning/{training}/peserta', [LearningController::class, 'participants'])->name('learning.training.participants');
            Route::get('/learning/{training}/peserta/export', [LearningController::class, 'exportParticipants'])->name('learning.training.participants.export');
            Route::post('/learning/{training}/peserta/{learningRequest}/setujui', [LearningController::class, 'approveParticipant'])->name('learning.training.participants.approve');
            Route::post('/learning/{training}/peserta/{learningRequest}/tolak', [LearningController::class, 'rejectParticipant'])->name('learning.training.participants.reject');
            Route::post('/learning/{training}/peserta/{learningRequest}/kehadiran', [LearningController::class, 'markAttendance'])->name('learning.training.participants.attendance');
            Route::get('/learning/{training}/materi', [LearningController::class, 'materialsIndex'])->name('learning.training.materials');
            Route::get('/learning/{training}/post-test', [LearningController::class, 'postTestQuestions'])->name('learning.training.post-test');
            Route::post('/learning/{training}/post-test', [LearningController::class, 'storePostTestQuestion'])->name('learning.training.post-test.store');
            Route::delete('/learning/{training}/post-test/{question}', [LearningController::class, 'destroyPostTestQuestion'])->whereNumber('question')->name('learning.training.post-test.destroy');
            Route::post('/learning/{training}/materi', [LearningController::class, 'storeMaterial'])->name('learning.training.materials.store');
            Route::delete('/learning/{training}/materi/{material}', [LearningController::class, 'destroyMaterial'])->whereNumber('material')->name('learning.training.materials.destroy');
            Route::put('/learning/{training}', [LearningController::class, 'updateTraining'])->name('learning.update');
            Route::post('/learning/{training}/batalkan', [LearningController::class, 'cancelTraining'])->name('learning.cancel');
            Route::delete('/learning/{training}', [LearningController::class, 'destroyTraining'])->name('learning.destroy');
            Route::get('/learning-pengajuan', [LearningController::class, 'adminRequests'])->name('learning.requests');
            Route::get('/learning-evaluasi', [LearningEvaluationController::class, 'adminIndex'])->name('learning.evaluations.index');
            Route::get('/learning-evaluasi/{evaluation}', [LearningEvaluationController::class, 'adminShow'])->whereNumber('evaluation')->name('learning.evaluations.show');
            Route::post('/learning-evaluasi/{evaluation}/buka-kembali', [LearningEvaluationController::class, 'reopen'])->whereNumber('evaluation')->name('learning.evaluations.reopen');
            Route::get('/learning-evaluasi/{evaluation}/excel', [LearningEvaluationController::class, 'export'])->whereNumber('evaluation')->name('learning.evaluations.export');
            Route::get('/learning-evaluasi-rekap/excel', [LearningEvaluationController::class, 'exportSummary'])->name('learning.evaluations.summary');
            Route::post('/learning-pengajuan/{learningRequest}/setujui', [LearningController::class, 'approve'])->name('learning.requests.approve');
            Route::post('/learning-pengajuan/{learningRequest}/tolak', [LearningController::class, 'reject'])->name('learning.requests.reject');

            // Pengaturan Periode - lihat App\Support\ActivePeriod untuk
            // alasan kenapa tahun aktif tidak lagi otomatis ikut kalender.
            Route::get(
                '/pengaturan/periode',
                [\App\Http\Controllers\SettingsController::class, 'periode']
            )->name('settings.periode');

            Route::post(
                '/pengaturan/periode',
                [\App\Http\Controllers\SettingsController::class, 'updatePeriode']
            )->name('settings.periode.update');

            Route::post(
                '/pengaturan/nama-hrd-pdf',
                [\App\Http\Controllers\SettingsController::class, 'updateHrdPdfName']
            )->name('settings.hrd-pdf-name.update');

            // AJAX polling status - lihat pola & alasan di
            // EmployeeController::statusVersion(); versi HRD ini
            // dilingkupi ke tahun yang sama dengan yang sedang dilihat.
            Route::get(
                '/dashboard/status-version',
                [HrdController::class, 'statusVersion']
            )->name('dashboard.status-version');

            // Halaman "bersihkan file lama" - lihat catatan lengkap di
            // HrdController::storageCleanupIndex(). Selalu cuma
            // menampilkan/menghapus file ORPHAN (tidak dirujuk kolom
            // manapun di database) - file yang masih dipakai TIDAK PERNAH
            // ikut, walau umurnya sudah lama, supaya aman dari salah hapus.
            Route::get(
                '/storage-cleanup',
                [HrdController::class, 'storageCleanupIndex']
            )->name('storage-cleanup');

            Route::post(
                '/storage-cleanup',
                [HrdController::class, 'storageCleanupDestroy']
            )->name('storage-cleanup.destroy');

            Route::get(
                '/akun',
                [HrdController::class, 'accounts']
            )->name('accounts');

            Route::get(
                '/pegawai',
                [HrdController::class, 'employeesIndex']
            )->name('employees');

            // Pantau progress penilaian semua pegawai & pejabat (korelasi ->
            // tanggapan -> kehadiran -> dinilai -> TTD) - lihat
            // HrdController::progress().
            Route::get(
                '/progress',
                [HrdController::class, 'progress']
            )->name('progress');

            // Download Excel (berformat) dari halaman progress, ikut filter.
            Route::get(
                '/progress/export',
                [HrdController::class, 'progressExport']
            )->name('progress.export');

            // Download Excel "Hasil Final" - semua karyawan.
            Route::get(
                '/progress/export-final',
                [HrdController::class, 'progressExportFinal']
            )->name('progress.export-final');

            Route::get(
                '/pejabat',
                [HrdController::class, 'officialsIndex']
            )->name('officials');

            Route::post(
                '/akun',
                [HrdController::class, 'storeAccount']
            )->name('account.store');

            Route::post(
                '/akun/import',
                [HrdController::class, 'importAccounts']
            )->name('account.import');

            Route::put(
                '/akun/{id}',
                [HrdController::class, 'updateAccount']
            )->name('account.update');

            Route::delete(
                '/akun/{id}',
                [HrdController::class, 'destroyAccount']
            )->name('account.destroy');

            // Reset password akun ke NIK (tombol di Semua Akun).
            Route::post(
                '/akun/{id}/reset-password',
                [HrdController::class, 'resetPassword']
            )->whereNumber('id')->name('account.resetPassword');

            // HRD "masuk sebagai" akun pegawai/pejabat (mode lihat saja) -
            // lihat ImpersonationController.
            Route::post(
                '/akun/{id}/masuk-sebagai',
                [\App\Http\Controllers\ImpersonationController::class, 'start']
            )->whereNumber('id')->name('account.impersonate');

            Route::patch(
                '/akun/{id}/status-kontrak',
                [HrdController::class, 'toggleStatusKontrak']
            )->name('account.toggleStatusKontrak');

            Route::get(
                '/pegawai/{id}',
                [HrdController::class, 'show']
            )->name('employee');

            Route::put(
                '/pegawai/{id}/kehadiran',
                [HrdController::class, 'updateAttendance']
            )->name('employee.attendance.update');

            Route::post(
                '/pegawai/{id}/tanda-tangan',
                [HrdController::class, 'signAsHrd']
            )->name('employee.sign');

            Route::post(
                '/pejabat/{id}/tanda-tangan',
                [HrdController::class, 'signAsHrdOfficial']
            )->name('official.sign');

            Route::get(
                '/pegawai/{id}/pdf',
                [HrdController::class, 'pdf']
            )->name('pdf');

            // Hapus penilaian (per jenis & tahun) dari halaman detail HRD -
            // lihat HrdController::destroyEvaluation().
            Route::delete(
                '/pegawai/{id}/penilaian/{jenis}',
                [HrdController::class, 'destroyEvaluation']
            )->whereNumber('id')
                ->whereIn('jenis', ['penilai', 'atasan', 'atasan-pejabat', 'atasan-penilai'])
                ->name('employee.evaluation.destroy');

            // Daftar permintaan kode pertemuan yang kedua pihaknya
            // (subject & issuer) sudah sama-sama menekan "Minta Kode",
            // dan tombol untuk HRD men-generate kodenya - lihat
            // App\Models\MeetingCode & HrdController::meetingCodeRequests().
            Route::get(
                '/kode-pertemuan',
                [HrdController::class, 'meetingCodeRequests']
            )->name('meeting-codes');

            Route::post(
                '/kode-pertemuan/{meetingCode}/generate',
                [HrdController::class, 'generateMeetingCode']
            )->name('meeting-codes.generate');

            // Permintaan perubahan tanggapan penilaian (Penilai / Atasan
            // Penilai) yang menunggu persetujuan HRD - lihat
            // App\Models\EvaluationEditRequest.
            Route::get(
                '/permintaan-edit',
                [EditRequestController::class, 'index']
            )->name('edit-requests');

            Route::post(
                '/permintaan-edit/{editRequest}/setujui',
                [EditRequestController::class, 'approve']
            )->whereNumber('editRequest')->name('edit-requests.approve');

            Route::post(
                '/permintaan-edit/{editRequest}/tolak',
                [EditRequestController::class, 'reject']
            )->whereNumber('editRequest')->name('edit-requests.reject');

            // Audit Log - siapa melakukan apa & kapan. Hanya-baca (log tidak
            // bisa diubah/dihapus dari UI). Lihat App\Support\AuditLogger.
            Route::get(
                '/audit-log',
                [AuditLogController::class, 'index']
            )->name('audit-logs');

            Route::get(
                '/audit-log/export',
                [AuditLogController::class, 'export']
            )->name('audit-logs.export');
        });

    /*
    |--------------------------------------------------------------------------
    | FIREBASE CLOUD MESSAGING (FCM) - Push Notification
    |--------------------------------------------------------------------------
    | Terbuka untuk SEMUA role yang sudah login (pegawai/pejabat/hrd),
    | bukan hanya penilai - karena registrasi token dilakukan otomatis
    | saat dashboard-layout dimuat (lihat public/js/fcm-client.js).
    | Notifikasi "Penilaian Baru Tersedia" hanya akan DIKIRIM ke penilai
    | yang bersangkutan (lihat FirebaseCloudMessagingService::sendToUser()
    | & App\Services\NotificationTriggerService), tapi endpoint registrasi
    | token tetap generik untuk semua user.
    */
    Route::prefix('fcm')
        ->name('fcm.')
        ->group(function () {
            Route::post('/token', [FcmController::class, 'storeToken'])
                ->name('token.store');

            Route::delete('/token', [FcmController::class, 'destroyToken'])
                ->name('token.destroy');
        });
});

/*
| CATATAN: route /dokumen/... (SignatureDocumentController) sengaja dihapus.
| Dulu route-nya berada DI LUAR grup auth (bisa diakses tanpa login), dan
| view-nya (signature.create / signature.pdf) memang tidak ada. Kalau fitur
| ini mau dihidupkan lagi, taruh route-nya DI DALAM grup
| Route::middleware('auth') + middleware role yang sesuai.
*/

/*
|--------------------------------------------------------------------------
| CATATAN: fitur sertifikat Learning dihapus (tidak dibutuhkan).
| Kalau nanti mau dihidupkan lagi, taruh route-nya DI DALAM grup
| Route::middleware('auth') + middleware role yang sesuai.
*/

require __DIR__.'/auth.php';