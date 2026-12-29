@props([
    'title' => 'Dashboard',
])

<?php
    $role = auth()->user()->role ?? null;

    $roleLabel = match ($role) {
        'pegawai' => 'Pegawai',
        'pejabat' => 'Pejabat',
        'hrd'     => 'HRD',
        default   => 'Pengguna',
    };

    $dashboardRoute = match ($role) {
        'pegawai' => 'employee.dashboard',
        'pejabat' => 'official.dashboard',
        'hrd'     => 'admin.dashboard',
        default   => null,
    };

    $navItems = collect([
        [
            'route' => $dashboardRoute,
            'label' => $role === 'hrd' ? 'Ringkasan' : 'Dashboard Saya',
            'icon'  => 'home',
        ],
        $role === 'pejabat' ? [
            'route' => 'official.my-evaluations',
            'label' => 'Nilai Saya',
            'icon'  => 'star',
        ] : null,
        // HRD dulu punya semua ini sebagai tab di dalam satu halaman
        // dashboard (lihat riwayat admin.dashboard) - sekarang dipisah
        // jadi menu sidebar sendiri-sendiri supaya tidak numpuk 1 halaman.
        $role === 'hrd' ? [
            'route' => 'admin.employees',
            'label' => 'Lihat Pegawai',
            'icon'  => 'users',
        ] : null,
        in_array($role, ['pegawai', 'pejabat']) ? [
            'route' => 'learning.index',
            'label' => 'Training',
            'icon'  => 'book',
        ] : null,
        in_array($role, ['pegawai', 'pejabat']) ? [
            'route' => 'learning.schedule',
            'label' => 'Jadwal Training',
            'icon'  => 'calendar',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.learning.evaluations.index',
            'label' => 'Evaluasi Pelatihan',
            'icon'  => 'clipboard',
        ] : null,
        in_array($role, ['pegawai', 'pejabat']) ? [
            'route' => 'learning.evaluations.index',
            'label' => 'Evaluasi Pelatihan',
            'icon'  => 'clipboard',
        ] : null,
        in_array($role, ['pegawai', 'pejabat', 'hrd'])
            && \App\Models\User::where('supervisor_id', auth()->id())->exists() ? [
            'route' => 'learning.subordinates',
            'label' => 'Pengajuan Bawahan',
            'icon'  => 'users',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.learning.dashboard',
            'label' => 'Dashboard Training',
            'icon'  => 'chart',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.learning.index',
            'label' => 'Training',
            'icon'  => 'book',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.learning.requests',
            'label' => 'Pengajuan Training',
            'icon'  => 'book',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.officials',
            'label' => 'Lihat Pejabat',
            'icon'  => 'briefcase',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.progress',
            'label' => 'Progress Penilaian',
            'icon'  => 'chart',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.accounts',
            'label' => 'Semua Akun',
            'icon'  => 'grid',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.meeting-codes',
            'label' => 'Permintaan Kode',
            'icon'  => 'key',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.edit-requests',
            'label' => 'Permintaan Edit',
            'icon'  => 'key',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.settings.periode',
            'label' => 'Pengaturan Periode',
            'icon'  => 'calendar',
        ] : null,
        $role === 'hrd' ? [
            'route' => 'admin.audit-logs',
            'label' => 'Audit Log',
            'icon'  => 'shield',
        ] : null,
    ])->filter()->values()->map(function ($item) use ($dashboardRoute) {
        $item['group'] = match (true) {
            $item['route'] === $dashboardRoute => null,
            in_array($item['route'], ['learning.index', 'learning.schedule', 'learning.requests', 'learning.subordinates', 'learning.evaluations.index', 'admin.learning.evaluations.index', 'admin.learning.dashboard', 'admin.learning.index', 'admin.learning.requests']) => 'Training',
            in_array($item['route'], ['official.my-evaluations', 'admin.progress']) => 'Development',
            default => 'Administrasi',
        };

        return $item;
    })->sortBy(fn ($item) => array_search($item['group'], [null, 'Training', 'Development', 'Administrasi'], true))->values();

    // Badge notifikasi "bisa ditanggapi/dinilai" per menu - lihat
    // App\Support\PendingActions untuk definisi lengkap tiap angkanya.
    $pendingActions = \App\Support\PendingActions::forUser(auth()->user());

    $initials = collect(explode(' ', auth()->user()->name ?? '?'))
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->take(2)
        ->implode('');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="autosave-user-id" content="{{ auth()->id() }}">

    <title>{{ $title }} · {{ config('app.name', 'Learning & Development') }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/dagsapLogo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/dagsapLogo.png') }}">

    <!-- PWA: wajib ada di SEMUA halaman (termasuk dashboard) supaya Safari iOS
         menganggap halaman ini standalone saat dibuka dari Home Screen, dan
         supaya Notification API / FCM push bisa jalan. Disamakan dengan
         layouts/app.blade.php & layouts/guest.blade.php. -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#1d4ed8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Learning & Development">

    <!-- Open Graph / Link Sharing Preview -->
    <meta property="og:title" content="{{ $title }} · {{ config('app.name', 'Learning & Development') }}">
    <meta property="og:site_name" content="{{ config('app.name', 'Learning & Development') }}">
    <meta property="og:description" content="{{ config('app.name', 'Learning & Development') }} - Platform Pembelajaran dan Pengembangan">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $title }} · {{ config('app.name', 'Learning & Development') }}">
    <meta name="twitter:description" content="{{ config('app.name', 'Learning & Development') }} - Platform Pembelajaran dan Pengembangan">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-[#eef1f5] text-slate-700">
    <div class="min-h-screen lg:flex">

        <!-- Sidebar -->
        <aside x-data="{ closed: { Training: false, Development: false, Administrasi: false } }" class="lg:w-[276px] lg:flex-shrink-0">
            <!-- Mobile top bar with toggle -->
            <div class="lg:hidden flex items-center justify-between bg-white border-b border-slate-200 px-4 py-3 text-slate-900">
                <a href="{{ $dashboardRoute ? route($dashboardRoute) : '/' }}" class="flex items-center gap-2">
                    <img src="{{ asset('images/dagsapLogo.png') }}" alt="PT Dagsap Endura Eatore" class="h-9 w-14 shrink-0 object-contain opacity-95">
                                        <span class="font-extrabold text-base leading-tight tracking-tight text-slate-900">Learning &amp; Development</span>
                </a>
                <button type="button" data-drawer-target="learning-sidebar" data-drawer-show="learning-sidebar" aria-controls="learning-sidebar" class="p-2 text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-600/40">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>

            <div id="learning-sidebar" tabindex="-1" aria-labelledby="learning-sidebar-label" class="fixed top-0 left-0 z-40 h-screen w-[276px] -translate-x-full overflow-hidden border-r border-slate-200 bg-white px-5 py-7 text-slate-900 transition-transform lg:sticky lg:top-0 lg:translate-x-0 lg:flex lg:h-screen lg:flex-col lg:overflow-visible" aria-hidden="true">
                <h2 id="learning-sidebar-label" class="sr-only">Navigasi utama</h2>
                <button type="button" data-drawer-hide="learning-sidebar" aria-controls="learning-sidebar" class="absolute right-3 top-3 inline-flex items-center rounded-lg p-1.5 text-sm text-slate-500 hover:bg-slate-100 hover:text-slate-900 lg:hidden">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    <span class="sr-only">Tutup menu</span>
                </button>

                <!-- Logo -->
                <a href="{{ $dashboardRoute ? route($dashboardRoute) : '/' }}" class="hidden lg:flex items-center gap-3 mb-8 pb-6 border-b border-slate-200">
                                    <img src="{{ asset('images/dagsapLogo.png') }}" alt="PT Dagsap Endura Eatore" class="h-9 w-14 shrink-0 object-contain opacity-95">
                                    <span class="font-extrabold text-[15px] leading-tight tracking-tight text-slate-900">Learning &amp; Development</span>
                                </a>

                <!-- Nav -->
                <nav class="space-y-1 lg:min-h-0 lg:flex-1 lg:overflow-y-auto lg:pr-1">
                    @php
                        $currentGroup = null;
                    @endphp
                    @foreach ($navItems as $item)
                        @php
                            $active = $item['route'] && request()->routeIs($item['route']);
                            $pendingCount = $item['route'] ? ($pendingActions[$item['route']] ?? 0) : 0;
                        @endphp
                        @if (($item['group'] ?? null) !== $currentGroup)
                            @php
                                $currentGroup = $item['group'] ?? null;
                            @endphp
                            @if ($currentGroup)
                                <button type="button"
                                        @click="closed['{{ $currentGroup }}'] = !closed['{{ $currentGroup }}']"
                                        :aria-expanded="!closed['{{ $currentGroup }}']"
                                        class="flex w-full items-center justify-between px-1 pb-1 pt-6 font-mono text-[10px] font-bold uppercase tracking-[.2em] text-slate-400 transition hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600/40">
                                    <span>{{ $currentGroup }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="h-3.5 w-3.5 transition-transform" :class="closed['{{ $currentGroup }}'] ? '-rotate-90' : ''"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                                </button>
                            @endif
                        @endif
                        <a href="{{ $item['route'] ? route($item['route']) : '#' }}"
                           x-show="!closed['{{ $item['group'] ?? '' }}']"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-md text-[13px] font-semibold transition overflow-visible
                                  {{ $active ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <span class="relative {{ $active ? 'text-blue-600' : 'text-slate-400' }}">
                                @if ($pendingCount > 0)
                                    <span class="absolute -top-1.5 -right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[10px] leading-4 font-bold text-center">
                                        {{ $pendingCount > 99 ? '99+' : $pendingCount }}
                                    </span>
                                @endif
                                @switch($item['icon'])
                                    @case('home')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11.5 12 4l9 7.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 10v9a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1v-9"/></svg>
                                        @break
                                    @case('star')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="m12 3 2.6 5.9 6.4.6-4.8 4.3 1.4 6.3L12 17l-5.6 3.1 1.4-6.3-4.8-4.3 6.4-.6L12 3Z"/></svg>
                                        @break
                                    @case('users')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        @break
                                    @case('briefcase')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><rect x="2" y="7" width="20" height="14" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                                        @break
                                    @case('grid')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                                        @break
                                    @case('calendar')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><rect x="3" y="4" width="18" height="18" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 2v4M8 2v4M3 10h18"/></svg>
                                        @break
                                    @case('key')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><circle cx="8" cy="15" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="m10.5 12.5 8-8M16 6l2 2M19 3l2 2"/></svg>
                                        @break
                                    @case('chart')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                                        @break
                                    @case('shield')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 6v6c0 4.5 3.2 8.3 8 9 4.8-.7 8-4.5 8-9V6l-8-3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/></svg>
                                        @break
                                    @case('book')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16"/></svg>
                                        @break
                                    @default
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                                @endswitch
                            </span>
                            {{ $item['label'] }}
                        </a>
                    @endforeach

                    
                </nav>

                <div class="mt-auto pt-6 border-t border-slate-200">
                    {{-- Ganti password akun sendiri. Disembunyikan saat HRD "masuk sebagai"
                         (diblokir di BlockWhileImpersonating). --}}
                    @unless (session('impersonator_id'))
                        <a href="{{ route('account.password.edit') }}"
                           class="flex items-center gap-3 px-2 py-2.5 rounded-sm text-[13px] font-semibold transition
                                  {{ request()->routeIs('account.password.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><circle cx="8" cy="15" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="m10.5 12.5 8-8M16 6l2 2M19 3l2 2"/></svg>
                            Ganti Password
                        </a>
                    @endunless

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex w-full items-center gap-3 px-2 py-2.5 rounded-sm text-[13px] font-semibold text-slate-600 hover:bg-red-50 hover:text-red-600 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 17l5-5-5-5"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12H9"/></svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main -->
        <div class="flex-1 min-w-0">

            <!-- Topbar -->
            {{-- Banner "Masuk sebagai": tampil selama HRD memakai akun orang lain.
                 Lihat ImpersonationController. Style inline supaya tidak butuh rebuild. --}}
            @if (session('impersonator_id'))
                <div style="position:sticky; top:0; z-index:60; background:linear-gradient(90deg,#b45309 0%,#c2410c 100%); color:#fff; padding:8px 16px; font-size:12.5px; line-height:1.4;
                            display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px 16px;
                            box-shadow:0 6px 20px -12px rgba(120,53,15,.75);">
                    <span style="display:flex; align-items:baseline; flex-wrap:wrap; gap:6px 10px;">
                        <span style="display:inline-flex; align-items:center; gap:6px; font-size:10.5px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:#fde68a;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                            Mode HRD
                        </span>
                        <span style="font-weight:600;">
                            Masuk sebagai <b>{{ auth()->user()->name }}</b> ({{ ucfirst(auth()->user()->role) }}).
                        </span>
                        @if (config('impersonate.readonly', true))
                            <span style="color:#fef3c7;">Mode lihat saja &mdash; aksi yang mengubah data dinonaktifkan.</span>
                        @else
                            <span style="color:#fef3c7;">Aksi tercatat atas nama akun ini di Audit Log.</span>
                        @endif
                    </span>
                    <form method="POST" action="{{ route('impersonate.leave') }}" style="margin:0;">
                        @csrf
                        <button type="submit" style="background:#fff; color:#7c2d12; font-weight:700; font-size:12px; border:0; border-radius:9999px; padding:6px 12px; cursor:pointer; white-space:nowrap;">
                            Kembali ke akun HRD
                        </button>
                    </form>
                    @if (session('impersonate_blocked'))
                        <span style="flex-basis:100%; background:rgba(0,0,0,.22); color:#fff7ed; padding:5px 10px; border-radius:8px; font-size:11.5px;">
                            {{ session('impersonate_blocked') }}
                        </span>
                    @endif
                </div>
            @endif

            <header class="sticky top-0 z-30 bg-white/70 px-5 sm:px-8 py-5 flex items-center justify-between gap-4 backdrop-blur-xl border-b border-white/60 shadow-[0_8px_24px_-18px_rgba(16,24,40,0.35)]">
                <div>
                    <h1 class="font-['Manrope'] text-2xl sm:text-3xl font-extrabold tracking-[-0.04em] text-[#101828]">{{ $title }}</h1>
                    {{--
                        Badge periode penilaian aktif - lihat App\Support\ActivePeriod.
                        Ditaruh di layout (bukan per-halaman dashboard) supaya SEMUA
                        role (pegawai/pejabat/hrd) selalu tahu data tahun berapa yang
                        sedang mereka lihat, terutama penting saat Januari-Februari
                        kalau periode tahun lalu belum ditutup HRD (jadi bukan berarti
                        sistem "salah tahun", memang sengaja belum ditutup).
                    --}}
                    <p class="mt-1 flex items-center gap-1.5 font-mono text-[10px] font-bold uppercase tracking-[.18em] text-slate-500">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3 h-3"><rect x="3" y="4" width="18" height="18" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 2v4M8 2v4M3 10h18"/></svg>
                        Periode Penilaian {{ \App\Support\ActivePeriod::year() }}
                    </p>
                </div>

                <div class="flex items-center gap-3 sm:gap-4">
                    @if (session('success'))
                        <span class="hidden sm:inline-flex items-center gap-1.5 text-xs font-medium text-emerald-600 bg-emerald-50 px-3 py-1.5 rounded-full">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3.5 h-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            Tersimpan
                        </span>
                    @endif

                    {{-- Lonceng notifikasi in-app - lihat NotificationController & Notification model --}}
                    <div x-data="{
                            open: false,
                            unread: 0,
                            items: [],
                            loading: false,
                            fetchPreview() {
                                if (document.hidden) return;
                                this.loading = true;
                                fetch('{{ route('notifications.preview') }}', { headers: { Accept: 'application/json' } })
                                    .then(res => res.json())
                                    .then(data => { this.unread = data.unread_count; this.items = data.items; })
                                    .finally(() => this.loading = false);
                            },
                            toggle() {
                                this.open = !this.open;
                                if (this.open) this.fetchPreview();
                            }
                         }"
                         x-init="fetchPreview(); setInterval(() => fetchPreview(), 60000); document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') fetchPreview(); })"
                         @click.outside="open = false"
                         class="relative">

                        <button @click="toggle()" type="button"
                                class="relative p-2.5 rounded-xl text-slate-500 hover:bg-slate-100 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.73 21a2 2 0 0 1-3.46 0"/>
                            </svg>
                            <span x-show="unread > 0" x-cloak
                                  x-text="unread > 99 ? '99+' : unread"
                                  class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] leading-[18px] font-bold text-center"></span>
                        </button>

                        <div x-show="open" x-cloak x-transition
                             class="absolute -right-1 sm:right-0 mt-2 w-[70vw] max-w-[500px] bg-white rounded-2xl border border-slate-100 shadow-xl z-50 overflow-hidden">
                            <div class="px-4 py-3 border-b border-slate-50 flex items-center justify-between">
                                <p class="text-sm font-bold text-slate-800">Notifikasi</p>
                                <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat semua</a>
                            </div>

                            <div class="max-h-80 overflow-y-auto divide-y divide-slate-50">
                                <template x-if="!loading && items.length === 0">
                                    <p class="px-4 py-8 text-center text-xs text-slate-400">Belum ada notifikasi</p>
                                </template>

                                <template x-for="item in items" :key="item.id">
                                    <a :href="'{{ url('notifikasi') }}/' + item.id + '/baca'"
                                       @click.prevent="
                                            fetch('{{ url('notifikasi') }}/' + item.id + '/baca', {
                                                method: 'POST',
                                                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' }
                                            }).then(() => { if (item.url) window.location.href = item.url; else { open = false; fetchPreview(); } });
                                       "
                                       class="block px-4 py-3 hover:bg-slate-50 transition"
                                       :class="!item.is_read ? 'bg-blue-50/40' : ''">
                                        <p class="text-sm font-semibold text-slate-800" x-text="item.title"></p>
                                        <p class="text-xs text-slate-500 mt-0.5" x-text="item.body"></p>
                                        <p class="text-[11px] text-slate-400 mt-1" x-text="item.time_ago"></p>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>

                    @if (auth()->user()->hasSavedSignature() && ! session('impersonator_id'))
                        {{-- Pakai dispatchEvent langsung (bukan Alpine @click="$dispatch(...)")
                             karena tombol ini tidak berada di dalam elemen ber-x-data manapun,
                             jadi magic $dispatch Alpine tidak tersedia di sini. --}}
                        <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-signature-edit'))" data-tooltip-target="tooltip-signature" data-tooltip-placement="bottom"
                                class="p-2.5 rounded-xl text-slate-500 hover:bg-slate-100 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 11l6.586-6.586a2 2 0 1 1 2.828 2.828L11.828 13.828a4 4 0 0 1-1.414.943l-3.114 1.2 1.2-3.114A4 4 0 0 1 9 11ZM5 19h14" />
                            </svg>
                        </button>
                        <div id="tooltip-signature" role="tooltip" class="tooltip invisible absolute z-10 inline-block rounded-lg bg-slate-900 px-3 py-2 text-xs font-medium text-white opacity-0 shadow-sm">
                            Edit tanda tangan
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    @endif

                    @if (auth()->user()->role === 'hrd' && ! session('impersonator_id'))
                        <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-hrd-name'))" title="Nama HRD pada PDF"
                                class="p-2.5 rounded-xl text-slate-500 hover:bg-slate-100 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 3h5v5M21 3l-7 7M8 21H3v-5M3 21l7-7"/>
                            </svg>
                        </button>
                    @endif

                    <div class="relative flex items-center gap-3 border-l border-slate-200 pl-3 sm:pl-4">
                        <button id="profile-menu-button" data-dropdown-toggle="profile-menu" data-dropdown-placement="bottom-end" type="button" class="flex items-center gap-3 rounded-xl p-1.5 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500" aria-expanded="false">
                            <span class="text-right hidden sm:block">
                                <span class="block text-sm font-bold leading-tight text-slate-800">{{ auth()->user()->name }}</span>
                                <span class="block text-xs leading-tight text-slate-400">{{ $roleLabel }}</span>
                            </span>
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-blue-600 text-sm font-bold text-white">
                                {{ $initials ?: '?' }}
                            </span>
                            <svg class="hidden h-4 w-4 text-slate-400 sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div id="profile-menu" class="z-50 hidden w-56 divide-y divide-slate-100 rounded-xl border border-slate-100 bg-white text-sm shadow-xl">
                            <div class="px-4 py-3">
                                <p class="font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $roleLabel }}</p>
                            </div>
                            <ul class="py-2 text-slate-600" aria-labelledby="profile-menu-button">
                                @unless (session('impersonator_id'))
                                    <li><a href="{{ route('account.password.edit') }}" class="block px-4 py-2 hover:bg-slate-50 hover:text-blue-600">Ganti password</a></li>
                                @endunless
                                <li><a href="{{ route('notifications.index') }}" class="block px-4 py-2 hover:bg-slate-50 hover:text-blue-600">Semua notifikasi</a></li>
                            </ul>
                            <div class="py-2">
                                <form method="POST" action="{{ route('logout') }}">@csrf
                                    <button type="submit" class="w-full px-4 py-2 text-left text-red-600 hover:bg-red-50">Keluar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page content -->
            <main class="p-5 sm:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Saat HRD "masuk sebagai" akun lain, modal tanda tangan dilewati:
         tanda tangan hanya boleh diisi/diubah oleh pemilik akunnya sendiri
         (lihat BlockWhileImpersonating & AccountSignature::copyFor). --}}
    @unless (session('impersonator_id') || session('must_change_password'))
        @include('partials.signature-setup-modal')

        @include('partials.signature-edit-modal')

        @if (auth()->user()->role === 'hrd')
            @include('partials.hrd-name-modal')
        @endif
    @endunless

    @include('partials.confirm-modal')

    @include('partials.reload-overlay')

    @include('partials.fcm-scripts')

    @include('partials.notification-permission-banner')
</body>
</html>