@props(['row', 'mode' => 'pegawai'])

@php
    $status = $row->status;
    $group = match ($status) {
        'diajukan', 'menunggu' => 'menunggu',
        'disetujui', 'hadir' => 'disetujui',
        'ditolak', 'tidak_hadir' => 'ditolak',
        default => 'lainnya',
    };
    $badgeClass = match ($group) {
        'menunggu' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'disetujui' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'ditolak' => 'bg-rose-50 text-rose-700 ring-rose-200',
        default => 'bg-slate-100 text-slate-600 ring-slate-200',
    };
    $dimmed = in_array($status, ['ditolak', 'tidak_hadir', 'dibatalkan'], true);

    $proposerName = $row->proposer?->name;
    $nik = $row->proposer_nik ?: ($row->proposer?->nik ?? '-');
    $initials = collect(preg_split('/\s+/', (string) $row->candidate_name))
        ->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');

    $price = $row->estimated_price;
    $priceLabel = $price !== null
        ? 'Rp ' . number_format($price, 0, ',', '.')
        : null;
    $badge = $price
        ? ($price >= 1000000
            ? 'Rp ' . rtrim(rtrim(number_format($price / 1000000, 1, ',', '.'), '0'), ',') . ' jt'
            : 'Rp ' . number_format($price / 1000, 0, ',', '.') . ' rb')
        : $row->statusLabel();

    $start = $row->proposed_start_date;
    $end = $row->proposed_end_date;
    $timeLabel = $start
        ? $start->format('d.m.Y')
            . ($row->proposed_start_time ? ' ' . $row->proposed_start_time->format('H:i') : '')
            . ($end && ! $end->equalTo($start) ? ' – ' . $end->format('d.m.Y') : '')
            . ($end && $end->equalTo($start) && $row->proposed_end_time ? ' – ' . $row->proposed_end_time->format('H:i') : '')
        : 'Belum ditentukan';
    $summary = $row->proposal_note
        ?: 'Bagian ' . ($row->unit_kerja ?: '-') . ' · Waktu ' . $timeLabel . ' · Estimasi ' . ($priceLabel ?: '-');

    $search = \Illuminate\Support\Str::lower(
        $row->training_title . ' ' . $row->candidate_name . ' ' . $proposerName . ' ' . $nik . ' ' . $row->unit_kerja
    );

    $canCancel = $mode === 'pegawai' && $row->is_registration && in_array($status, ['menunggu', 'disetujui'], true);
    $canDecide = $mode === 'hrd' && $status === 'diajukan';
    $showMenu = $canCancel || $canDecide;
    $detailId = 'request-detail-' . $row->id;
@endphp

<article data-group="{{ $group }}" data-search="{{ $search }}"
         :class="{ 'hidden': ! (tab === 'all' || tab === $el.dataset.group) || (q !== '' && ! $el.dataset.search.includes(q.toLowerCase())) }"
         class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-blue-200 sm:p-5 {{ $dimmed ? 'opacity-70' : '' }}">
    <div class="flex gap-4">
        <div class="flex w-14 shrink-0 flex-col items-center gap-2">
            @if ($row->type === 'external')
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-sky-50 text-sky-600" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 7l8 4 8-4-8-4Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 12l8 4 8-4M4 17l8 4 8-4"/></svg>
                </span>
            @else
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-blue-50 text-blue-600" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Z"/><path stroke-linecap="round" d="M4 5.5V19M8 7h8M8 11h8"/></svg>
                </span>
            @endif
            <span class="max-w-full truncate rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset {{ $badgeClass }}" title="{{ $badge }}">{{ $badge }}</span>
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ $row->type === 'external' ? 'External' : 'Internal' }}</span>
                    <h3 class="truncate text-base font-extrabold text-slate-900 sm:text-lg">{{ $row->training_title }}</h3>
                </div>
                @if ($showMenu)
                    <div x-data="{ menu: false }" class="relative shrink-0">
                        <button type="button" @click="menu = !menu" @click.outside="menu = false" :aria-expanded="menu" aria-label="Aksi lainnya"
                                class="grid h-9 w-9 place-items-center rounded-xl text-slate-400 hover:bg-slate-50 hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                            <span aria-hidden="true" class="text-xl leading-none">⋮</span>
                        </button>
                        <div x-show="menu" x-cloak x-transition class="absolute right-0 z-20 mt-2 w-56 rounded-xl border border-slate-100 bg-white p-1.5 shadow-xl">
                            @if ($canCancel)
                                <form method="POST" action="{{ route('learning.requests.cancel', $row) }}" onsubmit="return confirm('Batalkan pendaftaran ini?')">
                                    @csrf
                                    <button class="w-full rounded-lg px-3 py-2 text-left text-sm font-semibold text-rose-600 hover:bg-rose-50">Batalkan pendaftaran</button>
                                </form>
                            @endif
                            @if ($canDecide)
                                <form method="POST" action="{{ route('admin.learning.requests.approve', $row) }}">
                                    @csrf
                                    <button class="w-full rounded-lg px-3 py-2 text-left text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('admin.learning.requests.reject', $row) }}" class="border-t border-slate-100 px-3 pt-2 pb-1">
                                    @csrf
                                    <label class="block text-[11px] font-semibold text-slate-400" for="reject-note-{{ $row->id }}">Alasan penolakan</label>
                                    <input id="reject-note-{{ $row->id }}" name="decision_note" required minlength="3" placeholder="Minimal 3 karakter" class="mt-1 w-full rounded-lg border-slate-200 text-xs">
                                    <button class="mt-1.5 w-full rounded-lg px-2 py-1.5 text-left text-sm font-semibold text-rose-600 hover:bg-rose-50">Tolak</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
                <span class="grid h-6 w-6 place-items-center rounded-full bg-blue-100 text-[10px] font-bold text-blue-700" aria-hidden="true">{{ $initials ?: '?' }}</span>
                <span class="font-semibold text-slate-700">{{ $row->candidate_name }}</span>
                <span>· diusulkan oleh {{ $proposerName ?: $nik }}@if ($proposerName && $nik !== '-') ({{ $nik }})@endif</span>
            </div>

            <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-500">{{ $summary }}</p>

            @if ($status === 'ditolak' && $row->decision_note)
                <p class="mt-2 line-clamp-1 text-xs font-semibold text-rose-600">Alasan ditolak: {{ $row->decision_note }}</p>
            @endif

            <div class="mt-3 flex flex-wrap items-center gap-2">
                @if ($mode === 'hrd' && $status === 'disetujui')
                    @if ($row->training_id)
                        <a href="{{ route('admin.learning.edit', $row->training_id) }}" class="inline-flex items-center gap-2 rounded-full bg-[#0B6CFF] px-4 py-2 text-sm font-bold text-white hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Buka Form Pelatihan</a>
                    @else
                        <a href="{{ route('admin.learning.create-from-request', $row) }}" class="inline-flex items-center gap-2 rounded-full bg-[#0B6CFF] px-4 py-2 text-sm font-bold text-white hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Buat Pelatihan</a>
                    @endif
                @else
                    <button type="button"
                            @click="openId = openId === {{ $row->id }} ? null : {{ $row->id }}"
                            :aria-expanded="openId === {{ $row->id }} ? 'true' : 'false'"
                            aria-controls="{{ $detailId }}"
                            class="inline-flex items-center gap-2 rounded-full bg-[#0B6CFF] px-4 py-2 text-sm font-bold text-white hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                        {{ $mode === 'hrd' ? ($canDecide ? 'Tinjau' : 'Lihat Detail') : 'Lihat Detail' }}
                    </button>
                @endif
                <x-learning.status-pill :status="$status" />
                @if (in_array($status, ['disetujui', 'hadir'], true))
                    <x-learning.countdown-pill :at="$start" :finished="$status === 'hadir'" />
                @endif
            </div>

            <div id="{{ $detailId }}" x-show="openId === {{ $row->id }}" x-cloak x-transition class="mt-3 rounded-xl border border-slate-100 bg-slate-50 p-4">
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Jenis usulan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-700">{{ $row->type === 'external' ? 'External' : 'Internal' }} · {{ $row->is_registration ? 'Pendaftaran pelatihan' : 'Usulan pelatihan' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Nama calon peserta</dt>
                        <dd class="mt-0.5 font-semibold text-slate-700">{{ $row->candidate_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">NIK pengusul</dt>
                        <dd class="mt-0.5 font-semibold text-slate-700">{{ $nik }}@if ($proposerName) · {{ $proposerName }}@endif</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Bagian</dt>
                        <dd class="mt-0.5 font-semibold text-slate-700">{{ $row->unit_kerja ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Usulan waktu pelaksanaan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-700">{{ $timeLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Estimasi harga</dt>
                        <dd class="mt-0.5 font-semibold text-slate-700">{{ $priceLabel ?: '-' }}</dd>
                    </div>
                    @if ($row->proposal_note)
                        <div class="sm:col-span-2">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Keterangan pengajuan</dt>
                            <dd class="mt-0.5 whitespace-pre-line text-slate-700">{{ $row->proposal_note }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Status</dt>
                        <dd class="mt-0.5 font-semibold text-slate-700">{{ $row->statusLabel() }}@if ($row->decided_at) · {{ $row->decided_at->format('d.m.Y H:i') }}@endif</dd>
                    </div>
                    @if ($row->decision_note)
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Alasan keputusan</dt>
                            <dd class="mt-0.5 whitespace-pre-line text-slate-700">{{ $row->decision_note }}</dd>
                        </div>
                    @endif
                    @if ($row->attended_at || $row->attendance_note)
                        <div class="sm:col-span-2">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Kehadiran</dt>
                            <dd class="mt-0.5 font-semibold text-slate-700">{{ $row->attended_at ? 'Hadir ' . $row->attended_at->format('d.m.Y H:i') : '-' }}@if ($row->attendance_note) · {{ $row->attendance_note }}@endif</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</article>
