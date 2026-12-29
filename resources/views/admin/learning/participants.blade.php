<x-dashboard-layout title="Peserta Training">
    <div class="learning-ui">
    <div class="mx-auto max-w-6xl space-y-6">
        <section class="lu-masthead">
            <div>
                <a href="{{ route('admin.learning.index') }}" class="lu-kicker">← Kelola training</a>
                <h1 class="mt-2">Peserta: {{ $training->title }}</h1>
                <p class="mt-2 text-sm">Trainer: {{ $training->trainer ?: 'Belum ditentukan' }} · Kelola pendaftar, persetujuan, dan kehadiran.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.learning.training.post-test', $training) }}" class="lu-action lu-action-solid">Post test</a>
                <a href="{{ route('admin.learning.training.participants.export', $training) }}" class="lu-action lu-action-ghost">Export CSV</a>
            </div>
        </section>
        <dl class="lu-strip" aria-label="Ringkasan peserta">
            <div><dt>Disetujui</dt><dd>{{ $training->approvedParticipantCount() }}{{ $training->quota ? ' / '.$training->quota : '' }}</dd></div>
            <div><dt>Hadir</dt><dd>{{ $requests->where('status', \App\Models\LearningRequest::STATUS_PRESENT)->count() }}</dd></div>
            <div><dt>Tidak hadir</dt><dd>{{ $requests->where('status', \App\Models\LearningRequest::STATUS_ABSENT)->count() }}</dd></div>
            @if ($training->quota)
                <div><dt>Sisa kuota</dt><dd>{{ $training->remainingQuota() }}</dd></div>
            @endif
        </dl>

        @if (session('success'))<div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-700">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">Alasan penolakan wajib diisi minimal 3 karakter.</div>@endif

        <div class="lu-table">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead><tr><th class="p-4">Peserta</th><th class="p-4">NIK</th><th class="p-4">Bagian</th><th class="p-4">Status</th><th class="p-4">Kehadiran</th><th class="p-4">Aksi</th></tr></thead>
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
</div>
</x-dashboard-layout>
