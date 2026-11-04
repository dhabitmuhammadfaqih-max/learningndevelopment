<x-dashboard-layout title="Progress Penilaian">

@include('admin.partials.styles')

<style>
    #hrd-page .pg-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }

    #hrd-page .pg-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        background: white;
        border: 1px solid #eef2f7;
        border-radius: 999px;
        font-size: 12px;
        color: #64748b;
        white-space: nowrap;
    }

    #hrd-page .pg-chip b {
        color: #1e293b;
        font-weight: 800;
    }

    #hrd-page .pg-chip.is-all {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #166534;
    }

    #hrd-page .pg-legend {
        font-size: 11.5px;
        color: #94a3b8;
        margin: 0 0 10px;
    }

    #hrd-page .pg-table-wrap {
        background: white;
        border-radius: 16px;
        border: 1px solid #f1f5f9;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 10px 24px -16px rgba(15, 23, 42, 0.25);
        overflow-x: auto;
    }

    #hrd-page table.pg-table {
        width: 100%;
        border-collapse: collapse;
    }

    #hrd-page .pg-table th {
        text-align: left;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #94a3b8;
        padding: 10px 12px;
        border-bottom: 1px solid #f1f5f9;
        white-space: nowrap;
    }

    #hrd-page .pg-table td {
        padding: 9px 12px;
        border-bottom: 1px solid #f8fafc;
        vertical-align: middle;
        font-size: 13px;
        color: #334155;
    }

    #hrd-page .pg-table tr:last-child td {
        border-bottom: none;
    }

    #hrd-page .pg-name {
        font-weight: 700;
        color: #1e293b;
        margin: 0;
        line-height: 1.3;
    }

    #hrd-page .pg-sub {
        font-size: 11.5px;
        color: #94a3b8;
        margin: 1px 0 0;
    }

    #hrd-page .pg-steps {
        display: inline-flex;
        gap: 5px;
    }

    #hrd-page .pg-step {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 800;
        cursor: help;
        background: #f1f5f9;
        color: #cbd5e1;
    }

    #hrd-page .pg-step.done { background: #dcfce7; color: #16a34a; }
    #hrd-page .pg-step.current { background: #fef3c7; color: #d97706; box-shadow: 0 0 0 2px #fde68a; }

    #hrd-page .pg-current {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        background: #fef3c7;
        color: #92400e;
        white-space: nowrap;
    }

    #hrd-page .pg-current.is-complete {
        background: #dcfce7;
        color: #166534;
    }

    #hrd-page .pg-percent {
        font-size: 12px;
        font-weight: 800;
        color: #475569;
        text-align: right;
        white-space: nowrap;
    }

    #hrd-page .pg-link {
        color: #2563eb;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
    }

    #hrd-page .pg-link:hover {
        text-decoration: underline;
    }
    /* Selector sengaja sespesifik .filter-bar .btn-reset-filter (styles.blade)
       supaya warna hijau tidak tertimpa style tombol abu-abu bawaan. */
    #hrd-page .filter-bar .pg-export {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none;
        background: #16a34a;
        color: #ffffff;
        font-weight: 700;
        padding: 10px 18px;
        border-radius: 12px;
        white-space: nowrap;
        box-shadow: 0 6px 14px -6px rgba(22, 163, 74, 0.7);
        transition: background .15s ease, transform .15s ease, box-shadow .15s ease;
    }

    #hrd-page .filter-bar .pg-export:hover {
        background: #15803d;
        transform: translateY(-1px);
        box-shadow: 0 10px 18px -8px rgba(22, 163, 74, 0.8);
    }

    /* Pemisah baris: tombol download + jumlah akun turun ke baris kedua. */
    #hrd-page .filter-bar .filter-break {
        flex: 0 0 100%;
        height: 0;
    }

    #hrd-page .filter-bar .pg-export svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    /* ---------- Mobile: baris tabel jadi kartu ---------- */
    @media (max-width: 720px) {
        #hrd-page .hero-banner {
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }

        #hrd-page .pg-chips {
            flex-wrap: nowrap;
            overflow-x: auto;
            padding-bottom: 4px;
            -webkit-overflow-scrolling: touch;
        }

        #hrd-page .filter-bar {
            flex-wrap: wrap;
            gap: 8px;
        }

        #hrd-page .filter-bar input {
            flex: 1 1 100%;
            min-width: 0;
            width: 100%;
        }

        #hrd-page .filter-bar select {
            flex: 1 1 42%;
            min-width: 0;
        }

        #hrd-page .filter-bar .filter-count {
            flex: 1 1 100%;
        }

        #hrd-page .filter-bar .pg-export {
            flex: 1 1 100%;
            justify-content: center;
        }

        #hrd-page .pg-legend {
            display: none;
        }

        #hrd-page .pg-table-wrap {
            background: transparent;
            border: none;
            box-shadow: none;
            overflow: visible;
        }

        #hrd-page table.pg-table,
        #hrd-page .pg-table tbody {
            display: block;
            width: 100%;
        }

        #hrd-page .pg-table thead {
            display: none;
        }

        #hrd-page .pg-table tr.progress-row {
            display: grid;
            grid-template-columns: 1fr auto;
            grid-template-areas:
                "name  link"
                "steps steps"
                "pos   pct";
            gap: 10px 8px;
            align-items: center;
            background: white;
            border: 1px solid #f1f5f9;
            border-radius: 14px;
            padding: 12px 14px;
            margin-bottom: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        #hrd-page .pg-table tr.progress-row td {
            display: block;
            padding: 0;
            border: none;
        }

        #hrd-page .pg-c-name  { grid-area: name; }
        #hrd-page .pg-c-link  { grid-area: link; align-self: start; }
        #hrd-page .pg-c-steps { grid-area: steps; }
        #hrd-page .pg-c-pos   { grid-area: pos; }
        #hrd-page .pg-c-pct   { grid-area: pct; }

        #hrd-page .pg-steps {
            display: flex;
            gap: 6px;
        }

        #hrd-page .pg-step {
            flex: 1;
            max-width: 40px;
            height: 26px;
            border-radius: 999px;
        }

        #hrd-page .pg-current {
            white-space: normal;
        }

        #hrd-page #progress-no-results,
        #hrd-page #progress-no-results td {
            display: block;
        }
    }
</style>


<div id="hrd-page">

<div class="hero-banner">
    <div>
        <h2>Progress Penilaian</h2>
        <p>Posisi proses penilaian pegawai &amp; pejabat tahun {{ $tahun }}.</p>
    </div>

    <x-tahun-selector :tahun="$tahun" :options="$availableTahun" />
</div>

@if($rows->isEmpty())

    <p class="empty">Belum ada data pegawai/pejabat.</p>

@else

    <div class="pg-chips">
        <span class="pg-chip is-all">Selesai semua <b>{{ $completeCount }}/{{ $rows->count() }}</b></span>
        @foreach($stageSummary as $i => $stage)
            <span class="pg-chip">{{ $i + 1 }}. {{ $stage['label'] }} <b>{{ $stage['done'] }}/{{ $stage['total'] }}</b></span>
        @endforeach
    </div>

    <div class="filter-bar">
        <input type="text"
               id="progress-search"
               placeholder="Cari nama, unit, atau penilai..."
               oninput="filterProgress()">

        <select id="progress-role-filter" onchange="filterProgress()">
            <option value="">Semua</option>
            <option value="pegawai">Pegawai</option>
            <option value="pejabat">Pejabat</option>
        </select>

        <select id="progress-penilai-filter" onchange="filterProgress()">
            <option value="">Semua penilai</option>
            @foreach($penilaiOptions as $penilai)
                <option value="{{ $penilai['id'] }}">{{ $penilai['name'] }} ({{ $penilai['count'] }})</option>
            @endforeach
            @if($tanpaPenilaiCount > 0)
                <option value="none">Tanpa penilai ({{ $tanpaPenilaiCount }})</option>
            @endif
        </select>

        <select id="progress-stage-filter" onchange="filterProgress()">
            <option value="">Semua posisi</option>
            @foreach($stageLabels as $key => $label)
                <option value="{{ $key }}">Menunggu: {{ $label }}</option>
            @endforeach
            <option value="selesai">Selesai</option>
        </select>

        <button type="button" class="btn-reset-filter" onclick="resetProgressFilter()">Reset</button>

        <span class="filter-break"></span>

        <a id="progress-export"
           class="btn-reset-filter pg-export"
           href="{{ route('admin.progress.export', ['tahun' => $tahun]) }}"
           data-base="{{ route('admin.progress.export') }}"
           data-tahun="{{ $tahun }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
            Download Excel
        </a>

        {{-- Hasil final: hanya yang sudah Selesai semua tahap (rekap HRD). --}}
        <a id="progress-export-final"
           class="btn-reset-filter pg-export"
           href="{{ route('admin.progress.export-final', ['tahun' => $tahun]) }}"
           data-base="{{ route('admin.progress.export-final') }}"
           title="Hanya akun yang sudah selesai semua tahap">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
            Download Hasil Final
        </a>

        <span class="filter-count" id="progress-filter-count"></span>
    </div>

    <p class="pg-legend">
        Titik 1–{{ count($stageLabels) }} = {{ collect($stageLabels)->values()->map(fn ($l, $i) => ($i + 1) . ' ' . $l)->implode(' · ') }}.
        Hijau = selesai, kuning = sedang menunggu. Arahkan kursor ke titik untuk detail.
    </p>

    <div class="pg-table-wrap">
        <table class="pg-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Tahap</th>
                    <th>Posisi Saat Ini</th>
                    <th style="text-align:right;">%</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="progress-body">
                @foreach($rows as $row)
                    <tr class="progress-row"
                        data-search="{{ strtolower($row['name'] . ' ' . $row['username'] . ' ' . $row['unit'] . ' ' . ($row['penilai'] ?? '')) }}"
                        data-role="{{ $row['role'] }}"
                        data-penilai="{{ $row['penilai_id'] ?? 'none' }}"
                        data-stage="{{ $row['current_key'] }}">

                        <td class="pg-c-name">
                            <p class="pg-name">
                                {{ $row['name'] }}
                                <span class="role-badge role-{{ $row['role'] }}">{{ strtoupper($row['role']) }}</span>
                                @if($row['is_spg'])
                                    <span class="role-badge role-spg">SPG</span>
                                @endif
                            </p>
                            <p class="pg-sub">{{ $row['unit'] }} &middot; Penilai: {{ $row['penilai'] ?? '-' }}</p>
                        </td>

                        <td class="pg-c-steps">
                            <span class="pg-steps">
                                @foreach($row['stages'] as $key => $stage)
                                    @php
                                        $cls = $stage['done'] ? 'done' : ($row['current_key'] === $key ? 'current' : '');
                                    @endphp
                                    <span class="pg-step {{ $cls }}"
                                          title="{{ $stage['label'] }}: {{ $stage['detail'] }}">{{ $stage['done'] ? '✓' : $loop->iteration }}</span>
                                @endforeach
                            </span>
                        </td>

                        <td class="pg-c-pos">
                            <span class="pg-current {{ $row['complete'] ? 'is-complete' : '' }}">
                                @if($row['complete'])
                                    Selesai
                                @else
                                    {{ $row['stages'][$row['current_key']]['label'] }}
                                    ({{ $row['stages'][$row['current_key']]['detail'] }})
                                @endif
                            </span>
                        </td>

                        <td class="pg-percent pg-c-pct">{{ $row['percent'] }}%</td>

                        <td class="pg-c-link">
                            <a class="pg-link"
                               href="{{ route('admin.employee', ['id' => $row['id'], 'tahun' => $tahun]) }}">Detail</a>
                        </td>
                    </tr>
                @endforeach

                <tr id="progress-no-results" style="display:none;">
                    <td colspan="5" style="text-align:center; color:#94a3b8; padding:24px;">
                        Tidak ada data yang cocok dengan pencarian/filter.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

@endif

<script>
    function filterProgress() {
        const input = document.getElementById('progress-search');
        const role = document.getElementById('progress-role-filter');
        const stage = document.getElementById('progress-stage-filter');
        const penilai = document.getElementById('progress-penilai-filter');
        const count = document.getElementById('progress-filter-count');
        const noResults = document.getElementById('progress-no-results');

        if (!input || !role || !stage || !penilai) {
            return;
        }

        const query = input.value.trim().toLowerCase();
        const rows = document.querySelectorAll('#progress-body .progress-row');

        let visible = 0;

        rows.forEach(function (row) {
            const show =
                (!query || (row.dataset.search || '').includes(query)) &&
                (!role.value || row.dataset.role === role.value) &&
                (!penilai.value || row.dataset.penilai === penilai.value) &&
                (!stage.value || row.dataset.stage === stage.value);

            row.style.display = show ? '' : 'none';

            if (show) {
                visible++;
            }
        });

        if (noResults) {
            noResults.style.display = visible === 0 ? '' : 'none';
        }

        if (count) {
            count.textContent = visible + ' dari ' + rows.length + ' akun';
        }

        updateExportLink(input, role, penilai, stage);
    }

    // Link download Excel ikut filter yang sedang aktif.
    function updateExportLink(input, role, penilai, stage) {
        const link = document.getElementById('progress-export');

        if (!link) {
            return;
        }

        const params = new URLSearchParams();
        params.set('tahun', link.dataset.tahun || '');

        if (input.value.trim()) { params.set('q', input.value.trim()); }
        if (role.value) { params.set('role', role.value); }
        if (penilai.value) { params.set('penilai', penilai.value); }
        if (stage.value) { params.set('posisi', stage.value); }

        link.href = link.dataset.base + '?' + params.toString();

        // Hasil Final ikut filter yang sama, kecuali "posisi" (yang diunduh
        // memang hanya yang sudah selesai).
        const finalLink = document.getElementById('progress-export-final');

        if (finalLink) {
            const finalParams = new URLSearchParams(params);
            finalParams.delete('posisi');
            finalLink.href = finalLink.dataset.base + '?' + finalParams.toString();
        }
    }

    function resetProgressFilter() {
        const input = document.getElementById('progress-search');
        const role = document.getElementById('progress-role-filter');
        const stage = document.getElementById('progress-stage-filter');
        const penilai = document.getElementById('progress-penilai-filter');

        if (input) { input.value = ''; }
        if (role) { role.value = ''; }
        if (penilai) { penilai.value = ''; }
        if (stage) { stage.value = ''; }

        filterProgress();
    }

    document.addEventListener('DOMContentLoaded', function () {
        filterProgress();
    });
</script>

</div>

</x-dashboard-layout>
