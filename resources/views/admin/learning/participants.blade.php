<x-dashboard-layout title="Peserta Training">
    <div class="mx-auto max-w-6xl">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.learning.index') }}" class="text-sm text-blue-600">← Kelola Training</a>
                <h2 class="mt-2 text-2xl font-extrabold text-slate-800">Peserta: {{ $training->title }}</h2>
                <p class="mt-1 text-sm text-slate-500">Trainer: {{ $training->trainer ?: 'Belum ditentukan' }} · Kelola pendaftar, peserta yang disetujui, dan kehadiran.</p>
                <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                    <span class="rounded-full bg-slate-100 px-3 py-2 text-slate-600">Disetujui: {{ $training->approvedParticipantCount() }}{{ $training->quota ? ' / '.$training->quota : '' }}</span>
                    <span class="rounded-full bg-emerald-50 px-3 py-2 text-emerald-700">Hadir: {{ $requests->where('status', \App\Models\LearningRequest::STATUS_PRESENT)->count() }}</span>
                    <span class="rounded-full bg-red-50 px-3 py-2 text-red-700">Tidak hadir: {{ $requests->where('status', \App\Models\LearningRequest::STATUS_ABSENT)->count() }}</span>
                    @if ($training->quota)<span class="rounded-full bg-amber-50 px-3 py-2 text-amber-700">Sisa kuota: {{ $training->remainingQuota() }}</span>@endif
                    <a href="{{ route('admin.learning.training.post-test', $training) }}" class="rounded-full bg-blue-600 px-3 py-2 text-xs font-semibold text-white">Post Test</a>
                    <a href="{{ route('admin.learning.training.participants.export', $training) }}" class="rounded-full border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600">Export CSV</a>
                </div>
            </div>
        </div>

        @if (session('success'))<div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-700">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">Alasan penolakan wajib diisi minimal 3 karakter.</div>@endif

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500"><tr><th class="p-4">Peserta</th><th class="p-4">NIK</th><th class="p-4">Bagian</th><th class="p-4">Status</th><th class="p-4">Kehadiran</th><th class="p-4">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($requests as $row)
                            <tr>
                                <td class="p-4"><p class="font-semibold text-slate-700">{{ $row->candidate_name }}</p><p class="text-xs text-slate-400">Pengaju: {{ $row->proposer->name ?? '-' }}</p></td>
                                <td class="p-4">{{ $row->proposer_nik ?: '-' }}</td>
                                <td class="p-4">{{ $row->unit_kerja ?: '-' }}</td>
                                <td class="p-4"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold">{{ $row->statusLabel() }}</span>@if($row->decision_note)<p class="mt-2 text-xs text-red-600">{{ $row->decision_note }}</p>@endif</td>
                                <td class="p-4">@if($row->attended_at)<p class="text-xs font-semibold text-emerald-700">{{ $row->attended_at->format('d-m-Y H:i') }}</p>@endif @if(in_array($row->status, [\App\Models\LearningRequest::STATUS_PRESENT, \App\Models\LearningRequest::STATUS_ABSENT], true))<p class="text-xs text-slate-500">{{ $row->status === \App\Models\LearningRequest::STATUS_PRESENT ? 'Hadir' : 'Tidak hadir' }}{{ $row->attendance_note ? ' · '.$row->attendance_note : '' }}</p>@else<span class="text-xs text-slate-400">Belum diisi</span>@endif</td>
                                <td class="p-4">
                                    @if ($row->status === \App\Models\LearningRequest::STATUS_PENDING)
                                        <div class="flex flex-wrap gap-2">
                                            <form method="POST" action="{{ route('admin.learning.training.participants.approve', [$training, $row]) }}">@csrf<button class="rounded-xl bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">Setujui</button></form>
                                            <form method="POST" action="{{ route('admin.learning.training.participants.reject', [$training, $row]) }}" class="flex gap-2"><input name="decision_note" required minlength="3" placeholder="Alasan penolakan" class="w-44 rounded-xl border-slate-200 text-xs"><button class="rounded-xl bg-red-600 px-3 py-2 text-xs font-semibold text-white">Tolak</button></form>
                                        </div>
                                    @elseif (in_array($row->status, [\App\Models\LearningRequest::STATUS_APPROVED, \App\Models\LearningRequest::STATUS_PRESENT, \App\Models\LearningRequest::STATUS_ABSENT], true))
                                        @if (! $training->hasFixedDate() || $training->start_date->isFuture())
                                            <span class="text-xs text-slate-400">Absensi dibuka setelah tanggal pasti ditentukan: {{ $training->dateLabel() }}</span>
                                        @else
                                            <form method="POST" action="{{ route('admin.learning.training.participants.attendance', [$training, $row]) }}" class="flex flex-wrap items-center gap-2">
                                                @csrf
                                                <input type="hidden" name="hadir" value="{{ $row->status === \App\Models\LearningRequest::STATUS_PRESENT ? 0 : 1 }}">
                                                <input name="attendance_note" value="{{ $row->attendance_note }}" placeholder="Catatan (opsional)" class="w-40 rounded-xl border-slate-200 text-xs">
                                                <button class="rounded-xl {{ $row->status === \App\Models\LearningRequest::STATUS_PRESENT ? 'bg-amber-500' : 'bg-emerald-600' }} px-3 py-2 text-xs font-semibold text-white">{{ $row->status === \App\Models\LearningRequest::STATUS_PRESENT ? 'Tandai tidak hadir' : 'Tandai hadir' }}</button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">Tidak ada aksi</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-8 text-center text-slate-400">Belum ada pendaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-dashboard-layout>
