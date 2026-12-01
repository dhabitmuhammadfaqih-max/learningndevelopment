<?php

namespace App\Http\Controllers;

use App\Models\EvaluationEditRequest;
use App\Models\Notification;
use App\Models\User;
use App\Support\ActivePeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Permintaan mengubah tanggapan penilaian (Penilai / Atasan Penilai) yang
 * harus disetujui HRD dulu. Sisi pengaju: create()/store(). Sisi HRD:
 * index()/approve()/reject(). Lihat App\Models\EvaluationEditRequest.
 */
class EditRequestController extends Controller
{
    /* ------------------------------------------------------------------ */
    /* Sisi pengaju (Penilai / Atasan Penilai)                             */
    /* ------------------------------------------------------------------ */

    public function create(Request $request, string $type, int $subject)
    {
        [$cfg, $target, $subjectUser] = $this->authorizeRequester($type, $subject);

        $pending = EvaluationEditRequest::pendingFor($type, $target->id);
        $current = EvaluationEditRequest::snapshot($target, $type);

        $recsClass = $cfg['recs'];
        $selected = $current['recommendation'] === 'tidak_ada'
            ? []
            : array_values(array_filter(explode(',', (string) $current['recommendation'])));

        $hrdSigned = (new EvaluationEditRequest([
            'type' => $type, 'subject_id' => $subject, 'tahun' => $target->tahun,
        ]))->hrdSudahTandaTangan();

        return view('edit-requests.create', [
            'type'          => $type,
            'cfg'           => $cfg,
            'subjectUser'   => $subjectUser,
            'target'        => $target,
            'pending'       => $pending,
            'current'       => $current,
            'selected'      => $selected,
            'recommendations'    => $recsClass::RECOMMENDATIONS,
            'recommendationDesc' => $recsClass::RECOMMENDATION_DESCRIPTIONS,
            'hrdSigned'     => $hrdSigned,
            'backUrl'       => $this->backUrl($type, $subject),
        ]);
    }

    public function store(Request $request, string $type, int $subject)
    {
        [$cfg, $target, $subjectUser] = $this->authorizeRequester($type, $subject);

        if (EvaluationEditRequest::pendingFor($type, $target->id)) {
            return back()->with('error', 'Masih ada permintaan perubahan yang menunggu persetujuan HRD.');
        }

        $recsClass = $cfg['recs'];

        $rules = [
            'feedback'             => 'required|string|min:10',
            'recommendation'       => 'nullable|array',
            'recommendation.*'     => 'in:' . implode(',', array_keys($recsClass::RECOMMENDATIONS)),
            'kenaikan_gaji_amount' => 'nullable|integer|min:1',
            'promosi_keterangan'   => 'nullable|string|max:255',
            'demosi_keterangan'    => 'nullable|string|max:255',
            'mutasi_keterangan'    => 'nullable|string|max:255',
            'alasan'               => 'required|string|min:10|max:1000',
        ];
        if ($cfg['teguran']) {
            $rules['teguran_pernah'] = 'nullable|in:tidak,ya';
            $rules['teguran']        = 'nullable|string|max:1000';
        }

        $validated = $request->validate($rules);
        $recs = $validated['recommendation'] ?? [];
        $has = fn (string $code) => in_array($code, $recs, true);

        // Aturan bisnis yang sama dengan form penilaian / tanggapan biasa.
        if ($has('promosi') && $has('demosi')) {
            throw ValidationException::withMessages(['recommendation' => 'Rekomendasi Promosi dan Demosi tidak bisa dipilih bersamaan.']);
        }
        if ($has('kontrak_dagsap_ke_tetap') && ! $subjectUser->isEligibleForDagsapTetap()) {
            throw ValidationException::withMessages(['recommendation' => 'Rekomendasi "Kontrak Dagsap ke Tetap" tidak bisa diajukan karena status kontraknya bukan Kontrak Dagsap.']);
        }
        if ($has('kenaikan_gaji') && empty($validated['kenaikan_gaji_amount'])) {
            throw ValidationException::withMessages(['kenaikan_gaji_amount' => 'Nominal kenaikan gaji wajib diisi.']);
        }
        foreach (['promosi' => 'Promosi', 'demosi' => 'Demosi', 'mutasi' => 'Mutasi'] as $code => $label) {
            if ($has($code) && trim((string) ($validated["{$code}_keterangan"] ?? '')) === '') {
                throw ValidationException::withMessages(["{$code}_keterangan" => "Keterangan tujuan {$label} wajib diisi."]);
            }
        }

        $new = [
            'feedback'             => EvaluationEditRequest::normalize('feedback', $validated['feedback']),
            'recommendation'       => EvaluationEditRequest::normalize('recommendation', implode(',', $recs)),
            'kenaikan_gaji_amount' => $has('kenaikan_gaji')
                ? EvaluationEditRequest::normalize('kenaikan_gaji_amount', $validated['kenaikan_gaji_amount'])
                : null,
            'promosi_keterangan'   => $has('promosi') ? EvaluationEditRequest::normalize('promosi_keterangan', $validated['promosi_keterangan']) : null,
            'demosi_keterangan'    => $has('demosi') ? EvaluationEditRequest::normalize('demosi_keterangan', $validated['demosi_keterangan']) : null,
            'mutasi_keterangan'    => $has('mutasi') ? EvaluationEditRequest::normalize('mutasi_keterangan', $validated['mutasi_keterangan']) : null,
        ];

        if ($cfg['teguran']) {
            $pernah = ($validated['teguran_pernah'] ?? 'tidak') === 'ya';
            $ket = trim((string) ($validated['teguran'] ?? ''));
            // Sama seperti penyimpanan penilaian biasa: "Pernah" tanpa keterangan.
            $new['teguran'] = $pernah ? ($ket !== '' ? $ket : 'Pernah') : null;
        }

        // Urutkan sesuai fieldsFor() supaya perbandingan & tampilan konsisten.
        $new = array_replace(array_flip(EvaluationEditRequest::fieldsFor($type)), $new);

        $old = EvaluationEditRequest::snapshot($target, $type);

        if (EvaluationEditRequest::changedFields($old, $new) === []) {
            return back()->withInput()->with('error', 'Tidak ada yang berubah dari isi saat ini.');
        }

        $editRequest = EvaluationEditRequest::create([
            'type'         => $type,
            'target_id'    => $target->id,
            'requested_by' => Auth::id(),
            'subject_id'   => $subjectUser->id,
            'tahun'        => $target->tahun,
            'alasan'       => trim($validated['alasan']),
            'old_values'   => $old,
            'new_values'   => $new,
            'status'       => EvaluationEditRequest::STATUS_PENDING,
        ]);

        $this->notifyHrd($editRequest, $subjectUser);

        return redirect($this->backUrl($type, $subject))
            ->with('success', 'Permintaan perubahan sudah dikirim ke HRD. Data baru berubah setelah HRD menyetujui.');
    }

    /* ------------------------------------------------------------------ */
    /* Sisi HRD                                                            */
    /* ------------------------------------------------------------------ */

    public function index()
    {
        $pending = EvaluationEditRequest::pending()
            ->with(['subject', 'requester'])
            ->oldest()
            ->get();

        $history = EvaluationEditRequest::where('status', '!=', EvaluationEditRequest::STATUS_PENDING)
            ->with(['subject', 'requester', 'decider'])
            ->latest('decided_at')
            ->limit(30)
            ->get();

        return view('admin.edit-requests', compact('pending', 'history'));
    }

    public function approve(Request $request, EvaluationEditRequest $editRequest)
    {
        $note = $this->decisionNote($request);

        try {
            $editRequest->approve(Auth::user(), $note);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->notifyRequester($editRequest, true);

        return back()->with('success', 'Permintaan disetujui dan perubahan sudah diterapkan.');
    }

    public function reject(Request $request, EvaluationEditRequest $editRequest)
    {
        $request->validate(['decision_note' => 'required|string|min:3|max:1000'], [
            'decision_note.required' => 'Isi alasan penolakan supaya pengaju tahu kenapa ditolak.',
        ]);

        try {
            $editRequest->reject(Auth::user(), $this->decisionNote($request));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->notifyRequester($editRequest, false);

        return back()->with('success', 'Permintaan ditolak. Data penilaian tidak diubah.');
    }

    /* ------------------------------------------------------------------ */
    /* Helper                                                              */
    /* ------------------------------------------------------------------ */

    /** @return array{0: array, 1: \Illuminate\Database\Eloquent\Model, 2: User} */
    private function authorizeRequester(string $type, int $subject): array
    {
        $cfg = EvaluationEditRequest::config($type);
        abort_if(! $cfg, 404);

        $subjectUser = User::where('role', $cfg['subject_kind'])->findOrFail($subject);

        $target = EvaluationEditRequest::resolveTarget($type, $subject, (int) Auth::id());
        abort_if(! $target, 403, 'Anda tidak punya tanggapan penilaian yang bisa diubah untuk ' . $subjectUser->name . ' pada tahun ' . ActivePeriod::year() . '.');

        return [$cfg, $target, $subjectUser];
    }

    private function decisionNote(Request $request): ?string
    {
        $note = trim((string) $request->input('decision_note', ''));

        return $note === '' ? null : $note;
    }

    /** Halaman penilaian asal tombol "Ajukan Perubahan". */
    private function backUrl(string $type, int $subject): string
    {
        return match ($type) {
            'penilai_pegawai' => route('official.employee', $subject),
            'atasan_pegawai'  => route('official.employee.tanggapan', $subject),
            'penilai_pejabat' => route('supervisor.official', $subject),
            default           => route('official.pejabat.tanggapan', $subject),
        };
    }

    private function notifyHrd(EvaluationEditRequest $editRequest, User $subjectUser): void
    {
        $requester = Auth::user();

        foreach (User::where('role', 'hrd')->pluck('id') as $hrdId) {
            Notification::create([
                'user_id' => $hrdId,
                'title'   => 'Permintaan Perubahan Penilaian',
                'body'    => "{$requester->name} mengajukan perubahan {$editRequest->typeLabel()} untuk {$subjectUser->name}.",
                'url'     => route('admin.edit-requests'),
            ]);
        }
    }

    private function notifyRequester(EvaluationEditRequest $editRequest, bool $approved): void
    {
        $subjectName = $editRequest->subject?->name ?? '-';

        Notification::create([
            'user_id' => $editRequest->requested_by,
            'title'   => $approved ? 'Perubahan Disetujui HRD' : 'Perubahan Ditolak HRD',
            'body'    => $approved
                ? "Perubahan {$editRequest->typeLabel()} untuk {$subjectName} sudah disetujui dan diterapkan."
                : "Perubahan {$editRequest->typeLabel()} untuk {$subjectName} ditolak HRD. Alasan: " . ($editRequest->decision_note ?? '-'),
            'url'     => route('edit-requests.create', [$editRequest->type, $editRequest->subject_id]),
        ]);
    }
}
