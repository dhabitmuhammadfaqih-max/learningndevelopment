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
    <div class="learning-ui">
    <div x-data="{ tab: 'mendatang', openId: null, filterOpen: false }" class="learning-schedule mx-auto max-w-6xl space-y-6">
        <section class="schedule-hero">
            <div>
                <p class="schedule-kicker">Learning / Agenda</p>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-5xl">Waktu belajar, tersusun.</h1>
                <p class="mt-4 max-w-xl text-base leading-7">Semua training yang kamu ikuti, dikelompokkan per hari.</p>
            </div>
            <a href="{{ route('learning.external.create') }}" class="schedule-primary"><span class="text-lg leading-none" aria-hidden="true">+</span> Ajukan pelatihan</a>
        </section>

        <div class="schedule-toolbar">
            <div class="schedule-tabs" role="tablist" aria-label="Status jadwal">
                @foreach (['mendatang' => 'Mendatang', 'menunggu' => 'Menunggu', 'selesai' => 'Selesai'] as $key => $label)
                    <button type="button" role="tab" @click="tab = '{{ $key }}'; openId = null" :aria-selected="tab === '{{ $key }}'" :class="tab === '{{ $key }}' ? 'is-active' : ''" class="schedule-tab">{{ $label }}</button>
                @endforeach
            </div>
            <form method="GET" action="{{ route('learning.schedule') }}" class="relative" @click.outside="filterOpen = false">
                <button type="button" @click="filterOpen = !filterOpen" :aria-expanded="filterOpen" class="schedule-filter-button">Filter <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-3.5 w-3.5" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M7 12h10M10 18h4"/></svg></button>
                <div x-show="filterOpen" x-cloak x-transition class="absolute right-0 z-20 mt-2 w-64 rounded-2xl border border-slate-100 bg-white p-4 shadow-xl">
                    <p class="text-sm font-bold text-slate-700">Filter jadwal</p>
                    <label class="mt-3 block text-xs font-semibold text-slate-500">Rentang tanggal
                        <select onchange="this.form.submit()" name="range" class="mt-1 w-full rounded-xl border-slate-200 text-sm"><option value="all" @selected($range === 'all')>Semua tanggal</option><option value="week" @selected($range === 'week')>Minggu ini</option><option value="month" @selected($range === 'month')>Bulan ini</option></select>
                    </label>
                    <label class="mt-3 block text-xs font-semibold text-slate-500">Jenis pelatihan
                        <select onchange="this.form.submit()" name="type" class="mt-1 w-full rounded-xl border-slate-200 text-sm"><option value="all" @selected($type === 'all')>Semua jenis</option><option value="internal" @selected($type === 'internal')>Internal</option><option value="external" @selected($type === 'external')>External</option></select>
                    </label>
                </div>
            </form>
        </div>

            @foreach ($groups as $tab => $items)
                <div x-show="tab === '{{ $tab }}'" x-cloak class="space-y-4">
                    @forelse ($items as $training)
                        @php
                            $date = $training->start_date;
                            $fixed = $training->hasFixedDate();
                            $dayLabel = ! $fixed ? $training->dateLabel() : ($date && $date->isToday() ? 'Hari ini' : ($date && $date->isTomorrow() ? 'Besok' : optional($date)->translatedFormat('l')));
                            $newDay = $loop->first || optional($items[$loop->index - 1]->start_date)->toDateString() !== optional($date)->toDateString();
                        @endphp
                        @if ($newDay)
                            <div class="schedule-day">
                                <strong>{{ $fixed && $date ? $date->format('d') : '—' }}</strong>
                                <span>
                                    <em>{{ $dayLabel }}</em>
                                    <small>{{ $fixed && $date ? $date->translatedFormat('F Y') : 'Tanggal menyusul' }}</small>
                                </span>
                            </div>
                        @endif
                        <article :class="openId === {{ $training->id }} ? 'is-open' : ''" class="schedule-item" data-reveal>
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex min-w-0 items-start gap-4">
                                    <x-learning.training-cover :training="$training" variant="thumb" />
                                    <span class="schedule-time">
                                        <strong>{{ $training->start_time?->format('H:i') ?: '—' }}</strong>
                                        <small>{{ $training->end_time?->format('H:i') ?: 'selesai' }}</small>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-base font-extrabold text-slate-900 sm:text-lg">{{ $training->title }}</h3>
                                            <span class="schedule-type">{{ $training->type }}</span>
                                        </div>
                                        <p class="mt-1 text-sm text-slate-500">{{ $training->location ?: 'Lokasi menyusul' }}</p>
                                    </div>
                                </div>
                                <button type="button" @click="openId = openId === {{ $training->id }} ? null : {{ $training->id }}" class="schedule-toggle">
                                    <span x-text="openId === {{ $training->id }} ? 'Lihat lebih sedikit' : 'Lihat lebih banyak'"></span>
                                </button>
                            </div>
                            <div x-show="openId === {{ $training->id }}" x-cloak x-transition class="mt-4 border-t border-slate-100 pt-4">
                                <p class="text-sm leading-6 text-slate-600">{{ $training->description ?: 'Tidak ada deskripsi tambahan untuk pelatihan ini.' }}</p>
                                <dl class="schedule-facts">
                                    <div><dt>Tanggal</dt><dd>{{ $training->dateLabel() }}</dd></div>
                                    <div><dt>Jam</dt><dd>{{ $training->start_time?->format('H:i') ?: 'Belum ditentukan' }}{{ $training->end_time ? ' – '.$training->end_time->format('H:i') : '' }}</dd></div>
                                    <div><dt>Lokasi</dt><dd>{{ $training->location ?: 'Menyusul' }}</dd></div>
                                    <div><dt>Jenis</dt><dd>{{ ucfirst($training->type) }}</dd></div>
                                </dl>
                                <div class="mt-4 flex justify-end">
                                    <a href="{{ route('learning.show', $training) }}" class="schedule-cta">Lihat selengkapnya</a>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center"><div class="mx-auto grid h-12 w-12 place-items-center border border-slate-300 text-slate-700" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5"><rect x="3" y="4" width="18" height="17" rx="1"/><path d="M8 2v4M16 2v4M3 10h18"/></svg></div><p class="mt-4 font-bold text-slate-700">Belum ada jadwal di sini</p><p class="mt-1 text-sm text-slate-500">Jadwal pelatihan akan muncul setelah tersedia.</p></div>
                    @endforelse
                </div>
            @endforeach
    </div>
    </div>
</x-dashboard-layout>
