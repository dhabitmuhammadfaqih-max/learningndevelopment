<x-dashboard-layout title="Evaluasi Pelatihan">
    <div class="learning-ui">
    <div class="learning-evals mx-auto max-w-6xl space-y-6">
        <section class="lu-hero orbit-stage" data-reveal>
            <div class="orbit-stage__scrim"></div>
            <div class="orbit-stage__copy"><p class="lu-kicker orbit-eyebrow">Learning / Evaluasi</p><h1>Evaluasi pasca training.</h1><p class="mt-4 max-w-xl text-base leading-7">Isi form evaluasi pelatihan dan lihat bagian atasan yang menunggu.</p></div>
        </section>
        <div class="grid gap-4 sm:grid-cols-2"><x-learning.stat-tile label="Form saya" :value="$myRequests->count()" tone="cobalt"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m5 13 4 4L19 7"/></svg></x-learning.stat-tile><x-learning.stat-tile label="Evaluasi bawahan" :value="$supervised->count()" tone="amber"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg></x-learning.stat-tile></div>
        @if (session('success'))<div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>@endif
        <section class="lu-panel">
            <div class="lu-panel-head">
                <h2 class="detail-section-title">Form saya</h2>
                <span class="lu-panel-count">{{ $myRequests->count() }} pelatihan</span>
            </div>
            <div class="mt-4 divide-y">
                @forelse ($myRequests as $item)
                    @php
                        $row = $item['row'];
                        $evaluation = $item['evaluation'];
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3 py-4" data-reveal>
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            @if ($row->training)
                                <x-learning.training-cover :training="$row->training" variant="thumb" />
                            @endif
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $row->training?->title ?? $row->training_title }}</p>
                                <p class="text-sm text-slate-500">{{ optional($row->training?->start_date)->format('d/m/Y') ?? 'Tanggal belum ditetapkan' }}</p>
                            </div>
                        </div>
                        <div class="ml-auto flex shrink-0 flex-col items-end gap-1 text-right">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($evaluation)
                                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">{{ $evaluation->statusLabel() }}</span>
                                @endif
                                @if ($item['canOpen'])
                                    <a class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700" href="{{ route('learning.evaluations.form', $row->training) }}">{{ $evaluation ? 'Perbaiki' : 'Isi form' }}</a>
                                @else
                                    <button type="button" disabled aria-disabled="true" title="{{ $item['reason'] }}" class="cursor-not-allowed rounded-lg bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-500">{{ $evaluation?->participant_submitted_at ? 'Form terkunci' : 'Belum bisa diisi' }}</button>
                                @endif
                            </div>
                            @unless ($item['canOpen'])
                                <p class="max-w-sm text-xs text-slate-500">{{ $item['reason'] }}</p>
                            @endunless
                        </div>
                    </div>
                @empty
                    <p class="mt-4 text-sm text-slate-500">Belum ada pelatihan yang bisa dievaluasi.</p>
                @endforelse
            </div>
        </section>
        @if ($supervised->isNotEmpty())
            <section class="lu-panel"><div class="lu-panel-head"><h2 class="detail-section-title">Evaluasi bawahan</h2><span class="lu-panel-count">{{ $supervised->count() }} form</span></div>
                @foreach ($supervised as $evaluation)<div class="flex flex-wrap items-center justify-between gap-3 border-b py-4" data-reveal><div class="flex min-w-0 items-center gap-3">@if ($evaluation->training)<x-learning.training-cover :training="$evaluation->training" variant="thumb" />@endif<div><p class="font-semibold">{{ $evaluation->participant->name }}</p><p class="text-sm text-slate-500">{{ $evaluation->training->title }}</p></div></div><a href="{{ route('learning.evaluations.supervisor', $evaluation) }}" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">{{ $evaluation->isDone() ? 'Lihat' : 'Isi bagian atasan' }}</a></div>@endforeach
            </section>
        @endif
    </div>
</div>
</x-dashboard-layout>
