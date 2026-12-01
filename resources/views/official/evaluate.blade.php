<x-dashboard-layout title="Penilaian {{ $employee->name }}">

    @php
        // Halaman ini bisa diakses oleh pejabat (Penilai langsung pegawai ini)
        // atau hrd,
        // jadi tombol kembali diarahkan ke dashboard sesuai role akun yang login.
        $backRoute = match (auth()->user()->role) {
            'hrd'   => route('admin.dashboard'),
            default => route('official.dashboard'),
        };

        $isLocked = $myEvaluation && $evaluationLocked;
        $isEdit   = $myEvaluation && ! $evaluationLocked;

        $initials = collect(explode(' ', trim($employee->name)))
            ->map(fn ($part) => mb_substr($part, 0, 1))
            ->take(2)
            ->implode('');
    @endphp

    <a href="{{ $backRoute }}"
       class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-slate-800 mb-5 transition">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/></svg>
        Kembali ke Dashboard
    </a>

    <a href="{{ route('official.employee.summary', $employee->id) }}"
       class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl px-4 py-2 mb-5 ml-2 hover:bg-slate-50 transition">
        Lihat Ringkasan Penilaian
    </a>

    {{-- Flash messages --}}
    @include('partials.edit-request-button', ['editType' => 'penilai_pegawai', 'editSubject' => $employee])

    @if (session('success'))
        <div class="mb-6 rounded-2xl bg-emerald-50 text-emerald-700 px-5 py-4 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 rounded-2xl bg-amber-50 text-amber-700 px-5 py-4 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-2xl bg-red-50 text-red-700 px-5 py-4 text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Identity banner --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-blue-600 to-indigo-500 px-6 sm:px-10 py-8 sm:py-10 mb-6">
        <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-white/10"></div>
        <div class="absolute right-24 bottom-[-3rem] w-32 h-32 rounded-full bg-white/10"></div>

        <div class="relative flex items-center gap-5">
            <div class="w-16 h-16 rounded-2xl shrink-0 grid place-items-center text-white font-bold text-lg bg-white/15 backdrop-blur">
                {{ $initials }}
            </div>
            <div class="min-w-0">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white truncate">{{ $employee->name }}</h2>
                <p class="mt-1.5 text-blue-50/90 text-sm">
                    {{ $employee->username }}
                    @if ($employee->jabatan) &middot; {{ $employee->jabatan }} @endif
                    @if ($employee->unit_kerja) &middot; {{ $employee->unit_kerja }} @endif
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($employee->vendor)
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-400 text-amber-950 text-xs font-bold px-3 py-1.5 shadow-sm">
                            &#127970; {{ $employee->vendor }}
                        </span>
                    @endif
                    @if ($employee->status && auth()->user()->statusKontrakTerbuka())
                        <span class="inline-flex items-center gap-1 rounded-full bg-white text-blue-700 text-xs font-bold px-3 py-1.5 shadow-sm">
                            &#9989; {{ $employee->status }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        {{-- Main column --}}
        <div class="lg:col-span-2 space-y-6">

        {{-- Data Kehadiran & Kontrak --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
            <h3 class="text-lg font-bold text-slate-800 mb-5">Data Kehadiran &amp; Kontrak</h3>

            @include('partials.kehadiran-fields', ['kehadiranUser' => $employee])

            <div class="flex flex-wrap gap-2 mt-4">
                @if ($employee->vendor)
                    <span class="inline-flex items-center text-[11px] font-semibold px-2.5 py-1 rounded-full bg-amber-50 text-amber-700">Vendor: {{ $employee->vendor }}</span>
                @endif
                @if ($employee->status && auth()->user()->statusKontrakTerbuka())
                    <span class="inline-flex items-center text-[11px] font-semibold px-2.5 py-1 rounded-full bg-sky-50 text-sky-700">Status: {{ $employee->status }}</span>
                @endif
            </div>
        </div>

        @include('partials.korelasi-status', [
            'subject'        => $employee,
            'korelasiStatus' => $korelasiStatus,
            'minKorelasi'    => $minKorelasi,
            'aturUrl'        => $employee->supervisor_id === auth()->id()
                                    ? route('official.employee.korelasi', $employee->id)
                                    : null,
        ])

        {{-- Tanggapan Korelasi --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
            <h3 class="text-lg font-bold text-slate-800 mb-5">Tanggapan Korelasi</h3>

            @forelse ($peerFeedbacks as $feedback)
                <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4 mb-3 last:mb-0">
                    <p class="font-semibold text-slate-800 text-sm">{{ $feedback->reviewer->name }}</p>
                    <p class="text-sm text-slate-600 mt-1.5 leading-relaxed">{{ $feedback->feedback }}</p>

                    @if ($feedback->signature)
                        <img src="{{ Storage::disk('private')->url($feedback->signature) }}"
                             class="mt-3 w-full max-w-[220px] h-24 object-contain border border-slate-200 rounded-xl bg-white">
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-400">Belum ada tanggapan.</p>
            @endforelse
        </div>

        {{-- Penilaian dari Penilai Lain --}}
        @if ($otherEvaluations->isNotEmpty())
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
                <h3 class="text-lg font-bold text-slate-800 mb-5">Penilaian dari Penilai Lain</h3>

                <div class="space-y-4">
                    @foreach ($otherEvaluations as $otherEvaluation)
                        <div class="rounded-2xl border border-slate-100 p-5">
                            <p class="font-semibold text-slate-800 mb-3">{{ $otherEvaluation->official->name ?? '-' }}</p>

                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="text-left text-slate-400 text-xs">
                                            <th class="pb-2 font-medium">Komponen</th>
                                            <th class="pb-2 font-medium">Bobot</th>
                                            <th class="pb-2 font-medium">Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @php $notes = $otherEvaluation->notes->keyBy('aspek'); @endphp
                                        @foreach (\App\Models\Evaluation::WEIGHTS as $key => $bobot)
                                            <tr>
                                                <td class="py-2 align-top">
                                                    <p class="font-medium text-slate-700">{{ \App\Models\Evaluation::LABELS[$key] }}</p>
                                                    @include('partials.catatan-aspek', ['note' => $notes[$key] ?? null, 'fileRoute' => 'evaluation.note.file'])
                                                </td>
                                                <td class="py-2 text-slate-400 whitespace-nowrap">{{ rtrim(rtrim(number_format($bobot, 1), '0'), '.') }}%</td>
                                                <td class="py-2 text-slate-700">{{ \App\Models\Evaluation::skorDenganMutu($otherEvaluation->$key) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-4 rounded-2xl bg-slate-900 text-white px-5 py-4 flex items-center justify-between">
                                <span class="text-sm text-slate-300">Nilai Akhir</span>
                                <span class="text-2xl font-extrabold">{{ $otherEvaluation->score }}<span class="text-sm font-medium text-slate-400">/100</span></span>
                            </div>

                            <div class="mt-4">
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wide mb-1">Tanggapan</p>
                                <p class="text-sm text-slate-600 leading-relaxed">{{ $otherEvaluation->feedback }}</p>
                            </div>

                            <div class="mt-4">
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wide mb-1">Rekomendasi</p>
                                <p class="text-sm text-slate-600">{{ $otherEvaluation->recommendationLabel() }}</p>
                                @if ($otherEvaluation->kenaikan_gaji_amount)
                                    <p class="text-sm text-slate-600 mt-1">Nominal Kenaikan Gaji: Rp {{ number_format($otherEvaluation->kenaikan_gaji_amount, 0, ',', '.') }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Checklist Pertemuan & Evaluasi dipindahkan ke Dashboard (lihat
             resources/views/official/dashboard.blade.php, bagian Pegawai)
             supaya semua checklist pejabat ada di luar/Dashboard, bukan di
             halaman Evaluate ini. --}}

        {{-- Tanggapan & Rekomendasi Atasan Penilai (read-only untuk Penilai) --}}
        @if (! empty($atasanFeedback))
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
                <h3 class="text-lg font-bold text-slate-800">Tanggapan Atasan Penilai</h3>
                <p class="text-xs text-slate-400 mt-1 mb-4">
                    Oleh {{ $atasanFeedback->supervisor->name ?? '-' }}
                    &middot; {{ optional($atasanFeedback->updated_at)->format('d M Y') }}
                </p>

                @if ($atasanFeedback->feedback)
                    <p class="text-sm text-slate-600 bg-slate-50 rounded-xl px-4 py-3 leading-relaxed">{{ $atasanFeedback->feedback }}</p>
                @endif

                <div class="mt-4 space-y-2 text-sm text-slate-600">
                    <p><span class="font-semibold text-slate-700">Rekomendasi:</span> {{ $atasanFeedback->recommendationLabel() }}</p>
                    @if ($atasanFeedback->kenaikan_gaji_amount)
                        <p>
                            <span class="font-semibold text-slate-700">Nominal Kenaikan Gaji:</span>
                            Rp {{ number_format($atasanFeedback->kenaikan_gaji_amount, 0, ',', '.') }}
                        </p>
                    @endif
                </div>

                @if ($atasanFeedback->signature)
                    <img src="{{ Storage::disk('private')->url($atasanFeedback->signature) }}" alt="Tanda tangan Atasan Penilai"
                         class="mt-4 w-full max-w-[220px] h-24 object-contain border border-slate-200 rounded-xl bg-slate-50">
                @endif
            </div>
        @elseif (! empty($atasanFeedbackDitutup))
            <div class="rounded-2xl bg-slate-50 border border-slate-200 text-slate-500 px-5 py-4 text-sm">
                Atasan Penilai sudah menanggapi, tetapi tanggapan dan rekomendasinya ditutup dan tidak ditampilkan kepada Penilai.
            </div>
        @endif

        {{-- Berikan Penilaian --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
            <h3 class="text-lg font-bold text-slate-800 mb-5">Berikan Penilaian</h3>

            @if ($isLocked)

                {{-- Sudah dinilai DAN atasan pejabat sudah menanggapi: terkunci --}}
                <div class="mb-5 rounded-2xl bg-blue-50 text-blue-700 px-5 py-4 text-sm">
                    Nilai ini sudah dikunci karena atasan pejabat sudah mengirim tanggapan untuk pegawai ini.
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-400 text-xs">
                                <th class="pb-2 font-medium">Komponen</th>
                                <th class="pb-2 font-medium">Bobot</th>
                                <th class="pb-2 font-medium">Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach (\App\Models\Evaluation::WEIGHTS as $key => $bobot)
                                <tr>
                                    <td class="py-3 align-top">
                                        <p class="font-medium text-slate-700">{{ \App\Models\Evaluation::LABELS[$key] }}</p>
                                        <p class="text-xs text-slate-400 mt-0.5">{{ \App\Models\Evaluation::DESCRIPTIONS[$key] }}</p>
                                    </td>
                                    <td class="py-3 align-top text-slate-400 whitespace-nowrap">{{ rtrim(rtrim(number_format($bobot, 1), '0'), '.') }}%</td>
                                    <td class="py-3 align-top text-slate-700">{{ $myEvaluation->$key }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 rounded-2xl bg-slate-900 text-white px-5 py-4 flex items-center justify-between">
                    <span class="text-sm text-slate-300">Nilai Akhir</span>
                    <span class="text-2xl font-extrabold">{{ $myEvaluation->score }}<span class="text-sm font-medium text-slate-400">/100</span></span>
                </div>

                <div class="mt-5">
                    <p class="text-sm font-bold text-slate-700 mb-1.5">Tanggapan</p>
                    <p class="text-sm text-slate-600 leading-relaxed">{{ $myEvaluation->feedback }}</p>
                </div>

                <div class="mt-5">
                    <p class="text-sm font-bold text-slate-700 mb-1.5">Rekomendasi</p>
                    <p class="text-sm text-slate-600">{{ $myEvaluation->recommendationLabel() }}</p>
                    @if ($myEvaluation->kenaikan_gaji_amount)
                        <p class="text-sm text-slate-600 mt-1">Nominal Kenaikan Gaji: Rp {{ number_format($myEvaluation->kenaikan_gaji_amount, 0, ',', '.') }}</p>
                    @endif
                </div>

                @if ($myEvaluation->signature)
                    <div class="mt-5">
                        <p class="text-sm font-bold text-slate-700 mb-1.5">Tanda Tangan Penilai</p>
                        <img src="{{ Storage::disk('private')->url($myEvaluation->signature) }}"
                             class="w-full max-w-[260px] h-28 object-contain border border-slate-200 rounded-xl bg-slate-50">
                    </div>
                @endif

                @if ($myEvaluation->employee_response)
                    <div class="mt-5">
                        <p class="text-sm font-bold text-slate-700 mb-1.5">Tanggapan Pegawai</p>
                        <p class="text-sm text-slate-600 leading-relaxed">{{ $myEvaluation->employee_response }}</p>
                    </div>
                @endif

            @else

                @if ($isEdit)
                    <div class="mb-5 rounded-2xl bg-blue-50 text-blue-700 px-5 py-4 text-sm">
                        Anda masih bisa mengubah nilai ini selama atasan pejabat belum mengirim tanggapan untuk pegawai ini.
                    </div>
                @elseif (! $readyToEvaluate)
                    <div class="mb-5 rounded-2xl bg-red-50 text-red-700 px-5 py-4 text-sm">
                        Pegawai ini belum bisa dinilai. Pastikan korelasi sudah memberikan tanggapan dan HRD sudah mengisi data kehadiran terlebih dahulu.
                    </div>
                @endif

                @if ($isEdit || $readyToEvaluate)
                    @php
                        $selectedRecommendations = old('recommendation', $isEdit ? $myEvaluation->recommendationList() : []);
                        $kenaikanGajiValue = old('kenaikan_gaji_amount', $isEdit ? $myEvaluation->kenaikan_gaji_amount : '');
                        $promosiKeteranganValue = old('promosi_keterangan', $isEdit ? $myEvaluation->promosi_keterangan : '');
                        $demosiKeteranganValue = old('demosi_keterangan', $isEdit ? $myEvaluation->demosi_keterangan : '');
        $mutasiKeteranganValue = old('mutasi_keterangan', $isEdit ? $myEvaluation->mutasi_keterangan : '');
                        $teguranPernahValue = old('teguran_pernah', $isEdit && $myEvaluation->teguran ? 'ya' : 'tidak');
                        $teguranKeteranganValue = old('teguran', $isEdit ? $myEvaluation->teguran : '');
                    @endphp

                    <form method="POST"
                          action="{{ $isEdit ? route('official.evaluate.update', $employee->id) : route('official.evaluate', $employee->id) }}"
                          id="form-penilaian"
                          enctype="multipart/form-data"
                          data-autosave>

                        @csrf
                        @if ($isEdit)
                            @method('PUT')
                        @endif

                        @php
                            $noteMap = $isEdit ? $myEvaluation->notes->keyBy('aspek') : collect();
                        @endphp

                        <p class="text-xs text-slate-400 mb-4">
                            Pilih mutu untuk tiap aspek, lalu isi skor sesuai rentang mutu tersebut. Setiap aspek wajib diberi catatan tulisan atau file bukti (salah satu sudah cukup).
                        </p>

                        <div class="space-y-5">
                            @foreach (\App\Models\Evaluation::WEIGHTS as $key => $bobot)
                                @php
                                    $rubrik = \App\Models\Evaluation::rubrik($key);
                                    $indikator = $rubrik['indikator'] ?? null;
                                    $nilaiAwal = old($key, $isEdit ? $myEvaluation->$key : null);
                                    $note = $noteMap->get($key);
                                @endphp
                                <div class="rounded-2xl border border-slate-200 p-4 sm:p-5" data-aspek-card data-has-file="{{ $note && $note->file_path ? 1 : 0 }}">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="font-semibold text-slate-800">{{ \App\Models\Evaluation::LABELS[$key] }}</p>
                                            <p class="text-xs text-slate-400 mt-0.5">{{ $rubrik['deskripsi'] ?? \App\Models\Evaluation::DESCRIPTIONS[$key] }}</p>
                                        </div>
                                        <span class="shrink-0 text-xs text-slate-400 whitespace-nowrap">Bobot {{ rtrim(rtrim(number_format($bobot, 1), '0'), '.') }}%</span>
                                    </div>

                                    @if (filled($rubrik['sumber_data'] ?? null) || filled($rubrik['target'] ?? null))
                                        <div class="mt-3 grid gap-2 sm:grid-cols-2 rounded-xl bg-slate-50 border border-slate-200 p-3">
                                            <div>
                                                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Sumber Data / Bukti</p>
                                                <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">{{ $rubrik['sumber_data'] ?? '-' }}</p>
                                            </div>
                                            <div>
                                                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Target / Standar</p>
                                                <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">{{ $rubrik['target'] ?? '-' }}</p>
                                            </div>
                                        </div>
                                    @endif
                                    @include('partials.skor-aspek-input', ['key' => $key, 'bobot' => $bobot, 'indikator' => $indikator, 'nilaiAwal' => $nilaiAwal])

                                    <div class="mt-3 grid gap-2">
                                        <label class="block text-xs font-semibold text-slate-500">Catatan / Bukti Penilaian <span class="text-red-500">*</span> <span class="font-normal text-slate-400">(isi catatan atau unggah file)</span></label>
                                        <textarea name="catatan[{{ $key }}]" rows="2" maxlength="2000"
                                                  placeholder="Tulis catatan untuk aspek ini..."
                                                  class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none resize-y">{{ old("catatan.$key", $note?->catatan) }}</textarea>

                                        @if ($note && $note->file_path)
                                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                                <a href="{{ route('evaluation.note.file', $note->id) }}" target="_blank" rel="noopener"
                                                   class="font-semibold text-blue-600 hover:underline">File saat ini: {{ $note->file_name }}</a>
                                                <label class="inline-flex items-center gap-1.5 text-slate-500">
                                                    <input type="checkbox" name="hapus_file[{{ $key }}]" value="1" class="rounded border-slate-300">
                                                    Hapus file
                                                </label>
                                            </div>
                                        @endif

                                        <input type="file" name="catatan_file[{{ $key }}]"
                                               accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx"
                                               class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-600 hover:file:bg-slate-200">
                                        <p class="text-[11px] text-slate-400">Maks. 5 MB (JPG, PNG, PDF, Word, Excel). Memilih file baru menggantikan file lama.</p>
                                        @error("catatan_file.$key")
                                            <p class="text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                        @error("catatan.$key")
                                            <p class="text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                        <p class="hidden text-xs text-red-600" data-catatan-error>Isi catatan atau unggah file bukti untuk aspek ini.</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <p class="mt-3 text-xs text-slate-400 lg:hidden">
                            Nilai akhir otomatis: <span class="font-bold text-slate-600" id="nilai-akhir-mobile">0</span>/100
                        </p>

                        <div class="mt-5">
                            <label class="block text-sm font-bold text-slate-700 mb-1.5">Tanggapan</label>
                            <textarea name="feedback" required minlength="10"
                                      class="w-full max-w-xl min-h-[120px] rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none resize-y">{{ old('feedback', $isEdit ? $myEvaluation->feedback : '') }}</textarea>
                            @error('feedback')
                                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        @include('partials.teguran-fields', [
                            'teguranPernahValue' => $teguranPernahValue,
                            'teguranKeteranganValue' => $teguranKeteranganValue,
                            'subjectLabel' => 'pegawai',
                        ])

                        @include('partials.recommendation-fields', [
                            'selectedRecommendations' => $selectedRecommendations,
                            'kenaikanGajiValue' => $kenaikanGajiValue,
                            'promosiKeteranganValue' => $promosiKeteranganValue,
                            'demosiKeteranganValue' => $demosiKeteranganValue,
                            'mutasiKeteranganValue' => $mutasiKeteranganValue,
                            'recommendations' => \App\Models\Evaluation::RECOMMENDATIONS,
                            'recommendationDescriptions' => \App\Models\Evaluation::RECOMMENDATION_DESCRIPTIONS,
                            'subjectLabel' => 'pegawai',
                            'subjectStatus' => $employee->status,
                            'subjectVendor' => $employee->vendor,
                        ])

                        <div class="mt-5 max-w-md">
                            <label class="block text-sm font-bold text-slate-700 mb-1.5">Tanda Tangan Penilai</label>
                            @if ($isEdit && $myEvaluation->signature)
                                <img src="{{ Storage::disk('private')->url($myEvaluation->signature) }}" alt="Tanda tangan Anda"
                                     class="rounded-xl border border-slate-200 bg-white block w-full max-w-[400px] h-[150px] object-contain">
                                <p class="text-xs text-slate-400 mt-2">
                                    Tanda tangan ini diambil dari tanda tangan akun Anda saat pertama kali menilai.
                                </p>
                            @else
                                <img src="{{ auth()->user()->signature_url }}" alt="Tanda tangan Anda"
                                     class="rounded-xl border border-slate-200 bg-white block w-full max-w-[400px] h-[150px] object-contain">
                                <p class="text-xs text-slate-400 mt-2">
                                    Tanda tangan akun Anda akan otomatis dipakai untuk penilaian ini.
                                </p>
                            @endif
                        </div>

                        <button type="submit" id="btn-submit"
                                class="mt-6 inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-6 py-3 transition">
                            {{ $isEdit ? 'Perbarui Penilaian' : 'Simpan Penilaian' }}
                        </button>

                    </form>
                @endif

            @endif
        </div>

        </div>
        {{-- /Main column --}}

        {{-- Sidebar --}}
        <div class="space-y-6 lg:sticky lg:top-6">

            {{-- Nilai akhir --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
                <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wide mb-4">Nilai Akhir</h3>

                @if ($isLocked)
                    <div class="rounded-2xl bg-gradient-to-br from-slate-900 to-slate-700 text-white px-5 py-6 text-center">
                        <p class="text-4xl font-extrabold">{{ $myEvaluation->score }}</p>
                        <p class="text-xs text-slate-400 mt-1">dari 100 &middot; terkunci</p>
                    </div>
                    <p class="text-xs text-slate-400 mt-4 leading-relaxed">
                        Nilai sudah final karena atasan pejabat telah mengirim tanggapan.
                    </p>
                @elseif ($isEdit || $readyToEvaluate)
                    <div class="rounded-2xl bg-gradient-to-br from-slate-900 to-slate-700 text-white px-5 py-6 text-center">
                        <p class="text-4xl font-extrabold" id="nilai-akhir">0</p>
                        <p class="text-xs text-slate-400 mt-1">dari 100 (otomatis)</p>
                    </div>
                    <p class="text-xs text-slate-400 mt-4 leading-relaxed">
                        Dihitung otomatis dari nilai &times; bobot tiap komponen. Isi semua kolom untuk hasil yang akurat.
                    </p>
                @else
                    <div class="rounded-2xl bg-slate-50 px-5 py-6 text-center">
                        <p class="text-sm text-slate-400">Belum bisa dinilai</p>
                    </div>
                @endif
            </div>

            {{-- Skala penilaian --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
                <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wide mb-4">Skala Penilaian</h3>
                <p class="text-xs text-slate-500 mb-3">Nilai akhir (0-100, dari skor dibobot) dan index:</p>
                <div class="space-y-2">
                    @foreach (\App\Models\Evaluation::SCALE as $huruf => $range)
                        <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-2.5">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-800 text-white font-bold text-[11px] shrink-0">{{ $huruf }}</span>
                            <span class="text-xs text-slate-600">{{ $range['min'] }}-{{ $range['max'] }} &middot; {{ $range['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Tips pengisian --}}
            @if (! $isLocked && ($isEdit || $readyToEvaluate))
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
                    <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wide mb-4">Sebelum Mengirim</h3>
                    <ul class="space-y-2.5 text-xs text-slate-500 leading-relaxed">
                        <li class="flex items-start gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3.5 h-3.5 mt-0.5 text-blue-500 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            Pastikan semua aspek sudah dipilih mutunya dan diisi skornya, serta diberi catatan atau file bukti.
                        </li>
                        <li class="flex items-start gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3.5 h-3.5 mt-0.5 text-blue-500 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            Tanggapan minimal 10 karakter.
                        </li>
                        <li class="flex items-start gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3.5 h-3.5 mt-0.5 text-blue-500 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            Tanda tangan wajib digambar sebelum menyimpan penilaian baru.
                        </li>
                    </ul>
                </div>
            @endif

        </div>
        {{-- /Sidebar --}}

    </div>

    <script>
        // Hitung nilai akhir otomatis saat input komponen diubah
        const inputs = document.querySelectorAll('.komponen-input');
        const hasil = document.getElementById('nilai-akhir');
        const hasilMobile = document.getElementById('nilai-akhir-mobile');

        function hitungTotal() {
            let total = 0;

            // Skor tiap aspek dibobot langsung.
            inputs.forEach(function (input) {
                const nilai = Math.min(100, Math.max(0, parseFloat(input.value) || 0));
                const bobot = parseFloat(input.dataset.bobot) || 0;
                total += nilai * (bobot / 100);
            });

            if (hasil) {
                hasil.textContent = Math.round(total);
            }
            if (hasilMobile) {
                hasilMobile.textContent = Math.round(total);
            }
        }

        inputs.forEach(function (input) {
            input.addEventListener('input', hitungTotal);
        });

        hitungTotal();

        // Catatan ATAU file wajib diisi per aspek (server tetap memvalidasi ulang).
        const formPenilaian = document.getElementById('form-penilaian');
        if (formPenilaian) {
            formPenilaian.addEventListener('submit', function (e) {
                let pertama = null;

                formPenilaian.querySelectorAll('[data-aspek-card]').forEach(function (card) {
                    const teks = card.querySelector('textarea').value.trim();
                    const fileBaru = card.querySelector('input[type=file]').files.length > 0;
                    const hapus = card.querySelector('input[type=checkbox]');
                    const fileLama = card.dataset.hasFile === '1' && !(hapus && hapus.checked);
                    const err = card.querySelector('[data-catatan-error]');
                    const kurang = !teks && !fileBaru && !fileLama;

                    err.classList.toggle('hidden', !kurang);
                    if (kurang && !pertama) {
                        pertama = card;
                    }
                });

                if (pertama) {
                    e.preventDefault();
                    pertama.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }
    </script>

</x-dashboard-layout>