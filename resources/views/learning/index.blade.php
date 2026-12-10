<x-dashboard-layout title="Training">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-800">Training</h2>
            <p class="mt-1 text-sm text-slate-500">Cari dan pilih pelatihan yang tersedia.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('learning.schedule') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600">Jadwal Training</a>
            <a href="{{ route('learning.requests') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600">Pengajuan Saya</a>
            <a href="{{ route('learning.external.create') }}" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Usulkan External</a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif

    <form method="GET" action="{{ route('learning.index') }}" class="mb-7 grid gap-3 rounded-2xl border border-slate-100 bg-white p-4 shadow-sm md:grid-cols-[1fr_180px_auto]">
        <input name="q" value="{{ $search }}" placeholder="Cari judul atau lokasi..." class="rounded-xl border-slate-200">
        <select name="type" class="rounded-xl border-slate-200">
            <option value="all" @selected($type === 'all')>Semua jenis</option>
            <option value="internal" @selected($type === 'internal')>Internal</option>
            <option value="external" @selected($type === 'external')>External</option>
        </select>
        <button class="rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white">Cari</button>
    </form>

    @foreach (['internal' => 'Pelatihan Internal', 'external' => 'Pelatihan External'] as $kind => $heading)
        @php($items = $trainings->where('type', $kind))
        <section class="mb-8">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-800">{{ $heading }}</h3>
                <span class="text-xs text-slate-400">{{ $items->count() }} pelatihan</span>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($items as $training)
                    <a href="{{ route('learning.show', $training) }}" class="group flex flex-col rounded-3xl border border-slate-100 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                        <div class="flex items-start justify-between gap-3">
                            <span class="rounded-full bg-indigo-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-indigo-600">{{ $training->type }}</span>
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-blue-600 text-white">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1Z"/></svg>
                            </span>
                        </div>
                        <div class="mt-5 flex gap-3">
                            <span class="w-1 shrink-0 rounded-full bg-blue-600" aria-hidden="true"></span>
                            <h4 class="text-lg font-extrabold leading-snug text-slate-900">{{ $training->title }}</h4>
                        </div>
                        <p class="mt-3 line-clamp-2 text-sm text-slate-500">{{ $training->description ?: 'Deskripsi pelatihan belum tersedia.' }}</p>
                        <div class="my-5 h-px bg-slate-100"></div>
                        <div class="mt-auto flex items-end justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold text-slate-800">{{ $training->start_date->translatedFormat('d M Y') }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">{{ $training->start_time?->format('H:i') ? $training->start_time->format('H:i').($training->end_time ? ' – '.$training->end_time->format('H:i') : '').' · ' : '' }}{{ $training->location ?: 'Lokasi menyusul' }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-400 px-4 py-2 text-xs font-bold text-slate-900">Lihat Detail <span aria-hidden="true">›</span></span>
                        </div>
                    </a>
                @empty
                    <div class="rounded-2xl bg-white p-6 text-sm text-slate-400 sm:col-span-2 lg:col-span-3">Tidak ada {{ strtolower($heading) }} yang sesuai.</div>
                @endforelse
            </div>
        </section>
    @endforeach
</x-dashboard-layout>
