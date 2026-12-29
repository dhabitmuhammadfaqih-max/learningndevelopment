<x-dashboard-layout title="Training">
    @php
        $filtering = $search !== '' || $type !== 'all';
        $openMap = $groups->mapWithKeys(fn ($group) => [$group['key'] => $filtering ? true : $group['is_current']]);
        $openJs = '{' . $openMap->map(fn ($value, $key) => "'" . $key . "':" . ($value ? 'true' : 'false'))->implode(',') . '}';
        $keysJs = '[' . $groups->pluck('key')->map(fn ($key) => "'" . $key . "'")->implode(',') . ']';
    @endphp

    <div class="learning-ui">
    <div x-data="{
        open: {!! $openJs !!},
        keys: {!! $keysJs !!},
        toggle(key) { this.open[key] = ! this.open[key]; },
        openAll() { this.keys.forEach(key => this.open[key] = true); },
        closeAll() { this.keys.forEach(key => this.open[key] = false); }
    }" class="learning-catalog mx-auto max-w-6xl space-y-6">
        @php
            $trainingCount = $groups->sum(fn ($group) => $group['trainings']->count());
            $monthCount = $groups->filter(fn ($group) => $group['trainings']->isNotEmpty())->count();
            $undatedGroup = $groups->firstWhere('key', 'undated');
            $undatedCount = $undatedGroup ? $undatedGroup['trainings']->count() : 0;
        @endphp
        @php
            $featuredTraining = $groups->flatMap(fn ($group) => $group['trainings'])->first();
        @endphp
        <section class="orbit-stage" data-reveal>
            @if ($featuredTraining)
                <div class="orbit-stage__art" data-parallax aria-hidden="true">
                    <x-learning.training-cover :training="$featuredTraining" variant="hero" />
                </div>
            @endif
            <div class="orbit-stage__scrim"></div>
            <div class="orbit-stage__copy">
                <p class="orbit-eyebrow">Learning / {{ now()->translatedFormat('Y') }}</p>
                <h1>Bangun kemampuan yang dipakai besok.</h1>
                <p class="mt-4 max-w-xl text-base leading-7">Temukan training, lihat jadwal, lalu pantau status pengajuan dari satu tempat.</p>
                <div class="orbit-stage__meta"><span>{{ $trainingCount }} training tersedia</span><span>{{ $monthCount }} bulan aktif</span><span>{{ $undatedCount }} menunggu tanggal</span></div>
                <div class="orbit-stage__actions">
                    <a href="{{ route('learning.schedule') }}" class="orbit-btn orbit-btn-primary">Lihat jadwal</a>
                    <a href="{{ route('learning.external.create') }}" class="orbit-btn orbit-btn-ghost">Usulkan external</a>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        <section class="catalog-overview" aria-label="Ringkasan training">
            <div><span class="catalog-stat-label">Ditampilkan</span><strong>{{ $trainingCount }}</strong><span>training</span></div>
            <div><span class="catalog-stat-label">Periode</span><strong>{{ $monthCount }}</strong><span>bulan tersedia</span></div>
            <div><span class="catalog-stat-label">Belum bertanggal</span><strong>{{ $undatedCount }}</strong><span>menunggu jadwal pasti</span></div>
            <div class="catalog-overview-link"><a href="{{ route('learning.requests') }}">Buka pengajuan saya <span aria-hidden="true">→</span></a></div>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
            <nav class="catalog-tabs" aria-label="Status pelatihan">
                <a href="{{ route('learning.index', array_filter(['type' => $type, 'q' => $search])) }}" class="{{ $status === 'active' ? 'is-active' : '' }}">Sedang berjalan</a>
                <a href="{{ route('learning.index', array_filter(['status' => 'completed', 'type' => $type, 'q' => $search])) }}" class="{{ $status === 'completed' ? 'is-active' : '' }}">Sudah selesai</a>
            </nav>
            <div class="hidden gap-2 sm:flex">
                <button type="button" @click="openAll()" class="catalog-text-button">Buka semua</button>
                <button type="button" @click="closeAll()" class="catalog-text-button text-slate-500">Tutup semua</button>
            </div>
        </div>

        <form method="GET" action="{{ route('learning.index') }}" class="catalog-filter">
            <div class="flex flex-wrap items-center gap-3">
                <label class="catalog-search flex-1"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4 shrink-0" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg><input name="q" value="{{ $search }}" placeholder="Cari judul training..." aria-label="Cari judul training" x-on:input.debounce.500ms="$el.form.requestSubmit()"></label>
                <div class="relative shrink-0">
                    <button id="catalog-filter-button" data-dropdown-toggle="catalog-filter-menu" data-dropdown-placement="bottom-end" type="button" class="catalog-filter-button" aria-expanded="false">Filter</button>
                    <div id="catalog-filter-menu" class="z-20 hidden w-56 rounded-2xl border border-slate-100 bg-white p-4 shadow-xl">
                        <label class="block text-xs font-semibold text-slate-500">Jenis
                            <select name="type" onchange="this.form.requestSubmit()" class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                                <option value="all" @selected($type === 'all')>Semua jenis</option><option value="internal" @selected($type === 'internal')>Internal</option><option value="external" @selected($type === 'external')>External</option>
                            </select>
                        </label>
                        <label class="mt-3 block text-xs font-semibold text-slate-500">Status
                            <select name="status" onchange="this.form.requestSubmit()" class="mt-1 w-full rounded-xl border-slate-200 text-sm"><option value="active" @selected($status === 'active')>Aktif</option><option value="completed" @selected($status === 'completed')>Selesai</option></select>
                        </label>
                    </div>
                </div>
                <button class="catalog-submit">Cari training</button>
            </div>
        </form>

        @if ($groups->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"><div class="mx-auto grid h-12 w-12 place-items-center border border-slate-300 text-slate-700" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg></div><p class="mt-3 font-bold text-slate-700">Tidak ada training yang cocok.</p><p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci atau filter.</p></div>
        @else
            <div class="space-y-4">
                @foreach ($groups as $index => $group)
                    @php
                        $defaultOpen = $filtering || $group['is_current'];
                    @endphp
                    <x-learning.month-group :group="$group" :index="$index" :open="$defaultOpen" />
                @endforeach
            </div>
        @endif
    </div>
</div>
</x-dashboard-layout>
