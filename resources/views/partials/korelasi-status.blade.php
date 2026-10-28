{{-- Panel "Status Korelasi": siapa saja yang ditunjuk sebagai korelasi & siapa yang
     BELUM menanggapi. Dipakai di halaman penilaian pegawai (official/evaluate) dan
     pejabat (supervisor/evaluate_official). Bisa dilihat penilai kapan saja, sebelum
     syarat minimal terpenuhi pun; yang dikunci hanya form penilaiannya.

     Parameter:
       $subject         User yang dinilai
       $korelasiStatus  hasil Concerns\ManagesKorelasi::korelasiStatusList()
       $minKorelasi     minimal tanggapan (0 = tidak wajib, mis. SPG)
       $aturUrl         URL halaman Atur Korelasi, atau null kalau tidak boleh --}}
@php
    $jumlahSudah = $korelasiStatus->where('sudah', true)->count();
    $belumNames = $korelasiStatus->where('sudah', false)->map(fn ($row) => $row['reviewer']->name)->values();
@endphp

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
        <h3 class="text-lg font-bold text-slate-800">Status Korelasi</h3>

        @if ($minKorelasi > 0)
            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $jumlahSudah >= $minKorelasi ? 'bg-indigo-50 text-indigo-600' : 'bg-rose-50 text-rose-500' }}">
                {{ $jumlahSudah }} / {{ $minKorelasi }} tanggapan
            </span>
        @endif
    </div>

    @if ($minKorelasi > 0)
        <p class="text-sm text-slate-400 mb-5">
            {{ $subject->name }} baru bisa dinilai setelah minimal {{ $minKorelasi }} korelasi menanggapi.
            Sampaikan ke korelasi yang belum menanggapi.
        </p>
    @endif

    @forelse ($korelasiStatus as $row)
        <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4 mb-3 last:mb-0 flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="font-semibold text-slate-800 text-sm">{{ $row['reviewer']->name }}</p>
                <p class="text-xs text-slate-400">
                    {{ ucfirst($row['reviewer']->role) }}
                    @if ($row['reviewer']->jabatan) &middot; {{ $row['reviewer']->jabatan }} @endif
                    @if ($row['reviewer']->unit_kerja) &middot; {{ $row['reviewer']->unit_kerja }} @endif
                </p>
            </div>

            @if ($row['sudah'])
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-600">
                    &#10003; Sudah menanggapi{{ $row['tanggapan_at'] ? ' · ' . $row['tanggapan_at']->format('d M Y') : '' }}
                </span>
            @else
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-rose-50 text-rose-500">
                    Belum menanggapi
                </span>
            @endif
        </div>
    @empty
        <p class="text-sm text-slate-400">
            @if ($minKorelasi === 0)
                Akun ini tidak memerlukan korelasi.
            @else
                Belum ada korelasi yang ditunjuk.
            @endif
        </p>
    @endforelse

    <div class="flex flex-wrap gap-2 mt-4">
        @if ($belumNames->isNotEmpty())
            <button type="button"
                    data-names="{{ $belumNames->implode(', ') }}"
                    data-subject="{{ $subject->name }}"
                    onclick="salinBelumMenanggapi(this)"
                    class="rounded-xl border border-indigo-200 text-indigo-600 text-sm font-semibold px-4 py-2.5 hover:bg-indigo-50 transition">
                Salin nama yang belum menanggapi ({{ $belumNames->count() }})
            </button>
        @endif

        @if ($aturUrl)
            <a href="{{ $aturUrl }}"
               class="rounded-xl border border-indigo-200 text-indigo-600 text-sm font-semibold px-4 py-2.5 hover:bg-indigo-50 transition">
                Atur Korelasi
            </a>
        @endif
    </div>
</div>

<script>
    // Salin daftar nama dalam kalimat siap tempel (mis. ke WhatsApp).
    function salinBelumMenanggapi(btn) {
        const text = 'Mohon segera memberi tanggapan korelasi untuk ' + btn.dataset.subject
            + '. Yang belum menanggapi: ' + btn.dataset.names + '.';
        const original = btn.textContent;

        const done = function () {
            btn.textContent = 'Tersalin!';
            setTimeout(function () { btn.textContent = original; }, 1800);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done, function () { window.prompt('Salin teks ini:', text); });
        } else {
            window.prompt('Salin teks ini:', text);
        }
    }
</script>
