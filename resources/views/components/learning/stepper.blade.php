@props([
    'steps' => [],
    'current' => 1,
])

<nav {{ $attributes->merge(['class' => 'learning-stepper']) }} aria-label="Tahapan proses" data-reveal>
    @foreach ($steps as $index => $step)
        @php $number = $index + 1; $done = $number < $current; $active = $number === $current; @endphp
        <div class="learning-step {{ $done ? 'is-done' : '' }} {{ $active ? 'is-active' : '' }}">
            <span class="learning-step-dot">{{ $done ? '✓' : $number }}</span>
            <span>{{ $step }}</span>
        </div>
        @if (! $loop->last)<span class="learning-step-line {{ $done ? 'is-done' : '' }}" aria-hidden="true"></span>@endif
    @endforeach
</nav>