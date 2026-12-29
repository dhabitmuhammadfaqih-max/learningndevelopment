@props([
    'label',
    'value',
    'detail' => null,
    'tone' => 'cobalt',
])

<div {{ $attributes->merge(['class' => 'learning-stat-tile learning-stat-'.$tone]) }} data-reveal>
    <div class="learning-stat-icon" aria-hidden="true">{{ $slot }}</div>
    <div><p>{{ $label }}</p><strong>{{ $value }}</strong>@if ($detail)<span>{{ $detail }}</span>@endif</div>
</div>