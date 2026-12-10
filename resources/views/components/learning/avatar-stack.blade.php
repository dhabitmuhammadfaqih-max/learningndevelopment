@props([
    'avatars' => [],
    'extra' => 0,
])

<div class="flex items-center -space-x-2" aria-label="Peserta pelatihan">
    @foreach ($avatars as $avatar)
        <span class="grid h-8 w-8 place-items-center rounded-full border-2 border-white bg-{{ $avatar['color'] ?? 'blue' }}-100 text-[10px] font-bold text-{{ $avatar['color'] ?? 'blue' }}-700" title="{{ $avatar['name'] ?? '' }}">
            {{ $avatar['initials'] ?? '?' }}
        </span>
    @endforeach
    @if ($extra > 0)
        <span class="grid h-8 w-8 place-items-center rounded-full border-2 border-white bg-blue-600 text-[10px] font-bold text-white">+{{ $extra }}</span>
    @endif
</div>
