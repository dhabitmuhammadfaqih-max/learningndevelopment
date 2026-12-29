@props([
    'training',
    'variant' => 'card',
])

@php
    $seed = abs(crc32((string) ($training->id ?? '').'|'.($training->title ?? 'training')));
    $motif = $seed % 4;
    $palette = ($training->type ?? 'internal') === 'external' ? 'dawn' : (($seed % 3) === 0 ? 'tide' : 'orbit');
    if ($training->cancelled_at ?? false) $palette = 'slate';
    $title = $training->title ?? 'Training';
    $uid = uniqid();
@endphp

<div {{ $attributes->merge(['class' => 'training-cover training-cover-'.$variant.' training-cover-'.$palette]) }} aria-label="Sampul {{ $title }}">
    <svg viewBox="0 0 640 360" role="img" aria-hidden="true" preserveAspectRatio="xMidYMid slice">
        <defs>
            <linearGradient id="cover-{{ $seed }}-{{ $uid }}" x1="0" y1="0" x2="1" y2="1">
                @if ($palette === 'dawn') <stop offset="0" stop-color="#ffb627"/><stop offset="1" stop-color="#ff6b4a"/>
                @elseif ($palette === 'tide') <stop offset="0" stop-color="#12b886"/><stop offset="1" stop-color="#2447ff"/>
                @elseif ($palette === 'slate') <stop offset="0" stop-color="#334155"/><stop offset="1" stop-color="#0f172a"/>
                @else <stop offset="0" stop-color="#2447ff"/><stop offset="1" stop-color="#6b5bff"/>
                @endif
            </linearGradient>
            <filter id="grain-{{ $seed }}-{{ $uid }}"><feTurbulence baseFrequency=".8" numOctaves="2" stitchTiles="stitch"/><feColorMatrix type="saturate" values="0"/><feComponentTransfer><feFuncA type="table" tableValues="0 .12"/></feComponentTransfer></filter>
        </defs>
        <rect width="640" height="360" fill="url(#cover-{{ $seed }}-{{ $uid }})"/>
        <rect width="640" height="360" filter="url(#grain-{{ $seed }}-{{ $uid }})" opacity=".6"/>
        @if ($motif === 0)
            <g fill="none" stroke="white" stroke-opacity=".25" stroke-width="2"><circle cx="500" cy="110" r="82"/><circle cx="500" cy="110" r="132"/><circle cx="500" cy="110" r="182"/></g><circle cx="500" cy="28" r="7" fill="#fff" opacity=".8"/>
        @elseif ($motif === 1)
            <g fill="none" stroke="white" stroke-opacity=".2" stroke-width="3"><path d="M-40 300C100 180 170 410 310 240S520 110 680 20"/><path d="M-40 350C100 230 170 460 310 290S520 160 680 70"/><path d="M-40 250C100 130 170 360 310 190S520 60 680-30"/></g>
        @elseif ($motif === 2)
            <g fill="white" opacity=".3">@for($i = 0; $i < 18; $i++)<circle cx="{{ 40 + (($seed + $i * 83) % 560) }}" cy="{{ 30 + (($seed + $i * 47) % 280) }}" r="{{ 2 + ($i % 4) }}"/>@endfor</g><path d="M0 280L640 40M0 340L640 100" stroke="white" stroke-opacity=".18" stroke-width="2"/>
        @else
            <g fill="none" stroke="white" stroke-opacity=".2"><path d="M0 90h640M0 180h640M0 270h640M120 0v360M240 0v360M360 0v360M480 0v360"/><path d="M0 360L640 0" stroke-width="10"/></g><circle cx="360" cy="180" r="58" fill="none" stroke="white" stroke-opacity=".35" stroke-width="2"/>
        @endif
        <rect x="0" y="250" width="640" height="110" fill="url(#cover-{{ $seed }}-{{ $uid }})" opacity=".35"/>
    </svg>
    <span class="training-cover-label">{{ $training->type ?? 'learning' }}</span>
</div>