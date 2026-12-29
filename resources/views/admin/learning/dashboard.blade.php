<x-dashboard-layout title="Dashboard Training">
<?php
    $learningRequestClass = \App\Models\LearningRequest::class;
?>
<div class="learning-ui">
<div class="ld space-y-6" x-data="{ search:'', type:'internal' }">
    <section class="lu-masthead">
        <div>
            <p class="lu-kicker">Learning / HRD console</p>
            <h1 class="mt-2">Dashboard training.</h1>
            <p class="mt-2 text-sm">Ringkasan training dan pengajuan tahun {{ $activeYear }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="bagian" value="{{ request('bagian') }}">
                <label class="sr-only" for="tahun-learning">Tahun</label>
                <select id="tahun-learning" name="tahun" onchange="this.form.submit()" class="border-slate-300 text-sm focus:border-slate-500 focus:ring-slate-500">
                    <?php foreach ($availableYears as $year): ?>
                        <option value="{{ $year }}" <?php if ($year == $activeYear) echo 'selected'; ?>>{{ $year }}</option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a href="{{ route('admin.learning.create') }}" class="lu-action lu-action-solid">Buat pelatihan</a>
        </div>
    </section>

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
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><circle cx="12" cy="12" r="8"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2"/></svg></span>
            </div>
            <p class="kpi-value">{{ number_format($pendingCount) }}</p>
            <p class="muted mt-1 text-xs">Status diajukan atau menunggu</p>
        </div>
        <div class="panel kpi">
            <div class="flex items-start justify-between gap-3">
                <p class="muted text-xs font-bold">Pelatihan Mendatang</p>
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-600" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><rect x="4" y="5" width="16" height="15" rx="2"/><path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16"/></svg></span>
            </div>
            <p class="kpi-value">{{ number_format($upcomingCount) }}</p>
            <p class="muted mt-1 text-xs">Belum melewati tanggal mulai</p>
        </div>
        <div class="panel kpi">
            <div class="flex items-start justify-between gap-3">
                <p class="muted text-xs font-bold">Total Estimasi Biaya</p>
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4"><rect x="4" y="6" width="16" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path stroke-linecap="round" d="M7 12h2M15 12h2"/></svg></span>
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
