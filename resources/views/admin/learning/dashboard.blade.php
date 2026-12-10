<x-dashboard-layout title="Dashboard Training">
<?php
    $learningRequestClass = \App\Models\LearningRequest::class;
?>
<style>
    .ld { color:#172033; }
    .ld *, .ld *::before, .ld *::after { box-sizing:border-box; }
    .ld .panel { background:#fff; border:1px solid #edf0f3; border-radius:24px; box-shadow:0 12px 32px -28px #172033; padding:clamp(16px,3vw,28px); overflow:hidden; }
    .ld .muted { color:#8b95a7; }
    .ld .kpi { min-width:0; display:flex; flex-direction:column; }
    .ld .kpi-value { font-size:clamp(22px,3vw,30px); font-weight:900; line-height:1.1; margin-top:14px; overflow-wrap:anywhere; }
    .ld .metric-grid { display:grid; grid-template-columns:minmax(0,.75fr) minmax(0,1.6fr); gap:clamp(12px,2vw,20px); align-items:center; }
    .ld .metric-number { font-size:clamp(44px,8vw,64px); font-weight:900; line-height:1; letter-spacing:-.03em; }
    .ld .metric-head { display:flex; flex-direction:column; align-items:center; text-align:center; }
    .ld .metric-bar { min-width:0; border-left:1px solid #e6eaf0; padding-left:clamp(14px,2vw,24px); }
    .ld .bar-row { display:flex; flex-wrap:wrap; gap:4px 12px; justify-content:space-between; font-size:13px; margin-bottom:10px; }
    .ld .bar-track { position:relative; height:20px; border-radius:999px; background:#f1f5f9; }
    .ld .bar-fill { height:100%; border-radius:999px; background:linear-gradient(90deg,#ef4444 0%,#f97316 35%,#facc15 68%,#22c55e 100%); box-shadow:0 12px 22px -14px #f97316; }
    .ld .bar-target { position:absolute; right:0; top:-4px; width:2px; height:28px; background:#0f172a; border-radius:2px; }
    .ld .content-grid { display:grid; grid-template-columns:minmax(0,1.35fr) minmax(0,.65fr); gap:20px; align-items:start; }
    .ld .list-head { display:flex; flex-wrap:wrap; gap:12px; justify-content:space-between; align-items:flex-start; }
    .ld .request-row { display:flex; flex-wrap:wrap; gap:8px 12px; align-items:center; padding:13px 0; border-bottom:1px solid #f1f3f5; }
    .ld .request-row:last-child { border-bottom:0; }
    .ld .avatar { flex:0 0 40px; width:40px; height:40px; border-radius:50%; display:grid; place-items:center; background:#ede9fe; color:#6d28d9; font-weight:800; }
    .ld .request-main { flex:1 1 140px; min-width:0; }
    .ld .request-main p { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .ld .chip { display:inline-block; max-width:190px; padding:5px 9px; border-radius:999px; background:#f5f6f8; color:#697386; font-size:11px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .ld .status { padding:5px 9px; border-radius:999px; font-size:11px; font-weight:700; white-space:nowrap; }
    .ld .status-approved { background:#dcfce7; color:#15803d; }
    .ld .status-rejected { background:#fee2e2; color:#b91c1c; }
    .ld .status-pending { background:#fef3c7; color:#92400e; }
    .ld .row-action { margin-left:auto; flex:0 0 auto; color:#94a3b8; text-decoration:none; }
    .ld .row-action:hover { color:#0f172a; }
    .ld .trend-list { display:grid; gap:22px; margin-top:24px; }
    .ld .trend-row { min-width:0; }
    .ld .trend-label { display:flex; justify-content:space-between; gap:16px; margin-bottom:8px; color:#172033; font-size:13px; font-weight:600; }
    .ld .trend-value { flex:0 0 auto; font-weight:800; }
    .ld .trend-track { height:11px; overflow:hidden; background-color:#fff; background-image:repeating-linear-gradient(135deg, #cbd0da 0, #cbd0da 1px, transparent 1px, transparent 6px); }
    .ld .trend-fill { height:100%; background:#4b3bf5; }
    @media (max-width:1024px) { .ld .content-grid { grid-template-columns:minmax(0,1fr); } }
    @media (max-width:768px) { .ld .metric-grid { grid-template-columns:minmax(0,1fr); } .ld .metric-bar { border-left:0; border-top:1px solid #e6eaf0; padding-left:0; padding-top:16px; } }
    @media (max-width:640px) {
        .ld .panel { border-radius:18px; }
        .ld .request-row .optional { display:none; }
        .ld .chip { max-width:150px; }
    }
</style>

<div class="ld space-y-6" x-data="{ search:'', type:'internal' }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div><h1 class="text-2xl font-black tracking-tight">Dashboard Training</h1><p class="muted text-sm mt-1">Ringkasan training dan pengajuan tahun {{ $activeYear }}</p></div>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="bagian" value="{{ request('bagian') }}">
                <label class="sr-only" for="tahun-learning">Tahun</label>
                <select id="tahun-learning" name="tahun" onchange="this.form.submit()" class="rounded-full border-slate-200 text-sm focus:border-slate-500 focus:ring-slate-500">
                    <?php foreach ($availableYears as $year): ?>
                        <option value="{{ $year }}" <?php if ($year == $activeYear) echo 'selected'; ?>>{{ $year }}</option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a href="{{ route('admin.learning.create') }}" class="rounded-full bg-slate-950 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-800">Buat Pelatihan</a>
        </div>
    </div>

    <section class="panel">
        <div class="metric-grid">
            <div class="metric-head">
                <div class="metric-number">{{ number_format($totalTrainings) }}</div>
                <p class="muted mt-2">pelatihan tahun ini</p>
            </div>
            <div class="metric-bar">
                <div class="bar-row">
                    <span class="font-bold text-emerald-600">{{ $executionPercent }}% sudah terlaksana</span>
                    <span class="muted">{{ $completedTrainings }} dari {{ $totalTrainings }}</span>
                </div>
                <div class="bar-track">
                    <div class="bar-fill" style="width: {{ $executionPercent }}%"></div>
                    <span class="bar-target" title="Target 100%"></span>
                </div>
            </div>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="panel kpi">
            <div class="flex items-start justify-between gap-3">
                <p class="muted text-xs font-bold">Pengajuan Menunggu Keputusan</p>
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-lg text-amber-600" aria-hidden="true">&#8987;</span>
            </div>
            <p class="kpi-value">{{ number_format($pendingCount) }}</p>
            <p class="muted mt-1 text-xs">Status diajukan atau menunggu</p>
        </div>
        <div class="panel kpi">
            <div class="flex items-start justify-between gap-3">
                <p class="muted text-xs font-bold">Pelatihan Mendatang</p>
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-blue-50 text-lg text-blue-600" aria-hidden="true">&#128197;</span>
            </div>
            <p class="kpi-value">{{ number_format($upcomingCount) }}</p>
            <p class="muted mt-1 text-xs">Belum melewati tanggal mulai</p>
        </div>
        <div class="panel kpi">
            <div class="flex items-start justify-between gap-3">
                <p class="muted text-xs font-bold">Total Estimasi Biaya</p>
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-lg text-emerald-600" aria-hidden="true">Rp</span>
            </div>
            <p class="kpi-value">Rp {{ number_format($estimatedCost, 0, ',', '.') }}</p>
            <p class="muted mt-1 text-xs">External disetujui</p>
        </div>
    </section>

    <div class="content-grid">
        <section class="panel">
            <div class="list-head"><div><h2 class="font-black">Pengajuan &amp; Pelatihan Terbaru</h2><p class="muted text-xs mt-1">{{ number_format($requestTotal) }} pengajuan, tinjau statusnya</p></div><div class="flex rounded-full bg-slate-100 p-1"><button type="button" @click="type = type === 'internal' ? 'all' : 'internal'" :class="type === 'internal' ? 'bg-slate-950 text-white' : ''" :aria-pressed="type === 'internal'" class="rounded-full px-4 py-1.5 text-xs font-bold">Internal</button><button type="button" @click="type = type === 'external' ? 'all' : 'external'" :class="type === 'external' ? 'bg-slate-950 text-white' : ''" :aria-pressed="type === 'external'" class="rounded-full px-4 py-1.5 text-xs font-bold">External</button></div></div>
            <div class="mt-5"><label class="sr-only" for="cari-learning">Cari pengusul atau pelatihan</label><input id="cari-learning" x-model="search" type="search" placeholder="Cari pengusul atau pelatihan..." class="w-full rounded-full border-slate-200 text-sm sm:max-w-sm"></div>
            <div class="mt-3">
            <?php if ($recentRequests->isEmpty()): ?>
                <p class="muted py-12 text-center text-sm">Belum ada pengajuan pada periode ini.</p>
            <?php else: ?>
                <?php foreach ($recentRequests as $item): ?>
                    <?php
                        $name = $item->proposer?->name ?: $item->candidate_name;
                        $statusClass = in_array($item->status, [$learningRequestClass::STATUS_APPROVED, $learningRequestClass::STATUS_PRESENT], true) ? 'status-approved' : (in_array($item->status, [$learningRequestClass::STATUS_SUBMITTED, $learningRequestClass::STATUS_PENDING], true) ? 'status-pending' : 'status-rejected');
                    ?>
                    <div class="request-row" data-search="{{ mb_strtolower($name.' '.$item->training_title.' '.$item->candidate_name) }}" x-show="(type === 'all' || type === '{{ $item->type }}') && $el.dataset.search.includes(search.toLowerCase())">
                        <div class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($name,0,1)) }}</div>
                        <div class="request-main">
                            <p class="text-sm font-bold">{{ $name }}</p>
                            <p class="muted text-xs">{{ $item->unit_kerja ?: 'Bagian belum diisi' }}</p>
                        </div>
                        <span class="chip optional" title="{{ $item->training?->title ?: $item->training_title }}">{{ $item->training?->title ?: $item->training_title }}</span>
                        <span class="muted optional text-xs whitespace-nowrap">{{ $item->proposed_start_date?->format('d M Y') ?: '-' }}</span>
                        <span class="muted optional text-xs whitespace-nowrap">{{ $item->type === $learningRequestClass::TYPE_EXTERNAL && $item->estimated_price ? 'Rp '.number_format($item->estimated_price, 0, ',', '.') : '' }}</span>
                        <span class="status {{ $statusClass }}">{{ $item->statusLabel() }}</span>
                        <a class="row-action" href="{{ $item->training_id ? route('admin.learning.training.participants', $item->training_id) : route('admin.learning.requests') }}" aria-label="Lihat detail pengajuan {{ $name }}">&#8942;</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            </div>
            <a href="{{ route('admin.learning.requests') }}" class="mt-5 inline-block text-sm font-bold text-slate-900 hover:underline">Lihat semua pengajuan</a>
        </section>

        <section class="panel">
            <div class="list-head">
                <div><h2 class="font-black">Tren Pelatihan</h2><p class="muted mt-1 text-xs">Distribusi pengajuan tahun {{ $activeYear }}</p></div>
                <form method="GET">
                    <input type="hidden" name="tahun" value="{{ $activeYear }}">
                    <label class="sr-only" for="filter-bagian">Filter bagian</label>
                    <select id="filter-bagian" name="bagian" onchange="this.form.submit()" class="rounded-full border-slate-200 text-xs">
                        <option value="">Filter</option>
                        <?php foreach ($departments as $department): ?>
                            <option value="{{ $department }}" <?php if (request('bagian') === $department) echo 'selected'; ?>>{{ $department }}</option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <?php if ($trendTotal): ?>
                <div class="trend-list" role="list" aria-label="Distribusi pengajuan tahun {{ $activeYear }}">
                    <?php foreach ($trend as $item): ?>
                        <div class="trend-row" role="listitem">
                            <div class="trend-label">
                                <span>{{ $item['label'] }}</span>
                                <span class="trend-value">{{ $item['percent'] }}%</span>
                            </div>
                            <div class="trend-track" role="img" aria-label="{{ $item['label'] }} {{ $item['percent'] }} persen dari {{ $trendTotal }} pengajuan">
                                <div class="trend-fill" style="width: {{ $item['percent'] }}%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted py-16 text-center text-sm">Belum ada data tren untuk periode ini.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
</x-dashboard-layout>
