<div x-data="{ open: false }"
     @open-hrd-name.window="open = true"
     @keydown.escape.window="open = false">
    <div x-show="open" x-cloak
         class="fixed inset-0 z-[999] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center px-4">
        <div @click.outside="open = false" class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="text-base font-bold text-slate-800">Nama HRD pada PDF Penilaian</p>
                    <p class="text-sm text-slate-500 mt-1">Nama ini muncul di kolom tanda tangan HRD pada PDF penilaian.</p>
                </div>
                <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600" aria-label="Tutup">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.settings.hrd-pdf-name.update') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="topbar-hrd-pdf-name" class="block text-xs font-semibold text-slate-600 mb-1.5">Nama HRD</label>
                    <input type="text" name="hrd_pdf_name" id="topbar-hrd-pdf-name"
                           value="{{ old('hrd_pdf_name', \App\Models\AppSetting::get('hrd_pdf_name', '')) }}"
                           placeholder="Contoh: Irawati Tjaturini"
                           required maxlength="255"
                           class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('hrd_pdf_name')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 transition">
                    Simpan Nama HRD
                </button>
            </form>
        </div>
    </div>
</div>
