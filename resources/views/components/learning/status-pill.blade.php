@props(['status'])

@php
    [$label, $classes] = match ($status) {
        'diajukan' => ['Menunggu keputusan', 'bg-amber-50 text-amber-700 ring-amber-200'],
        'menunggu' => ['Menunggu HRD', 'bg-amber-50 text-amber-700 ring-amber-200'],
        'disetujui' => ['Disetujui', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'hadir' => ['Hadir', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'ditolak' => ['Ditolak', 'bg-rose-50 text-rose-700 ring-rose-200'],
        'tidak_hadir' => ['Tidak hadir', 'bg-rose-50 text-rose-700 ring-rose-200'],
        'dibatalkan' => ['Dibatalkan', 'bg-slate-100 text-slate-600 ring-slate-200'],
        default => [ucfirst((string) $status), 'bg-slate-100 text-slate-600 ring-slate-200'],
    };
@endphp

<span class="inline-flex shrink-0 items-center rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset {{ $classes }}">{{ $label }}</span>
