<x-dashboard-layout title="Pengajuan Bawahan">
    <div class="learning-ui">
    <div class="mx-auto max-w-5xl space-y-6">
        <section class="orbit-stage" data-reveal>
            <div class="orbit-stage__copy"><p class="orbit-eyebrow">Learning / Supervisor</p><h1>Status tim, terlihat.</h1><p class="mt-4 max-w-xl leading-7">Lihat status pengajuan training pegawai yang kamu bina.</p><div class="orbit-stage__actions"><a href="{{ route('learning.index') }}" class="orbit-btn orbit-btn-primary">Lihat training</a></div></div>
        </section>
        <div class="grid gap-4 sm:grid-cols-3"><x-learning.stat-tile label="Total pengajuan" :value="$requests->count()" tone="cobalt"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 6h16M4 12h16M4 18h16"/></svg></x-learning.stat-tile><x-learning.stat-tile label="Menunggu" :value="$requests->whereIn('status', ['diajukan', 'menunggu'])->count()" tone="amber"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg></x-learning.stat-tile><x-learning.stat-tile label="Disetujui" :value="$requests->whereIn('status', ['disetujui', 'hadir'])->count()" tone="teal"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m5 13 4 4L19 7"/></svg></x-learning.stat-tile></div>

        <div class="space-y-4">
            @forelse ($requests as $row)
                <div class="lu-panel" data-reveal>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-4">
                            @if ($row->training)
                                <x-learning.training-cover :training="$row->training" variant="thumb" />
                            @else
                                <span class="training-cover training-cover-thumb training-cover-orbit" aria-hidden="true"></span>
                            @endif
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-800">{{ $row->training_title }}</h3>
                                <p class="mt-1 text-sm text-slate-500">{{ $row->proposer->name ?? '-' }} · {{ $row->candidate_name }} · {{ $row->unit_kerja ?: '-' }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ optional($row->proposed_start_date)->format('d-m-Y') ?: 'Tanggal belum ditentukan' }} · {{ ucfirst($row->type) }}</p>
                            </div>
                        </div>
                        <x-learning.status-pill :status="$row->status" />
                    </div>
                    @if ($row->decision_note)
                        <p class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-700">Alasan: {{ $row->decision_note }}</p>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl bg-white p-8 text-center text-sm text-slate-400">Belum ada pengajuan dari bawahan.</div>
            @endforelse
        </div>
    </div>
</div>
</x-dashboard-layout>
