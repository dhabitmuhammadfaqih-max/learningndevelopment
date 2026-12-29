<x-dashboard-layout title="Pengajuan Training Saya">
    <div class="learning-ui">
    <div x-data="{
            tab: 'all',
            q: '',
            openId: null,
            emptyFor(group) {
                return ! [...this.$refs.list.querySelectorAll('[data-group]')]
                    .some(el => (group === 'all' || el.dataset.group === group) && ! el.classList.contains('hidden'));
            }
        }" class="learning-requests mx-auto max-w-5xl space-y-6">
        @php $heroTraining = $requests->first()?->training; @endphp
        <section class="lu-hero orbit-stage" data-reveal>
            @if ($heroTraining)
                <div class="orbit-stage__art" data-parallax aria-hidden="true"><x-learning.training-cover :training="$heroTraining" variant="hero" /></div>
            @endif
            <div class="orbit-stage__scrim"></div>
            <div class="orbit-stage__copy">
                <p class="lu-kicker orbit-eyebrow">Learning / Pengajuan</p>
                <h1>Status usulan, satu tempat.</h1>
                <p class="mt-4 max-w-xl text-base leading-7">Pantau pendaftaran pelatihan dan usulan external yang kamu kirim.</p>
                <div class="orbit-stage__actions">
                    <a href="{{ route('learning.index') }}" class="orbit-btn orbit-btn-ghost">Lihat pelatihan</a>
                    <a href="{{ route('learning.external.create') }}" class="orbit-btn orbit-btn-primary">Usulkan external</a>
                </div>
            </div>
        </section>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-learning.stat-tile label="Semua pengajuan" :value="$counts['all']" tone="cobalt"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 6h16M4 12h16M4 18h16"/></svg></x-learning.stat-tile>
            <x-learning.stat-tile label="Menunggu" :value="$counts['menunggu']" tone="amber"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg></x-learning.stat-tile>
            <x-learning.stat-tile label="Disetujui" :value="$counts['disetujui']" tone="teal"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m5 13 4 4L19 7"/></svg></x-learning.stat-tile>
            <x-learning.stat-tile label="Ditolak" :value="$counts['ditolak']" tone="ink"><svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 6l12 12M18 6 6 18"/></svg></x-learning.stat-tile>
        </div>

        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <div class="lu-controls">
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
                <x-learning.request-item :row="$row" mode="pegawai" />
            @endforeach
        </div>

        @foreach (['all' => 'Belum ada pengajuan.', 'menunggu' => 'Belum ada pengajuan yang menunggu keputusan.', 'disetujui' => 'Belum ada pengajuan yang disetujui.', 'ditolak' => 'Belum ada pengajuan yang ditolak.'] as $key => $message)
            <div x-show="tab === '{{ $key }}' && emptyFor('{{ $key }}')" x-cloak class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-blue-50 text-blue-600" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M5 4h10l4 4v12H5V4Z"/><path stroke-linecap="round" d="M9 12h6M9 16h4"/></svg>
                </div>
                <p class="mt-3 font-bold text-slate-700">{{ $message }}</p>
                <p class="mt-1 text-sm text-slate-500">Ajukan pelatihan lewat menu Usulkan External atau daftar dari daftar pelatihan.</p>
            </div>
        @endforeach
    </div>
</div>
</x-dashboard-layout>
