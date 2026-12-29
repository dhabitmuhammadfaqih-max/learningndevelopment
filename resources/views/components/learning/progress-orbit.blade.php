@props([
    'value' => 0,
    'label' => 'Progress',
    'size' => 'md',
])

@php $value = max(0, min(100, (int) $value)); $gid = 'orbit-gradient-'.uniqid(); @endphp
<div class="progress-orbit progress-orbit-{{ $size }}" style="--orbit-value: {{ $value }}" data-orbit data-orbit-value="{{ $value }}" role="img" aria-label="{{ $label }}: {{ $value }} persen">
    <svg viewBox="0 0 64 64" aria-hidden="true">
        <defs><linearGradient id="{{ $gid }}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2447ff"/><stop offset="1" stop-color="#6b5bff"/></linearGradient></defs>
        <circle cx="32" cy="32" r="26" class="progress-orbit-track"/>
        <circle cx="32" cy="32" r="26" class="progress-orbit-fill" pathLength="100" stroke="url(#{{ $gid }})"/>
    </svg>
    <span class="progress-orbit-value">{{ $value }}<small>%</small></span>
    @if ($label)<span class="progress-orbit-label">{{ $label }}</span>@endif
</div>