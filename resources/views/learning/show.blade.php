<x-dashboard-layout title="Detail Training">
    <div class="learning-ui">
    <div class="learning-detail mx-auto max-w-6xl space-y-6">
        <a href="{{ route('learning.index') }}" class="detail-back">← Kembali ke katalog training</a>

        @if (session('error'))
            <div class="rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <section class="detail-hero orbit-stage" data-reveal>
            <div class="orbit-stage__art" data-parallax aria-hidden="true">
                <x-learning.training-cover :training="$training" variant="hero" />
            </div>
            <div class="orbit-stage__scrim"></div>
            <div class="detail-hero-content">
            <p class="detail-kicker orbit-eyebrow">Learning / {{ $training->type }}</p>
            <h1 class="mt-3 text-3xl font-extrabold leading-tight tracking-tight sm:text-5xl">{{ $training->title }}</h1>
            <p class="mt-5 max-w-3xl whitespace-pre-line text-base leading-7">{{ $training->description ?: 'Deskripsi pelatihan belum tersedia.' }}</p>
            <div class="detail-hero-meta">
                <span>{{ $training->dateLabel() }}</span>
                @if ($training->start_time)
                    <span>{{ $training->start_time->format('H:i') }}{{ $training->end_time ? ' – '.$training->end_time->format('H:i') : '' }}</span>
                @endif
                <span>{{ $training->location ?: 'Lokasi menyusul' }}</span>
                <span>{{ $training->trainer ?: 'Trainer belum ditentukan' }}</span>
            </div>
            @if ($training->postTestQuestions->isNotEmpty())
                @if ($canTakePostTest)
                    <a href="{{ route('learning.post-test', $training) }}" class="detail-hero-action">Evaluasi trainer &amp; post-test <span aria-hidden="true">→</span></a>
                @elseif ($canAccessContent)
                    <p class="mt-4 text-sm text-blue-100">Evaluasi trainer dan post-test dibuka setelah training selesai dan kehadiranmu dicatat HRD.</p>
                @endif
            @endif
            </div>
        </section>

        <div class="detail-grid">
        <div class="detail-main space-y-5">
        @if($training->participants_text)
            <section class="detail-panel">
                <h2 class="detail-section-title">Peserta training</h2>
                <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $training->participants_text }}</p>
            </section>
        @endif
        @if($training->training_material)
            <section class="detail-panel">
                <h2 class="detail-section-title">OJT / Materi training</h2>
                <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $training->training_material }}</p>
            </section>
        @endif

        <section class="detail-panel">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div><h2 class="detail-section-title">Peserta yang mengikuti</h2><p class="mt-1 text-sm text-slate-500">Daftar peserta yang sudah disetujui HRD.</p></div>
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
        </div>

        <aside class="detail-rail space-y-5">
            <section class="detail-panel">
                <h2 class="detail-section-title">Ringkasan</h2>
                <dl class="detail-facts">
                    <div><dt>Trainer</dt><dd>{{ $training->trainer ?: 'Belum ditentukan' }}</dd></div>
                    <div><dt>Tanggal</dt><dd>{{ $training->dateLabel() }}{{ $training->hasFixedDate() && $training->end_date ? ' – '.$training->end_date->translatedFormat('d M Y') : '' }}</dd></div>
                    <div><dt>Jam</dt><dd>{{ $training->start_time?->format('H:i') ?: 'Belum ditentukan' }}{{ $training->end_time ? ' – '.$training->end_time->format('H:i') : '' }}</dd></div>
                    <div><dt>Lokasi</dt><dd>{{ $training->location ?: 'Lokasi menyusul' }}</dd></div>
                    <div><dt>Peserta</dt><dd>{{ $training->requests->count() }} orang{{ $training->quota ? ' / '.$training->quota : '' }}</dd></div>
                    @if($training->quota)
                        <div><dt>Sisa kuota</dt><dd>{{ $training->remainingQuota() }}</dd></div>
                    @endif
                </dl>
            </section>

        @if ($myRequest)
            <section class="detail-panel detail-status-pending">
                <h2 class="detail-section-title">Pendaftaran sudah dikirim</h2>
                <p class="mt-2 text-sm text-slate-700">Kamu sudah mengajukan pelatihan ini. Status saat ini: <strong>{{ $myRequest->statusLabel() }}</strong>.</p>
            </section>
        @else
            <form method="POST" action="{{ route('learning.requests.store', $training) }}" class="detail-panel">
                @csrf
                <h2 class="detail-section-title">Daftar pelatihan</h2>
                <p class="mt-1 text-sm text-slate-500">Pendaftaran akan menunggu persetujuan atasan dan HRD.</p>
            <div class="mt-5 grid gap-4">
                <label class="text-sm font-semibold text-slate-600">Nama calon peserta
                    <input name="candidate_name" value="{{ old('candidate_name', auth()->user()->name) }}" required class="mt-1 w-full rounded-xl border-slate-200">
                </label>
                <label class="text-sm font-semibold text-slate-600">NIK pengusul
                    <input value="{{ auth()->user()->nik }}" readonly class="mt-1 w-full rounded-xl border-slate-200 bg-slate-50">
                </label>
                <label class="text-sm font-semibold text-slate-600">Bagian
                    <input name="unit_kerja" value="{{ old('unit_kerja', auth()->user()->unit_kerja) }}" class="mt-1 w-full rounded-xl border-slate-200">
                </label>
                @if ($training->type === 'external')
                    <label class="text-sm font-semibold text-slate-600">Estimasi harga (Rupiah)
                        <input name="estimated_price" type="number" min="0" step="1" value="{{ old('estimated_price') }}" required class="mt-1 w-full rounded-xl border-slate-200">
                    </label>
                @endif
            </div>
                <button
                    @disabled(! $training->isRegistrationOpen())
                    class="detail-submit">
                    Daftar sekarang <span aria-hidden="true">→</span>
                </button>
                @if (! $training->hasFixedDate())
                    <p class="mt-3 text-xs font-semibold text-slate-500">Tombol aktif setelah HRD menetapkan tanggal pasti pelatihan.</p>
                @elseif (! $training->isRegistrationOpen())
                    <p class="mt-3 text-xs font-semibold text-slate-500">Pendaftaran ditutup: kuota penuh atau tanggal pelatihan sudah lewat.</p>
                @endif
            </form>
        @endif
        </aside>
        </div>
    </div>
</div>
</x-dashboard-layout>
