@props([
    'segments' => [],
    'done' => 0,
    'total' => 0,
])

@php
    $palette = [
        'done' => ['bg' => 'bg-emerald-500', 'dot' => 'bg-emerald-500', 'text' => 'Selesai'],
        'pending' => ['bg' => 'bg-amber-400', 'dot' => 'bg-amber-400', 'text' => 'Menunggu atasan'],
        'empty' => ['bg' => 'bg-rose-300', 'dot' => 'bg-rose-300', 'text' => 'Belum diisi peserta'],
        'notstarted' => ['bg' => 'bg-slate-200', 'dot' => 'bg-slate-200', 'text' => 'Belum dimulai'],
    ];

    $lastFilled = null;
    foreach ($segments as $index => $segment) {
        if (($segment['state'] ?? 'notstarted') !== 'notstarted') {
            $lastFilled = $index;
        }
    }

    $percent = $total > 0 ? (int) round($done / $total * 100) : 0;
    $compact = $total > 30;
@endphp

<div>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Progres evaluasi peserta</p>
        <p class="text-xs font-semibold text-slate-500">{{ $done }} dari {{ $total }} selesai</p>
    </div>

    @if ($total === 0)
        <p class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-400">Belum ada peserta yang disetujui HRD.</p>
    @elseif ($compact)
        <div class="mt-2 flex items-center gap-3">
            <div class="h-2.5 min-w-0 flex-1 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ $done }} dari {{ $total }} peserta selesai evaluasi">
                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $percent }}%"></div>
            </div>
            <span class="shrink-0 text-xs font-extrabold text-slate-700">{{ $percent }}%</span>
        </div>
        <p class="mt-1.5 text-[11px] text-slate-400">{{ $total }} peserta · {{ $done }} selesai · tampilan ringkas karena peserta lebih dari 30.</p>
    @else
        <div class="mt-2 flex items-center gap-1">
            @foreach ($segments as $index => $segment)
                @php
                    $state = $segment['state'] ?? 'notstarted';
                    $style = $palette[$state] ?? $palette['notstarted'];
                @endphp
                <span class="h-2.5 min-w-0 flex-1 rounded-full {{ $style['bg'] }}" title="{{ $segment['label'] ?? '' }} — {{ $style['text'] }}"></span>
                @if ($index === $lastFilled)
                    <span class="ml-1 shrink-0 rounded-full bg-[#0B6CFF] px-2 py-0.5 text-[10px] font-bold text-white" title="{{ $done }} dari {{ $total }} peserta selesai evaluasi">{{ $done }}</span>
                @endif
            @endforeach
        </div>
    @endif

    <ul class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-slate-500">
        @foreach (['done', 'pending', 'empty', 'notstarted'] as $state)
            <li class="flex items-center gap-1.5">
                <span class="h-2 w-2 rounded-full {{ $palette[$state]['dot'] }}" aria-hidden="true"></span>
                {{ $palette[$state]['text'] }}
            </li>
        @endforeach
    </ul>
</div>
