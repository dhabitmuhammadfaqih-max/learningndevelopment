<x-dashboard-layout title="Permintaan Edit Penilaian">

<div class="max-w-4xl mx-auto px-4 py-6">

    <div class="mb-5">
        <h1 class="text-xl font-bold text-slate-800">Permintaan Edit Penilaian</h1>
        <p class="text-sm text-slate-500 mt-1 max-w-xl">
            Penilai / Atasan Penilai yang ingin mengganti tanggapannya mengajukannya di sini.
            Data penilaian baru berubah setelah Anda menyetujui. Kalau ditolak, data tetap seperti semula.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-green-200 bg-green-50 text-green-700 text-sm px-4 py-3">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 text-red-700 text-sm px-4 py-3">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 text-red-700 text-sm px-4 py-3">{{ $errors->first() }}</div>
    @endif

    <h2 class="text-sm font-bold text-slate-700 mb-3">Menunggu Keputusan ({{ $pending->count() }})</h2>

    @if ($pending->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-400 mb-8">
            Tidak ada permintaan yang menunggu.
        </div>
    @else
        <div class="space-y-4 mb-8">
            @foreach ($pending as $req)
                <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
                        <div>
                            <p class="font-semibold text-slate-800">
                                {{ $req->subject?->name ?? '-' }}
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 ml-1">
                                    {{ ucfirst($req->subjectKind()) }} &middot; {{ $req->tahun }}
                                </span>
                            </p>
                            <p class="text-xs text-slate-400">
                                {{ $req->typeLabel() }} &middot; diajukan {{ $req->requester?->name ?? '-' }}
                                &middot; {{ $req->created_at->format('d/m/Y H:i') }}
                            </p>
                        </div>
                        @if ($req->hrdSudahTandaTangan())
                            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-amber-50 text-amber-700">
                                Penilaian sudah Anda tanda tangani - PDF perlu dicetak ulang
                            </span>
                        @endif
                    </div>

                    <div class="space-y-3 rounded-xl bg-slate-50 border border-slate-100 p-4">
                        @foreach (\App\Models\EvaluationEditRequest::changedFields($req->old_values, $req->new_values) as $field)
                            <div class="text-sm">
                                <p class="text-xs font-semibold text-slate-500">{{ \App\Models\EvaluationEditRequest::FIELD_LABELS[$field] ?? $field }}</p>
                                <p class="text-slate-400 line-through whitespace-pre-line">{{ $req->display($field, $req->old_values[$field] ?? null) }}</p>
                                <p class="text-slate-800 whitespace-pre-line">{{ $req->display($field, $req->new_values[$field] ?? null) }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3 text-sm">
                        <p class="text-xs font-semibold text-slate-500">Alasan perubahan</p>
                        <p class="text-slate-700 whitespace-pre-line">{{ $req->alasan }}</p>
                    </div>

                    <div class="mt-4 flex flex-col sm:flex-row gap-3" x-data="{ tolak: false }">
                        <form method="POST" action="{{ route('admin.edit-requests.approve', $req->id) }}"
                              onsubmit="return confirm('Setujui dan terapkan perubahan ini sekarang?')">
                            @csrf
                            <button type="submit" class="w-full sm:w-auto rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5 transition">
                                Setujui &amp; Terapkan
                            </button>
                        </form>

                        <button type="button" @click="tolak = !tolak"
                                class="rounded-xl border border-red-200 text-red-600 text-sm font-semibold px-5 py-2.5 hover:bg-red-50 transition">
                            Tolak
                        </button>

                        <form method="POST" action="{{ route('admin.edit-requests.reject', $req->id) }}"
                              x-show="tolak" x-cloak class="flex-1 flex flex-col sm:flex-row gap-2">
                            @csrf
                            <input type="text" name="decision_note" required minlength="3" maxlength="1000"
                                   placeholder="Alasan penolakan (dibaca pengaju)"
                                   class="flex-1 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-red-400 focus:ring-1 focus:ring-red-400 outline-none">
                            <button type="submit" class="rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-5 py-2.5 transition">
                                Kirim Penolakan
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <h2 class="text-sm font-bold text-slate-700 mb-3">Riwayat Keputusan (30 terakhir)</h2>

    @if ($history->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-6 text-center text-sm text-slate-400">Belum ada riwayat.</div>
    @else
        <div class="rounded-xl border border-slate-200 divide-y divide-slate-100 overflow-hidden bg-white">
            @foreach ($history as $req)
                <div class="px-4 py-3 text-sm flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-semibold text-slate-800">
                            {{ $req->subject?->name ?? '-' }}
                            <span class="font-normal text-slate-400">&middot; {{ $req->typeLabel() }} &middot; {{ $req->requester?->name ?? '-' }}</span>
                        </p>
                        <p class="text-xs text-slate-400">
                            {{ $req->decided_at?->format('d/m/Y H:i') }} oleh {{ $req->decider?->name ?? '-' }}
                            @if ($req->decision_note) &middot; {{ $req->decision_note }} @endif
                        </p>
                    </div>
                    <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $req->status === 'approved' ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600' }}">
                        {{ $req->status === 'approved' ? 'Disetujui' : 'Ditolak' }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>

</x-dashboard-layout>
