<x-dashboard-layout title="Post Test Training">
    <div class="mx-auto max-w-3xl space-y-5">
        <a href="{{ route('learning.show', $training) }}" class="text-sm font-semibold text-blue-600">← Kembali ke training</a>
        <section class="rounded-3xl bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-xl font-extrabold text-slate-800">Evaluasi Trainer</h2>
            <p class="mt-1 text-sm text-slate-500">Nilai materi dan trainer sebelum mengirim post test.</p>
            <form method="POST" action="{{ route('learning.feedback.store', $training) }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="text-sm text-slate-500">Nilai materi
                        <select name="rating_material" required class="mt-1 w-full rounded-xl border-slate-200"><option value="">Pilih nilai</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected(old('rating_material', $myFeedback?->rating_material) == $i)>{{ $i }} / 5</option>@endfor</select>
                    </label>
                    <label class="text-sm text-slate-500">Nilai trainer
                        <select name="rating_trainer" required class="mt-1 w-full rounded-xl border-slate-200"><option value="">Pilih nilai</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected(old('rating_trainer', $myFeedback?->rating_trainer) == $i)>{{ $i }} / 5</option>@endfor</select>
                    </label>
                </div>
                <textarea name="comment" maxlength="2000" placeholder="Komentar tentang trainer (opsional)" class="w-full rounded-xl border-slate-200">{{ old('comment', $myFeedback?->comment) }}</textarea>
                <button class="rounded-full bg-emerald-600 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-700">Simpan evaluasi trainer</button>
            </form>
        </section>

        <section class="rounded-3xl bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-extrabold text-slate-800">Post Test: {{ $training->title }}</h1>
            <p class="mt-2 text-sm text-slate-500">Jawab semua pertanyaan. Jawaban terbaru menggantikan hasil sebelumnya.</p>

            @if (session('success'))
                <div class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
            @endif

            @if ($attempt)
                <div class="mt-5 rounded-2xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-800">
                    Hasil terakhir: <strong>{{ $attempt->score }}/100</strong>
                    ({{ $attempt->correct_count }}/{{ $attempt->question_count }} benar).
                </div>
            @endif

            <form method="POST" action="{{ route('learning.post-test.submit', $training) }}" class="mt-6 space-y-6">
                @csrf
                @foreach ($questions as $number => $question)
                    <fieldset class="rounded-2xl border border-slate-200 p-4">
                        <legend class="px-1 text-sm font-bold text-slate-800">{{ $number + 1 }}. {{ $question->question }}</legend>
                        <div class="mt-3 space-y-2">
                            @foreach ($question->options() as $key => $option)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-100 p-3 text-sm text-slate-700 hover:bg-slate-50">
                                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $key }}" required class="mt-0.5 text-blue-600">
                                    <span><strong>{{ strtoupper($key) }}.</strong> {{ $option }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <button class="rounded-full bg-blue-600 px-5 py-3 text-sm font-bold text-white hover:bg-blue-700">Kirim Post Test</button>
            </form>
        </section>
    </div>
</x-dashboard-layout>
