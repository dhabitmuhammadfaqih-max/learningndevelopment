<x-dashboard-layout title="Pengajuan Bawahan">
    <div class="mx-auto max-w-5xl">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-800">Pengajuan Bawahan</h2>
                <p class="mt-1 text-sm text-slate-500">Lihat status pengajuan training pegawai yang kamu bina.</p>
            </div>
            <a href="{{ route('learning.index') }}" class="text-sm text-blue-600">Lihat Training</a>
        </div>

        <div class="space-y-4">
            @forelse ($requests as $row)
                <div class="rounded-2xl bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-slate-800">{{ $row->training_title }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ $row->proposer->name ?? '-' }} · {{ $row->candidate_name }} · {{ $row->unit_kerja ?: '-' }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ optional($row->proposed_start_date)->format('d-m-Y') ?: 'Tanggal belum ditentukan' }} · {{ ucfirst($row->type) }}</p>
                        </div>
                        <span class="h-fit rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ ucfirst($row->status) }}</span>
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
</x-dashboard-layout>
