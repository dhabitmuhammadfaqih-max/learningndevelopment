@props(['training'])

@php
    $trainers = collect(preg_split('/[,\n]+/', (string) $training->trainer, -1, PREG_SPLIT_NO_EMPTY))
        ->map(fn ($name) => trim($name))->filter()->values();
    $names = $trainers->isNotEmpty() ? $trainers : collect([$training->creator?->name ?: 'Penyelenggara']);
@endphp

<article class="catalog-row grid gap-4 px-4 py-5 sm:px-5 md:grid-cols-[88px_56px_minmax(0,1fr)]" data-reveal>
    @php
        $fixedDate = $training->hasFixedDate() ? $training->start_date : null;
    @endphp
    <div class="catalog-row-date">
        <strong>{{ $fixedDate ? $fixedDate->format('d') : '—' }}</strong>
        <span>{{ $fixedDate ? $fixedDate->translatedFormat('M Y') : ($training->planned_year ? 'Rencana' : 'Tanggal') }}</span>
        <em>{{ $training->type }}</em>
    </div>
    <x-learning.training-cover :training="$training" variant="thumb" />
    <div class="min-w-0">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <h3 class="text-lg font-extrabold leading-snug text-slate-900">
                    <a href="{{ route('learning.show', $training) }}" class="hover:text-blue-700">{{ $training->title }}</a>
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $fixedDate ? 'Mulai ' . $fixedDate->translatedFormat('d M Y') : $training->dateLabel() }}
                    @if ($training->location) · {{ $training->location }} @endif
                </p>
            </div>
            <div x-data="{
                    open: false,
                    top: 0,
                    left: 0,
                    toggle(el) {
                        this.open = ! this.open;
                        if (this.open) {
                            const r = el.getBoundingClientRect();
                            this.top = r.bottom + 8;
                            this.left = Math.min(Math.max(8, r.right - 176), window.innerWidth - 184);
                        }
                    }
                }" @click.outside="open = false" @scroll.window="open = false" @resize.window="open = false" class="shrink-0">
                <button type="button" @click="toggle($el)" :aria-expanded="open" aria-label="Menu aksi" class="grid h-9 w-9 place-items-center rounded-xl text-slate-400 hover:bg-slate-50 hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                    <span aria-hidden="true" class="text-xl leading-none">⋮</span>
                </button>
                <template x-teleport="body">
                    <div x-show="open" x-cloak @click.stop x-transition class="fixed z-50 w-44 rounded-xl border border-slate-100 bg-white p-1 shadow-xl" :style="'top: ' + top + 'px; left: ' + left + 'px'">
                        <a href="{{ route('learning.show', $training) }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-blue-50 hover:text-blue-600">Lihat detail</a>
                        @if ($training->hasEnded())
                            <a href="{{ route('learning.evaluations.index') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-blue-50 hover:text-blue-600">Evaluasi pelatihan</a>
                        @endif
                    </div>
                </template>
            </div>
        </div>

        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
            @foreach ($names->take(3) as $name)
                @php
                    $initials = collect(explode(' ', $name))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');
                @endphp
                <span class="inline-flex items-center gap-1.5 text-xs text-slate-500" title="{{ $name }}"><span class="grid h-6 w-6 place-items-center rounded-full bg-blue-100 text-[10px] font-bold text-blue-700">{{ $initials ?: '?' }}</span>{{ $name }}</span>
            @endforeach
        </div>

        <x-learning.training-metrics :training="$training" />
    </div>
</article>
