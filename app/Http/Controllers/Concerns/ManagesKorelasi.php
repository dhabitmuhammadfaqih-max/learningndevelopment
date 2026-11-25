<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AuditLog;
use App\Models\Evaluation;
use App\Models\FcmNotificationLog;
use App\Models\Feedback;
use App\Models\KorelasiAssignment;
use App\Models\OfficialEvaluation;
use App\Models\User;
use App\Support\AuditLogger;
use App\Services\NotificationTriggerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Logika bersama halaman "Atur Korelasi": PENILAI/ATASAN menentukan
 * siapa saja yang menjadi KORELASI satu akun binaannya, yaitu yang
 * MEMBERI TANGGAPAN kepada akun binaan itu
 * (App\Models\KorelasiAssignment: reviewer_id = pemberi tanggapan,
 * target_id = akun binaan yang ditanggapi).
 *
 * Dipakai oleh:
 * - OfficialController::korelasi()/updateKorelasi() - Penilai atur
 *   korelasi PEGAWAI binaannya (rekan sesama pegawai).
 * - SupervisorController::korelasi()/updateKorelasi() - Atasan atur
 *   korelasi PEJABAT binaannya (pejabat lain).
 *
 * $targetRole ('pegawai' | 'pejabat') = role akun yang DIATUR (menentukan
 * syarat minimal korelasi). Kandidat korelasi TIDAK dibatasi satu role:
 * pegawai boleh dipilih menjadi korelasi pejabat, dan pejabat boleh
 * dipilih menjadi korelasi pegawai (lihat KORELASI_ROLES).
 */
trait ManagesKorelasi
{
    /**
     * Role yang boleh dipilih sebagai korelasi (pemberi tanggapan),
     * apapun role akun yang diatur.
     */
    protected const KORELASI_ROLES = ['pegawai', 'pejabat'];

    /**
     * Jumlah minimal korelasi (pemberi tanggapan) yang harus dipilih:
     * - PEGAWAI  : User::MIN_TANGGAPAN_KORELASI (1), kecuali akun SPG
     *              (korelasi opsional).
     * - PEJABAT  : User::MIN_TANGGAPAN_KORELASI_PEJABAT (1).
     * Sama dengan syarat tanggapan yang harus diterima sebelum boleh
     * dinilai. Dibatasi jumlah kandidat yang ada supaya syarat tidak
     * mustahil dipenuhi.
     */
    protected function minKorelasiFor(User $subject, string $targetRole): int
    {
        if ($targetRole === 'pejabat') {
            $min = User::MIN_TANGGAPAN_KORELASI_PEJABAT;
        } elseif (! $subject->is_spg) {
            $min = User::MIN_TANGGAPAN_KORELASI;
        } else {
            return 0;
        }

        $pool = User::whereIn('role', self::KORELASI_ROLES)
            ->where('id', '!=', $subject->id)
            ->count();

        return min($min, $pool);
    }

    /**
     * $opts['tanggapan_delete_url'] (opsional): URL DELETE per-tanggapan dengan
     * placeholder __ID__ (= id pemberi tanggapan). Kalau diisi, halaman juga
     * menampilkan daftar tanggapan yang sudah masuk + tombol Hapus - fitur
     * khusus Penilai/Atasan (hanya hapus tanggapan, tanpa edit).
     */
    protected function renderKorelasiPage(User $subject, string $targetRole, string $formAction, ?string $resetAction = null, array $opts = [])
    {
        // Korelasi yang sudah dipilih = orang-orang yang akan memberi
        // tanggapan KE $subject.
        $selectedIds = KorelasiAssignment::where('target_id', $subject->id)
            ->pluck('reviewer_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        // Yang SUDAH pernah memberi tanggapan ke $subject dikunci di
        // halaman (tidak bisa di-uncheck) supaya daftar tidak
        // bertentangan dengan tanggapan yang sudah terkirim.
        $givenIds = Feedback::where('employee_id', $subject->id)
            ->pluck('reviewer_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $candidates = User::whereIn('role', self::KORELASI_ROLES)
            ->where('id', '!=', $subject->id)
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'role', 'jabatan', 'unit_kerja'])
            ->map(fn ($u) => [
                'id'     => (int) $u->id,
                'name'   => $u->name,
                'role'   => $u->role,
                'sub'    => trim(($u->jabatan ?: '') . ($u->jabatan && $u->unit_kerja ? ' · ' : '') . ($u->unit_kerja ?: '')),
                'unit'   => $u->unit_kerja ?: 'Tanpa Unit',
                'locked' => in_array((int) $u->id, $givenIds, true),
            ])
            ->values();

        $units = $candidates->pluck('unit')->unique()->sort()->values();
        $employee = $subject;
        $targetLabel = 'pegawai/pejabat';
        $minKorelasi = $this->minKorelasiFor($subject, $targetRole);

        // Data untuk kartu "Reset korelasi ke 0" (lihat performKorelasiReset()).
        $assignedCount = count($selectedIds);
        $tanggapanCount = count($givenIds);
        $sudahDinilai = $this->korelasiSudahDinilai($subject, $targetRole);

        $tanggapanDeleteUrl = $opts['tanggapan_delete_url'] ?? null;
        $tanggapanRows = collect();
        $tanggapanTerkunci = false;

        if ($tanggapanDeleteUrl) {
            $tanggapanTerkunci = $this->tanggapanKorelasiTerkunci($subject, $targetRole);

            $tanggapanRows = Feedback::where('employee_id', $subject->id)
                ->with('reviewer:id,name,role,unit_kerja')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn ($f) => [
                    'reviewer_id' => (int) $f->reviewer_id,
                    'name'        => $f->reviewer?->name ?? '(akun sudah dihapus)',
                    'role'        => $f->reviewer?->role,
                    'unit'        => $f->reviewer?->unit_kerja,
                    'excerpt'     => Str::limit((string) $f->feedback, 200),
                    'at'          => $f->created_at,
                ]);
        }

        return view('official.korelasi', compact(
            'employee', 'candidates', 'selectedIds', 'units', 'formAction', 'targetLabel', 'minKorelasi',
            'resetAction', 'assignedCount', 'tanggapanCount', 'sudahDinilai',
            'tanggapanDeleteUrl', 'tanggapanRows', 'tanggapanTerkunci'
        ));
    }

    /**
     * RESET korelasi $subject ke 0.
     *
     * Dua mode, dipilih lewat checkbox "hapus_tanggapan":
     *
     * 1. Tanpa checkbox (default): semua penunjukan korelasi yang BELUM
     *    memberi tanggapan dicabut. Yang sudah menanggapi tetap tinggal -
     *    aturan lama "tanggapan yang sudah dikirim tidak bisa dicabut"
     *    tetap berlaku, jadi hasilnya belum tentu 0.
     * 2. Dengan checkbox: SEMUA penunjukan dan SEMUA tanggapan yang sudah
     *    masuk dihapus permanen -> korelasi benar-benar 0. Ditolak kalau
     *    $subject sudah punya penilaian (Evaluation / OfficialEvaluation),
     *    karena tanggapan itu sudah menjadi bagian dari penilaian/laporan.
     *
     * Reset TIDAK memeriksa minimal korelasi (itu memang tujuannya); setelah
     * reset, penilai perlu menunjuk ulang sebelum $subject siap dinilai.
     * Dicatat di Audit Log karena penghapusan massal lewat query builder
     * tidak melewati audit otomatis per-model.
     */
    protected function performKorelasiReset(Request $request, User $subject, string $targetRole, string $redirectUrl)
    {
        $hapusTanggapan = $request->boolean('hapus_tanggapan');

        if ($hapusTanggapan && $this->korelasiSudahDinilai($subject, $targetRole)) {
            return back()->withErrors([
                'reset' => $subject->name . ' sudah memiliki penilaian, jadi tanggapan korelasinya tidak bisa dihapus. '
                    . 'Kamu masih bisa mereset penunjukan korelasi yang belum menanggapi (tanpa mencentang hapus tanggapan).',
            ]);
        }

        $givenIds = Feedback::where('employee_id', $subject->id)
            ->pluck('reviewer_id')
            ->map(fn ($v) => (int) $v);

        $assignedCount = KorelasiAssignment::where('target_id', $subject->id)->count();

        $removableAssignments = KorelasiAssignment::where('target_id', $subject->id)
            ->when(! $hapusTanggapan, fn ($q) => $q->whereNotIn('reviewer_id', $givenIds));

        $dicabutIds = (clone $removableAssignments)->pluck('reviewer_id');
        $tanggapanDihapus = $hapusTanggapan ? $givenIds->count() : 0;

        if ($dicabutIds->isEmpty() && $tanggapanDihapus === 0) {
            return back()->with(
                'success',
                $assignedCount === 0 && $givenIds->isEmpty()
                    ? 'Korelasi ' . $subject->name . ' sudah 0.'
                    : 'Tidak ada yang bisa direset: sisa korelasi sudah memberi tanggapan. Centang "hapus tanggapan" kalau memang ingin menghapusnya.'
            );
        }

        DB::transaction(function () use ($subject, $hapusTanggapan, $removableAssignments, $dicabutIds) {
            if ($hapusTanggapan) {
                Feedback::where('employee_id', $subject->id)->delete();
            }

            $removableAssignments->delete();

            // Penunjukan yang dicabut -> hapus log notifikasinya supaya kalau
            // ditunjuk lagi nanti, notifikasi tetap terkirim (sama seperti saveKorelasi()).
            if ($dicabutIds->isNotEmpty()) {
                FcmNotificationLog::where('employee_id', $subject->id)
                    ->where('notification_type', FcmNotificationLog::TYPE_DITUNJUK_KORELASI)
                    ->whereIn('supervisor_id', $dicabutIds)
                    ->delete();
            }

            // Tanggapan hilang -> status "siap dinilai" ikut gugur. Hapus log
            // notifikasinya supaya Penilai/Atasan diberi tahu lagi kalau
            // nanti syaratnya terpenuhi ulang.
            if ($hapusTanggapan) {
                FcmNotificationLog::where('employee_id', $subject->id)
                    ->whereIn('notification_type', [
                        FcmNotificationLog::TYPE_SIAP_DINILAI_PENILAI,
                        FcmNotificationLog::TYPE_SIAP_DINILAI_PENILAI_PEJABAT,
                    ])
                    ->delete();
            }
        });

        AuditLogger::log(
            AuditLog::EVENT_DELETED,
            'Mereset korelasi ' . $subject->name . ' ke 0 (' . $dicabutIds->count() . ' penunjukan dicabut'
                . ($hapusTanggapan ? ', ' . $tanggapanDihapus . ' tanggapan dihapus' : '') . ')',
            ['meta' => [
                'target_id'          => $subject->id,
                'penunjukan_dicabut' => $dicabutIds->count(),
                'tanggapan_dihapus'  => $tanggapanDihapus,
                'hapus_tanggapan'    => $hapusTanggapan,
            ]]
        );

        $sisa = KorelasiAssignment::where('target_id', $subject->id)->count();

        return redirect($redirectUrl)->with(
            'success',
            'Korelasi ' . $subject->name . ' direset. '
                . ($sisa === 0
                    ? 'Sekarang 0 korelasi; tunjuk ulang kalau perlu.'
                    : 'Tersisa ' . $sisa . ' korelasi yang sudah memberi tanggapan.')
        );
    }

    /**
     * Gabungan korelasi yang DITUNJUK ($employee) dan korelasi yang SUDAH
     * menanggapi (jaga-jaga ada tanggapan lama tanpa baris penunjukan),
     * masing-masing dengan status tanggapannya.
     *
     * Urutan: yang belum menanggapi di atas (itu yang perlu diingatkan),
     * lalu yang sudah, masing-masing urut nama.
     */
    protected function korelasiStatusList(User $employee, $peerFeedbacks)
    {
        $assigned = KorelasiAssignment::where('target_id', $employee->id)->get()->keyBy('reviewer_id');
        $responded = $peerFeedbacks->keyBy('reviewer_id');

        $reviewerIds = $assigned->keys()->merge($responded->keys())->unique()->values();

        $reviewers = User::whereIn('id', $reviewerIds)
            ->get(['id', 'name', 'role', 'unit_kerja', 'jabatan'])
            ->keyBy('id');

        return $reviewerIds
            ->filter(fn ($id) => $reviewers->has($id))
            ->map(fn ($id) => [
                'reviewer'     => $reviewers[$id],
                'sudah'        => $responded->has($id),
                'tanggapan_at' => $responded->get($id)?->created_at,
                'ditunjuk_at'  => $assigned->get($id)?->created_at,
            ])
            ->sortBy(fn ($row) => [$row['sudah'] ? 1 : 0, mb_strtolower($row['reviewer']->name)])
            ->values();
    }

    /** Sudah punya penilaian apa pun? (dasar untuk melindungi tanggapan saat reset). */
    protected function korelasiSudahDinilai(User $subject, string $targetRole): bool
    {
        return $targetRole === 'pejabat'
            ? OfficialEvaluation::where('official_id', $subject->id)->exists()
            : Evaluation::where('employee_id', $subject->id)->exists();
    }

    /**
     * Simpan daftar korelasi (pemberi tanggapan) untuk $subject. Daftar
     * lama DIGANTI dengan yang dikirim, kecuali orang yang sudah pernah
     * memberi tanggapan ke $subject - itu selalu dipertahankan.
     */
    protected function saveKorelasi(Request $request, User $subject, string $targetRole, string $redirectUrl)
    {
        $validated = $request->validate([
            'targets'   => 'nullable|array',
            'targets.*' => 'integer|distinct',
        ]);

        $requested = collect($validated['targets'] ?? [])->map(fn ($v) => (int) $v);

        // Pegawai MAUPUN pejabat valid (selain diri sendiri).
        $validIds = User::whereIn('role', self::KORELASI_ROLES)
            ->where('id', '!=', $subject->id)
            ->whereIn('id', $requested)
            ->pluck('id')
            ->map(fn ($v) => (int) $v);

        $lockedIds = Feedback::where('employee_id', $subject->id)
            ->pluck('reviewer_id')
            ->map(fn ($v) => (int) $v);

        $finalIds = $validIds->merge($lockedIds)->unique()->values();

        // Penilai wajib menunjuk minimal 1 korelasi untuk pegawai (kecuali
        // SPG) - lihat minKorelasiFor().
        $minKorelasi = $this->minKorelasiFor($subject, $targetRole);
        if ($finalIds->count() < $minKorelasi) {
            return back()
                ->withErrors([
                    'targets' => 'Korelasi untuk ' . $subject->name . ' minimal ' . $minKorelasi
                        . ' orang. Saat ini baru ' . $finalIds->count() . ' yang dipilih.',
                ])
                ->withInput();
        }

        $baruDitunjuk = collect();

        DB::transaction(function () use ($subject, $finalIds, &$baruDitunjuk) {
            $dicabutIds = KorelasiAssignment::where('target_id', $subject->id)
                ->whereNotIn('reviewer_id', $finalIds)
                ->pluck('reviewer_id');

            KorelasiAssignment::where('target_id', $subject->id)
                ->whereNotIn('reviewer_id', $finalIds)
                ->delete();

            // Penunjukan yang dicabut -> hapus log notifikasinya supaya
            // kalau ditunjuk lagi nanti, notifikasi tetap terkirim.
            if ($dicabutIds->isNotEmpty()) {
                FcmNotificationLog::where('employee_id', $subject->id)
                    ->where('notification_type', FcmNotificationLog::TYPE_DITUNJUK_KORELASI)
                    ->whereIn('supervisor_id', $dicabutIds)
                    ->delete();
            }

            $existing = KorelasiAssignment::where('target_id', $subject->id)
                ->pluck('reviewer_id')
                ->map(fn ($v) => (int) $v);

            foreach ($finalIds->diff($existing) as $reviewerId) {
                KorelasiAssignment::create([
                    'reviewer_id' => $reviewerId,
                    'target_id'   => $subject->id,
                    'assigned_by' => Auth::id(),
                ]);

                $baruDitunjuk->push((int) $reviewerId);
            }
        });

        // Notifikasi ke korelasi yang BARU ditunjuk (di luar transaksi;
        // error notifikasi tidak boleh menggagalkan penyimpanan).
        if ($baruDitunjuk->isNotEmpty()) {
            $trigger = app(NotificationTriggerService::class);
            $penunjuk = Auth::user();

            User::whereIn('id', $baruDitunjuk)->get()->each(
                fn (User $reviewer) => $trigger->triggerDitunjukKorelasi($reviewer, $subject, $penunjuk)
            );
        }

        return redirect($redirectUrl)
            ->with('success', 'Korelasi untuk ' . $subject->name . ' disimpan (' . $finalIds->count() . ' orang).');
    }

    /**
     * Tanggapan korelasi tidak bisa dihapus Penilai/Atasan kalau HRD sudah
     * menandatangani penilaian $subject (sudah jadi bagian dokumen yang disahkan).
     */
    protected function tanggapanKorelasiTerkunci(User $subject, string $targetRole): bool
    {
        return $targetRole === 'pejabat'
            ? $subject->hrdSudahMenandatanganiPenilaianPejabat()
            : $subject->hrdSudahMenandatanganiPenilaian();
    }

    /**
     * Hapus SATU tanggapan korelasi ($reviewerId -> $subject). Hanya
     * tanggapannya; penunjukan korelasi (KorelasiAssignment) tetap, jadi
     * pemberi tanggapan bisa mengisi ulang dari dashboard-nya.
     */
    protected function deleteKorelasiTanggapan(User $subject, string $targetRole, int $reviewerId, string $redirectUrl)
    {
        $feedback = Feedback::where('employee_id', $subject->id)
            ->where('reviewer_id', $reviewerId)
            ->first();

        if (! $feedback) {
            return redirect($redirectUrl)->withErrors(['tanggapan' => 'Tanggapan tersebut tidak ditemukan (mungkin sudah dihapus).']);
        }

        if ($this->tanggapanKorelasiTerkunci($subject, $targetRole)) {
            return redirect($redirectUrl)->withErrors([
                'tanggapan' => 'Tanggapan tidak bisa dihapus karena penilaian ' . $subject->name . ' sudah ditanda-tangani HRD.',
            ]);
        }

        $namaPemberi = User::whereKey($reviewerId)->value('name') ?? 'pemberi tanggapan';

        // Lewat model supaya tercatat otomatis di Audit Log (trait Auditable).
        $feedback->delete();

        // Tanggapan berkurang -> status "siap dinilai" bisa gugur; hapus log
        // notifikasinya supaya diberi tahu lagi saat syaratnya terpenuhi ulang.
        FcmNotificationLog::where('employee_id', $subject->id)
            ->whereIn('notification_type', [
                FcmNotificationLog::TYPE_SIAP_DINILAI_PENILAI,
                FcmNotificationLog::TYPE_SIAP_DINILAI_PENILAI_PEJABAT,
            ])
            ->delete();

        return redirect($redirectUrl)->with(
            'success',
            'Tanggapan dari ' . $namaPemberi . ' untuk ' . $subject->name . ' dihapus. Penunjukan korelasinya tetap, jadi ia bisa menanggapi ulang.'
        );
    }
}