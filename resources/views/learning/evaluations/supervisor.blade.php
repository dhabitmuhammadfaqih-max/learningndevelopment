<x-dashboard-layout title="Evaluasi Pelatihan Bawahan">
    <div class="learning-ui">
    <div class="mx-auto max-w-5xl space-y-5">
        <a href="{{ route('learning.evaluations.index') }}" class="text-sm font-semibold text-blue-600">← Kembali</a>
        <section class="rounded-3xl bg-white p-6 shadow-sm">
            <h1 class="text-2xl font-extrabold text-slate-900">Evaluasi Pelatihan</h1>
            <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-400">Peserta</dt><dd class="font-semibold">{{ $evaluation->participant->name }}</dd></div>
                <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-400">Training</dt><dd class="font-semibold">{{ $evaluation->training->title }}</dd></div>
                <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-400">Batas Pengembalian</dt><dd class="font-semibold">{{ optional($dueDate)->format('d/m/Y') }}</dd></div>
            </dl>
        </section>
        <form method="POST" action="{{ route('learning.evaluations.supervisor.store', $evaluation) }}" class="space-y-5">
            @csrf
            <section class="rounded-3xl bg-white p-6 shadow-sm">
                <h2 class="border-b-2 border-emerald-700 pb-2 text-sm font-extrabold uppercase">Rencana Kerja dan Realisasi</h2>
                <div class="mt-4 space-y-4">
                    @foreach ($evaluation->workPlansArray() as $index => $row)
                        <div class="rounded-2xl border border-slate-200 p-4">
                            <p class="text-sm font-semibold text-slate-800">{{ $index + 1 }}. {{ $row['plan'] }}</p>
                            <textarea name="realizations[{{ $index }}]" rows="2" maxlength="1000" @disabled(! $canEdit) class="mt-3 w-full rounded-xl border-slate-200 text-sm disabled:bg-slate-50" placeholder="Realisasi rencana kerja">{{ $row['realization'] }}</textarea>
                        </div>
                    @endforeach
                </div>
            </section>
            <section class="rounded-3xl bg-white p-6 shadow-sm">
                <h2 class="border-b-2 border-emerald-700 pb-2 text-sm font-extrabold uppercase">Tgl. Review dan Dievaluasi Oleh</h2>
                <label class="mt-4 block text-sm font-semibold text-slate-600">Tgl. Review<input type="date" name="review_date" value="{{ old('review_date', optional($evaluation->review_date)->format('Y-m-d')) }}" required @disabled(! $canEdit) class="mt-1 w-full rounded-xl border-slate-200"></label>
                <fieldset class="mt-5 space-y-3"><legend class="text-sm font-semibold text-slate-600">Dievaluasi oleh (boleh pilih lebih dari satu)</legend>
                    @foreach (\App\Models\LearningEvaluation::CHOICES as $code => $label)
                        <label class="flex gap-2 text-sm text-slate-700"><input type="checkbox" name="evaluation_codes[]" value="{{ $code }}" @checked(in_array($code, old('evaluation_codes', $evaluation->evaluation_codes ?? []), true)) @disabled(! $canEdit)> <span>{{ $label }}</span></label>
                    @endforeach
                </fieldset>
            </section>
            @if ($canEdit)<button class="rounded-full bg-blue-600 px-6 py-3 text-sm font-bold text-white" onclick="return confirm('Simpan evaluasi atasan?')">Simpan evaluasi atasan</button>@else<div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700">Bagian atasan sudah selesai.</div>@endif
        </form>
    </div>
</div>
</x-dashboard-layout>
