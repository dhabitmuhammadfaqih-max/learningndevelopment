<x-dashboard-layout title="Post Test Training">
    <div class="learning-ui">
    <div class="mx-auto max-w-3xl space-y-5">
        <a href="{{ route('learning.show', $training) }}" class="detail-back">← Kembali ke training</a>
        <div data-accordion="collapse" data-active-classes="bg-blue-50 text-blue-700" data-inactive-classes="text-slate-600">
        <section class="lu-panel">
            <h2 id="post-test-rating-heading">
                <button type="button" data-accordion-target="#post-test-rating-body" aria-expanded="true" aria-controls="post-test-rating-body"
                        class="flex w-full items-center justify-between gap-3 rounded-lg px-1 py-2 text-left">
                    <span><span class="block detail-section-title">Evaluasi trainer</span><span class="mt-1 block text-sm font-normal text-slate-500">Nilai materi dan trainer sebelum mengirim post test.</span></span>
                    <svg data-accordion-icon class="h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
            </h2>
            <div id="post-test-rating-body" aria-labelledby="post-test-rating-heading">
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
            </div>
        </section>

        <section class="lu-panel">
            <p class="lu-kicker text-blue-600">Assessment</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-900">Post-test: {{ $training->title }}</h1>
            <p class="mt-2 text-sm text-slate-500">Jawab semua pertanyaan. Jawaban terbaru menggantikan hasil sebelumnya.</p>

            @if (session('success'))
                <div class="mt-4 flex items-center rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="alert">{{ session('success') }}</div>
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
    </div>
</div>
</x-dashboard-layout>
