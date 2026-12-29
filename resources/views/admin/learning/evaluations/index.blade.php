<x-dashboard-layout title="Evaluasi Pelatihan">
    <div class="learning-ui">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-800">Evaluasi Pelatihan</h1>
                <p class="mt-1 text-sm text-slate-500">Form FRM.HRD.01.13 seluruh peserta.</p>
            </div>
            <a href="{{ route('admin.learning.evaluations.summary', request()->only(['year', 'training_id'])) }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Unduh rekap Excel</a>
        </div>

        <form method="GET" action="{{ route('admin.learning.evaluations.index') }}" class="grid min-w-0 gap-3 rounded-2xl bg-white p-4 shadow-sm md:grid-cols-[minmax(0,1fr)_140px_auto]">
            <select name="training_id" class="w-full min-w-0 rounded-xl border-slate-200">
                <option value="">Semua pelatihan</option>
                @foreach ($trainings as $training)
                    <option value="{{ $training->id }}" @selected((int) $trainingId === $training->id)>{{ $training->title }} ({{ optional($training->start_date)->format('Y') }})</option>
                @endforeach
            </select>
            <input name="year" value="{{ $year ?: '' }}" inputmode="numeric" placeholder="Tahun" class="w-full min-w-0 rounded-xl border-slate-200">
            <button class="w-full rounded-xl bg-slate-800 px-5 py-2 text-sm font-semibold text-white md:w-auto">Filter</button>
        </form>

        <section class="overflow-x-auto rounded-2xl bg-white p-2 shadow-sm">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-slate-400">
                        <th class="px-4 py-3">Peserta</th>
                        <th class="px-4 py-3">Pelatihan</th>
                        <th class="px-4 py-3">Batas</th>
                        <th class="px-4 py-3">Atasan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($evaluations as $evaluation)
                        <tr class="border-t border-slate-100 align-top">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-800">{{ $evaluation->participant->name }}</p>
                                <p class="text-xs text-slate-400">{{ $evaluation->participant->nik ?: '-' }} · {{ $evaluation->participant->unit_kerja ?: '-' }}</p>
                            </td>
                            <td class="px-4 py-3 break-words">{{ $evaluation->training->title }}<p class="text-xs text-slate-400">{{ optional($evaluation->training->start_date)->format('d/m/Y') }}</p></td>
                            <td class="px-4 py-3">{{ optional($evaluation->dueDate())->format('d/m/Y') ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $evaluation->supervisor?->name ?? 'Atasan belum ada' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $evaluation->isDone() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $evaluation->statusLabel() }}</span>
                                @if ($evaluation->isReopened())<span class="ml-1 rounded-full bg-blue-50 px-2 py-1 text-[11px] font-semibold text-blue-700">Dibuka kembali</span>@endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.learning.evaluations.show', $evaluation) }}" class="text-sm font-semibold text-blue-600">Lihat</a>
                                <a href="{{ route('admin.learning.evaluations.export', $evaluation) }}" class="ml-3 text-sm font-semibold text-emerald-700">Excel</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-slate-400">Belum ada form evaluasi yang dikirim peserta.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</div>
</x-dashboard-layout>
