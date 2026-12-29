<x-dashboard-layout title="Detail Evaluasi Pelatihan">
    <div class="learning-ui">
    <div class="mx-auto max-w-4xl space-y-5">
        <a href="{{ route('admin.learning.evaluations.index') }}" class="text-sm font-semibold text-blue-600">← Kembali</a>
        @if (session('success'))<div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif

        <section class="rounded-3xl bg-white p-6 shadow-sm">
            <h1 class="text-xl font-extrabold text-slate-900">{{ $evaluation->participant->name }} — {{ $evaluation->training->title }}</h1>
            <dl class="mt-4 grid gap-3 sm:grid-cols-3 text-sm">
                <div><dt class="text-xs text-slate-400">NIK</dt><dd class="font-semibold">{{ $evaluation->participant->nik ?: '-' }}</dd></div>
                <div><dt class="text-xs text-slate-400">Batas Pengembalian</dt><dd class="font-semibold">{{ optional($evaluation->dueDate())->format('d/m/Y') ?: '-' }}</dd></div>
                <div><dt class="text-xs text-slate-400">Atasan</dt><dd class="font-semibold">{{ $evaluation->supervisor?->name ?? 'Belum ada atasan' }}</dd></div>
                <div><dt class="text-xs text-slate-400">Status</dt><dd class="font-semibold">{{ $evaluation->statusLabel() }}</dd></div>
                <div><dt class="text-xs text-slate-400">Dikirim peserta</dt><dd class="font-semibold">{{ optional($evaluation->participant_submitted_at)->format('d/m/Y H:i') ?: '-' }}</dd></div>
                <div><dt class="text-xs text-slate-400">Selesai atasan</dt><dd class="font-semibold">{{ optional($evaluation->supervisor_submitted_at)->format('d/m/Y H:i') ?: '-' }}</dd></div>
            </dl>
            @if (! $evaluation->supervisor)
                <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">Peserta ini belum punya atasan (users.supervisor_id). Bagian atasan tidak dapat diisi sampai HRD menetapkan atasannya.</p>
            @endif
        </section>

        <section class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="text-sm font-extrabold uppercase text-slate-700">Tujuan Pelatihan</h2>
            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $evaluation->training_goal }}</p>
        </section>

        <section class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="text-sm font-extrabold uppercase text-slate-700">Rencana Kerja &amp; Realisasi</h2>
            <div class="mt-3 space-y-3">
                @foreach ($evaluation->workPlanRows() as $index => $row)
                    @continue($row['plan'] === '' && $row['realization'] === '')
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <p class="text-sm font-semibold text-slate-800">{{ $index + 1 }}. {{ $row['plan'] ?: '—' }}</p>
                        <p class="mt-1 text-xs text-slate-400">Target: {{ $row['target_date'] ? \Illuminate\Support\Carbon::parse($row['target_date'])->format('d/m/Y') : optional($evaluation->dueDate())->format('d/m/Y') }}</p>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $row['realization'] ?: 'Realisasi belum diisi atasan.' }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="text-sm font-extrabold uppercase text-slate-700">Ide Kreatif</h2>
            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $evaluation->creative_idea ?: '-' }}</p>
            <h2 class="mt-6 text-sm font-extrabold uppercase text-slate-700">Dievaluasi oleh</h2>
            <ul class="mt-2 space-y-1 text-sm text-slate-600">
                @forelse (\App\Models\LearningEvaluation::CHOICES as $code => $label)
                    <li>{{ in_array($code, $evaluation->evaluation_codes ?? [], true) ? '☑' : '☐' }} {{ $label }}</li>
                @empty
                    <li>-</li>
                @endforelse
            </ul>
        </section>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.learning.evaluations.export', $evaluation) }}" class="rounded-full bg-emerald-700 px-5 py-3 text-sm font-bold text-white">Unduh Excel</a>
            <form method="POST" action="{{ route('admin.learning.evaluations.reopen', $evaluation) }}">
                @csrf
                <button class="rounded-full border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700" onclick="return confirm('Buka kembali form ini supaya peserta dan atasan bisa memperbaiki?')">Buka kembali</button>
            </form>
        </div>
    </div>
</div>
</x-dashboard-layout>
