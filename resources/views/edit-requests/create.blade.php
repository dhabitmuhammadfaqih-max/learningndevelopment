<x-dashboard-layout title="Ajukan Perubahan - {{ $subjectUser->name }}">

<div class="max-w-3xl mx-auto px-4 py-6">

    <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-slate-800 transition mb-4">
        &larr; Kembali
    </a>

    <div class="mb-5">
        <h1 class="text-xl font-bold text-slate-800">Ajukan Perubahan {{ $cfg['label'] }}</h1>
        <p class="text-sm text-slate-500 mt-1">
            {{ $subjectUser->name }}
            @if ($subjectUser->jabatan) &middot; {{ $subjectUser->jabatan }} @endif
            &middot; Tahun {{ $target->tahun }}
        </p>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 text-red-700 text-sm px-4 py-3">{{ session('error') }}</div>
    @endif

    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 text-amber-800 text-sm px-4 py-3">
        Perubahan <strong>tidak langsung tersimpan</strong>. Permintaan ini dikirim ke HRD, dan isi penilaian
        baru berubah setelah HRD menyetujui.
        @if ($hrdSigned)
            <br><strong>Perhatian:</strong> penilaian ini sudah ditandatangani HRD, jadi PDF yang sudah dicetak
            tidak ikut berubah dan perlu dicetak ulang kalau disetujui.
        @endif
    </div>

    @if ($pending)
        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800 mb-1">Menunggu persetujuan HRD</h2>
            <p class="text-xs text-slate-400 mb-4">Diajukan {{ $pending->created_at->format('d/m/Y H:i') }}. Anda bisa mengajukan lagi setelah HRD memutuskan.</p>
            <div class="space-y-3">
                @foreach (\App\Models\EvaluationEditRequest::changedFields($pending->old_values, $pending->new_values) as $field)
                    <div class="text-sm">
                        <p class="text-xs font-semibold text-slate-500">{{ \App\Models\EvaluationEditRequest::FIELD_LABELS[$field] ?? $field }}</p>
                        <p class="text-slate-400 line-through whitespace-pre-line">{{ $pending->display($field, $pending->old_values[$field] ?? null) }}</p>
                        <p class="text-slate-800 whitespace-pre-line">{{ $pending->display($field, $pending->new_values[$field] ?? null) }}</p>
                    </div>
                @endforeach
                <div class="text-sm pt-2 border-t border-slate-100">
                    <p class="text-xs font-semibold text-slate-500">Alasan perubahan</p>
                    <p class="text-slate-700 whitespace-pre-line">{{ $pending->alasan }}</p>
                </div>
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('edit-requests.store', [$type, $subjectUser->id]) }}"
              class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
            @csrf

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">Catatan / Tanggapan</label>
                <textarea name="feedback" required minlength="10"
                          class="w-full min-h-[120px] rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none resize-y">{{ old('feedback', $current['feedback']) }}</textarea>
                @error('feedback') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
            </div>

            @if ($cfg['teguran'])
                @include('partials.teguran-fields', [
                    'teguranPernahValue' => old('teguran_pernah', $current['teguran'] ? 'ya' : 'tidak'),
                    'teguranKeteranganValue' => old('teguran', $current['teguran'] ?? ''),
                    'subjectLabel' => $cfg['subject_kind'],
                ])
            @endif

            @include('partials.recommendation-fields', [
                'selectedRecommendations' => old('recommendation', $selected),
                'kenaikanGajiValue' => old('kenaikan_gaji_amount', $current['kenaikan_gaji_amount'] ?? ''),
                'promosiKeteranganValue' => old('promosi_keterangan', $current['promosi_keterangan'] ?? ''),
                'demosiKeteranganValue' => old('demosi_keterangan', $current['demosi_keterangan'] ?? ''),
                'mutasiKeteranganValue' => old('mutasi_keterangan', $current['mutasi_keterangan'] ?? ''),
                'recommendations' => $recommendations,
                'recommendationDescriptions' => $recommendationDesc,
                'subjectLabel' => $cfg['subject_kind'],
                'subjectStatus' => $subjectUser->status,
                'subjectVendor' => $subjectUser->vendor,
            ])
            @error('recommendation') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror

            <div class="mt-6 pt-5 border-t border-slate-100">
                <label class="block text-sm font-bold text-slate-700 mb-1.5">Alasan perubahan <span class="text-red-500">*</span></label>
                <textarea name="alasan" required minlength="10" maxlength="1000"
                          placeholder="Jelaskan kenapa tanggapan ini perlu diubah (dibaca HRD)"
                          class="w-full min-h-[90px] rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none resize-y">{{ old('alasan') }}</textarea>
                @error('alasan') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
            </div>

            <div class="mt-5 flex items-center gap-3">
                <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2.5 transition">
                    Kirim ke HRD
                </button>
                <a href="{{ $backUrl }}" class="text-sm font-semibold text-slate-500 hover:text-slate-700">Batal</a>
            </div>
        </form>
    @endif
</div>

</x-dashboard-layout>
