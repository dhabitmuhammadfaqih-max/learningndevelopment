@php
    $all = collect($schedule)->flatten(1)->sortBy(fn ($training) => optional($training->start_date)->timestamp)->values();
    $today = now()->startOfDay();
    $groups = [
        'mendatang' => $all->filter(fn ($training) => $training->start_date && $training->start_date->gte($today))->values(),
        'menunggu' => collect(),
        'selesai' => $all->filter(fn ($training) => $training->start_date && $training->start_date->lt($today))->values(),
    ];
    $initials = fn ($name) => collect(explode(' ', $name ?: '?'))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');
@endphp

<x-dashboard-layout title="Jadwal Training">
    <div x-data="{ tab: 'mendatang', openId: null, filterOpen: false }" class="min-h-[calc(100vh-10rem)] rounded-[2rem] bg-gradient-to-br from-blue-50 via-indigo-50 to-pink-50 p-4 sm:p-7 lg:p-9">
        <div class="rounded-[1.75rem] bg-white/75 p-4 shadow-sm ring-1 ring-white/80 backdrop-blur sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div><p class="text-sm font-semibold text-blue-600">Training</p><h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-800 sm:text-3xl">Jadwal Pelatihan</h2><p class="mt-2 text-sm text-slate-500">Lihat jadwal pelatihan yang sedang kamu ikuti.</p></div>
                <a href="{{ route('learning.external.create') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2"><span class="text-lg leading-none">+</span> Ajukan Pelatihan</a>
            </div>

            <div class="mt-8 flex flex-col gap-3 border-b border-slate-200/80 pb-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Status jadwal">
                    @foreach (['mendatang' => 'Mendatang', 'menunggu' => 'Menunggu', 'selesai' => 'Selesai'] as $key => $label)
                        <button type="button" role="tab" @click="tab = '{{ $key }}'; openId = null" :aria-selected="tab === '{{ $key }}'" :class="tab === '{{ $key }}' ? 'bg-blue-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-blue-300 hover:text-blue-600'" class="whitespace-nowrap rounded-full px-5 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">{{ $label }}</button>
                    @endforeach
                </div>
                <form method="GET" action="{{ route('learning.schedule') }}" class="relative" @click.outside="filterOpen = false">
                    <button type="button" @click="filterOpen = !filterOpen" :aria-expanded="filterOpen" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:border-blue-300 hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"><span aria-hidden="true">☷</span> Filter <span class="text-xs">⌄</span></button>
                    <div x-show="filterOpen" x-cloak x-transition class="absolute right-0 z-20 mt-2 w-64 rounded-2xl border border-slate-100 bg-white p-4 shadow-xl"><p class="text-sm font-bold text-slate-700">Filter jadwal</p><label class="mt-3 block text-xs font-semibold text-slate-400">Rentang tanggal<select onchange="this.form.submit()" name="range" class="mt-1 w-full rounded-xl border-slate-200 text-sm"><option value="all" @selected($range === 'all')>Semua tanggal</option><option value="week" @selected($range === 'week')>Minggu ini</option><option value="month" @selected($range === 'month')>Bulan ini</option></select></label><label class="mt-3 block text-xs font-semibold text-slate-400">Jenis pelatihan<select onchange="this.form.submit()" name="type" class="mt-1 w-full rounded-xl border-slate-200 text-sm"><option value="all" @selected($type === 'all')>Semua jenis</option><option value="internal" @selected($type === 'internal')>Internal</option><option value="external" @selected($type === 'external')>External</option></select></label></div>
                </form>
            </div>

            @foreach ($groups as $tab => $items)
                <div x-show="tab === '{{ $tab }}'" x-cloak class="mt-6 space-y-6">
                    @forelse ($items as $training)
                        @php
                            $date = $training->start_date;
                            $fixed = $training->hasFixedDate();
                            $dayLabel = ! $fixed ? $training->dateLabel() : ($date && $date->isToday() ? 'Hari ini' : ($date && $date->isTomorrow() ? 'Besok' : optional($date)->translatedFormat('l')));
                        @endphp
                        @if ($loop->first || optional($items[$loop->index - 1]->start_date)->toDateString() !== optional($date)->toDateString())
                            <div class="flex items-baseline gap-3 rounded-xl bg-blue-50/70 px-4 py-3"><h3 class="font-extrabold text-slate-800">{{ $dayLabel }}</h3><span class="text-sm text-slate-400">{{ $fixed ? optional($date)->translatedFormat('d F Y') : 'Tanggal menyusul' }}</span></div>
                        @endif
                        <article :class="openId === {{ $training->id }} ? 'border-blue-400 ring-1 ring-blue-100' : 'border-slate-100'" class="rounded-2xl border bg-white p-5 shadow-sm transition">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-center gap-4">
                                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-violet-100 text-xs font-bold text-violet-700">{{ $initials($training->title) }}</span>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="font-extrabold text-slate-800">{{ $training->title }}</h4>
                                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-indigo-600">{{ $training->type }}</span>
                                        </div>
                                        <p class="mt-1 text-sm text-slate-500">{{ $training->location ?: 'Lokasi menyusul' }}</p>
                                    </div>
                                </div>
                                <button type="button" @click="openId = openId === {{ $training->id }} ? null : {{ $training->id }}" class="text-left text-sm font-semibold text-blue-600 hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 sm:text-right">
                                    <span x-text="openId === {{ $training->id }} ? 'Lihat lebih sedikit' : 'Lihat lebih banyak'"></span>
                                </button>
                            </div>
                            <div x-show="openId === {{ $training->id }}" x-cloak x-transition class="mt-4 border-t border-slate-100 pt-4">
                                <p class="text-sm leading-6 text-slate-500">{{ $training->description ?: 'Tidak ada deskripsi tambahan untuk pelatihan ini.' }}</p>
                                <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-500">
                                    <span><span class="text-slate-400">Tanggal:</span> {{ $training->dateLabel() }}</span>
                                    <span><span class="text-slate-400">Jam:</span> {{ $training->start_time?->format('H:i') ?: 'Belum ditentukan' }}{{ $training->end_time ? ' – '.$training->end_time->format('H:i') : '' }}</span>
                                    <span><span class="text-slate-400">Lokasi:</span> {{ $training->location ?: 'Menyusul' }}</span>
                                    <span><span class="text-slate-400">Jenis:</span> {{ ucfirst($training->type) }}</span>
                                </div>
                                <div class="mt-4 flex justify-end">
                                    <a href="{{ route('learning.show', $training) }}" class="rounded-full bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">Lihat Selengkapnya</a>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-200 bg-white/70 px-6 py-14 text-center"><div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-blue-50 text-2xl text-blue-600">⌁</div><p class="mt-4 font-bold text-slate-700">Belum ada jadwal di sini</p><p class="mt-1 text-sm text-slate-400">Jadwal pelatihan akan muncul setelah tersedia.</p></div>
                    @endforelse
                </div>
            @endforeach
        </div>
    </div>
</x-dashboard-layout>
