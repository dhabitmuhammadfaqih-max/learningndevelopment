<x-dashboard-layout title="Notifikasi">

    <div class="max-w-2xl mx-auto">

        <div class="flex items-center justify-between mb-6">
            <p class="text-sm text-slate-500">
                {{ $notifications->total() }} notifikasi
            </p>

            @if ($notifications->where('read_at', null)->count() > 0 || $notifications->total() > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                        Tandai semua sudah dibaca
                    </button>
                </form>
            @endif
        </div>

        {{-- Filter notifikasi - khusus HRD. --}}
        @if ($isHrd)
            <form method="GET" action="{{ route('notifications.index') }}"
                  class="bg-white rounded-2xl border border-slate-100 p-4 mb-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Judul atau isi notifikasi"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-200">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                    <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white">
                        <option value="">Semua</option>
                        <option value="belum" @selected($filters['status'] === 'belum')>Belum dibaca</option>
                        <option value="sudah" @selected($filters['status'] === 'sudah')>Sudah dibaca</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Dari tanggal</label>
                        <input type="date" name="dari" value="{{ $filters['dari'] }}"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Sampai tanggal</label>
                        <input type="date" name="sampai" value="{{ $filters['sampai'] }}"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="sm:col-span-2 flex items-center gap-2">
                    <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 transition">Terapkan</button>
                    @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['dari'] !== '' || $filters['sampai'] !== '')
                        <a href="{{ route('notifications.index') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-700 px-2">Reset</a>
                    @endif
                </div>
            </form>
        @endif

        @if ($notifications->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-100 py-16 text-center">
                <div class="w-14 h-14 rounded-full bg-slate-50 grid place-items-center mx-auto mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-6 h-6 text-slate-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                </div>
                @if ($isHrd && ($filters['q'] !== '' || $filters['status'] !== '' || $filters['dari'] !== '' || $filters['sampai'] !== ''))
                    <p class="text-sm font-semibold text-slate-600">Tidak ada notifikasi yang cocok dengan filter</p>
                    <p class="text-xs text-slate-400 mt-1">Coba ubah atau reset filter.</p>
                @else
                    <p class="text-sm font-semibold text-slate-600">Belum ada notifikasi</p>
                    <p class="text-xs text-slate-400 mt-1">Notifikasi baru akan muncul di sini.</p>
                @endif
            </div>
        @else
            <div class="bg-white rounded-2xl border border-slate-100 divide-y divide-slate-50 overflow-hidden">
                @foreach ($notifications as $notification)
                    <form method="POST"
                          action="{{ route('notifications.read', $notification) }}"
                          data-url="{{ $notification->url }}"
                          onsubmit="return openNotification(event, this)"
                          class="block">
                        @csrf
                        <button type="submit" class="w-full text-left px-5 py-4 flex gap-3 items-start hover:bg-slate-50 transition
                            {{ $notification->isRead() ? '' : 'bg-blue-50/40' }}">

                            <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ $notification->isRead() ? 'bg-transparent' : 'bg-blue-600' }}"></span>

                            <span class="flex-1 min-w-0">
                                <span class="block text-sm font-semibold text-slate-800">{{ $notification->title }}</span>
                                <span class="block text-sm text-slate-500 mt-0.5">{{ $notification->body }}</span>
                                <span class="block text-xs text-slate-400 mt-1.5">{{ $notification->created_at->diffForHumans() }}</span>
                            </span>
                        </button>
                    </form>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>

<script>
    // Tandai dibaca lewat fetch, LALU pindah ke tujuan notifikasi. Sebelumnya
    // form dikirim langsung ke endpoint JSON sehingga notifikasi tanpa tujuan
    // (atau koneksi lambat) berakhir di halaman teks "Ditandai sudah dibaca."
    function openNotification(event, form) {
        event.preventDefault();

        const url = form.dataset.url;
        const token = form.querySelector('input[name=_token]').value;

        fetch(form.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
            credentials: 'same-origin',
        }).catch(function () {
            // Gagal menandai dibaca tidak boleh menghalangi pengguna membuka tujuan.
        }).finally(function () {
            if (url) {
                window.location.href = url;
            } else {
                window.location.reload();
            }
        });

        return false;
    }
</script>

</x-dashboard-layout>
