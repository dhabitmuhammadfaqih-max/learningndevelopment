@props(['tabs' => []])

<nav class="lu-tabs flex min-w-0 gap-5 overflow-x-auto" aria-label="Status pengajuan">
    @foreach ($tabs as $key => $tab)
        <button type="button"
                @click="tab = '{{ $key }}'"
                :aria-pressed="tab === '{{ $key }}' ? 'true' : 'false'"
                :class="tab === '{{ $key }}' ? 'is-active' : ''"
                class="lu-tab">
            {{ $tab['label'] }}
            <span class="lu-tab-count" x-text="'{{ $tab['count'] }}'">{{ $tab['count'] }}</span>
        </button>
    @endforeach
</nav>
