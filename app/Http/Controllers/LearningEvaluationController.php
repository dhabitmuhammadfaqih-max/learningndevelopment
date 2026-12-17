<?php

namespace App\Http\Controllers;

use App\Models\LearningEvaluation;
use App\Models\LearningRequest;
use App\Models\LearningTraining;
use App\Models\Notification;
use App\Models\User;
use App\Support\LearningEvaluationExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LearningEvaluationController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $myRequests = LearningRequest::with(['training', 'trainingEvaluation'])
            ->where('proposer_id', $user->id)
            ->where('is_registration', true)
            ->whereIn('status', [LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
            ->whereNotNull('training_id')
            ->get()
            ->map(function ($row) {
                $training = $row->training;
                $evaluation = $row->trainingEvaluation;
                $reason = null;

                if (! $training || $training->is_draft || $training->cancelled_at) {
                    $reason = 'Pelatihan dibatalkan atau datanya tidak tersedia.';
                } elseif (! $training->hasFixedDate()) {
                    $reason = 'Tanggal pelaksanaan belum ditetapkan HRD. Form evaluasi dibuka setelah tanggal pelatihan ditetapkan.';
                } elseif ($training->start_date->isFuture()) {
                    $reason = 'Form evaluasi dibuka setelah pelatihan dimulai pada ' . $training->start_date->format('d/m/Y') . '.';
                } elseif ($evaluation && $evaluation->participant_submitted_at && ! $evaluation->isReopened()) {
                    $reason = 'Form sudah dikirim pada ' . $evaluation->participant_submitted_at->format('d/m/Y H:i') . ' dan terkunci. Hubungi HRD bila perlu perbaikan.';
                }

                return [
                    'row' => $row,
                    'evaluation' => $evaluation,
                    'canOpen' => $reason === null,
                    'reason' => $reason,
                ];
            })
            ->sortByDesc(fn ($item) => (int) optional($item['row']->training?->start_date)->format('Ymd'))
            ->values();

        $supervised = LearningEvaluation::with(['participant', 'training'])
            ->where('supervisor_id', $user->id)
            ->latest()
            ->get();

        return view('learning.evaluations.index', compact('myRequests', 'supervised'));
    }

    public function form(LearningTraining $training)
    {
        $user = Auth::user();
        $registration = $this->participantRequest($training, $user->id);
        abort_unless($registration, 403);
        abort_unless($this->trainingHasStarted($training), 403);

        $evaluation = LearningEvaluation::where('learning_training_id', $training->id)
            ->where('participant_id', $user->id)
            ->first();

        return view('learning.evaluations.form', [
            'training' => $training,
            'registration' => $registration,
            'evaluation' => $evaluation,
            'canEdit' => $this->participantCanEdit($evaluation),
            'dueDate' => LearningEvaluation::dueDateFor($training),
        ]);
    }

    public function store(Request $request, LearningTraining $training)
    {
        $user = Auth::user();
        $registration = $this->participantRequest($training, $user->id);
        abort_unless($registration, 403);
        abort_unless($this->trainingHasStarted($training), 403);

        $evaluation = LearningEvaluation::where('learning_training_id', $training->id)
            ->where('participant_id', $user->id)
            ->first();

        abort_unless($this->participantCanEdit($evaluation), 403);

        $data = $request->validate([
            'training_goal' => ['required', 'string', 'max:5000'],
            'creative_idea' => ['nullable', 'string', 'max:5000'],
            'work_plans' => ['required', 'array', 'min:1', 'max:' . LearningEvaluation::MAX_WORK_PLANS],
            'work_plans.*.plan' => ['required', 'string', 'max:1000'],
        ]);

        // Realisasi atasan dipertahankan kalau HRD membuka kembali form.
        $previous = $evaluation?->workPlansArray() ?? [];

        $plans = collect($data['work_plans'])
            ->map(fn ($row, $index) => [
                'plan' => trim((string) $row['plan']),
                'target_date' => LearningEvaluation::dueDateFor($training)->toDateString(),
                'realization' => (string) ($previous[$index]['realization'] ?? ''),
            ])
            ->values()
            ->all();

        $evaluation = LearningEvaluation::updateOrCreate(
            ['learning_training_id' => $training->id, 'participant_id' => $user->id],
            [
                'learning_request_id' => $registration->id,
                'supervisor_id' => $user->supervisor_id,
                'training_goal' => $data['training_goal'],
                'work_plans' => $plans,
                'creative_idea' => $data['creative_idea'] ?? null,
                'participant_submitted_at' => now(),
                'supervisor_submitted_at' => null,
                'reopened_at' => null,
                'reopened_by' => null,
            ]
        );

        if ($user->supervisor_id) {
            Notification::create([
                'user_id' => $user->supervisor_id,
                'title' => 'Evaluasi Pelatihan Menunggu Pengisian',
                'body' => "Evaluasi pelatihan {$training->title} dari {$user->name} menunggu dilengkapi atasan.",
                'url' => route('learning.evaluations.supervisor', $evaluation),
            ]);
        }

        return redirect()->route('learning.evaluations.index')
            ->with('success', 'Form evaluasi pelatihan berhasil dikirim.');
    }

    public function supervisor(LearningEvaluation $evaluation)
    {
        abort_unless((int) $evaluation->supervisor_id === (int) Auth::id(), 403);
        abort_unless($evaluation->participant_submitted_at, 404);

        $evaluation->load(['training', 'participant']);

        return view('learning.evaluations.supervisor', [
            'evaluation' => $evaluation,
            'canEdit' => ! $evaluation->isDone() || $evaluation->isReopened(),
            'dueDate' => $evaluation->dueDate(),
        ]);
    }

    public function supervisorStore(Request $request, LearningEvaluation $evaluation)
    {
        abort_unless((int) $evaluation->supervisor_id === (int) Auth::id(), 403);
        abort_unless($evaluation->participant_submitted_at, 404);
        abort_if($evaluation->isDone() && ! $evaluation->isReopened(), 403);

        $data = $request->validate([
            'realizations' => ['nullable', 'array', 'max:' . LearningEvaluation::MAX_WORK_PLANS],
            'realizations.*' => ['nullable', 'string', 'max:1000'],
            'review_date' => ['required', 'date'],
            'evaluation_codes' => ['required', 'array', 'min:1'],
            'evaluation_codes.*' => ['in:' . implode(',', array_keys(LearningEvaluation::CHOICES))],
        ]);

        $realizations = array_values($data['realizations'] ?? []);

        $plans = collect($evaluation->workPlansArray())
            ->map(fn ($row, $index) => [
                'plan' => $row['plan'],
                'target_date' => $row['target_date'] ?? $evaluation->dueDate()?->toDateString(),
                'realization' => trim((string) ($realizations[$index] ?? '')),
            ])
            ->values()
            ->all();

        $evaluation->update([
            'work_plans' => $plans,
            'review_date' => $data['review_date'],
            'evaluation_codes' => array_values(array_unique($data['evaluation_codes'])),
            'supervisor_submitted_at' => now(),
            'reopened_at' => null,
            'reopened_by' => null,
        ]);

        foreach (User::where('role', 'hrd')->pluck('id') as $hrdId) {
            Notification::create([
                'user_id' => $hrdId,
                'title' => 'Evaluasi Pelatihan Selesai',
                'body' => "Evaluasi {$evaluation->training->title} dari {$evaluation->participant->name} sudah dilengkapi atasan.",
                'url' => route('admin.learning.evaluations.show', $evaluation),
            ]);
        }

        return redirect()->route('learning.evaluations.index')
            ->with('success', 'Bagian atasan berhasil disimpan.');
    }

    public function adminIndex(Request $request)
    {
        $year = $request->integer('year');
        $trainingId = $request->integer('training_id');
        $evaluations = LearningEvaluation::with(['training', 'participant', 'supervisor'])
            ->when($trainingId, fn ($q) => $q->where('learning_training_id', $trainingId))
            ->when($year, fn ($q) => $q->whereHas('training', fn ($t) => $t->whereYear('start_date', $year)))
            ->latest()->get();
        $trainings = LearningTraining::orderByDesc('start_date')->get();

        return view('admin.learning.evaluations.index', compact('evaluations', 'trainings', 'year', 'trainingId'));
    }

    public function adminShow(LearningEvaluation $evaluation)
    {
        $evaluation->load(['training', 'participant', 'supervisor', 'learningRequest']);

        return view('admin.learning.evaluations.show', compact('evaluation'));
    }

    public function reopen(LearningEvaluation $evaluation)
    {
        $evaluation->update([
            'reopened_at' => now(),
            'reopened_by' => Auth::id(),
            'supervisor_submitted_at' => null,
        ]);

        return back()->with('success', 'Form dibuka kembali untuk peserta dan atasan.');
    }

    public function export(LearningEvaluation $evaluation)
    {
        $evaluation->load(['training', 'participant', 'supervisor']);
        return LearningEvaluationExcel::download($evaluation);
    }

    public function exportSummary(Request $request)
    {
        $evaluations = LearningEvaluation::with(['training', 'participant', 'supervisor'])
            ->when($request->integer('training_id'), fn ($q, $id) => $q->where('learning_training_id', $id))
            ->when($request->integer('year'), fn ($q, $year) => $q->whereHas('training', fn ($t) => $t->whereYear('start_date', $year)))
            ->get();

        return LearningEvaluationExcel::downloadSummary($evaluations);
    }

    private function participantRequest(LearningTraining $training, int $userId): ?LearningRequest
    {
        if ($training->is_draft || $training->cancelled_at) {
            return null;
        }

        return LearningRequest::where('training_id', $training->id)
            ->where('proposer_id', $userId)
            ->where('is_registration', true)
            ->whereIn('status', [LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
            ->first();
    }

    /** Tanggal pelaksanaan harus sudah tiba dan sudah ditetapkan HRD. */
    private function trainingHasStarted(LearningTraining $training): bool
    {
        return $training->hasFixedDate() && ! $training->start_date->isFuture();
    }

    /** Form peserta masih boleh diisi: belum pernah kirim atau dibuka HRD. */
    private function participantCanEdit(?LearningEvaluation $evaluation): bool
    {
        return $evaluation === null
            || $evaluation->participant_submitted_at === null
            || $evaluation->isReopened();
    }
}
