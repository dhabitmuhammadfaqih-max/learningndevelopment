@props([
    'eyebrow' => null,
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'learning-section-head']) }} data-reveal>
    @if ($eyebrow)<p class="learning-eyebrow">{{ $eyebrow }}</p>@endif
    <div class="learning-section-head-row"><h2>{{ $title }}</h2>{{ $slot }}</div>
    @if ($description)<p class="learning-section-description">{{ $description }}</p>@endif
</div>