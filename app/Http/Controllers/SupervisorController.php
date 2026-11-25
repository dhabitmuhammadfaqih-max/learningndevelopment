<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\OfficialEvaluation;
use App\Services\NotificationTriggerService;
use App\Support\AccountSignature;
use App\Http\Controllers\Concerns\HandlesChecklistEvidence;
use App\Http\Controllers\Concerns\ManagesKorelasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SupervisorController extends Controller
{
    use HandlesChecklistEvidence;
    use ManagesKorelasi;

    // Method index()/show()/feedback() ("Dashboard Atasan") sudah dihapus.
    // Fitur tanggapan atasan penilai untuk pegawai sekarang hanya bisa
    // diakses lewat /pejabat/dashboard (lihat
    // OfficialController::showTanggapanPegawai() & giveTanggapanPegawai()).

    /**
     * Halaman detail + form penilaian pejabat. Hanya boleh diakses kalau
     * pejabat tsb memang ditugaskan (supervisor_id) ke atasan yang login.
     */
    public function showOfficial($id)
    {
        $pejabat = User::where('role', 'pejabat')->findOrFail($id);

        if ($pejabat->supervisor_id !== Auth::id()) {
            abort(403, 'Anda bukan atasan yang ditugaskan untuk menilai pejabat ini.');
        }

        // Dibatasi ke tahun berjalan supaya form yang tampil selalu
        // mencerminkan siklus penilaian tahun ini - penilaian tahun lalu
        // tetap tersimpan sebagai histori tapi tidak membuat form terlihat
        // "sudah diisi" begitu tahun baru mulai.
        $myEvaluation = OfficialEvaluation::where('official_id', $pejabat->id)
            ->where('supervisor_id', Auth::id())
            ->tahunAktif()
            ->latest()
            ->first();

        // Tanggapan korelasi (Feedback antar pejabat) yang sudah diterima
        // pejabat ini - dipakai untuk menampilkan daftarnya sekaligus
        // menghitung syarat minimal sebelum boleh dinilai. Lihat
        // User::korelasiPejabatSudahMemberiTanggapan().
        $peerFeedbacks = $pejabat->feedbacksReceived()
            ->with('reviewer')
            ->latest()
            ->get();

        // Sama seperti pegawai (lihat OfficialController::showOfficial() /
        // User::siapDinilaiPenilai()): siap dinilai butuh tanggapan
        // korelasi DAN data kehadiran yang sudah diisi HRD - lihat
        // User::siapDinilaiPenilaiPejabat().
        $readyToEvaluate = $pejabat->siapDinilaiPenilaiPejabat();

        // Daftar korelasi + status tanggapannya, supaya atasan bisa melihat
        // SIAPA yang belum menanggapi dan mengingatkannya - bahkan sebelum
        // syarat minimal terpenuhi. Yang dikunci tetap form penilaiannya
        // ($readyToEvaluate di view + siapDinilaiPenilaiPejabat() di
        // evaluateOfficial()).
        $korelasiStatus = $this->korelasiStatusList($pejabat, $peerFeedbacks);
        $minKorelasi = User::MIN_TANGGAPAN_KORELASI_PEJABAT;

        return view('supervisor.evaluate_official', compact(
            'pejabat',
            'myEvaluation',
            'peerFeedbacks',
            'readyToEvaluate',
            'korelasiStatus',
            'minKorelasi'
        ));
    }

    /**
     * AJAX polling status untuk supervisor.evaluate_official - lihat pola
     * & alasan di EmployeeController::statusVersion(). Dilingkupi ke satu
     * pejabat ($id) yang sedang dibuka, karena halaman ini juga per
     * pejabat (bukan daftar).
     */
    public function statusVersion($id)
    {
        $pejabat = User::where('role', 'pejabat')->findOrFail($id);

        if ($pejabat->supervisor_id !== Auth::id()) {
            abort(403);
        }

        $latestPeerFeedback = $pejabat->feedbacksReceived()
            ->latest()
            ->value('updated_at');

        $latestEvaluation = OfficialEvaluation::where('official_id', $pejabat->id)
            ->where('supervisor_id', Auth::id())
            ->latest()
            ->value('updated_at');

        $version = md5($latestPeerFeedback . '|' . $latestEvaluation);

        return response()->json(['version' => $version]);
    }

    public function evaluateOfficial(Request $request, $id)
    {
        $pejabat = User::where('role', 'pejabat')->findOrFail($id);

        if ($pejabat->supervisor_id !== Auth::id()) {
            abort(403, 'Anda bukan atasan yang ditugaskan untuk menilai pejabat ini.');
        }

        // Atasan hanya boleh mulai menilai kalau pejabat ini sudah
        // menerima minimal MIN_TANGGAPAN_KORELASI_PEJABAT (1) tanggapan
        // korelasi dari pejabat lain, DAN HRD sudah mengisi data
        // kehadiran - sama pola-nya seperti syarat menilai pegawai
        // (lihat OfficialController::evaluate() / User::siapDinilaiPenilai()).
        // Lihat User::siapDinilaiPenilaiPejabat().
        if (! $pejabat->siapDinilaiPenilaiPejabat()) {
            return back()->with(
                'error',
                'Pejabat ini belum bisa dinilai. Pastikan sudah menerima minimal ' . User::MIN_TANGGAPAN_KORELASI_PEJABAT . ' tanggapan korelasi (dari pegawai/pejabat) dan HRD sudah mengisi data kehadiran terlebih dahulu.'
            );
        }

        // Sama seperti Evaluation: dibatasi per tahun, bukan sekali selamanya,
        // supaya atasan yang sama tetap bisa menilai pejabat yang sama lagi
        // tahun depan tanpa kehilangan data penilaian tahun-tahun sebelumnya.
        $tahunIni = now()->year;

        $alreadyEvaluated = OfficialEvaluation::where('official_id', $pejabat->id)
            ->where('supervisor_id', Auth::id())
            ->where('tahun', $tahunIni)
            ->exists();

        if ($alreadyEvaluated) {
            return back()->with('success', 'Pejabat ini sudah pernah Anda nilai untuk tahun ' . $tahunIni . '.');
        }

        if (! Auth::user()->hasSavedSignature()) {
            return back()->withErrors(['signature' => 'Tanda tangan akun Anda belum tersimpan. Silakan muat ulang halaman.'])->withInput();
        }

        [$validated, $recommendationValue, $kenaikanGajiAmount, $promosiKeterangan, $demosiKeterangan, $mutasiKeterangan, $error] = $this->validateOfficialEvaluationInput($request, $pejabat);

        if ($error) {
            return $error;
        }

        if ($notesError = $this->missingNotesError($request, null)) {
            return $notesError;
        }

        $signaturePath = AccountSignature::copyFor(Auth::user(), "official_evaluation_{$pejabat->id}_" . Auth::id());

        $score = OfficialEvaluation::calculateScore($validated);

        // "teguran" hanya diisi kalau atasan memilih "Pernah" pada
        // pertanyaan apakah pejabat ini pernah ditegur. Kalau "Pernah"
        // dipilih tapi keterangan dikosongkan, tetap simpan penanda
        // "Pernah" supaya informasinya tidak hilang.
        $teguranPernah = $validated['teguran_pernah'] ?? 'tidak';
        $teguranValue = $teguranPernah === 'ya'
            ? (trim((string) ($validated['teguran'] ?? '')) !== '' ? trim($validated['teguran']) : 'Pernah')
            : null;

        try {
            $evaluation = OfficialEvaluation::create([
                'official_id'                                       => $pejabat->id,
                'supervisor_id'                                     => Auth::id(),
                'tahun'                                              => $tahunIni,
                'kepemimpinan'                                      => $validated['kepemimpinan'],
                'kemampuan_merencanakan_mengoordinasikan'            => $validated['kemampuan_merencanakan_mengoordinasikan'],
                'kemampuan_analisa_evaluasi_pengambilan_keputusan'   => $validated['kemampuan_analisa_evaluasi_pengambilan_keputusan'],
                'kemampuan_memotivasi_aplikasi_manajemen'            => $validated['kemampuan_memotivasi_aplikasi_manajemen'],
                'tanggung_jawab_manajemen'                           => $validated['tanggung_jawab_manajemen'],
                'kerjasama'                                          => $validated['kerjasama'],
                'prakarsa'                                           => $validated['prakarsa'],
                'integritas'                                         => $validated['integritas'],
                'pengetahuan_teknik_operasi'                         => $validated['pengetahuan_teknik_operasi'],
                'score'                                              => $score,
                'rubrik_versi'                                       => 'skala100',
                'feedback'                                           => $validated['feedback'],
                'teguran'                                            => $teguranValue,
                'recommendation'                                     => $recommendationValue,
                'kenaikan_gaji_amount'                               => $kenaikanGajiAmount,
                'promosi_keterangan'                                 => $promosiKeterangan,
                'demosi_keterangan'                                  => $demosiKeterangan,
                'mutasi_keterangan'                                  => $mutasiKeterangan,
                'signature'                                          => $signaturePath,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            Storage::disk('private')->delete($signaturePath);

            return back()->with('success', 'Pejabat ini sudah pernah Anda nilai sebelumnya.');
        }

        $this->saveEvaluationNotes($request, $evaluation);

        // Kirim notifikasi FCM ke Atasan Penilai pejabat bahwa Tanggapan
        // Atasan untuk pejabat ini kini sudah bisa mulai diisi. Dilakukan
        // SETELAH tersimpan - notifikasi bersifat tambahan, bukan blocking.
        app(NotificationTriggerService::class)
            ->triggerSiapTanggapanAtasanPenilaiPejabatJikaPerlu($pejabat);

        // Beri tahu pejabat yang dinilai bahwa nilainya sudah muncul.
        app(NotificationTriggerService::class)
            ->triggerNilaiMunculPejabat($pejabat, $score);

        return back()->with('success', 'Penilaian berhasil disimpan. Nilai akhir: ' . $score);
    }

    /**
     * Tiap aspek WAJIB punya catatan tulisan ATAU file bukti (salah satu
     * cukup). Pada edit, file lama yang tidak dihapus dihitung sudah ada.
     */
    private function missingNotesError(Request $request, ?OfficialEvaluation $evaluation)
    {
        $existing = $evaluation ? $evaluation->notes()->get()->keyBy('aspek') : collect();
        $errors = [];

        foreach (OfficialEvaluation::WEIGHTS as $aspek => $_) {
            $text = trim((string) $request->input("catatan.$aspek", ''));
            $fileBaru = $request->file("catatan_file.$aspek");
            if ($fileBaru && (! $fileBaru->isValid() || ! is_readable($fileBaru->getPathname()))) {
                $errors["catatan_file.$aspek"] = 'File bukti untuk aspek ' . OfficialEvaluation::LABELS[$aspek] . ' gagal terunggah. Pilih ulang file-nya (maks. 5 MB), lalu simpan lagi.';

                continue;
            }

            $adaFileBaru = $request->hasFile("catatan_file.$aspek");
            $adaFileLama = $existing->get($aspek)?->file_path && ! $request->input("hapus_file.$aspek");

            if ($text === '' && ! $adaFileBaru && ! $adaFileLama) {
                $errors["catatan.$aspek"] = 'Isi catatan atau unggah file bukti untuk aspek ' . OfficialEvaluation::LABELS[$aspek] . '.';
            }
        }

        return $errors ? back()->withErrors($errors)->withInput() : null;
    }

    /**
     * Simpan catatan per aspek. File baru menggantikan file lama; centang
     * "hapus file" menghapus file lama. Aspek tanpa teks & file dihapus.
     */
    private function saveEvaluationNotes(Request $request, OfficialEvaluation $evaluation): void
    {
        foreach (array_keys(OfficialEvaluation::WEIGHTS) as $aspek) {
            $text = trim((string) $request->input("catatan.$aspek", ''));
            $file = $request->file("catatan_file.$aspek");
            $hapus = (bool) $request->input("hapus_file.$aspek");

            $note = $evaluation->notes()->where('aspek', $aspek)->first();
            $path = $note?->file_path;
            $name = $note?->file_name;

            if (($file || $hapus) && $path) {
                Storage::disk('private')->delete($path);
                $path = $name = null;
            }

            if ($file) {
                // Baca lewat getPathname() (bukan getRealPath() yang dipakai ->store())
                // supaya tidak error "Path cannot be empty" di lingkungan tertentu (mis. Windows).
                $path = 'official-evaluation-notes/' . $evaluation->id . '/' . $file->hashName();
                $handle = fopen($file->getPathname(), 'r');
                Storage::disk('private')->put($path, $handle);
                fclose($handle);
                $name = $file->getClientOriginalName();
            }

            if ($text === '' && ! $path) {
                $note?->delete();

                continue;
            }

            $evaluation->notes()->updateOrCreate(
                ['aspek' => $aspek],
                ['catatan' => $text !== '' ? $text : null, 'file_path' => $path, 'file_name' => $name]
            );
        }
    }

    /**
     * Buka file bukti catatan penilaian pejabat. Hanya HRD dan pejabat.
     */
    public function catatanFile(\App\Models\OfficialEvaluationNote $note)
    {
        if (! in_array(Auth::user()->role, ['hrd', 'pejabat'], true)) {
            abort(403);
        }

        if (! $note->file_path || ! Storage::disk('private')->exists($note->file_path)) {
            abort(404);
        }

        return Storage::disk('private')->response($note->file_path, $note->file_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateOfficialEvaluation(Request $request, $id)
    {
        $pejabat = User::where('role', 'pejabat')->findOrFail($id);

        if ($pejabat->supervisor_id !== Auth::id()) {
            abort(403, 'Anda bukan atasan yang ditugaskan untuk menilai pejabat ini.');
        }

        // Dibatasi ke tahun berjalan supaya yang diedit selalu penilaian
        // tahun ini, bukan tidak sengaja menimpa baris histori tahun lalu.
        $evaluation = OfficialEvaluation::where('official_id', $pejabat->id)
            ->where('supervisor_id', Auth::id())
            ->tahunAktif()
            ->latest()
            ->first();

        if (! $evaluation) {
            return back()->with('error', 'Penilaian belum pernah dibuat untuk pejabat ini pada tahun ini.');
        }

        // Begitu pejabat yang dinilai sudah tanda tangan (menanggapi &
        // menandatangani penilaiannya sendiri, lihat
        // OfficialController::respondEvaluation), nilai tidak boleh
        // diubah lagi - sama pola-nya seperti OfficialController::
        // updateEvaluation() yang mengunci penilaian pegawai begitu
        // atasan pejabat sudah mengirim tanggapan.
        if ($evaluation->employee_signature) {
            return back()->with(
                'error',
                'Nilai tidak dapat diubah karena pejabat yang dinilai sudah menandatangani penilaian ini.'
            );
        }

        [$validated, $recommendationValue, $kenaikanGajiAmount, $promosiKeterangan, $demosiKeterangan, $mutasiKeterangan, $error] = $this->validateOfficialEvaluationInput($request, $pejabat, signatureRequired: false);

        if ($error) {
            return $error;
        }

        if ($notesError = $this->missingNotesError($request, $evaluation)) {
            return $notesError;
        }

        // Tanda tangan sudah diisi otomatis dari tanda tangan akun saat
        // penilaian ini pertama kali dibuat (lihat evaluate() di bawah) -
        // pada edit ini tidak perlu digambar/diganti lagi, cukup
        // dipertahankan apa adanya.
        $signaturePath = $evaluation->signature;

        $score = OfficialEvaluation::calculateScore($validated);

        // "teguran" hanya diisi kalau atasan memilih "Pernah" pada
        // pertanyaan apakah pejabat ini pernah ditegur. Kalau "Pernah"
        // dipilih tapi keterangan dikosongkan, tetap simpan penanda
        // "Pernah" supaya informasinya tidak hilang.
        $teguranPernah = $validated['teguran_pernah'] ?? 'tidak';
        $teguranValue = $teguranPernah === 'ya'
            ? (trim((string) ($validated['teguran'] ?? '')) !== '' ? trim($validated['teguran']) : 'Pernah')
            : null;

        $evaluation->update([
            'kepemimpinan'                                      => $validated['kepemimpinan'],
            'kemampuan_merencanakan_mengoordinasikan'            => $validated['kemampuan_merencanakan_mengoordinasikan'],
            'kemampuan_analisa_evaluasi_pengambilan_keputusan'   => $validated['kemampuan_analisa_evaluasi_pengambilan_keputusan'],
            'kemampuan_memotivasi_aplikasi_manajemen'            => $validated['kemampuan_memotivasi_aplikasi_manajemen'],
            'tanggung_jawab_manajemen'                           => $validated['tanggung_jawab_manajemen'],
            'kerjasama'                                          => $validated['kerjasama'],
            'prakarsa'                                           => $validated['prakarsa'],
            'integritas'                                         => $validated['integritas'],
            'pengetahuan_teknik_operasi'                         => $validated['pengetahuan_teknik_operasi'],
            'score'                                              => $score,
            'rubrik_versi'                                       => 'skala100',
            'feedback'                                           => $validated['feedback'],
            'teguran'                                            => $teguranValue,
            'recommendation'                                     => $recommendationValue,
            'kenaikan_gaji_amount'                               => $kenaikanGajiAmount,
            'promosi_keterangan'                                 => $promosiKeterangan,
            'demosi_keterangan'                                  => $demosiKeterangan,
                'mutasi_keterangan'                                  => $mutasiKeterangan,
            'signature'                                          => $signaturePath,
        ]);

        $this->saveEvaluationNotes($request, $evaluation);

        return back()->with('success', 'Penilaian berhasil diperbarui. Nilai akhir: ' . $score);
    }

    /**
     * Toggle checklist "sudah bertemu & evaluasi" milik ATASAN (Penilai
     * pejabat, users.supervisor_id pejabat ini) untuk pejabat yang
     * dinilainya. Versi pejabat dari
     * OfficialController::toggleChecklistPertemuanPegawai(). Boleh
     * dibatalkan kapan saja, TAPI baru boleh MULAI DICENTANG setelah
     * Atasan Penilai (OfficialSupervisorFeedback) sudah mengisi
     * tanggapannya untuk pejabat ini - lihat
     * User::checklistPertemuanPejabatBolehDiisi(). Setiap kali DICENTANG
     * WAJIB disertai selfie langsung dari kamera perangkat.
     */
    public function toggleChecklistPertemuanPejabat(Request $request, $id)
    {
        $pejabat = User::where('role', 'pejabat')->findOrFail($id);

        if ((int) $pejabat->supervisor_id !== Auth::id()) {
            abort(403, 'Anda bukan Atasan yang ditugaskan untuk menilai pejabat ini.');
        }

        // Tambahan: sama seperti OfficialController::toggleChecklistPertemuanSaya()
        // - checklist milik ATASAN ini juga terkunci begitu HRD sudah
        // menandatangani penilaian pejabat tsb.
        if ($pejabat->hrdSudahMenandatanganiPenilaianPejabat()) {
            return back()->with(
                'error',
                'Checklist pertemuan & evaluasi tidak bisa diubah lagi karena penilaian ini sudah ditanda-tangani HRD.'
            );
        }

        if ($pejabat->atasanSudahKonfirmasiPertemuan()) {
            $this->deleteChecklistEvidence($pejabat->atasan_konfirmasi_pertemuan_selfie);

            $pejabat->update([
                'atasan_konfirmasi_pertemuan_at' => null,
                'atasan_konfirmasi_pertemuan_selfie' => null,
                'atasan_konfirmasi_pertemuan_evidence_type' => null,
                'atasan_konfirmasi_pertemuan_metode' => null,
                'atasan_konfirmasi_pertemuan_kode' => null,
                'atasan_konfirmasi_pertemuan_tahun' => null,
            ]);

            return back()->with('success', 'Checklist pertemuan & evaluasi dibatalkan.');
        }

        if (! $pejabat->checklistPertemuanPejabatBolehDiisi()) {
            return back()->with(
                'error',
                'Checklist pertemuan & evaluasi belum bisa dicentang. Tanggapan dari Atasan Penilai untuk pejabat ini belum diselesaikan.'
            );
        }

        // Metode Offline: ATASAN tidak mengetik kode, cukup menekan
        // "Sudah Bertemu" untuk kode yang sudah dibuat HRD - lihat
        // OfficialController::toggleChecklistPertemuanPegawai().
        if ($request->input('evidence_type') === 'kode') {
            $tahun = \App\Support\ActivePeriod::year();

            $kodeRecord = \App\Models\MeetingCode::confirmByIssuer(
                $pejabat,
                $request->user(),
                \App\Models\MeetingCode::CONTEXT_PEJABAT,
                $tahun
            );

            $this->deleteChecklistEvidence($pejabat->atasan_konfirmasi_pertemuan_selfie);

            $pejabat->update([
                'atasan_konfirmasi_pertemuan_at' => now(),
                'atasan_konfirmasi_pertemuan_selfie' => null,
                'atasan_konfirmasi_pertemuan_evidence_type' => 'kode',
                'atasan_konfirmasi_pertemuan_metode' => null,
                'atasan_konfirmasi_pertemuan_kode' => $kodeRecord->code,
                'atasan_konfirmasi_pertemuan_tahun' => $tahun,
            ]);

            app(NotificationTriggerService::class)
                ->triggerSiapTandaTanganHrdPejabatJikaPerlu($pejabat);

            return back()->with('success', 'Checklist pertemuan & evaluasi berhasil dicentang.');
        }

        [$selfiePath, $evidenceType, $meetingMethod, $meetingCode] = $this->resolveChecklistEvidence($request, 'atasan', $pejabat->id);

        $this->deleteChecklistEvidence($pejabat->atasan_konfirmasi_pertemuan_selfie);

        $pejabat->update([
            'atasan_konfirmasi_pertemuan_at' => now(),
            'atasan_konfirmasi_pertemuan_selfie' => $selfiePath,
            'atasan_konfirmasi_pertemuan_evidence_type' => $evidenceType,
            'atasan_konfirmasi_pertemuan_metode' => $meetingMethod,
            'atasan_konfirmasi_pertemuan_kode' => null,
            'atasan_konfirmasi_pertemuan_tahun' => now()->year,
        ]);

        // Kalau checklist PEJABAT sudah lebih dulu lengkap, checklist
        // ATASAN barusan ini yang melengkapi syarat - beri tahu HRD.
        app(NotificationTriggerService::class)
            ->triggerSiapTandaTanganHrdPejabatJikaPerlu($pejabat);

        return back()->with('success', 'Checklist pertemuan & evaluasi berhasil dicentang.');
    }

    /**
     * ATASAN menekan "Minta Kode" untuk pejabat ini - versi pejabat
     * dari OfficialController::requestMeetingCodePegawai(). Permintaan
     * langsung muncul di halaman "Permintaan Kode" HRD untuk
     * di-generate. Lihat App\Models\MeetingCode untuk alur lengkapnya.
     */
    public function requestMeetingCodePejabat(Request $request, $id)
    {
        $pejabat = User::where('role', 'pejabat')->findOrFail($id);

        if ((int) $pejabat->supervisor_id !== Auth::id()) {
            abort(403, 'Anda bukan Atasan yang ditugaskan untuk menilai pejabat ini.');
        }

        if ($pejabat->hrdSudahMenandatanganiPenilaianPejabat()) {
            return back()->with(
                'error',
                'Kode pertemuan tidak bisa diminta karena penilaian ini sudah ditanda-tangani HRD.'
            );
        }

        if ($pejabat->atasanSudahKonfirmasiPertemuan()) {
            return back()->with(
                'error',
                'Checklist pertemuan untuk pejabat ini sudah tercentang. Batalkan dulu kalau ingin mengulang.'
            );
        }

        if (! $pejabat->checklistPertemuanPejabatBolehDiisi()) {
            return back()->with(
                'error',
                'Kode pertemuan belum bisa diminta. Tanggapan dari Atasan Penilai untuk pejabat ini belum diselesaikan.'
            );
        }

        \App\Models\MeetingCode::request(
            $pejabat,
            $request->user(),
            \App\Models\MeetingCode::CONTEXT_PEJABAT,
            \App\Support\ActivePeriod::year()
        );

        return back()->with(
            'success',
            'Kode pertemuan sudah dibuat dan tampil di dashboard Anda dan pejabat. Setelah bertemu, kalian berdua menekan "Sudah Bertemu" (kode berlaku ' . \App\Models\MeetingCode::VALID_MINUTES . ' menit).'
        );
    }

    /**
     * Halaman "Atur Korelasi" untuk PEJABAT binaan: ATASAN (users.
     * supervisor_id pejabat ini) menentukan pegawai/pejabat mana saja yang
     * menjadi KORELASI pejabat tsb, yaitu yang MEMBERI tanggapan
     * kepadanya - versi pejabat dari OfficialController::korelasi().
     * Pejabat yang dicentang melihat pejabat ini di "Beri Tanggapan ke
     * Pejabat Lain" - lihat OfficialController::index() & feedback().
     */
    public function korelasi($id)
    {
        $pejabat = $this->atasanOfPejabat($id);

        return $this->renderKorelasiPage(
            $pejabat,
            'pejabat',
            route('supervisor.official.korelasi.update', $pejabat->id),
            route('supervisor.official.korelasi.reset', $pejabat->id),
            ['tanggapan_delete_url' => route('supervisor.official.korelasi.tanggapan.destroy', [$pejabat->id, '__ID__'])]
        );
    }

    /**
     * Reset korelasi pejabat $id ke 0 - lihat
     * Concerns\ManagesKorelasi::performKorelasiReset().
     */
    public function resetKorelasi(Request $request, $id)
    {
        $pejabat = $this->atasanOfPejabat($id);

        return $this->performKorelasiReset($request, $pejabat, 'pejabat', route('supervisor.official.korelasi', $pejabat->id));
    }

    public function updateKorelasi(Request $request, $id)
    {
        $pejabat = $this->atasanOfPejabat($id);

        return $this->saveKorelasi(
            $request,
            $pejabat,
            'pejabat',
            route('supervisor.official.korelasi', $pejabat->id)
        );
    }

    /**
     * Hapus SATU tanggapan korelasi pejabat $id (hanya tanggapannya) - lihat
     * Concerns\ManagesKorelasi::deleteKorelasiTanggapan().
     */
    public function destroyKorelasiTanggapan(Request $request, $id, $reviewer)
    {
        $pejabat = $this->atasanOfPejabat($id);

        return $this->deleteKorelasiTanggapan($pejabat, 'pejabat', (int) $reviewer, route('supervisor.official.korelasi', $pejabat->id));
    }

    private function atasanOfPejabat($id): User
    {
        $pejabat = User::where('role', 'pejabat')->findOrFail($id);

        if ((int) $pejabat->supervisor_id !== Auth::id()) {
            abort(403, 'Anda bukan Atasan yang ditugaskan untuk menilai pejabat ini.');
        }

        return $pejabat;
    }

    /**
     * Validasi input form penilaian pejabat, dipakai bersama oleh
     * evaluateOfficial() dan updateOfficialEvaluation().
     */
    private function validateOfficialEvaluationInput(Request $request, User $pejabat, bool $signatureRequired = true): array
    {
        $validated = $request->validate([
            'kepemimpinan'                                      => 'required|integer|between:35,100',
            'kemampuan_merencanakan_mengoordinasikan'            => 'required|integer|between:35,100',
            'kemampuan_analisa_evaluasi_pengambilan_keputusan'   => 'required|integer|between:35,100',
            'kemampuan_memotivasi_aplikasi_manajemen'            => 'required|integer|between:35,100',
            'tanggung_jawab_manajemen'                           => 'required|integer|between:35,100',
            'kerjasama'                                          => 'required|integer|between:35,100',
            'prakarsa'                                           => 'required|integer|between:35,100',
            'integritas'                                         => 'required|integer|between:35,100',
            'pengetahuan_teknik_operasi'                         => 'required|integer|between:35,100',
            'feedback'                                           => 'required|string|min:10',
            'teguran_pernah'                                     => 'nullable|in:tidak,ya',
            'teguran'                                            => 'nullable|string|max:1000',
            'recommendation'                                     => 'nullable|array',
            // Catatan per aspek: teks dan/atau satu file bukti (salah satu wajib).
            'catatan'                                            => 'nullable|array',
            'catatan.*'                                          => 'nullable|string|max:2000',
            'catatan_file'                                       => 'nullable|array',
            'catatan_file.*'                                     => 'nullable|file|max:5120|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx',
            'hapus_file'                                         => 'nullable|array',
            'recommendation.*'                                   => 'in:' . implode(',', array_keys(OfficialEvaluation::RECOMMENDATIONS)),
            // 'integer', bukan 'numeric' - is_numeric() PHP tetap
            // menganggap valid notasi ilmiah seperti "1e5", jadi validasi
            // bisa ketembus kalau client-side JS dimatikan/diakali.
            'kenaikan_gaji_amount'                               => 'nullable|integer|min:1',
            'promosi_keterangan'                                 => 'nullable|string|max:255',
            'demosi_keterangan'                                  => 'nullable|string|max:255',
            'mutasi_keterangan'                                   => 'nullable|string|max:255',
            // Tanda tangan tidak lagi dikirim dari form (lihat
            // App\Support\AccountSignature) - kolom ini dibiarkan nullable
            // untuk kompatibilitas, keberadaan tanda tangan akun dicek
            // terpisah lewat Auth::user()->hasSavedSignature().
            'signature'                                          => 'nullable|string',
        ]);

        $recommendations = $validated['recommendation'] ?? [];

        // Promosi dan Demosi saling bertolak belakang, tidak boleh
        // dipilih bersamaan dalam satu rekomendasi.
        if (in_array('promosi', $recommendations, true) && in_array('demosi', $recommendations, true)) {
            $error = back()
                ->withErrors(['recommendation' => 'Rekomendasi Promosi dan Demosi tidak bisa dipilih bersamaan.'])
                ->withInput();

            return [$validated, null, null, null, null, null, $error];
        }

        // "Kontrak Dagsap ke Tetap" hanya boleh diajukan kalau status
        // kontrak pejabat ini SAAT INI memang sudah Kontrak Dagsap.
        if (in_array('kontrak_dagsap_ke_tetap', $recommendations, true) && ! $pejabat->isEligibleForDagsapTetap()) {
            $error = back()
                ->withErrors(['recommendation' => 'Rekomendasi "Kontrak Dagsap ke Tetap" tidak bisa diajukan karena status pejabat ini bukan Kontrak Dagsap (masih PHL atau Kontrak OS).'])
                ->withInput();

            return [$validated, null, null, null, null, null, $error];
        }

        if (in_array('kenaikan_gaji', $recommendations, true) && empty($validated['kenaikan_gaji_amount'])) {
            $error = back()
                ->withErrors(['kenaikan_gaji_amount' => 'Nominal kenaikan gaji wajib diisi.'])
                ->withInput();

            return [$validated, null, null, null, null, null, $error];
        }

        // Kalau rekomendasi "Promosi" dicentang, keterangan tujuan promosi wajib diisi.
        if (in_array('promosi', $recommendations, true) && empty(trim((string) ($validated['promosi_keterangan'] ?? '')))) {
            $error = back()
                ->withErrors(['promosi_keterangan' => 'Keterangan tujuan promosi wajib diisi (mis. jabatan/posisi tujuan).'])
                ->withInput();

            return [$validated, null, null, null, null, null, $error];
        }

        // Kalau rekomendasi "Demosi" dicentang, keterangan tujuan demosi wajib diisi.
        if (in_array('demosi', $recommendations, true) && empty(trim((string) ($validated['demosi_keterangan'] ?? '')))) {
            $error = back()
                ->withErrors(['demosi_keterangan' => 'Keterangan tujuan demosi wajib diisi (mis. jabatan/posisi tujuan).'])
                ->withInput();

            return [$validated, null, null, null, null, null, $error];
        }

        // Kalau rekomendasi "Mutasi" dicentang, keterangan tujuan mutasi wajib diisi.
        if (in_array('mutasi', $recommendations, true) && empty(trim((string) ($validated['mutasi_keterangan'] ?? '')))) {
            $error = back()
                ->withErrors(['mutasi_keterangan' => 'Keterangan tujuan mutasi wajib diisi (mis. posisi/unit kerja tujuan).'])
                ->withInput();

            return [$validated, null, null, null, null, null, $error];
        }

        $recommendationValue = empty($recommendations) ? 'tidak_ada' : implode(',', $recommendations);
        $kenaikanGajiAmount = in_array('kenaikan_gaji', $recommendations, true)
            ? (int) $validated['kenaikan_gaji_amount']
            : null;
        $promosiKeterangan = in_array('promosi', $recommendations, true)
            ? trim($validated['promosi_keterangan'])
            : null;
        $demosiKeterangan = in_array('demosi', $recommendations, true)
            ? trim($validated['demosi_keterangan'])
            : null;
        $mutasiKeterangan = in_array('mutasi', $recommendations, true)
            ? trim($validated['mutasi_keterangan'])
            : null;

        return [$validated, $recommendationValue, $kenaikanGajiAmount, $promosiKeterangan, $demosiKeterangan, $mutasiKeterangan, null];
    }
}