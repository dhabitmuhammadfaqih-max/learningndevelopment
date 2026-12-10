@props(['item'])

<article :class="openId === {{ $item['id'] }} ? 'border-blue-500 ring-1 ring-blue-100' : 'border-slate-100'"
         class="rounded-2xl border bg-white p-4 shadow-sm transition sm:p-5"
         @keydown.enter.prevent="openId = openId === {{ $item['id'] }} ? null : {{ $item['id'] }}"
         @keydown.space.prevent="openId = openId === {{ $item['id'] }} ? null : {{ $item['id'] }}"
         tabindex="0">
    <div class="grid gap-5 lg:grid-cols-[150px_1fr_220px_auto] lg:items-center">
        <div class="flex gap-5 lg:block">
            <div><p class="text-xs text-slate-400">Mulai</p><p class="mt-1 text-lg font-extrabold text-slate-800">{{ $item['start'] }}</p></div>
            <div class="lg:mt-3"><p class="text-xs text-slate-400">Selesai</p><p class="mt-1 text-lg font-extrabold text-slate-800">{{ $item['end'] }}</p></div>
        </div>
        <div>
            <p class="text-xs text-slate-400">Pelatihan</p>
            <h3 class="mt-1 text-base font-extrabold text-slate-800">{{ $item['title'] }}</h3>
            <p class="mt-1 text-sm text-slate-500">{{ $item['type'] }}</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-violet-100 text-xs font-bold text-violet-700">{{ $item['speaker_initials'] }}</span>
            <div><p class="text-xs text-slate-400">Pemateri</p><p class="mt-1 text-sm font-semibold text-slate-700">{{ $item['speaker'] }}</p></div>
        </div>
        <button type="button" @click.stop="openId = openId === {{ $item['id'] }} ? null : {{ $item['id'] }}" class="text-left text-sm font-semibold text-blue-600 hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 lg:text-right">
            <span x-text="openId === {{ $item['id'] }} ? 'Lihat lebih sedikit' : 'Lihat selengkapnya'"></span>
        </button>
    </div>

    <div x-show="openId === {{ $item['id'] }}" x-cloak x-transition class="mt-5 border-t border-slate-100 pt-5">
        <div class="grid gap-5 md:grid-cols-3">
            <div><p class="text-xs text-slate-400">Materi</p><p class="mt-1 font-semibold text-slate-700">{{ $item['material'] }}</p></div>
            <div><p class="text-xs text-slate-400">Peserta</p><div class="mt-2"><x-learning.avatar-stack :avatars="$item['avatars']" :extra="$item['extra']" /></div></div>
            <div><p class="text-xs text-slate-400">Link</p><a href="{{ $item['link'] }}" @click.stop class="mt-1 block break-all text-sm font-medium text-blue-600 hover:underline">{{ $item['link'] }}</a></div>
        </div>
        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" @click.stop class="rounded-full border border-red-200 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Batalkan</button>
            <button type="button" @click.stop class="rounded-full border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-600 hover:bg-blue-50">Jadwalkan Ulang</button>
            <a href="{{ $item['link'] }}" @click.stop class="rounded-full bg-blue-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-blue-700">Gabung</a>
        </div>
    </div>
</article>
