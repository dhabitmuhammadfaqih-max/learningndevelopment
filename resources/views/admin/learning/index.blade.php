<x-dashboard-layout title="Kelola Training">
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
    }" class="mx-auto max-w-6xl space-y-6">
        <section class="lu-masthead">
            <div>
                <p class="lu-kicker">Learning / HRD workspace</p>
                <h1 class="mt-2">Kelola training yang berjalan.</h1>
                <p class="mt-2 text-sm">Pantau jadwal, peserta, dan pengajuan dalam satu alur.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.learning.requests') }}" class="lu-action lu-action-ghost">Pengajuan</a>
                <a href="{{ route('admin.learning.import') }}" class="lu-action lu-action-ghost">Import jadwal</a>
                <a href="{{ route('admin.learning.create') }}" class="lu-action lu-action-solid">Buat training</a>
            </div>
        </section>

        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-700">{{ session('error') }}</div>
        @endif

        <dl class="lu-strip" aria-label="Ringkasan pelatihan">
            @foreach (['aktif' => 'Training aktif', 'mendatang' => 'Mendatang', 'menunggu' => 'Menunggu approval', 'kuota_penuh' => 'Kuota penuh', 'dibatalkan' => 'Dibatalkan'] as $key => $label)
                <div>
                    <dt>{{ $label }}</dt>
                    <dd>{{ $stats[$key] }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="flex items-center justify-between gap-3 border-b border-slate-200">
            <nav class="flex min-w-0 gap-2 overflow-x-auto pb-2" aria-label="Status pelatihan">
                <a href="{{ route('admin.learning.index', array_filter(['type' => $type, 'q' => $search])) }}" class="shrink-0 rounded-full px-5 py-2 text-sm font-bold {{ $status === 'active' ? 'bg-blue-600 text-white' : 'text-slate-500 hover:bg-blue-50 hover:text-blue-600' }}">Aktif</a>
                <a href="{{ route('admin.learning.index', array_filter(['status' => 'completed', 'type' => $type, 'q' => $search])) }}" class="shrink-0 rounded-full px-5 py-2 text-sm font-bold {{ $status === 'completed' ? 'bg-blue-600 text-white' : 'text-slate-500 hover:bg-blue-50 hover:text-blue-600' }}">Selesai</a>
            </nav>
            <div class="hidden shrink-0 gap-1 pb-2 sm:flex">
                <button type="button" @click="openAll()" class="rounded-lg px-2 py-1 text-xs font-semibold text-blue-600 hover:bg-blue-50">Buka semua</button>
                <button type="button" @click="closeAll()" class="rounded-lg px-2 py-1 text-xs font-semibold text-slate-500 hover:bg-slate-100">Tutup semua</button>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.learning.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-center gap-3">
                <input name="q" value="{{ $search }}" placeholder="Cari judul pelatihan..." aria-label="Cari judul pelatihan" x-on:input.debounce.500ms="$el.form.requestSubmit()" class="min-w-0 flex-1 rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500">
                <div class="relative shrink-0">
                    <button id="admin-catalog-filter-button" data-dropdown-toggle="admin-catalog-filter-menu" data-dropdown-placement="bottom-end" type="button" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:border-blue-300 hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                        Filter <span aria-hidden="true" class="text-xs">▾</span>
                    </button>
                    <div id="admin-catalog-filter-menu" class="z-20 hidden w-56 rounded-2xl border border-slate-100 bg-white p-4 shadow-xl">
                        <label class="block text-xs font-semibold text-slate-400">Jenis
                            <select name="type" onchange="this.form.requestSubmit()" class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                                <option value="all" @selected($type === 'all')>Semua jenis</option>
                                <option value="internal" @selected($type === 'internal')>Internal</option>
                                <option value="external" @selected($type === 'external')>External</option>
                            </select>
                        </label>
                        <label class="mt-3 block text-xs font-semibold text-slate-400">Status
                            <select name="status" onchange="this.form.requestSubmit()" class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                                <option value="active" @selected($status === 'active')>Aktif</option>
                                <option value="completed" @selected($status === 'completed')>Selesai</option>
                            </select>
                        </label>
                    </div>
                </div>
                <button class="shrink-0 rounded-xl bg-[#0B6CFF] px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Cari</button>
            </div>
        </form>

        @if ($groups->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <div class="mx-auto grid h-12 w-12 place-items-center border border-slate-300 text-slate-700" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg></div>
                <p class="mt-3 font-bold text-slate-700">{{ $filtering ? 'Tidak ada pelatihan yang cocok.' : 'Belum ada training.' }}</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci atau filter.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($groups as $index => $group)
                    @php
                        $defaultOpen = $filtering || $group['is_current'];
                    @endphp
                    <x-learning.month-group :group="$group" :index="$index" :open="$defaultOpen" card="learning.admin-training-card" />
                @endforeach
            </div>
        @endif
    </div>
</div>
</x-dashboard-layout>
