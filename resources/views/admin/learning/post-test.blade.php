<x-dashboard-layout title="Post Test Training">
    <div class="learning-ui">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.learning.index') }}" class="text-sm text-blue-600">← Kelola Training</a>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-800">Post Test: {{ $training->title }}</h1>
            </div>
            <a href="{{ route('admin.learning.training.participants', $training) }}" class="rounded-xl border px-4 py-2 text-sm font-semibold">Peserta</a>
        </div>
        @if (session('success'))<div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-800">Tambah Soal</h2>
            <form method="POST" action="{{ route('admin.learning.training.post-test.store', $training) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <textarea name="question" required maxlength="2000" placeholder="Pertanyaan" class="sm:col-span-2 rounded-xl border-slate-200"></textarea>
                @foreach (['a', 'b', 'c', 'd'] as $option)
                    <input name="option_{{ $option }}" required maxlength="255" placeholder="Opsi {{ strtoupper($option) }}" class="rounded-xl border-slate-200">
                @endforeach
                <select name="correct_option" required class="rounded-xl border-slate-200"><option value="">Jawaban benar</option>@foreach(['a','b','c','d'] as $option)<option value="{{ $option }}">{{ strtoupper($option) }}</option>@endforeach</select>
                <button class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white">Tambah Soal</button>
            </form>
        </section>
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-800">Daftar Soal ({{ $questions->count() }})</h2>
            <div class="mt-4 space-y-3">
                @forelse ($questions as $question)
                    <div class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-slate-100 p-4">
                        <div class="text-sm"><p class="font-semibold text-slate-800">{{ $loop->iteration }}. {{ $question->question }}</p><p class="mt-1 text-slate-500">Jawaban benar: {{ strtoupper($question->correct_option) }}</p></div>
                        <form method="POST" action="{{ route('admin.learning.training.post-test.destroy', [$training, $question]) }}">@csrf @method('DELETE')<button class="text-sm font-semibold text-red-600">Hapus</button></form>
                    </div>
                @empty <p class="text-sm text-slate-400">Belum ada soal.</p> @endforelse
            </div>
        </section>
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-800">Hasil Peserta</h2>
            <div class="mt-4 space-y-2">@forelse($attempts as $attempt)<div class="flex justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm"><span>{{ $attempt->user->name ?? '-' }}</span><strong>{{ $attempt->score }}/100</strong></div>@empty<p class="text-sm text-slate-400">Belum ada hasil post test.</p>@endforelse</div>
        </section>
    </div>
</div>
</x-dashboard-layout>
