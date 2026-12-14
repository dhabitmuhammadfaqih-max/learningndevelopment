{{--
    Checklist syarat PDF + tombol (Force) Download di halaman detail HRD
    (resources/views/admin/detail.blade.php).

    Setiap syarat ditampilkan sebagai baris centang (terpenuhi / belum).
    Kalau semua terpenuhi -> tombol "Generate PDF" biasa. Kalau ada yang
    belum, HRD bisa mencentang syarat yang mau dilewati lalu menekan
    "Force Download PDF". Backend (HrdController::forceBypass()) hanya
    melewati syarat yang dicentang, dan pengunduhannya masuk audit log.

    Props:
    - $employee (App\Models\User)  pegawai/pejabat yang dinilai
    - $tahun    (int|null)         tahun penilaian yang sedang dilihat
    - $items    (array)            [['key','label','ok','na'?,'detail'?], ...]
                                   'na' = syarat belum berlaku (dilewati backend)
                                   -> tampil "–", bukan ✓
                                   'key' harus sama dengan kunci di
                                   HrdController::forceBypass()
    - $ready    (bool)             semua syarat sudah terpenuhi
--}}
@php
    $unmet  = collect($items)->where('ok', false)->values();
    $formId = 'force-pdf-' . $employee->id;
@endphp

<div style="text-align:left;">
    <h2 style="margin:0 0 12px;font-size:16px;">&#128203; Checklist Syarat PDF</h2>

    <ul style="list-style:none;margin:0 0 16px;padding:0;">
        @foreach($items as $item)
            <li style="display:flex;gap:10px;align-items:flex-start;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                @php $na = ! empty($item['na']); @endphp
                <span aria-hidden="true" style="font-weight:700;color:{{ $na ? '#94a3b8' : ($item['ok'] ? '#16a34a' : '#dc2626') }};">
                    {{ $na ? '–' : ($item['ok'] ? '✓' : '✗') }}
                </span>
                <span style="flex:1;font-size:14px;">
                    {{ $item['label'] }}
                    @if(! empty($item['detail']))
                        <span style="display:block;font-size:12.5px;color:#64748b;">{{ $item['detail'] }}</span>
                    @endif
                </span>
                <span class="sr-only" style="position:absolute;left:-9999px;">
                    {{ $na ? 'Belum berlaku' : ($item['ok'] ? 'Terpenuhi' : 'Belum terpenuhi') }}
                </span>
            </li>
        @endforeach
    </ul>

    @if($ready)
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
            {{-- Cetak: PDF dikirim inline (print=1) dan dibuka di tab baru,
                 jadi bisa langsung di-print dari dialog browser tanpa
                 menyimpan file dulu. --}}
            <a href="{{ route('admin.pdf', ['id' => $employee->id, 'tahun' => $tahun, 'print' => 1]) }}"
               target="_blank" rel="noopener">
                <button type="button">&#128424; Cetak PDF Penilaian</button>
            </a>
            <a href="{{ route('admin.pdf', ['id' => $employee->id, 'tahun' => $tahun]) }}">
                <button type="button">&#128196; Download PDF Penilaian</button>
            </a>
        </div>
    @else
        <form method="GET" id="{{ $formId }}" action="{{ route('admin.pdf', ['id' => $employee->id]) }}">
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <input type="hidden" name="force" value="1">

            <div class="warning" style="margin-bottom:12px;">
                Ada {{ $unmet->count() }} syarat yang belum terpenuhi. Centang syarat yang
                ingin dilewati untuk <strong>Force Download</strong>. PDF akan memuat data apa
                adanya dan pengunduhan ini tercatat di Audit Log.
            </div>

            @foreach($unmet as $item)
                <label style="display:flex;gap:8px;align-items:flex-start;margin-bottom:8px;font-size:14px;cursor:pointer;">
                    <input type="checkbox" name="bypass[]" value="{{ $item['key'] }}" class="force-pdf-check" style="margin-top:3px;">
                    <span>Lewati: {{ $item['label'] }}</span>
                </label>
            @endforeach

            <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:14px;">
                <button type="submit" id="{{ $formId }}-print-btn" name="print" value="1" formtarget="_blank" disabled style="opacity:.5;cursor:not-allowed;">
                    &#128424; Force Cetak PDF
                </button>
                <button type="submit" id="{{ $formId }}-btn" disabled style="opacity:.5;cursor:not-allowed;">
                    &#11015; Force Download PDF
                </button>
            </div>
        </form>

        <script>
            (function () {
                var form = document.getElementById(@json($formId));
                var btn  = document.getElementById(@json($formId . '-btn'));
                var printBtn = document.getElementById(@json($formId . '-print-btn'));
                if (!form || !btn || !printBtn) return;
                var boxes = form.querySelectorAll('.force-pdf-check');
                function sync() {
                    var all = Array.prototype.every.call(boxes, function (b) { return b.checked; });
                    [btn, printBtn].forEach(function (b) {
                        b.disabled = !all;
                        b.style.opacity = all ? '1' : '.5';
                        b.style.cursor  = all ? 'pointer' : 'not-allowed';
                    });
                }
                boxes.forEach(function (b) { b.addEventListener('change', sync); });
                sync();
            })();
        </script>
    @endif
</div>
