@props([
    'group',
    'index' => 0,
    'open' => false,
    'card' => 'learning.training-card',
])

@php
    $key = $group['key'];
    $id = 'learning-month-' . $index . '-' . preg_replace('/[^a-z0-9]+/i', '-', $key);
    $count = $group['trainings']->count();
    $completed = $group['trainings']->filter(fn ($training) => $training->hasEnded())->count();
    $parts = $key === 'undated' ? ['—', 'Tanpa tanggal'] : explode('-', $key);
    $monthNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $monthLabel = $key === 'undated' ? '—' : ($monthNames[(int) ($parts[1] ?? 0)] ?? '');
    $monthShort = $key === 'undated' ? 'TBD' : mb_strtoupper(mb_substr($monthLabel, 0, 3));
    $yearLabel = $key === 'undated' ? '' : ($parts[0] ?? '');
@endphp

<section data-group="{{ $key }}" data-open="{{ $open ? 'true' : 'false' }}" class="catalog-month overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <button type="button"
            @click="toggle('{{ $key }}')"
            :aria-expanded="open['{{ $key }}'] ? 'true' : 'false'"
            aria-controls="{{ $id }}"
            class="catalog-month-head flex w-full items-stretch gap-4 text-left transition hover:bg-blue-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-blue-500">
        <span class="catalog-month-index" aria-hidden="true">
            <strong>{{ $monthShort }}</strong>
            <small>{{ $yearLabel }}</small>
        </span>
        <span class="catalog-month-body flex-1 border-l border-slate-100 px-4 py-4 sm:px-5">
            <span class="block truncate font-extrabold text-slate-900 sm:text-lg">{{ $group['label'] }}</span>
            <span class="mt-0.5 block text-xs text-slate-500">
                @if ($count)
                    {{ $count }} pelatihan · {{ $completed }} selesai
                @else
                    Belum ada pelatihan bulan ini
                @endif
            </span>
        </span>
        <span class="catalog-month-count" aria-hidden="true">{{ str_pad((string) $count, 2, '0', STR_PAD_LEFT) }}</span>
        <svg class="mr-5 h-5 w-5 shrink-0 self-center text-slate-400 transition-transform duration-300" :class="open['{{ $key }}'] ? 'rotate-180' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
    </button>

    <div id="{{ $id }}" class="grid transition-[grid-template-rows] duration-300 ease-out" :class="open['{{ $key }}'] ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
        <div class="overflow-hidden" :inert="! open['{{ $key }}']">
            <div class="border-t border-slate-100 transition-opacity duration-200" :class="open['{{ $key }}'] ? 'opacity-100' : 'opacity-0'">
                @if ($count)
                    <div class="divide-y divide-slate-100">
                        @foreach ($group['trainings'] as $training)
                            <x-dynamic-component :component="$card" :training="$training" />
                        @endforeach
                    </div>
                @else
                    <div class="px-5 py-8 text-center text-sm text-slate-400">Belum ada pelatihan bulan ini.</div>
                @endif
            </div>
        </div>
    </div>
</section>
