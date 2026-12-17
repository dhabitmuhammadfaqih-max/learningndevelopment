@props(['tabs' => []])

<nav class="flex min-w-0 gap-2 overflow-x-auto pb-1" aria-label="Status pengajuan">
    @foreach ($tabs as $key => $tab)
        <button type="button"
                @click="tab = '{{ $key }}'"
                :aria-pressed="tab === '{{ $key }}' ? 'true' : 'false'"
                :class="tab === '{{ $key }}' ? 'border-transparent bg-[#0B6CFF] text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-blue-300 hover:text-blue-600'"
                class="shrink-0 rounded-full border px-4 py-2 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
            {{ $tab['label'] }}
            <span class="ml-1 rounded-full px-1.5 py-0.5 text-[11px] font-bold"
                  :class="tab === '{{ $key }}' ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500'">{{ $tab['count'] }}</span>
        </button>
    @endforeach
</nav>
