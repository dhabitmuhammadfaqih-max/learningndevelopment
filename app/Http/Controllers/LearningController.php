<?php

namespace App\Http\Controllers;

use App\Models\LearningFeedback;
use App\Models\LearningMaterial;
use App\Models\LearningPostTestAttempt;
use App\Models\LearningPostTestQuestion;
use App\Models\LearningRequest;
use App\Models\LearningTraining;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LearningController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->string('type')->toString() ?: 'all';
        $status = $request->string('status')->toString() ?: 'active';
        $search = trim($request->string('q')->toString());
        $today = now()->startOfDay();

        if (! in_array($status, ['active', 'completed'], true)) {
            $status = 'active';
        }

        $trainings = LearningTraining::query()
            ->where('is_draft', false)
            ->whereNull('cancelled_at')
            ->visibleTo(Auth::user())
            ->with([
                'creator',
                'requests' => fn ($query) => $query
                    ->where('is_registration', true)
                    ->whereIn('status', [LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
                    ->with(['proposer', 'trainingEvaluation']),
            ])
            ->when(in_array($type, ['internal', 'external'], true), fn ($query) => $query->where('type', $type))
            ->when($search !== '', fn ($query) => $query->where('title', 'like', "%{$search}%"))
            ->when($status === 'completed', fn ($query) => $query
                ->whereNotNull('start_date')
                ->whereNull('planned_month')
                ->whereDate('start_date', '<', $today))
            ->when($status === 'active', fn ($query) => $query->where(fn ($query) => $query
                ->whereNull('start_date')
                ->orWhereNotNull('planned_month')
                ->orWhereDate('start_date', '>=', $today)))
            ->get();

        $filtering = $search !== '' || $type !== 'all';

        $groups = $this->groupByMonth($trainings, $status, $status === 'active' && ! $filtering);

        return view('learning.index', compact('groups', 'type', 'status', 'search'));
    }

    private const MONTH_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /** Kelompokkan pelatihan per bulan pelaksanaan (aktif: naik, selesai: turun, tanpa tanggal di akhir). */
    private function groupByMonth($trainings, string $status, bool $withEmptyCurrentMonth = false)
    {
        $currentMonthKey = now()->startOfDay()->format('Y-m');
        $undatedKey = 'undated';

        $grouped = $trainings
            ->sortBy(fn ($training) => $training->start_date?->timestamp ?? ($status === 'active' ? PHP_INT_MAX : 0), SORT_NUMERIC, $status === 'completed')
            ->groupBy(fn ($training) => $training->start_date?->format('Y-m') ?? $undatedKey);

        if ($withEmptyCurrentMonth && ! $grouped->has($currentMonthKey)) {
            $grouped->put($currentMonthKey, collect());
        }

        return $grouped
            ->sortKeysUsing(function ($left, $right) use ($status, $undatedKey) {
                if ($left === $undatedKey) return 1;
                if ($right === $undatedKey) return -1;
                return $status === 'completed' ? strcmp($right, $left) : strcmp($left, $right);
            })
            ->map(function ($items, $key) use ($currentMonthKey, $undatedKey) {
                if ($key === $undatedKey) {
                    $label = 'Tanggal belum ditentukan';
                } else {
                    [$year, $month] = array_map('intval', explode('-', $key));
                    $label = (self::MONTH_NAMES[$month] ?? '') . ' ' . $year;
                }

                return [
                    'key' => $key,
                    'label' => $label,
                    'trainings' => $items->sortBy('start_date')->values(),
                    'is_current' => $key === $currentMonthKey,
                ];
            })
            ->values();
    }

    public function schedule(Request $request)
    {
        $range = $request->string('range')->toString() ?: 'all';
        $type = $request->string('type')->toString() ?: 'all';
        $today = now()->startOfDay();

        $trainings = LearningRequest::with('training')
            ->where('proposer_id', Auth::id())
            ->where('is_registration', true)
            ->whereIn('status', [LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
            ->whereNotNull('training_id')
            ->whereHas('training', function ($query) use ($range, $type, $today) {
                $query->where('is_draft', false)
                    ->whereNull('cancelled_at')
                    ->when(in_array($type, ['internal', 'external'], true), fn ($query) => $query->where('type', $type));

                if ($range === 'week') {
                    $query->whereBetween('start_date', [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()]);
                } elseif ($range === 'month') {
                    $query->whereBetween('start_date', [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()]);
                }
            })
            ->get()
            ->pluck('training')
            ->unique('id');

        $schedule = collect(range(1, 12))->mapWithKeys(fn (int $month) => [
            $month => $trainings
                ->filter(fn ($training) => (int) optional($training->start_date)->format('n') === $month)
                ->values(),
        ]);

        return view('learning.schedule', compact('schedule', 'range', 'type'));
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
            'canTakePostTest' => $this->hasCompletedTraining($training),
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

    public function postTest(LearningTraining $training)
    {
        abort_unless($this->hasCompletedTraining($training), 403);

        $attempt = LearningPostTestAttempt::where('learning_training_id', $training->id)
            ->where('user_id', Auth::id())
            ->first();

        return view('learning.post-test', [
            'training' => $training,
            'questions' => $training->postTestQuestions,
            'attempt' => $attempt,
            'myFeedback' => $training->feedbacks()->where('user_id', Auth::id())->first(),
        ]);
    }

    public function submitPostTest(Request $request, LearningTraining $training)
    {
        abort_unless($this->hasCompletedTraining($training), 403);

        $questions = $training->postTestQuestions;
        abort_if($questions->isEmpty(), 404);

        $data = $request->validate(['answers' => ['required', 'array']]);
        $answers = collect($data['answers'])->map(fn ($answer) => strtolower((string) $answer))->all();
        $correct = $questions->filter(fn ($question) => ($answers[$question->id] ?? null) === strtolower($question->correct_option))->count();
        $total = $questions->count();

        LearningPostTestAttempt::updateOrCreate(
            ['learning_training_id' => $training->id, 'user_id' => Auth::id()],
            [
                'score' => (int) round($correct / $total * 100),
                'correct_count' => $correct,
                'question_count' => $total,
                'answers' => $answers,
                'submitted_at' => now(),
            ]
        );

        return redirect()->route('learning.post-test', $training)->with('success', 'Post test berhasil dikirim.');
    }

    public function storeFeedback(Request $request, LearningTraining $training)
    {
        abort_unless($this->canSubmitFeedback($training), 403);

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

    private function canSubmitFeedback(LearningTraining $training): bool
    {
        return $training->hasEnded()
            && $this->canAccessTrainingContent($training);
    }

    private function hasCompletedTraining(LearningTraining $training): bool
    {
        return $training->hasEnded()
            && $training->isVisibleTo(Auth::user())
            && LearningRequest::where('training_id', $training->id)
                ->where('proposer_id', Auth::id())
                ->where('is_registration', true)
                ->where('status', LearningRequest::STATUS_PRESENT)
                ->exists();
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
        $requests = LearningRequest::where('proposer_id', Auth::id())
            ->with('proposer')
            ->latest()
            ->get();

        $counts = [
            'all' => $requests->count(),
            'menunggu' => $requests->whereIn('status', ['diajukan', 'menunggu'])->count(),
            'disetujui' => $requests->whereIn('status', ['disetujui', 'hadir'])->count(),
            'ditolak' => $requests->whereIn('status', ['ditolak', 'tidak_hadir'])->count(),
        ];

        return view('learning.requests', compact('requests', 'counts'));
    }

    public function storeRequest(Request $request, ?LearningTraining $training = null)
    {
        $externalProposal = ! $training;

        if ($training && ! $training->isRegistrationOpen()) {
            return back()->with('error', 'Pendaftaran training belum dibuka. HRD harus menetapkan tanggal pasti lebih dulu, atau kuota sudah penuh / tanggal sudah lewat.');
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
            // Registrasi training memakai jadwal training itu sendiri; hanya
            // usulan external (tanpa training) yang meminta tanggal.
            'proposed_start_date' => [$externalProposal ? 'required' : 'nullable', 'date'],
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
            'proposed_start_date' => $externalProposal ? $data['proposed_start_date'] : $training->start_date,
            'proposed_start_time' => $externalProposal ? ($data['proposed_start_time'] ?? null) : $training->start_time,
            'proposed_end_date' => $externalProposal ? ($data['proposed_end_date'] ?? null) : $training->end_date,
            'proposed_end_time' => $externalProposal ? ($data['proposed_end_time'] ?? null) : $training->end_time,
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

    public function adminIndex(Request $request)
    {
        $trainings = LearningTraining::withCount([
            'requests as participants_count' => fn ($query) => $query->where('is_registration', true),
            'requests as pending_participants_count' => fn ($query) => $query
                ->where('is_registration', true)
                ->where('status', LearningRequest::STATUS_PENDING),
            'requests as approved_participants_count' => fn ($query) => $query
                ->where('is_registration', true)
                ->whereIn('status', LearningRequest::STATUSES_OCCUPYING_QUOTA),
        ])->with([
            'creator',
            'requests' => fn ($query) => $query
                ->where('is_registration', true)
                ->whereIn('status', [LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
                ->with(['proposer', 'trainingEvaluation']),
        ])->latest('start_date')->get();

        $active = $trainings->whereNull('cancelled_at');

        $stats = [
            'aktif' => $active->count(),
            'mendatang' => $active->filter(fn ($training) => $training->start_date && $training->start_date->gte(now()->startOfDay()))->count(),
            'menunggu' => $trainings->sum('pending_participants_count'),
            'kuota_penuh' => $active->filter(fn ($training) => $training->quota && $training->approved_participants_count >= $training->quota)->count(),
            'dibatalkan' => $trainings->whereNotNull('cancelled_at')->count(),
        ];

        $type = $request->string('type')->toString() ?: 'all';
        $status = $request->string('status')->toString() ?: 'active';
        $search = trim($request->string('q')->toString());
        if (! in_array($status, ['active', 'completed'], true)) {
            $status = 'active';
        }
        $today = now()->startOfDay();

        $filtered = $trainings
            ->when(in_array($type, ['internal', 'external'], true), fn ($items) => $items->where('type', $type))
            ->when($search !== '', fn ($items) => $items->filter(fn ($training) => stripos((string) $training->title, $search) !== false))
            ->filter(function ($training) use ($status, $today) {
                $completed = $training->start_date !== null && $training->planned_month === null && $training->start_date->lt($today);

                return $status === 'completed' ? $completed : ! $completed;
            });

        $filtering = $search !== '' || $type !== 'all';
        $groups = $this->groupByMonth($filtered, $status, $status === 'active' && ! $filtering);

        return view('admin.learning.index', compact('groups', 'stats', 'type', 'status', 'search'));
    }

    public function learningDashboard(Request $request)
    {
        $activeYear = (int) $request->input('tahun', \App\Support\ActivePeriod::year());
        if ($activeYear < 2000 || $activeYear > 2100) {
            $activeYear = \App\Support\ActivePeriod::year();
        }

        $trainingQuery = LearningTraining::query()
            ->where('is_draft', false)
            ->whereNull('cancelled_at')
            ->whereYear('start_date', $activeYear);
        $requestQuery = LearningRequest::query()
            ->where(function ($query) use ($activeYear) {
                $query->whereYear('proposed_start_date', $activeYear)
                    ->orWhereHas('training', fn ($training) => $training->whereYear('start_date', $activeYear));
            });
        $bagian = trim($request->string('bagian')->toString());
        if ($bagian !== '') {
            $requestQuery->where('unit_kerja', $bagian);
        }

        $totalTrainings = (clone $trainingQuery)->count();
        $completedTrainings = (clone $trainingQuery)
            ->whereNotNull('start_date')
            ->whereDate('start_date', '<', now()->toDateString())
            ->whereNull('cancelled_at')
            ->count();
        $executionPercent = $totalTrainings > 0 ? min(100, (int) round($completedTrainings / $totalTrainings * 100)) : 0;
        $pendingCount = (clone $requestQuery)->whereIn('status', [LearningRequest::STATUS_SUBMITTED, LearningRequest::STATUS_PENDING])->count();
        $upcomingCount = (clone $trainingQuery)->whereNull('cancelled_at')->whereDate('start_date', '>=', now()->toDateString())->count();
        $estimatedCostQuery = clone $requestQuery;
        $estimatedCost = (int) $estimatedCostQuery
            ->where('type', LearningRequest::TYPE_EXTERNAL)
            ->where('status', LearningRequest::STATUS_APPROVED)
            ->sum('estimated_price');

        $requestTotal = (clone $requestQuery)->count();
        $statusCounts = (clone $requestQuery)->select('status', DB::raw('count(*) as aggregate'))->groupBy('status')->pluck('aggregate', 'status');
        $typeCounts = (clone $requestQuery)->select('type', DB::raw('count(*) as aggregate'))->groupBy('type')->pluck('aggregate', 'type');
        $executedRequests = (clone $requestQuery)->where('status', LearningRequest::STATUS_PRESENT)->count();
        $departments = (clone $requestQuery)->whereNotNull('unit_kerja')->where('unit_kerja', '<>', '')->distinct()->orderBy('unit_kerja')->pluck('unit_kerja');
        $availableYears = LearningTraining::query()->whereNotNull('start_date')->pluck('start_date')
            ->merge(LearningRequest::query()->whereNotNull('proposed_start_date')->pluck('proposed_start_date'))
            ->map(fn ($date) => (int) \Illuminate\Support\Carbon::parse($date)->year)
            ->push(\App\Support\ActivePeriod::year())->unique()->sortDesc()->values();

        $recentRequests = (clone $requestQuery)->with(['proposer', 'training'])->latest()->limit(8)->get();
        $trendTotal = $requestTotal ?: 0;
        $trend = [
            ['label' => 'Disetujui', 'value' => $statusCounts->get(LearningRequest::STATUS_APPROVED, 0)],
            ['label' => 'Ditolak', 'value' => $statusCounts->get(LearningRequest::STATUS_REJECTED, 0)],
            ['label' => 'Menunggu', 'value' => $pendingCount],
            ['label' => 'Terlaksana', 'value' => $executedRequests],
            ['label' => 'Internal', 'value' => $typeCounts->get(LearningRequest::TYPE_INTERNAL, 0)],
            ['label' => 'External', 'value' => $typeCounts->get(LearningRequest::TYPE_EXTERNAL, 0)],
        ];
        foreach ($trend as &$item) {
            $item['percent'] = $trendTotal ? (int) round($item['value'] / $trendTotal * 100) : 0;
        }
        unset($item);

        return view('admin.learning.dashboard', compact(
            'activeYear', 'availableYears', 'totalTrainings', 'completedTrainings', 'executionPercent',
            'pendingCount', 'upcomingCount', 'estimatedCost', 'requestTotal', 'recentRequests',
            'departments', 'trend', 'trendTotal'
        ));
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

    public function cancelTraining(Request $request, LearningTraining $training)
    {
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'min:3', 'max:255']]);

        if ($training->cancelled_at) {
            return back()->with('error', 'Training sudah dibatalkan.');
        }

        $training->update(['cancelled_at' => now(), 'cancel_reason' => $data['cancel_reason']]);

        foreach ($training->requests()->where('is_registration', true)->whereIn('status', [LearningRequest::STATUS_PENDING, LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])->get() as $requestRow) {
            Notification::create([
                'user_id' => $requestRow->proposer_id,
                'title' => 'Training Dibatalkan',
                'body' => "Training {$training->title} dibatalkan. Alasan: {$data['cancel_reason']}",
                'url' => route('learning.requests'),
            ]);
        }

        return back()->with('success', 'Training dibatalkan dan peserta diberi notifikasi.');
    }

    public function exportParticipants(LearningTraining $training)
    {
        $rows = $training->requests()->where('is_registration', true)->with('proposer')->latest()->get();
        $csv = "Nama,NIK,Unit Kerja,Status,Kehadiran,Catatan\n";

        foreach ($rows as $row) {
            $csv .= collect([$row->candidate_name, $row->proposer_nik, $row->unit_kerja, $row->statusLabel(), $row->attended_at?->format('Y-m-d H:i'), $row->attendance_note])->map(fn ($value) => '"'.str_replace('"', '""', (string) $value).'"')->implode(',')."\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="peserta-'.Str::slug($training->title).'.csv"',
        ]);
    }

    public function destroyTraining(LearningTraining $training)
    {
        if ($training->requests()->exists()) {
            return back()->with('error', 'Training sudah punya riwayat peserta. Batalkan saja agar histori tetap tersimpan.');
        }

        Storage::disk('private')->delete(
            $training->materials()->whereNotNull('file_path')->pluck('file_path')->all()
        );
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
        $requests = LearningRequest::with('proposer')
            ->where('is_registration', false)
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        $counts = [
            'all' => $requests->count(),
            'menunggu' => $requests->whereIn('status', ['diajukan', 'menunggu'])->count(),
            'disetujui' => $requests->whereIn('status', ['disetujui', 'hadir'])->count(),
            'ditolak' => $requests->whereIn('status', ['ditolak', 'tidak_hadir'])->count(),
        ];

        return view('admin.learning.requests', compact('requests', 'counts'));
    }

    public function participants(LearningTraining $training)
    {
        $requests = $training->requests()
            ->where('is_registration', true)
            ->with('proposer')
            ->latest()
            ->get();

        return view('admin.learning.participants', [
            'training' => $training,
            'requests' => $requests,
        ]);
    }

    public function postTestQuestions(LearningTraining $training)
    {
        $training->load(['postTestQuestions']);

        return view('admin.learning.post-test', [
            'training' => $training,
            'questions' => $training->postTestQuestions,
            'attempts' => $training->postTestAttempts()->with('user')->latest()->get(),
        ]);
    }

    public function storePostTestQuestion(Request $request, LearningTraining $training)
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:2000'],
            'option_a' => ['required', 'string', 'max:255'],
            'option_b' => ['required', 'string', 'max:255'],
            'option_c' => ['required', 'string', 'max:255'],
            'option_d' => ['required', 'string', 'max:255'],
            'correct_option' => ['required', 'in:a,b,c,d'],
        ]);
        $data['position'] = $training->postTestQuestions()->max('position') + 1;
        $training->postTestQuestions()->create($data);

        return back()->with('success', 'Soal post test berhasil ditambahkan.');
    }

    public function destroyPostTestQuestion(LearningTraining $training, LearningPostTestQuestion $question)
    {
        abort_unless((int) $question->learning_training_id === (int) $training->id, 404);
        $question->delete();
        return back()->with('success', 'Soal post test dihapus.');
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

        if (! $training->hasFixedDate() || $training->start_date->isFuture()) {
            return back()->with('error', 'Kehadiran baru bisa diisi setelah HRD menetapkan tanggal pasti training.');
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
            'training' => null,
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
            'participants_text' => ['nullable', 'string', 'max:10000'],
            'training_material' => ['nullable', 'string', 'max:10000'],
            'planned_year' => ['nullable', 'required_with:planned_month', 'integer', 'min:2026', 'max:2100'],
            'planned_month' => ['nullable', 'required_with:planned_year', 'integer', 'between:1,12'],
            'start_date' => ['nullable', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'end_time' => ['nullable', 'date_format:H:i', 'after_or_equal:start_time'],
            'location' => ['nullable', 'string', 'max:255'],
            'trainer' => ['nullable', 'string', 'max:255'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'visibility_type' => ['nullable', 'in:all,department,person'],
            'visibility_departments' => ['nullable', 'required_if:visibility_type,department', 'array', 'min:1'],
            'visibility_departments.*' => ['string', 'max:255'],
            'target_user_ids' => ['nullable', 'required_if:visibility_type,person', 'array', 'min:1'],
            'target_user_ids.*' => ['integer', 'exists:users,id'],
        ]);
        if (empty($data['start_date'])) {
            // Tanggal & jam menyusul H-30. Kalau tahun + bulan diisi, simpan sebagai
            // anchor tanggal 1 supaya jadwal masih bisa dikelompokkan per bulan.
            $data['start_date'] = ! empty($data['planned_year']) && ! empty($data['planned_month'])
                ? \Carbon\Carbon::create($data['planned_year'], $data['planned_month'], 1)->toDateString()
                : null;
            $data['end_date'] = null;
            $data['end_time'] = null;
        } else {
            $data['planned_year'] = null;
            $data['planned_month'] = null;
        }

        $data['visibility_type'] = $data['visibility_type'] ?? 'all';
        if ($data['visibility_type'] !== 'department') {
            $data['visibility_departments'] = null;
        }
        return $data;
    }
}
