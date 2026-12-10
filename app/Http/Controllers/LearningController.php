<?php

namespace App\Http\Controllers;

use App\Models\LearningFeedback;
use App\Models\LearningMaterial;
use App\Models\LearningRequest;
use App\Models\LearningTraining;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LearningController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->string('type')->toString() ?: 'all';
        $search = trim($request->string('q')->toString());

        $trainings = LearningTraining::query()
            ->where('is_draft', false)
            ->visibleTo(Auth::user())
            ->when(in_array($type, ['internal', 'external'], true), fn ($q) => $q->where('type', $type))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")))
            ->orderBy('start_date')
            ->get();

        return view('learning.index', compact('trainings', 'type', 'search'));
    }

    public function schedule()
    {
        $trainings = LearningRequest::with('training')
            ->where('proposer_id', Auth::id())
            ->where('is_registration', true)
            ->whereIn('status', [LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
            ->whereNotNull('training_id')
            ->whereHas('training', fn ($query) => $query->where('is_draft', false))
            ->get()
            ->pluck('training')
            ->unique('id');

        $schedule = collect(range(1, 12))->mapWithKeys(fn (int $month) => [
            $month => $trainings
                ->filter(fn ($training) => (int) optional($training->start_date)->format('n') === $month)
                ->values(),
        ]);

        return view('learning.schedule', compact('schedule'));
    }

    public function show(LearningTraining $training)
    {
        abort_if($training->is_draft || ! $training->isVisibleTo(Auth::user()), 404);

        $training->load(['materials', 'feedbacks', 'requests' => fn ($query) => $query
            ->where('is_registration', true)
            ->whereIn('status', [LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
            ->with('proposer')]);

        $myRequest = LearningRequest::where('training_id', $training->id)
            ->where('proposer_id', Auth::id())
            ->where('is_registration', true)
            ->whereIn('status', [LearningRequest::STATUS_PENDING, LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
            ->latest()
            ->first();

        $canAccessContent = $this->canAccessTrainingContent($training);

        return view('learning.show', [
            'training' => $training,
            'myRequest' => $myRequest,
            'canAccessContent' => $canAccessContent,
            'myFeedback' => $training->feedbacks->firstWhere('user_id', Auth::id()),
        ]);
    }

    public function downloadMaterial(LearningTraining $training, LearningMaterial $material)
    {
        abort_unless((int) $material->learning_training_id === (int) $training->id, 404);
        abort_unless($this->canAccessTrainingContent($training), 403);

        if ($material->isLink()) {
            return redirect()->away($material->url);
        }

        abort_unless($material->file_path && Storage::disk('private')->exists($material->file_path), 404);

        return Storage::disk('private')->download($material->file_path, $material->file_name ?: $material->title);
    }

    public function storeFeedback(Request $request, LearningTraining $training)
    {
        abort_unless($this->canAccessTrainingContent($training), 403);

        if ($training->start_date->isFuture()) {
            return back()->with('error', 'Evaluasi baru bisa diisi setelah pelatihan dimulai.');
        }

        $data = $request->validate([
            'rating_material' => ['required', 'integer', 'between:1,5'],
            'rating_trainer' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        LearningFeedback::updateOrCreate(
            ['learning_training_id' => $training->id, 'user_id' => Auth::id()],
            $data
        );

        return back()->with('success', 'Evaluasi pelatihan tersimpan.');
    }

    public function storeMaterial(Request $request, LearningTraining $training)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:file,link'],
            'url' => ['required_if:type,link', 'nullable', 'url', 'max:2048'],
            'file' => ['required_if:type,file', 'nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,mp4,mp3', 'max:51200'],
        ]);

        $path = null;
        $fileName = null;
        if ($data['type'] === 'file') {
            $file = $request->file('file');
            $fileName = $file->getClientOriginalName();
            $path = 'learning/materials/'.$training->id.'/'.\Illuminate\Support\Str::uuid().'.'.$file->extension();
            Storage::disk('private')->put($path, fopen($file->getPathname(), 'r'));
        }

        LearningMaterial::create([
            'learning_training_id' => $training->id,
            'title' => $data['title'],
            'type' => $data['type'],
            'file_path' => $path,
            'file_name' => $fileName,
            'url' => $data['type'] === 'link' ? $data['url'] : null,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Materi berhasil ditambahkan.');
    }

    public function destroyMaterial(LearningTraining $training, LearningMaterial $material)
    {
        abort_unless((int) $material->learning_training_id === (int) $training->id, 404);
        if ($material->file_path) {
            Storage::disk('private')->delete($material->file_path);
        }
        $material->delete();
        return back()->with('success', 'Materi berhasil dihapus.');
    }

    private function canAccessTrainingContent(LearningTraining $training): bool
    {
        return $training->isVisibleTo(Auth::user())
            && LearningRequest::where('training_id', $training->id)
                ->where('proposer_id', Auth::id())
                ->where('is_registration', true)
                ->whereIn('status', [LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
                ->exists();
    }

    public function requests()
    {
        $requests = LearningRequest::where('proposer_id', Auth::id())->latest()->get();
        return view('learning.requests', compact('requests'));
    }

    public function storeRequest(Request $request, ?LearningTraining $training = null)
    {
        $externalProposal = ! $training;

        if ($training && ! $training->isRegistrationOpen()) {
            return back()->with('error', 'Pendaftaran training sudah ditutup karena kuota penuh atau tanggal training sudah lewat.');
        }

        if ($training && LearningRequest::where('training_id', $training->id)
            ->where('proposer_id', Auth::id())
            ->where('is_registration', true)
            ->whereIn('status', [LearningRequest::STATUS_PENDING, LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
            ->exists()) {
            return back()->with('error', 'Kamu sudah mendaftar pelatihan ini dan masih menunggu atau sudah disetujui HRD.');
        }

        $rules = [
            'candidate_name' => ['required', 'string', 'max:255'],
            'proposed_start_date' => ['required', 'date'],
            'proposed_start_time' => ['nullable', 'date_format:H:i'],
            'proposed_end_date' => ['nullable', 'date', 'after_or_equal:proposed_start_date'],
            'proposed_end_time' => ['nullable', 'date_format:H:i', 'after_or_equal:proposed_start_time'],
            'unit_kerja' => ['required', 'string', 'max:255'],
        ];
        $needsPrice = $externalProposal || $training?->type === LearningRequest::TYPE_EXTERNAL;
        if ($externalProposal) {
            $rules['training_title'] = ['required', 'string', 'max:255'];
            $rules['proposal_note'] = ['required', 'string', 'max:2000'];
        }
        if ($needsPrice) {
            $rules['estimated_price'] = ['required', 'numeric', 'min:0'];
        }
        $data = $request->validate($rules);
        $user = Auth::user();

        $learningRequest = LearningRequest::create([
            'training_id' => $training?->id,
            'type' => $training?->type ?? LearningRequest::TYPE_EXTERNAL,
            'is_registration' => (bool) $training,
            'candidate_name' => $data['candidate_name'],
            'proposer_id' => $user->id,
            'proposer_nik' => $user->nik,
            'training_title' => $externalProposal ? $data['training_title'] : $training->title,
            'proposal_note' => $externalProposal ? ($data['proposal_note'] ?? null) : null,
            'proposed_start_date' => $data['proposed_start_date'],
            'proposed_start_time' => $data['proposed_start_time'] ?? null,
            'proposed_end_date' => $data['proposed_end_date'] ?? null,
            'proposed_end_time' => $data['proposed_end_time'] ?? null,
            'unit_kerja' => $data['unit_kerja'] ?? $user->unit_kerja,
            'estimated_price' => $needsPrice ? $data['estimated_price'] : null,
            'status' => $externalProposal ? LearningRequest::STATUS_SUBMITTED : LearningRequest::STATUS_PENDING,
            'decided_by' => null,
            'decided_at' => null,
        ]);

        if ($externalProposal) {
            foreach (User::where('role', 'hrd')->pluck('id') as $hrdId) {
                Notification::create([
                    'user_id' => $hrdId,
                    'title' => 'Usulan Learning Baru',
                    'body' => "{$user->name} mengusulkan pelatihan external.",
                    'url' => route('admin.learning.requests'),
                ]);
            }
        } else {
            $recipientIds = User::where('role', 'hrd')
                ->pluck('id')
                ->push($user->supervisor_id)
                ->filter()
                ->unique();

            foreach ($recipientIds as $recipientId) {
                Notification::create([
                    'user_id' => $recipientId,
                    'title' => 'Pendaftaran Learning Menunggu Approval',
                    'body' => "Pegawai {$user->name} mengajukan untuk mengikuti pelatihan {$training->title}.",
                    'url' => (int) $user->supervisor_id === (int) $recipientId
                        ? route('learning.subordinates')
                        : route('admin.learning.training.participants', $training),
                ]);
            }
        }

        return redirect()->route('learning.requests')->with('success', 'Pendaftaran/pengajuan Learning berhasil dikirim dan menunggu keputusan.');
    }

    public function externalCreate()
    {
        return view('learning.external-create', ['learningRequest' => null]);
    }

    public function adminIndex()
    {
        $trainings = LearningTraining::withCount([
            'requests as participants_count' => fn ($query) => $query->where('is_registration', true),
            'requests as pending_participants_count' => fn ($query) => $query
                ->where('is_registration', true)
                ->where('status', LearningRequest::STATUS_PENDING),
        ])->latest('start_date')->get();
        return view('admin.learning.index', compact('trainings'));
    }

    public function createTraining()
    {
        return view('admin.learning.form', $this->trainingFormData(['learningRequest' => null]));
    }

    public function createTrainingFromRequest(LearningRequest $learningRequest)
    {
        abort_if(
            $learningRequest->type !== LearningRequest::TYPE_EXTERNAL
                || $learningRequest->status !== LearningRequest::STATUS_APPROVED,
            404
        );

        // Sudah punya draft training (dibuat otomatis saat disetujui)?
        // Lanjutkan draft itu, jangan bikin form kosong baru.
        if ($learningRequest->training_id) {
            return redirect()->route('admin.learning.edit', $learningRequest->training_id);
        }

        return view('admin.learning.form', $this->trainingFormData(['learningRequest' => $learningRequest]));
    }

    public function storeTraining(Request $request)
    {
        $data = $this->validateTraining($request);
        $targetUserIds = $data['target_user_ids'] ?? [];
        unset($data['target_user_ids']);
        $data['created_by'] = Auth::id();
        $data['is_draft'] = false;
        $training = LearningTraining::create($data);
        $training->targetUsers()->sync($targetUserIds);

        // Kalau form dibuka dari pengajuan yang baru disetujui, tautkan
        // training hasilnya ke pengajuan itu.
        $linkedId = $request->integer('learning_request_id');
        if ($linkedId) {
            LearningRequest::whereKey($linkedId)
                ->where('type', LearningRequest::TYPE_EXTERNAL)
                ->where('status', LearningRequest::STATUS_APPROVED)
                ->update(['training_id' => $training->id]);
        }

        return redirect()->route('admin.learning.index')->with('success', 'Training berhasil disimpan.');
    }

    public function editTraining(LearningTraining $training)
    {
        return view('admin.learning.form', $this->trainingFormData(['training' => $training, 'learningRequest' => null]));
    }

    public function updateTraining(Request $request, LearningTraining $training)
    {
        $data = $this->validateTraining($request);
        $targetUserIds = $data['target_user_ids'] ?? [];
        unset($data['target_user_ids']);
        $data['is_draft'] = false;
        $training->update($data);
        $training->targetUsers()->sync($targetUserIds);
        return redirect()->route('admin.learning.index')->with('success', 'Training berhasil dipublikasikan.');
    }

    public function destroyTraining(LearningTraining $training)
    {
        $training->delete();
        return back()->with('success', 'Training berhasil dihapus.');
    }

    public function supervisorRequests()
    {
        $requests = LearningRequest::with(['proposer', 'training'])
            ->where('is_registration', true)
            ->whereHas('proposer', fn ($query) => $query->where('supervisor_id', Auth::id()))
            ->latest()
            ->get();

        return view('learning.subordinates', compact('requests'));
    }

    public function adminRequests()
    {
        $requests = LearningRequest::with(['proposer', 'training'])
            ->where('is_registration', false)
            ->latest()
            ->get();
        return view('admin.learning.requests', compact('requests'));
    }

    public function participants(LearningTraining $training)
    {
        $requests = $training->requests()
            ->where('is_registration', true)
            ->with('proposer')
            ->latest()
            ->get();

        return view('admin.learning.participants', compact('training', 'requests'));
    }

    public function materialsIndex(LearningTraining $training)
    {
        $training->load(['materials' => fn ($query) => $query->latest(), 'feedbacks.user']);

        return view('admin.learning.materials', [
            'training' => $training,
            'avgMaterial' => round((float) $training->feedbacks->avg('rating_material'), 1),
            'avgTrainer' => round((float) $training->feedbacks->avg('rating_trainer'), 1),
        ]);
    }

    public function approveParticipant(LearningTraining $training, LearningRequest $learningRequest)
    {
        abort_unless(
            (int) $learningRequest->training_id === (int) $training->id
                && $learningRequest->is_registration,
            404
        );
        if ($learningRequest->status !== LearningRequest::STATUS_PENDING) {
            return back()->with('error', 'Pendaftaran ini sudah diputuskan sebelumnya.');
        }

        // Kunci baris training supaya dua approval bersamaan tidak menembus kuota.
        $approved = DB::transaction(function () use ($training, $learningRequest) {
            $locked = LearningTraining::whereKey($training->id)->lockForUpdate()->first();

            if ($locked->remainingQuota() === 0) {
                return false;
            }

            $learningRequest->update([
                'status' => LearningRequest::STATUS_APPROVED,
                'decided_by' => Auth::id(),
                'decided_at' => now(),
            ]);

            return true;
        });

        if (! $approved) {
            return back()->with('error', 'Kuota peserta training ini sudah penuh.');
        }

        Notification::create([
            'user_id' => $learningRequest->proposer_id,
            'title' => 'Pendaftaran Learning Disetujui',
            'body' => "Pendaftaran pelatihan {$learningRequest->training_title} disetujui HRD.",
            'url' => route('learning.requests'),
        ]);

        return back()->with('success', 'Peserta disetujui.');
    }

    /**
     * Peserta membatalkan pendaftarannya sendiri. Hanya untuk pendaftaran
     * (bukan usulan) yang masih menunggu atau sudah disetujui; slot kuota
     * otomatis kembali karena status dibatalkan tidak dihitung.
     */
    public function cancelRegistration(LearningRequest $learningRequest)
    {
        abort_unless(
            (int) $learningRequest->proposer_id === (int) Auth::id() && $learningRequest->is_registration,
            404
        );

        if (! in_array($learningRequest->status, [LearningRequest::STATUS_PENDING, LearningRequest::STATUS_APPROVED], true)) {
            return back()->with('error', 'Pendaftaran ini tidak bisa dibatalkan.');
        }

        $learningRequest->update([
            'status' => LearningRequest::STATUS_CANCELLED,
            'decided_at' => now(),
        ]);

        foreach (User::where('role', 'hrd')->pluck('id') as $hrdId) {
            Notification::create([
                'user_id' => $hrdId,
                'title' => 'Pendaftaran Learning Dibatalkan',
                'body' => "{$learningRequest->candidate_name} membatalkan pendaftaran {$learningRequest->training_title}.",
                'url' => route('admin.learning.training.participants', $learningRequest->training_id),
            ]);
        }

        return back()->with('success', 'Pendaftaran dibatalkan.');
    }

    /**
     * HRD menandai kehadiran peserta (fase absensi). Hanya untuk peserta
     * yang sudah disetujui dan training yang sudah mulai; status hadir/
     * tidak_hadir tetap memakai slot kuota (hadir) atau tidak (tidak_hadir).
     */
    public function markAttendance(Request $request, LearningTraining $training, LearningRequest $learningRequest)
    {
        abort_unless(
            (int) $learningRequest->training_id === (int) $training->id
                && $learningRequest->is_registration,
            404
        );

        if ($training->start_date->isFuture()) {
            return back()->with('error', 'Kehadiran baru bisa diisi setelah tanggal training dimulai.');
        }

        if (! in_array($learningRequest->status, [
            LearningRequest::STATUS_APPROVED,
            LearningRequest::STATUS_PRESENT,
            LearningRequest::STATUS_ABSENT,
        ], true)) {
            return back()->with('error', 'Peserta ini belum disetujui.');
        }

        $data = $request->validate([
            'hadir' => ['required', 'boolean'],
            'attendance_note' => ['nullable', 'string', 'max:500'],
        ]);

        $hadir = (bool) $data['hadir'];

        $learningRequest->update([
            'status' => $hadir ? LearningRequest::STATUS_PRESENT : LearningRequest::STATUS_ABSENT,
            'attended_at' => $hadir ? ($learningRequest->attended_at ?? now()) : null,
            'attendance_note' => $data['attendance_note'] ?? null,
            'attendance_marked_by' => Auth::id(),
        ]);

        return back()->with('success', $hadir ? 'Peserta ditandai hadir.' : 'Peserta ditandai tidak hadir.');
    }

    public function rejectParticipant(Request $request, LearningTraining $training, LearningRequest $learningRequest)
    {
        abort_unless(
            (int) $learningRequest->training_id === (int) $training->id
                && $learningRequest->is_registration,
            404
        );
        if ($learningRequest->status !== LearningRequest::STATUS_PENDING) {
            return back()->with('error', 'Pendaftaran ini sudah diputuskan sebelumnya.');
        }
        $data = $request->validate(['decision_note' => ['required', 'string', 'min:3', 'max:1000']]);

        $learningRequest->update([
            'status' => LearningRequest::STATUS_REJECTED,
            'decision_note' => $data['decision_note'],
            'decided_by' => Auth::id(),
            'decided_at' => now(),
        ]);
        Notification::create([
            'user_id' => $learningRequest->proposer_id,
            'title' => 'Pendaftaran Learning Ditolak',
            'body' => "Pendaftaran pelatihan {$learningRequest->training_title} ditolak. Alasan: {$data['decision_note']}",
            'url' => route('learning.requests'),
        ]);

        return back()->with('success', 'Peserta ditolak.');
    }

    public function approve(LearningRequest $learningRequest)
    {
        abort_if($learningRequest->type !== LearningRequest::TYPE_EXTERNAL, 404);
        if ($learningRequest->status !== LearningRequest::STATUS_SUBMITTED) {
            return back()->with('error', 'Pengajuan ini sudah diputuskan sebelumnya.');
        }

        // Langsung buat training DRAFT dari data usulan. Kalau HRD tidak
        // memposting form-nya, data ini tetap tersimpan sebagai draft dan
        // bisa dilanjutkan dari halaman Pengajuan Learning.
        $training = LearningTraining::create([
            'created_by' => Auth::id(),
            'type' => LearningRequest::TYPE_EXTERNAL,
            'title' => $learningRequest->training_title,
            'start_date' => $learningRequest->proposed_start_date,
            'end_date' => $learningRequest->proposed_end_date,
            'is_draft' => true,
        ]);

        $learningRequest->update([
            'status' => LearningRequest::STATUS_APPROVED,
            'training_id' => $training->id,
            'decided_by' => Auth::id(),
            'decided_at' => now(),
        ]);
        Notification::create([
            'user_id' => $learningRequest->proposer_id,
            'title' => 'Usulan Learning Disetujui',
            'body' => 'Usulan pelatihan external disetujui HRD.',
            'url' => route('learning.requests'),
        ]);
        return redirect()->route('admin.learning.edit', $training)
            ->with('success', 'Usulan disetujui. Lengkapi data training external, atau biarkan sebagai draft.');
    }

    public function reject(Request $request, LearningRequest $learningRequest)
    {
        abort_if($learningRequest->type !== LearningRequest::TYPE_EXTERNAL, 404);
        if ($learningRequest->status !== LearningRequest::STATUS_SUBMITTED) {
            return back()->with('error', 'Pengajuan ini sudah diputuskan sebelumnya.');
        }
        $data = $request->validate(['decision_note' => ['required', 'string', 'min:3', 'max:1000']]);
        $learningRequest->update([
            'status' => LearningRequest::STATUS_REJECTED,
            'decision_note' => $data['decision_note'],
            'decided_by' => Auth::id(),
            'decided_at' => now(),
        ]);
        Notification::create([
            'user_id' => $learningRequest->proposer_id,
            'title' => 'Usulan Learning Ditolak',
            'body' => 'Usulan ditolak HRD. Alasan: '.$data['decision_note'],
            'url' => route('learning.requests'),
        ]);
        return back()->with('success', 'Usulan ditolak.');
    }

    private function trainingFormData(array $extra = []): array
    {
        return array_merge([
            'departments' => User::whereNotNull('departemen')
                ->distinct()
                ->orderBy('departemen')
                ->pluck('departemen'),
            'employees' => User::orderBy('name')->get(['id', 'name', 'nik', 'departemen']),
        ], $extra);
    }

    private function validateTraining(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', 'in:internal,external'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'end_time' => ['nullable', 'date_format:H:i', 'after_or_equal:start_time'],
            'location' => ['nullable', 'string', 'max:255'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'visibility_type' => ['nullable', 'in:all,department,person'],
            'visibility_departments' => ['nullable', 'required_if:visibility_type,department', 'array', 'min:1'],
            'visibility_departments.*' => ['string', 'max:255'],
            'target_user_ids' => ['nullable', 'required_if:visibility_type,person', 'array', 'min:1'],
            'target_user_ids.*' => ['integer', 'exists:users,id'],
        ]);
        $data['visibility_type'] = $data['visibility_type'] ?? 'all';
        if ($data['visibility_type'] !== 'department') {
            $data['visibility_departments'] = null;
        }
        return $data;
    }
}
