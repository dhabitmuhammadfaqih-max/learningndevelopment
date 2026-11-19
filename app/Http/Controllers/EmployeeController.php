<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Feedback;
use App\Models\Evaluation;
use App\Models\SupervisorFeedback;
use App\Models\OfficialSupervisorFeedback;
use App\Models\FcmNotificationLog;
use App\Services\NotificationTriggerService;
use App\Support\AccountSignature;
use App\Http\Controllers\Concerns\HandlesChecklistEvidence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\QueryException;

class EmployeeController extends Controller
{
    use HandlesChecklistEvidence;

    public function index()
    {
        // Rekan kerja yang SUDAH diberi tanggapan (korelasi) oleh pegawai
        // yang sedang login - dikecualikan dari pilihan (satu akun hanya
        // boleh memberi tanggapan sekali ke satu orang yang sama - lihat
        // juga pengecekan di feedback()).
        $alreadyGivenFeedbackIds = Feedback::where('reviewer_id', Auth::id())
            ->pluck('employee_id')
            ->map(fn ($v) => (int) $v);

        // Yang BOLEH ditanggapi = pegawai ATAU pejabat yang Penilai/Atasan-nya
        // menunjuk akun ini sebagai korelasi (lihat
        // OfficialController::korelasi() & App\Models\KorelasiAssignment).
        // Akun yang belum pernah ditunjuk melihat daftar KOSONG.
        $korelasiTargets = Auth::user()
            ->korelasiTargets()
            ->whereIn('users.role', ['pegawai', 'pejabat'])
            ->orderBy('users.name')
            ->get()
            ->each(function ($target) use ($alreadyGivenFeedbackIds) {
                $target->sudah_ditanggapi = $alreadyGivenFeedbackIds->contains((int) $target->id);
            });

        // Yang masih perlu ditanggapi - satu-satunya isi picker.
        $employees = $korelasiTargets
            ->reject(fn ($target) => $target->sudah_ditanggapi)
            ->values();

        $employeeUnits = $employees
            ->pluck('unit_kerja')
            ->map(fn ($unit) => $unit ?: 'Tanpa Unit')
            ->unique()
            ->sort()
            ->values();

        $myFeedbacks = Feedback::where(
            'employee_id',
            auth::id()
        )->with('reviewer')->get();

        // Tanggapan yang SUDAH diberikan oleh pegawai yang sedang login
        // ke rekan kerja lain — kebalikan dari $myFeedbacks di atas.
        $myGivenFeedbacks = Feedback::where(
            'reviewer_id',
            auth::id()
        )->with('employee')->latest()->get();

        $user = auth::user();
        $myEvaluation = null;

        // Dibatasi ke tahun berjalan supaya dashboard pegawai menampilkan
        // status siklus penilaian tahun ini - penilaian tahun-tahun
        // sebelumnya tetap tersimpan sebagai histori (lihat halaman
        // riwayat/detail), tapi tidak membuat dashboard terlihat "sudah
        // dinilai" selamanya begitu tahun baru mulai.
        if ($user && method_exists($user, 'evaluations')) {
            $myEvaluation = $user
                ->evaluations()
                ->tahunAktif()
                ->with('official')
                ->latest()
                ->first();
        }

        // Tanggapan pegawai atas penilaian baru boleh diisi setelah PEJABAT
        // (di atas, $myEvaluation) DAN ATASAN PEJABAT (SupervisorFeedback)
        // sama-sama sudah menyelesaikan penilaian untuk pegawai ini, PADA
        // TAHUN BERJALAN.
        $mySupervisorFeedback = SupervisorFeedback::where(
            'employee_id',
            auth::id()
        )->tahunAktif()->latest()->first();

        // Kalau Atasan Penilai pegawai ini menilai secara MANUAL (di luar
        // sistem), tanggapannya tidak akan pernah ada di sini - pegawai
        // tetap boleh menanggapi begitu penilaian dari Penilai sudah ada.
        // Lihat User::tanggapanAtasanManual().
        $canRespondEvaluation = (bool) $myEvaluation
            && ((bool) $mySupervisorFeedback || Auth::user()->tanggapanAtasanManual());

        // Pegawai lain yang secara khusus ditugaskan HRD untuk dinilai oleh
        // akun pegawai yang sedang login (users.supervisor_id menunjuk ke
        // akun ini) - mekanismenya sama persis dengan "Penilai" versi
        // pejabat/hrd (lihat OfficialController::scopedEmployeesQuery() &
        // canEvaluate()), cuma di sini scope-nya dipersempit ke relasi
        // supervisor_id langsung saja karena biasanya cuma 1 akun pegawai
        // yang ditugaskan seperti ini.
        $pegawaiYangDinilai = User::where('role', 'pegawai')
            ->where('id', '!=', auth::id())
            ->where('supervisor_id', auth::id())
            ->withCount('feedbacksReceived')
            ->withCount('korelasiPemberi')
            ->with(['evaluations' => function ($query) {
                $query->where('official_id', auth::id())->tahunAktif();
            }])
            ->orderBy('name')
            ->get();

        // Kunci Ubah/Hapus per tanggapan yang saya berikan - lihat
        // User::lockTanggapanKorelasi() (dinilai Penilai / Atasan sudah menanggapi).
        $givenFeedbackLock = User::lockMapForFeedbacks($myGivenFeedbacks);

        return view('employee.dashboard', compact(
            'givenFeedbackLock',
            'employees',
            'employeeUnits',
            'korelasiTargets',
            'myFeedbacks',
            'myGivenFeedbacks',
            'mySupervisorFeedback',
            'canRespondEvaluation',
            'myEvaluation',
            'pegawaiYangDinilai'
        ));
    }

    /**
     * Dipanggil berkala lewat AJAX polling dari dashboard.blade.php
     * (lihat script di bagian bawah view). Tujuannya cuma memberi tahu
     * apakah status "sudah dinilai / sudah ditanggapi" milik pegawai yang
     * sedang login berubah sejak dashboard terakhir dimuat - TIDAK
     * mengirim ulang seluruh data, supaya endpoint ini ringan dan aman
     * dipanggil tiap beberapa detik.
     *
     * Versi dihitung dari updated_at baris-baris yang relevan; kalau ada
     * satu saja yang berubah (misal pejabat baru saja memberi nilai),
     * hash-nya otomatis ikut berubah.
     */
    public function statusVersion()
    {
        $userId = Auth::id();

        $evaluationUpdatedAt = Evaluation::where('employee_id', $userId)
            ->tahunAktif()
            ->latest()
            ->value('updated_at');

        $supervisorFeedbackUpdatedAt = SupervisorFeedback::where('employee_id', $userId)
            ->tahunAktif()
            ->latest()
            ->value('updated_at');

        $version = md5(
            $evaluationUpdatedAt . '|' . $supervisorFeedbackUpdatedAt
        );

        return response()->json(['version' => $version]);
    }

    public function feedback(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:users,id',
            'feedback'    => 'required|string|min:10',
        ]);

        // Tanda tangan sekarang diambil otomatis dari tanda tangan akun
        // yang sudah tersimpan (lihat App\Support\AccountSignature &
        // partials.signature-setup-modal) - tidak perlu digambar lagi di
        // setiap submit. Modal penyimpanan tanda tangan wajib diisi lebih
        // dulu sebelum halaman ini bisa dipakai, jadi seharusnya selalu ada;
        // dicek lagi di sini sebagai lapisan aman terakhir.
        if (! Auth::user()->hasSavedSignature()) {
            return back()->withErrors(['employee_id' => 'Tanda tangan akun Anda belum tersimpan. Silakan muat ulang halaman.'])->withInput();
        }

        if ((int) $validated['employee_id'] === (int) Auth::id()) {
            return back()
                ->withErrors(['employee_id' => 'Anda tidak bisa memberi tanggapan untuk diri sendiri.'])
                ->withInput();
        }

        // Hanya boleh menanggapi rekan kerja yang MENUNJUK akun ini
        // sebagai korelasinya (ditentukan Penilai mereka, lihat
        // KorelasiAssignment) - dicek di server juga, bukan cuma
        // dibatasi lewat pilihan di dashboard, supaya request yang
        // dikirim manual tetap ditolak.
        $ditentukanPenilai = \App\Models\KorelasiAssignment::where('reviewer_id', Auth::id())
            ->where('target_id', $validated['employee_id'])
            ->exists();

        if (! $ditentukanPenilai) {
            return back()
                ->withErrors(['employee_id' => 'Anda hanya bisa memberi tanggapan kepada pegawai/pejabat yang menunjuk Anda sebagai korelasinya (ditentukan Penilai/Atasan mereka).'])
                ->withInput();
        }

        // Satu akun hanya boleh memberi tanggapan SEKALI ke satu orang
        // yang sama - dicek di sini (bukan cuma disembunyikan dari
        // picker di index()) supaya tetap aman walau request dikirim
        // langsung/lewat form yang sudah kadaluarsa.
        $alreadyGivenFeedback = Feedback::where('employee_id', $validated['employee_id'])
            ->where('reviewer_id', Auth::id())
            ->exists();

        if ($alreadyGivenFeedback) {
            return back()
                ->withErrors(['employee_id' => 'Anda sudah pernah memberi tanggapan untuk akun ini.'])
                ->withInput();
        }

        $signaturePath = AccountSignature::copyFor(Auth::user(), 'feedback_' . $validated['employee_id'] . '_' . Auth::id());

        try {
            Feedback::create([
                'employee_id' => $validated['employee_id'],
                'reviewer_id' => auth::id(),
                'feedback'    => $validated['feedback'],
                'signature'   => $signaturePath,
            ]);
        } catch (QueryException $e) {
            // Jaga-jaga kalau dua submit terjadi hampir bersamaan dan
            // lolos dari pengecekan exists() di atas - unique index di
            // migrasi feedbacks (reviewer_id, employee_id) akan menolak
            // baris kedua di level database.
            if ($this->isDuplicateFeedbackError($e)) {
                return back()
                    ->withErrors(['employee_id' => 'Anda sudah pernah memberi tanggapan untuk akun ini.'])
                    ->withInput();
            }

            throw $e;
        }

        // Kirim notifikasi FCM ke supervisor jika pegawai yang baru saja
        // menerima tanggapan ini kini memenuhi syarat siapDinilaiPenilai().
        // Dilakukan SETELAH Feedback::create berhasil - jika FCM gagal,
        // feedback tetap tersimpan (notification bersifat tambahan).
        // Targetnya bisa pegawai maupun pejabat, jadi pakai dispatcher
        // berbasis role.
        $feedbackTarget = User::find($validated['employee_id']);
        if ($feedbackTarget) {
            app(NotificationTriggerService::class)
                ->triggerSiapDinilaiJikaPerlu($feedbackTarget);
        }

        return back()->with(
            'success',
            'Tanggapan berhasil dikirim.'
        );
    }

    /**
     * Ubah isi tanggapan yang SAYA berikan ke rekan kerja. Boleh selama
     * tanggapan itu milik akun ini; tanda tangan & penunjukan tidak berubah.
     */
    public function updateGivenFeedback(Request $request, Feedback $feedback)
    {
        abort_unless((int) $feedback->reviewer_id === (int) Auth::id(), 403);

        $validated = $request->validate([
            'feedback' => 'required|string|min:10',
        ]);

        $target = $feedback->employee;

        if ($target && $target->lockTanggapanKorelasi() === 'dinilai') {
            return redirect(route('employee.dashboard') . '#tanggapan-saya-berikan')
                ->withErrors(['feedback_edit' => 'Tanggapan untuk ' . $target->name . ' tidak bisa diubah karena Penilai sudah memberi penilaian.']);
        }

        $feedback->update(['feedback' => $validated['feedback']]);

        return redirect(route('employee.dashboard') . '#tanggapan-saya-berikan')
            ->with('success', 'Tanggapan berhasil diubah.');
    }

    /**
     * Hapus tanggapan yang SAYA berikan. TIDAK bisa kalau Penilai sudah memberi
     * penilaian, atau Atasan Penilai orang yang ditanggapi sudah memberi tanggapannya - tahap penilaian
     * sudah berjalan lebih jauh. Penunjukan korelasi tetap, jadi bisa
     * menanggapi ulang.
     */
    public function destroyGivenFeedback(Feedback $feedback)
    {
        abort_unless((int) $feedback->reviewer_id === (int) Auth::id(), 403);

        $target = $feedback->employee;

        $lock = $target?->lockTanggapanKorelasi();

        if ($lock) {
            return redirect(route('employee.dashboard') . '#tanggapan-saya-berikan')
                ->withErrors(['feedback_delete' => 'Tanggapan untuk ' . $target->name . ' tidak bisa dihapus karena '
                    . ($lock === 'dinilai' ? 'Penilai sudah memberi penilaian.' : 'Atasan Penilai sudah memberi tanggapan.')]);
        }

        $feedback->delete();

        // Tanggapan berkurang -> status "siap dinilai" target bisa gugur; hapus log
        // notifikasinya supaya dikirim ulang saat syaratnya terpenuhi lagi.
        if ($target) {
            FcmNotificationLog::where('employee_id', $target->id)
                ->whereIn('notification_type', [
                    FcmNotificationLog::TYPE_SIAP_DINILAI_PENILAI,
                    FcmNotificationLog::TYPE_SIAP_DINILAI_PENILAI_PEJABAT,
                ])
                ->delete();
        }

        return redirect(route('employee.dashboard') . '#tanggapan-saya-berikan')
            ->with('success', 'Tanggapan dihapus. Kamu bisa menanggapi ulang dari daftar rekan kerja.');
    }

    private function isDuplicateFeedbackError(QueryException $e): bool
    {
        return str_contains($e->getMessage(), 'feedbacks_reviewer_id_employee_id_unique');
    }

    public function respondEvaluation(Request $request, Evaluation $evaluation)
    {
        // Pastikan pegawai hanya bisa menanggapi penilaian miliknya sendiri.
        if ($evaluation->employee_id !== Auth::id()) {
            abort(403);
        }

        // Pegawai baru boleh mengisi tanggapan setelah PEJABAT (evaluasi ini
        // sendiri, yang berarti sudah ada) DAN ATASAN PEJABAT
        // (SupervisorFeedback) sama-sama sudah menyelesaikan penilaiannya.
        // Dicek juga di sini (bukan cuma disembunyikan di view) supaya tidak
        // bisa diakali dengan mengirim request langsung ke route ini.
        // Dicocokkan ke tahun yang SAMA dengan $evaluation (bukan cuma
        // "pernah ada kapan saja"), supaya tanggapan atasan dari tahun lain
        // tidak ikut membuka tanggapan pegawai untuk evaluasi tahun ini.
        $atasanPejabatSudahMenilai = SupervisorFeedback::where(
            'employee_id',
            $evaluation->employee_id
        )->where('tahun', $evaluation->tahun)->exists();

        // Atasan Penilai yang menilai manual tidak mengisi SupervisorFeedback
        // di sistem - jangan menahan tanggapan pegawai untuk itu.
        if (! $atasanPejabatSudahMenilai && ! Auth::user()->tanggapanAtasanManual()) {
            return back()->with(
                'error',
                'Anda belum dapat mengisi tanggapan. Penilaian dari Atasan Pejabat belum diselesaikan.'
            );
        }

        // Tanggapan boleh DIUBAH selama HRD belum menandatangani penilaian
        // ini. Begitu HRD tanda tangan (HrdController::signAsHrd()), tanggapan
        // terkunci supaya tanda tangan HRD tidak mengesahkan teks yang sudah
        // berubah. Dicek juga di sini (bukan cuma disembunyikan di view)
        // supaya tidak bisa diakali dengan mengirim request langsung.
        if ($evaluation->hrd_signature) {
            return back()->with(
                'error',
                'Tanggapan Anda sudah terkunci karena penilaian sudah ditandatangani HRD dan tidak bisa diubah lagi.'
            );
        }

        // Alur: tanggapan dulu -> checklist pertemuan. Begitu pegawai
        // mencentang checklist pertemuan (untuk tahun penilaian ini),
        // tanggapan yang SUDAH ADA terkunci - lihat
        // User::tanggapanPenilaianLengkap(). Pegawai yang sudah mencentang
        // checklist tapi BELUM pernah menanggapi tetap boleh mengirim
        // tanggapan pertamanya (kalau tidak, penilaiannya macet dan HRD tidak
        // bisa menandatangani).
        if (! empty($evaluation->employee_response)
            && Auth::user()->pegawaiSudahKonfirmasiPertemuan((int) $evaluation->tahun)) {
            return back()->with(
                'error',
                'Tanggapan Anda sudah terkunci karena checklist pertemuan & evaluasi sudah dicentang dan tidak bisa diubah lagi.'
            );
        }

        $validated = $request->validate([
            'employee_response' => 'required|string|min:5',
        ]);

        // Tanda tangan diambil otomatis dari tanda tangan akun yang sudah
        // tersimpan - lihat catatan di method feedback() di atas.
        if (! Auth::user()->hasSavedSignature()) {
            return back()->withErrors(['employee_response' => 'Tanda tangan akun Anda belum tersimpan. Silakan muat ulang halaman.'])->withInput();
        }

        $signaturePath = AccountSignature::copyFor(Auth::user(), 'evaluation_response_' . $evaluation->id);

        // Simpan dulu path tanda tangan lama - kalau ini perubahan atas
        // tanggapan yang sudah terkirim, file lamanya dihapus supaya tidak
        // menumpuk di disk.
        $oldSignature = $evaluation->employee_signature;
        $sudahPernahMenanggapi = ! empty($evaluation->employee_response);

        $evaluation->update([
            'employee_response'    => $validated['employee_response'],
            'employee_response_at' => now(),
            'employee_signature'   => $signaturePath,
        ]);

        if ($oldSignature && $oldSignature !== $signaturePath) {
            try {
                Storage::disk('private')->delete($oldSignature);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with(
            'success',
            $sudahPernahMenanggapi
                ? 'Tanggapan Anda berhasil diperbarui.'
                : 'Tanggapan Anda atas penilaian berhasil dikirim.'
        );
    }

    /**
     * Toggle checklist "sudah bertemu & evaluasi" milik pegawai yang
     * sedang login. Boleh dibatalkan kapan saja, TAPI baru boleh MULAI
     * DICENTANG setelah Atasan Penilai (SupervisorFeedback) sudah mengisi
     * tanggapannya untuk pegawai ini - lihat
     * User::checklistPertemuanBolehDiisi(). Setiap kali DICENTANG (dari
     * kosong -> tercentang) WAJIB disertai selfie langsung dari kamera
     * perangkat - lihat
     * resources/views/partials/checklist-pertemuan-toggle.blade.php.
     */
    public function toggleChecklistPertemuan(Request $request)
    {
        $user = User::findOrFail(Auth::id());

        // Tambahan: begitu HRD sudah menandatangani penilaian pegawai ini
        // (Evaluation::hrd_signature - lihat HrdController::signAsHrd()),
        // checklist pertemuan (termasuk selfie/bukti-nya) TERKUNCI - tidak
        // boleh dicentang ulang maupun dibatalkan lewat sini lagi. Alurnya:
        // selfie/checklist dulu, baru HRD tanda tangan; setelah itu
        // checklist & selfie tidak bisa diubah lagi.
        if ($user->hrdSudahMenandatanganiPenilaian()) {
            return back()->with(
                'error',
                'Checklist pertemuan & evaluasi tidak bisa diubah lagi karena penilaian ini sudah ditanda-tangani HRD.'
            );
        }

        // "Sudah tercentang" di sini WAJIB dicek untuk tahun berjalan
        // (pegawaiSudahKonfirmasiPertemuan(), bukan cuma cek kolom _at
        // langsung) - supaya sisa checklist tahun lalu yang masih
        // tersimpan tidak dianggap "sudah centang" untuk tahun ini, dan
        // pegawai tetap bisa mencentang checklist yang baru begitu tahun
        // penilaian berganti. Lihat migration
        // add_tahun_to_checklist_pertemuan_columns & catatan di
        // User::pegawaiSudahKonfirmasiPertemuan().
        if ($user->pegawaiSudahKonfirmasiPertemuan()) {
            // Batalkan checklist tahun berjalan - tidak perlu selfie &
            // tidak perlu dicek syarat tanggapan atasan. File bukti lama
            // dihapus dari disk (bukan cuma dilepas dari kolom) supaya
            // tidak jadi sampah menumpuk di storage - lihat catatan di
            // HandlesChecklistEvidence::deleteChecklistEvidence().
            $this->deleteChecklistEvidence($user->pegawai_konfirmasi_pertemuan_selfie);

            $user->update([
                'pegawai_konfirmasi_pertemuan_at' => null,
                'pegawai_konfirmasi_pertemuan_selfie' => null,
                'pegawai_konfirmasi_pertemuan_evidence_type' => null,
                'pegawai_konfirmasi_pertemuan_metode' => null,
                'pegawai_konfirmasi_pertemuan_kode' => null,
                'pegawai_konfirmasi_pertemuan_tahun' => null,
            ]);

            return back()->with('success', 'Checklist pertemuan & evaluasi dibatalkan.');
        }

        if (! $user->checklistPertemuanBolehDiisi()) {
            return back()->with(
                'error',
                'Checklist pertemuan & evaluasi belum bisa dicentang. Tanggapan dari Atasan Penilai belum diselesaikan.'
            );
        }

        // Pegawai WAJIB sudah mengisi tanggapan atas penilaiannya sebelum
        // boleh mencentang checklist (kecuali Penilai menilai manual).
        if (! $user->tanggapanPenilaianLengkap()) {
            return back()->with(
                'error',
                'Isi dulu tanggapan Anda atas penilaian dari Penilai, baru checklist pertemuan & evaluasi bisa dicentang.'
            );
        }

        [$selfiePath, $evidenceType, $meetingMethod, $meetingCode] = $this->resolveChecklistEvidence($request, 'pegawai', $user->id);

        $tahun = \App\Support\ActivePeriod::year();

        // Metode Offline: kode pertemuan dari Penilai. Divalidasi di
        // sini (bukan di trait) supaya kode langsung ditandai terpakai
        // di transaksi yang sama dengan pencentangan checklist.
        // MeetingCode::redeem() melempar ValidationException kalau kode
        // salah/kedaluwarsa/sudah dipakai orang lain.
        $kodeRecord = null;

        if ($evidenceType === 'kode') {
            $kodeRecord = \App\Models\MeetingCode::redeem(
                $meetingCode,
                $user,
                \App\Models\MeetingCode::CONTEXT_PEGAWAI,
                $tahun
            );
        }

        // Hapus bukti lama (kalau ada) sebelum ditimpa - baik itu sisa
        // attempt sebelumnya di tahun yang sama, MAUPUN sisa checklist
        // tahun lalu yang belum sempat dibatalkan manual. Dengan begini
        // foto lama tidak menumpuk terus tiap tahun.
        $this->deleteChecklistEvidence($user->pegawai_konfirmasi_pertemuan_selfie);

        $user->update([
            'pegawai_konfirmasi_pertemuan_at' => now(),
            'pegawai_konfirmasi_pertemuan_selfie' => $selfiePath,
            'pegawai_konfirmasi_pertemuan_evidence_type' => $evidenceType,
            'pegawai_konfirmasi_pertemuan_metode' => $meetingMethod,
            'pegawai_konfirmasi_pertemuan_kode' => $evidenceType === 'kode' ? $meetingCode : null,
            'pegawai_konfirmasi_pertemuan_tahun' => $tahun,
        ]);

        // Satu kode = satu pertemuan yang dihadiri DUA orang, tapi
        // masing-masing menekan "Sudah Bertemu" sendiri: pegawai lewat
        // sini, Penilai lewat
        // OfficialController::toggleChecklistPertemuanPegawai(). Jadi
        // yang tercentang di sini HANYA checklist pegawai.

        // Kalau checklist PENILAI untuk pegawai ini sudah lebih dulu
        // lengkap, checklist PEGAWAI barusan ini yang melengkapi syarat
        // - beri tahu HRD bahwa penilaian ini sudah siap ditandatangani.
        app(NotificationTriggerService::class)
            ->triggerSiapTandaTanganHrdJikaPerlu($user);

        return back()->with(
            'success',
            $evidenceType === 'kode'
                ? 'Kode pertemuan cocok. Checklist Anda sudah tercentang. HRD baru bisa menandatangani setelah Penilai juga menekan "Sudah Bertemu".'
                : 'Checklist pertemuan & evaluasi berhasil dicentang.'
        );
    }
}
