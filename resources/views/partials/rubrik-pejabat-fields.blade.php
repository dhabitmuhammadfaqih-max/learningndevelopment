{{-- Field skor 1-4 + catatan/file per aspek untuk penilaian PEJABAT.
     Rubrik diisi manual di config/rubrik_kpi.php (kunci 'pejabat').
     Variabel: $evaluation (OfficialEvaluation|null, null = form baru). --}}
@php
    $mutuList = config('rubrik_kpi.mutu');
    $pakaiSkala4 = $evaluation && $evaluation->isSkala4();
    $noteMap = $evaluation ? $evaluation->notes->keyBy('aspek') : collect();
@endphp

<p class="text-xs text-slate-400 mb-4">
    Pilih skor 1-4 untuk tiap aspek. Setiap aspek wajib diberi catatan tulisan atau file bukti (salah satu sudah cukup).
</p>

<div class="space-y-5">
    @foreach (\App\Models\OfficialEvaluation::WEIGHTS as $key => $bobot)
        @php
            $rubrik = \App\Models\OfficialEvaluation::rubrik($key);
            $indikator = $rubrik['indikator'] ?? null;
            $nilaiAwal = (int) old($key, $pakaiSkala4 ? $evaluation->$key : 0);
            $note = $noteMap->get($key);
        @endphp
        <div class="rounded-2xl border border-slate-200 p-4 sm:p-5" data-aspek-card data-has-file="{{ $note && $note->file_path ? 1 : 0 }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-semibold text-slate-800">{{ \App\Models\OfficialEvaluation::LABELS[$key] }}</p>
                    <p class="text-xs text-slate-400 mt-0.5">{{ filled($rubrik['deskripsi'] ?? null) ? $rubrik['deskripsi'] : \App\Models\OfficialEvaluation::DESCRIPTIONS[$key] }}</p>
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
            <div class="mt-3 grid gap-2">
                @foreach ($mutuList as $skor => $mutu)
                    <label class="block cursor-pointer">
                        <input type="radio"
                               name="{{ $key }}"
                               value="{{ $skor }}"
                               class="komponen-input peer sr-only"
                               data-bobot="{{ $bobot }}"
                               @checked($nilaiAwal === $skor)
                               required>
                        <div class="flex items-start gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 transition hover:bg-slate-50 peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:ring-1 peer-checked:ring-blue-500 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-400">
                            <span class="shrink-0 w-8 h-8 rounded-lg bg-slate-100 text-slate-700 grid place-items-center text-sm font-bold">{{ $skor }}</span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-slate-700">{{ $mutu }}</span>
                                @if (filled($indikator[$skor] ?? null))
                                    <span class="block text-xs text-slate-500 mt-0.5 leading-relaxed">{{ $indikator[$skor] ?? '' }}</span>
                                @endif
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
            @error($key)
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror

            <div class="mt-3 grid gap-2">
                <label class="block text-xs font-semibold text-slate-500">Catatan / Bukti Penilaian <span class="text-red-500">*</span> <span class="font-normal text-slate-400">(isi catatan atau unggah file)</span></label>
                <textarea name="catatan[{{ $key }}]" rows="2" maxlength="2000"
                          placeholder="Tulis catatan untuk aspek ini..."
                          class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none resize-y">{{ old("catatan.$key", $note?->catatan) }}</textarea>

                @if ($note && $note->file_path)
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <a href="{{ route('official-evaluation.note.file', $note->id) }}" target="_blank" rel="noopener"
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
