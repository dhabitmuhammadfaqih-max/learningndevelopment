<x-dashboard-layout title="Detail Training">
    <div class="mx-auto max-w-5xl space-y-5">
        <a href="{{ route('learning.index') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">← Kembali ke Training</a>
        @if ($training->postTestQuestions->isNotEmpty())
            @if ($canTakePostTest)
                <a href="{{ route('learning.post-test', $training) }}" class="mt-3 inline-flex rounded-full bg-blue-600 px-4 py-2 text-sm font-bold text-white">Evaluasi Trainer &amp; Post Test</a>
            @elseif ($canAccessContent)
                <p class="mt-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">Evaluasi trainer &amp; post test dibuka setelah training selesai dan kehadiranmu dicatat HRD.</p>
            @endif
        @endif

        @if (session('error'))
            <div class="rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <section class="rounded-3xl bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
                <div class="max-w-2xl">
                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-indigo-600">{{ $training->type }}</span>
                    <div class="mt-5 flex gap-3">
                        <span class="w-1 shrink-0 rounded-full bg-blue-600" aria-hidden="true"></span>
                        <div>
                            <h2 class="text-3xl font-extrabold leading-tight text-slate-900">{{ $training->title }}</h2>
                            <p class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-500">{{ $training->description ?: 'Deskripsi pelatihan belum tersedia.' }}</p>
                            @if($training->participants_text)
                                <div class="mt-4 rounded-xl bg-slate-50 p-4"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Peserta training</p><p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $training->participants_text }}</p></div>
                            @endif
                            @if($training->training_material)
                                <div class="mt-3 rounded-xl bg-slate-50 p-4"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">OJT / Materi training</p><p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $training->training_material }}</p></div>
                            @endif
                        </div>
                    </div>
                </div>
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-blue-600 text-white" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1Z"/></svg>
                </span>
            </div>

            <div class="mt-8 grid gap-3 border-t border-slate-100 pt-6 sm:grid-cols-2 lg:grid-cols-5">
                <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs text-slate-400">Trainer</p><p class="mt-1 font-bold text-slate-800">{{ $training->trainer ?: 'Belum ditentukan' }}</p></div>
                <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs text-slate-400">Tanggal</p><p class="mt-1 font-bold text-slate-800">{{ $training->dateLabel() }}{{ $training->hasFixedDate() && $training->end_date ? ' – '.$training->end_date->translatedFormat('d M Y') : '' }}</p></div>
                <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs text-slate-400">Jam</p><p class="mt-1 font-bold text-slate-800">{{ $training->start_time?->format('H:i') ?: 'Belum ditentukan' }}{{ $training->end_time ? ' – '.$training->end_time->format('H:i') : '' }}</p></div>
                <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs text-slate-400">Lokasi</p><p class="mt-1 font-bold text-slate-800">{{ $training->location ?: 'Lokasi menyusul' }}</p></div>
                <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs text-slate-400">Peserta</p><p class="mt-1 font-bold text-slate-800">{{ $training->requests->count() }} orang{{ $training->quota ? ' / '.$training->quota : '' }}</p>@if($training->quota)<p class="mt-1 text-xs text-slate-400">Sisa kuota: {{ $training->remainingQuota() }}</p>@endif</div>
            </div>
        </section>

        <section class="rounded-3xl bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div><h3 class="text-xl font-extrabold text-slate-800">Peserta yang mengikuti</h3><p class="mt-1 text-sm text-slate-500">Daftar peserta yang sudah disetujui HRD.</p></div>
                @if ($training->requests->isNotEmpty())
                    <div class="flex -space-x-2" aria-label="Avatar peserta">
                        @foreach ($training->requests->take(5) as $participant)
                            @php($parts = explode(' ', $participant->proposer->name ?? '?'))
                            <span class="grid h-9 w-9 place-items-center rounded-full border-2 border-white bg-blue-100 text-xs font-bold text-blue-700" title="{{ $participant->proposer->name ?? 'Peserta' }}">{{ collect($parts)->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
            @if ($training->requests->isNotEmpty())
                <div class="mt-5 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($training->requests as $participant)
                        <div class="rounded-2xl border border-slate-100 px-4 py-3 text-sm font-semibold text-slate-700">{{ $participant->candidate_name ?: ($participant->proposer->name ?? 'Peserta') }}</div>
                    @endforeach
                </div>
            @else
                <p class="mt-5 rounded-2xl bg-slate-50 p-4 text-sm text-slate-400">Belum ada peserta yang disetujui.</p>
            @endif
        </section>

        @if ($canAccessContent)
            <section class="rounded-3xl bg-white p-6 shadow-sm sm:p-8">
                <h3 class="text-xl font-extrabold text-slate-800">Materi pelatihan</h3>
                <div class="mt-4 space-y-2">
                    @forelse ($training->materials as $material)
                        <a href="{{ $material->isLink() ? $material->url : route('learning.materials.download', [$training, $material]) }}" @if($material->isLink()) target="_blank" rel="noopener" @endif class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3 text-sm font-semibold text-blue-600 hover:bg-blue-50">
                            <span>{{ $material->title }}</span><span class="text-xs text-slate-400">{{ $material->isLink() ? 'Buka link' : 'Unduh materi' }}</span>
                        </a>
                    @empty
                        <p class="text-sm text-slate-400">Materi belum tersedia.</p>
                    @endforelse
                </div>
            </section>
            <section class="rounded-3xl bg-white p-6 shadow-sm sm:p-8">
                <h3 class="text-xl font-extrabold text-slate-800">Evaluasi pelatihan</h3>
                @if (! $training->hasFixedDate() || $training->start_date->isFuture())
                    <p class="mt-3 text-sm text-slate-400">Evaluasi bisa diisi setelah tanggal pasti pelatihan diumumkan HRD.</p>
                @else
                <form method="POST" action="{{ route('learning.feedback.store', $training) }}" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2"><label class="text-sm text-slate-500">Nilai materi<select name="rating_material" required class="mt-1 w-full rounded-xl border-slate-200"><option value="">Pilih nilai</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected(old('rating_material', $myFeedback?->rating_material) == $i)>{{ $i }} / 5</option>@endfor</select></label><label class="text-sm text-slate-500">Nilai instruktur<select name="rating_trainer" required class="mt-1 w-full rounded-xl border-slate-200"><option value="">Pilih nilai</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected(old('rating_trainer', $myFeedback?->rating_trainer) == $i)>{{ $i }} / 5</option>@endfor</select></label></div>
                    <textarea name="comment" maxlength="2000" placeholder="Komentar (opsional)" class="w-full rounded-xl border-slate-200">{{ old('comment', $myFeedback?->comment) }}</textarea>
                    <button class="rounded-full bg-blue-600 px-5 py-3 text-sm font-bold text-white">Simpan evaluasi</button>
                </form>
                @endif
            </section>
        @endif

        @if ($myRequest)
            <section class="rounded-3xl border border-amber-100 bg-amber-50 p-6 shadow-sm sm:p-8">
                <h3 class="text-xl font-extrabold text-amber-900">Pendaftaran sudah dikirim</h3>
                <p class="mt-2 text-sm text-amber-800">Kamu sudah mengajukan pelatihan ini. Status saat ini: <strong>{{ $myRequest->statusLabel() }}</strong>.</p>
            </section>
        @else
            <form method="POST" action="{{ route('learning.requests.store', $training) }}" class="rounded-3xl bg-white p-6 shadow-sm sm:p-8">
                @csrf
                <h3 class="text-xl font-extrabold text-slate-800">Daftar pelatihan</h3>
                <p class="mt-1 text-sm text-slate-500">Pendaftaran akan menunggu persetujuan atasan dan HRD.</p>
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <label class="text-sm text-slate-500">Nama Calon Peserta
                    <input name="candidate_name" value="{{ old('candidate_name', auth()->user()->name) }}" required class="mt-1 w-full rounded-xl border-slate-200">
                </label>
                <label class="text-sm text-slate-500">NIK Pengusul
                    <input value="{{ auth()->user()->nik }}" readonly class="mt-1 w-full rounded-xl border-slate-200 bg-slate-50">
                </label>
                <label class="text-sm text-slate-500 sm:col-span-2">Bagian
                    <input name="unit_kerja" value="{{ old('unit_kerja', auth()->user()->unit_kerja) }}" class="mt-1 w-full rounded-xl border-slate-200">
                </label>
                @if ($training->type === 'external')
                    <label class="text-sm text-slate-500 sm:col-span-2">Estimasi Harga (Rupiah)
                        <input name="estimated_price" type="number" min="0" step="1" value="{{ old('estimated_price') }}" required class="mt-1 w-full rounded-xl border-slate-200">
                    </label>
                @endif
            </div>
                <button
                    @disabled(! $training->isRegistrationOpen())
                    class="mt-6 w-full rounded-full bg-amber-400 px-5 py-3 font-bold text-slate-900 transition hover:bg-amber-300 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400 disabled:hover:bg-slate-200 sm:w-auto">
                    Daftar Sekarang <span aria-hidden="true">→</span>
                </button>
                @if (! $training->hasFixedDate())
                    <p class="mt-3 text-xs font-semibold text-slate-500">Tombol aktif setelah HRD menetapkan tanggal pasti pelatihan.</p>
                @elseif (! $training->isRegistrationOpen())
                    <p class="mt-3 text-xs font-semibold text-slate-500">Pendaftaran ditutup: kuota penuh atau tanggal pelatihan sudah lewat.</p>
                @endif
            </form>
        @endif
    </div>
</x-dashboard-layout>
