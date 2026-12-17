@props(['training'])

@php
    $trainers = collect(preg_split('/[,\n]+/', (string) $training->trainer, -1, PREG_SPLIT_NO_EMPTY))
        ->map(fn ($name) => trim($name))->filter()->values();
    $names = $trainers->isNotEmpty() ? $trainers : collect([$training->creator?->name ?: 'Penyelenggara']);
@endphp

<article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-6">
    <div class="flex items-start gap-4">
        <div class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-blue-50 text-blue-600" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-7 w-7"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Z"/><path stroke-linecap="round" d="M4 5.5V19M8 7h8M8 11h8"/></svg>
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <div class="mb-1 flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-blue-700">{{ $training->type }}</span>
                        @if ($training->is_draft)
                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-700">Draft</span>
                        @endif
                        @if ($training->cancelled_at)
                            <span class="inline-flex rounded-full bg-red-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-red-700">Dibatalkan: {{ $training->cancel_reason }}</span>
                        @endif
                    </div>
                    <h3 class="truncate text-lg font-extrabold text-slate-900 sm:text-xl">{{ $training->title }}</h3>
                    <p class="mt-1 text-xs text-slate-500">Mulai: {{ $training->hasFixedDate() ? $training->start_date->format('d.m.Y') : $training->dateLabel() }}</p>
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
                                this.left = Math.min(Math.max(8, r.right - 240), window.innerWidth - 248);
                            }
                        }
                    }" @click.outside="open = false" @scroll.window="open = false" @resize.window="open = false" class="shrink-0">
                    <button type="button" @click="toggle($el)" :aria-expanded="open" aria-label="Menu aksi" class="grid h-9 w-9 place-items-center rounded-xl text-slate-400 hover:bg-slate-50 hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                        <span aria-hidden="true" class="text-xl leading-none">⋮</span>
                    </button>
                    <template x-teleport="body">
                        <div x-show="open" x-cloak @click.stop x-transition class="fixed z-50 w-60 rounded-xl border border-slate-100 bg-white p-1.5 shadow-xl" :style="'top: ' + top + 'px; left: ' + left + 'px'">
                        <a href="{{ route('admin.learning.training.participants', $training) }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-blue-50 hover:text-blue-600">
                            <span>Peserta ({{ $training->participants_count }})</span>
                            @if ($training->pending_participants_count > 0)
                                <span class="rounded-full bg-amber-500 px-2 py-0.5 text-xs text-white">{{ $training->pending_participants_count }}</span>
                            @endif
                        </a>
                        <a href="{{ route('admin.learning.training.materials', $training) }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-blue-50 hover:text-blue-600">Materi</a>
                        <a href="{{ route('admin.learning.edit', $training) }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-blue-50 hover:text-blue-600">Edit</a>
                        <a href="{{ route('admin.learning.training.participants.export', $training) }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-blue-50 hover:text-blue-600">Export</a>
                        @unless ($training->cancelled_at)
                            <form method="POST" action="{{ route('admin.learning.cancel', $training) }}" class="mt-1 border-t border-slate-100 px-3 pt-2 pb-1">
                                @csrf
                                <input name="cancel_reason" required minlength="3" placeholder="Alasan batal" aria-label="Alasan batal" class="w-full rounded-lg border-slate-200 text-xs">
                                <button class="mt-1.5 w-full rounded-lg px-2 py-1.5 text-left text-sm font-semibold text-amber-600 hover:bg-amber-50">Batalkan</button>
                            </form>
                        @endunless
                        <form method="POST" action="{{ route('admin.learning.destroy', $training) }}" class="border-t border-slate-100 px-3 pt-2 pb-1">
                            @csrf @method('DELETE')
                            <button class="w-full rounded-lg px-2 py-1.5 text-left text-sm font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                        </form>
                                            </div>
                    </template>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @foreach ($names->take(3) as $name)
                    @php
                        $initials = collect(explode(' ', $name))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');
                    @endphp
                    <span class="inline-flex items-center gap-1.5 text-xs text-slate-500" title="{{ $name }}"><span class="grid h-6 w-6 place-items-center rounded-full bg-blue-100 text-[10px] font-bold text-blue-700">{{ $initials ?: '?' }}</span>{{ $name }}</span>
                @endforeach
                @if ($training->location)
                    <span class="text-xs text-slate-400">· {{ $training->location }}</span>
                @endif
            </div>
        </div>
    </div>

    <x-learning.training-metrics :training="$training" />
</article>
