<x-dashboard-layout title="Evaluasi Pelatihan">
    <div class="mx-auto max-w-6xl space-y-6">
        <h1 class="text-2xl font-extrabold text-slate-800">Evaluasi Pelatihan</h1>
        @if (session('success'))<div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>@endif
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold">Form Saya</h2>
            <div class="mt-4 divide-y">
                @forelse ($myRequests as $row)
                    @php($evaluation = $row->trainingEvaluation)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div><p class="font-semibold">{{ $row->training->title }}</p><p class="text-sm text-slate-500">{{ optional($row->training->start_date)->format('d/m/Y') }}</p></div>
                        @if ($evaluation)<span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">{{ $evaluation->statusLabel() }}</span>@endif
                        @if (! $evaluation || $evaluation->isReopened())<a class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white" href="{{ route('learning.evaluations.form', $row->training) }}">{{ $evaluation ? 'Perbaiki' : 'Isi form' }}</a>@else<span class="text-sm text-slate-400">Terkunci</span>@endif
                    </div>
                @empty<p class="mt-4 text-sm text-slate-500">Belum ada pelatihan selesai yang dapat dievaluasi.</p>@endforelse
            </div>
        </section>
        @if ($supervised->isNotEmpty())
            <section class="rounded-2xl bg-white p-6 shadow-sm"><h2 class="text-lg font-bold">Evaluasi Bawahan</h2>
                @foreach ($supervised as $evaluation)<div class="flex flex-wrap items-center justify-between gap-3 border-b py-4"><div><p class="font-semibold">{{ $evaluation->participant->name }}</p><p class="text-sm text-slate-500">{{ $evaluation->training->title }}</p></div><a href="{{ route('learning.evaluations.supervisor', $evaluation) }}" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">{{ $evaluation->isDone() ? 'Lihat' : 'Isi bagian atasan' }}</a></div>@endforeach
            </section>
        @endif
    </div>
</x-dashboard-layout>
