<x-dashboard-layout title="Evaluasi Pelatihan">
    <div class="mx-auto max-w-6xl space-y-6">
        <h1 class="text-2xl font-extrabold text-slate-800">Evaluasi Pelatihan</h1>
        @if (session('success'))<div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>@endif
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold">Form Saya</h2>
            <div class="mt-4 divide-y">
                @forelse ($myRequests as $item)
                    @php
                        $row = $item['row'];
                        $evaluation = $item['evaluation'];
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $row->training?->title ?? $row->training_title }}</p>
                            <p class="text-sm text-slate-500">{{ optional($row->training?->start_date)->format('d/m/Y') ?? 'Tanggal belum ditetapkan' }}</p>
                        </div>
                        <div class="ml-auto flex shrink-0 flex-col items-end gap-1 text-right">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($evaluation)
                                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">{{ $evaluation->statusLabel() }}</span>
                                @endif
                                @if ($item['canOpen'])
                                    <a class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700" href="{{ route('learning.evaluations.form', $row->training) }}">{{ $evaluation ? 'Perbaiki' : 'Isi form' }}</a>
                                @else
                                    <button type="button" disabled aria-disabled="true" title="{{ $item['reason'] }}" class="cursor-not-allowed rounded-lg bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-500">{{ $evaluation?->participant_submitted_at ? 'Form terkunci' : 'Belum bisa diisi' }}</button>
                                @endif
                            </div>
                            @unless ($item['canOpen'])
                                <p class="max-w-sm text-xs text-slate-500">{{ $item['reason'] }}</p>
                            @endunless
                        </div>
                    </div>
                @empty
                    <p class="mt-4 text-sm text-slate-500">Belum ada pelatihan yang bisa dievaluasi.</p>
                @endforelse
            </div>
        </section>
        @if ($supervised->isNotEmpty())
            <section class="rounded-2xl bg-white p-6 shadow-sm"><h2 class="text-lg font-bold">Evaluasi Bawahan</h2>
                @foreach ($supervised as $evaluation)<div class="flex flex-wrap items-center justify-between gap-3 border-b py-4"><div><p class="font-semibold">{{ $evaluation->participant->name }}</p><p class="text-sm text-slate-500">{{ $evaluation->training->title }}</p></div><a href="{{ route('learning.evaluations.supervisor', $evaluation) }}" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">{{ $evaluation->isDone() ? 'Lihat' : 'Isi bagian atasan' }}</a></div>@endforeach
            </section>
        @endif
    </div>
</x-dashboard-layout>
