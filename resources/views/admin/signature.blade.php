<x-dashboard-layout title="Tanda Tangan">
    <div class="max-w-xl mx-auto">
        @if (session('success'))
            <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-700 text-sm px-4 py-3">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-100 p-6 sm:p-8">
            <h2 class="text-lg font-bold text-slate-800 mb-1">Nama HRD pada PDF Penilaian</h2>
            <p class="text-sm text-slate-500 mb-6 leading-relaxed">
                Nama ini tercetak di kolom tanda tangan HRD pada PDF penilaian pegawai dan pejabat.
            </p>

            <form method="POST" action="{{ route('admin.settings.hrd-pdf-name.update') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div class="flex-1 min-w-0">
                    <label for="hrd_pdf_name" class="block text-xs font-semibold text-slate-600 mb-1.5">Nama HRD</label>
                    <input type="text" name="hrd_pdf_name" id="hrd_pdf_name"
                           value="{{ old('hrd_pdf_name', $hrdPdfName) }}"
                           placeholder="Contoh: Irawati Tjaturini"
                           class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('hrd_pdf_name')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
                    Simpan
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-100 p-6 sm:p-8 mt-6">
            <h2 class="text-lg font-bold text-slate-800 mb-1">Tanda Tangan Akun</h2>
            <p class="text-sm text-slate-500 mb-4 leading-relaxed">
                Tanda tangan ini dipakai otomatis di semua dokumen yang Anda tandatangani.
            </p>

            @if (auth()->user()->signature_path)
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 text-center">
                    <img src="{{ auth()->user()->signature_url }}" alt="Tanda tangan Anda" class="mx-auto h-24 object-contain">
                </div>
                <p class="text-xs text-slate-400 mt-3">
                    Tersimpan {{ optional(auth()->user()->signature_saved_at)->translatedFormat('d F Y') ?: '-' }}.
                    Untuk memperbarui, buka dokumen yang meminta tanda tangan lalu gambar ulang.
                </p>
            @else
                <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-700">
                    Belum ada tanda tangan tersimpan. Tanda tangan akan diminta saat Anda menandatangani dokumen pertama.
                </p>
            @endif
        </div>
    </div>
</x-dashboard-layout>
