<x-dashboard-layout title="Pengajuan Training">
    <div x-data="{
            tab: 'all',
            q: '',
            openId: null,
            emptyFor(group) {
                return ! [...this.$refs.list.querySelectorAll('[data-group]')]
                    .some(el => (group === 'all' || el.dataset.group === group) && ! el.classList.contains('hidden'));
            }
        }" class="mx-auto max-w-5xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-blue-600">Learning &amp; Development</p>
                <h1 class="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">Pengajuan Training</h1>
                <p class="mt-1 text-sm text-slate-500">Tinjau usulan pelatihan external dari pegawai. Pengajuan menunggu keputusan tampil paling atas.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.learning.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:border-blue-300 hover:text-blue-600">Kelola Training</a>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">Alasan penolakan wajib diisi (minimal 3 karakter).</div>
        @endif
        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-700">{{ session('error') }}</div>
        @endif

        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <x-learning.request-tabs :tabs="[
                'all' => ['label' => 'Semua', 'count' => $counts['all']],
                'menunggu' => ['label' => 'Menunggu', 'count' => $counts['menunggu']],
                'disetujui' => ['label' => 'Disetujui', 'count' => $counts['disetujui']],
                'ditolak' => ['label' => 'Ditolak', 'count' => $counts['ditolak']],
            ]" />
            <div class="relative shrink-0 sm:w-72">
                <label for="request-search" class="sr-only">Cari pengajuan</label>
                <input id="request-search" type="search" x-model="q" placeholder="Cari peserta atau pelatihan..." class="w-full rounded-full border-slate-200 pl-9 text-sm focus:border-blue-500 focus:ring-blue-500">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
            </div>
        </div>

        <div x-ref="list" class="space-y-3">
            @foreach ($requests as $row)
                <x-learning.request-item :row="$row" mode="hrd" />
            @endforeach
        </div>

        @foreach (['all' => 'Belum ada usulan pelatihan external.', 'menunggu' => 'Belum ada pengajuan yang menunggu keputusan.', 'disetujui' => 'Belum ada pengajuan yang disetujui.', 'ditolak' => 'Belum ada pengajuan yang ditolak.'] as $key => $message)
            <div x-show="tab === '{{ $key }}' && emptyFor('{{ $key }}')" x-cloak class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-blue-50 text-blue-600" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M5 4h10l4 4v12H5V4Z"/><path stroke-linecap="round" d="M9 12h6M9 16h4"/></svg>
                </div>
                <p class="mt-3 font-bold text-slate-700">{{ $message }}</p>
                <p class="mt-1 text-sm text-slate-500">Pengajuan baru dari pegawai akan muncul di sini.</p>
            </div>
        @endforeach
    </div>
</x-dashboard-layout>
