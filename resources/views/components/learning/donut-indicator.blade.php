@props([
    'value' => 0,
    'label',
    'detail' => null,
])

@php
    $value = max(0, min(100, (int) $value));
    $color = $value > 80 ? '#16a34a' : ($value >= 40 ? '#eab308' : '#ef4444');
    $radius = 17;
    $circumference = 2 * pi() * $radius;
    $offset = $circumference * (1 - $value / 100);
@endphp

<div class="flex min-w-0 items-center gap-2.5" title="{{ $detail ?: $label }}">
    <span class="relative grid h-12 w-12 shrink-0 place-items-center">
        <svg class="absolute inset-0 h-12 w-12 -rotate-90" viewBox="0 0 44 44" role="img" aria-label="{{ $label }}: {{ $value }} persen">
            <circle cx="22" cy="22" r="{{ $radius }}" fill="none" stroke="#e2e8f0" stroke-width="4" />
            <circle cx="22" cy="22" r="{{ $radius }}" fill="none" stroke="{{ $color }}" stroke-width="4" stroke-linecap="round" stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}" />
        </svg>
        <span class="relative text-[11px] font-extrabold text-slate-800">{{ $value }}%</span>
    </span>
    <span class="min-w-0">
        <span class="block text-xs font-semibold leading-tight text-slate-700">{{ $label }}</span>
        @if ($detail)
            <span class="block text-[11px] leading-tight text-slate-400">{{ $detail }}</span>
        @endif
    </span>
</div>
