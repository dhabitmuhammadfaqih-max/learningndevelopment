@props(['at' => null, 'finished' => false])

@php
    // ponytail: hitung mundur dirender statis per muat halaman; tambah interval
    // Alpine kalau nanti butuh berdetak tanpa refresh.
    $text = 'Selesai';
    if (! $finished && $at) {
        $minutes = (int) now()->diffInMinutes($at, false);
        if ($minutes <= 0) {
            $text = 'Sudah berlangsung';
        } elseif ($minutes >= 1440) {
            $text = 'Mulai dalam: ' . intdiv($minutes, 1440) . ' hari ' . intdiv($minutes % 1440, 60) . ' jam';
        } elseif ($minutes >= 60) {
            $text = 'Mulai dalam: ' . intdiv($minutes, 60) . ' jam ' . ($minutes % 60) . ' menit';
        } else {
            $text = 'Mulai dalam: ' . $minutes . ' menit';
        }
    }
@endphp

<span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700 ring-1 ring-inset ring-blue-100">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7.5V12l3 2"/></svg>
    {{ $text }}
</span>
