@props(['training'])

@php
    $participants = $training->requests;
    $total = $participants->count();
    $ended = $training->hasEnded();
    $done = $participants->filter(fn ($participant) => $participant->trainingEvaluation?->isDone())->count();
    $filled = $participants->filter(fn ($participant) => $participant->trainingEvaluation?->participant_submitted_at)->count();
    $segments = $participants->map(function ($participant) use ($ended) {
        $evaluation = $participant->trainingEvaluation;
        $state = 'notstarted';
        if ($ended) {
            $state = ! $evaluation ? 'empty' : ($evaluation->isDone() ? 'done' : ($evaluation->participant_submitted_at ? 'pending' : 'empty'));
        }
        $name = $participant->candidate_name ?: ($participant->proposer?->name ?: 'Peserta');
        return ['state' => $state, 'label' => $name];
    })->values()->all();
    $quotaPercent = $training->quota ? min(100, (int) round($total / $training->quota * 100)) : null;
    $evaluationPercent = $total ? (int) round($filled / $total * 100) : null;
    $donePercent = $total ? (int) round($done / $total * 100) : null;
    $quotaDetail = $total . ' dari ' . $training->quota . ' kuota';
    $evaluationDetail = $filled . ' dari ' . $total . ' peserta';
    $doneDetail = $done . ' dari ' . $total . ' peserta';
@endphp

<div class="mt-5 border-t border-slate-100 pt-4">
    <x-learning.participant-progress :segments="$segments" :done="$done" :total="$total" />
</div>

<div class="mt-5 border-t border-slate-100 pt-4">
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3">
        @if ($quotaPercent !== null)
            <x-learning.donut-indicator :value="$quotaPercent" label="Peserta terdaftar" :detail="$quotaDetail" />
        @endif
        @if ($evaluationPercent !== null)
            <x-learning.donut-indicator :value="$evaluationPercent" label="Evaluasi terisi" :detail="$evaluationDetail" />
        @endif
        @if ($donePercent !== null)
            <x-learning.donut-indicator :value="$donePercent" label="Evaluasi selesai" :detail="$doneDetail" />
        @endif
    </div>
</div>
