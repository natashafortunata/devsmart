@props(['title' => 'SMART', 'subtitle' => null])
@php
    $user = auth()->user();
    $pendingCount = app(\App\Services\ApprovalRouter::class)->pendingFor($user)->count();
    $unread = $user->unreadNotifications()->latest()->limit(8)->get();
    $unreadCount = $user->unreadNotifications()->count();
    $menu = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
        ['label' => 'Pengajuan', 'route' => 'submissions.index', 'active' => 'submissions.*', 'show' => $user->can('menu', 'pengajuan'), 'icon' => 'M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z'],
        ['label' => 'Persetujuan', 'route' => 'approvals.index', 'active' => 'approvals.*', 'icon' => 'M9 12l2 2 4-4M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4z', 'badge' => $pendingCount, 'show' => $user->can('menu', 'persetujuan')],
        ['label' => 'Arsip', 'route' => 'archive.index', 'active' => 'archive.*', 'show' => $user->can('menu', 'arsip'), 'icon' => 'M4 7h16M5 7l1 12h12l1-12M9 11h6'],
    ];
    // Kelompok Master: data acuan. Kelompok Admin: pengelolaan pengguna, akses, pengawasan, dan pengaturan.
    // Judul kelompok sudah menyebut "Master", jadi label menunya tanpa kata "Master".
    $menuGroups = [
        'Master' => [
            ['label' => 'Perusahaan', 'route' => 'master.companies.index', 'params' => [], 'active' => 'master.companies.*', 'can' => $user->can('menu', 'perusahaan')],
            ['label' => 'Area', 'route' => 'master.areas.index', 'params' => [], 'active' => 'master.areas.*', 'can' => $user->can('menu', 'area')],
            ['label' => 'Cabang', 'route' => 'master.branches.index', 'params' => [], 'active' => 'master.branches.*', 'can' => $user->can('menu', 'cabang')],
            ['label' => 'Produk Gadai', 'route' => 'master.products.index', 'params' => [], 'active' => 'master.products.*', 'can' => $user->can('menu', 'produk')],
            ['label' => 'Kategori Jaminan', 'route' => 'master.categories.index', 'params' => [], 'active' => 'master.categories.*', 'can' => $user->can('menu', 'kategori_jaminan')],
            ['label' => 'Pinjaman', 'route' => 'master.deviation.index', 'params' => ['type' => 'pinjaman'], 'active' => 'master/deviasi/pinjaman*', 'can' => $user->can('menu', 'pinjaman')],
            ['label' => 'Sewa', 'route' => 'master.deviation.index', 'params' => ['type' => 'sewa'], 'active' => 'master/deviasi/sewa*', 'can' => $user->can('menu', 'sewa')],
            ['label' => 'LTV', 'route' => 'master.deviation.index', 'params' => ['type' => 'ltv'], 'active' => 'master/deviasi/ltv*', 'can' => $user->can('menu', 'ltv')],
            ['label' => 'Biaya Admin', 'route' => 'master.admin-fees.index', 'params' => [], 'active' => 'master.admin-fees.*', 'can' => $user->can('menu', 'biaya_admin')],
            ['label' => 'STLE', 'route' => 'master.stle.index', 'params' => [], 'active' => 'master.stle.*', 'can' => $user->can('menu', 'stle')],
        ],
        ($user->isAdmin() ? 'Admin' : 'Pengawasan') => [
            ['label' => 'Pengguna', 'route' => 'master.users.index', 'params' => [], 'active' => 'master.users.*', 'can' => $user->can('menu', 'pengguna')],
            ['label' => 'Peranan', 'route' => 'master.roles.index', 'params' => [], 'active' => 'master.roles.*', 'can' => $user->isAdmin()],
            ['label' => 'Delegasi', 'route' => 'master.delegations.index', 'params' => [], 'active' => 'master.delegations.*', 'can' => $user->can('menu', 'delegasi')],
            ['label' => 'Log Audit', 'route' => 'master.audit.index', 'params' => [], 'active' => 'master.audit.*', 'can' => $user->can('menu', 'log_audit')],
            ['label' => 'Pengaturan Sistem', 'route' => 'master.settings.index', 'params' => [], 'active' => 'master.settings.*', 'can' => $user->isAdmin()],
        ],
    ];
    $menuGroups = array_filter(array_map(fn ($items) => array_values(array_filter($items, fn ($item) => $item['can'])), $menuGroups));
    $idleTimeoutMinutes = \App\Models\AppSetting::idleTimeoutMinutes();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Warna bilah alamat peramban ponsel, senada dengan sidebar. --}}
    <meta name="theme-color" content="#18355d">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · SMART</title>
    {{-- Terapkan mode terang/gelap sebelum halaman digambar agar tidak berkedip. --}}
    <script>try { if (localStorage.getItem('smart-theme') === 'dark') { document.documentElement.classList.add('dark'); } } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 text-slate-800 antialiased" x-data="{ sidebar: false }">
<div id="page-progress" aria-hidden="true"></div>
<div class="min-h-screen lg:flex">
    {{-- Sidebar --}}
    <div x-show="sidebar" x-cloak class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" @click="sidebar = false"></div>
    <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-brand-800 transition-transform lg:sticky lg:top-0 lg:h-screen">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 py-5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gold-500 text-sm font-bold text-white shadow">SM</span>
            <span>
                <span class="block text-lg font-bold tracking-wide text-white">SMART</span>
                <span class="block text-[11px] leading-tight text-brand-200">Management · Approval · Records · Tracking</span>
            </span>
        </a>
        <nav class="sidebar-scroll flex-1 space-y-1 overflow-y-auto px-3 pb-6">
            @foreach ($menu as $item)
                @continue(($item['show'] ?? true) === false)
                <a href="{{ route($item['route']) }}" class="nav-link {{ request()->routeIs($item['active']) ? 'nav-link-active' : '' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                    <span class="flex-1">{{ $item['label'] }}</span>
                    @if (($item['badge'] ?? 0) > 0)
                        <span class="rounded-full bg-gold-500 px-2 py-0.5 text-xs font-bold text-white">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach

            @foreach ($menuGroups as $groupLabel => $items)
                <p class="px-3 pt-6 pb-2 text-[11px] font-semibold tracking-widest text-brand-300 uppercase">{{ $groupLabel }}</p>
                @foreach ($items as $item)
                    @php $isActive = str_contains($item['active'], '/') ? request()->is($item['active']) : request()->routeIs($item['active']); @endphp
                    <a href="{{ route($item['route'], $item['params']) }}" class="nav-link py-1.5 {{ $isActive ? 'nav-link-active' : '' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $isActive ? 'bg-gold-500' : 'bg-brand-400' }}"></span>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="border-t border-white/10 px-5 py-4 text-xs text-brand-200">
            {{ $user->company?->code ?? 'Holding / Pusat' }} · {{ $user->branch?->name ?? $user->area?->name ?? 'Seluruh cabang' }}
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur sm:px-6">
            <button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" @click="sidebar = true" aria-label="Buka menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-lg font-semibold text-slate-900">{{ $title }}</h1>
                @if ($subtitle)<p class="truncate text-xs text-slate-500">{{ $subtitle }}</p>@endif
            </div>

            {{-- Hari, tanggal, dan jam sistem (waktu server) --}}
            @php $now = now()->locale('id'); @endphp
            <div class="hidden shrink-0 items-center gap-2 rounded-xl bg-slate-50 px-3 py-1.5 sm:flex" x-data="systemClock(@js($now->toIso8601String()), @js(config('app.timezone')))" title="Tanggal dan jam sistem">
                <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18"/></svg>
                <div class="text-right leading-tight">
                    <p class="text-xs font-semibold text-slate-800" x-text="date">{{ $now->translatedFormat('l, d F Y') }}</p>
                    <p class="text-[11px] text-slate-500"><span x-text="time">{{ $now->format('H.i.s') }}</span> {{ $now->format('T') }}</p>
                </div>
            </div>

            {{-- Mode terang / gelap --}}
            <button type="button" x-data="themeToggle" @click="toggle()" class="rounded-xl p-2 text-slate-600 hover:bg-slate-100" :title="dark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'" :aria-label="dark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'">
                <svg x-show="!dark" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
                <svg x-show="dark" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4l1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>

            {{-- Notifikasi --}}
            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button class="relative rounded-xl p-2 text-slate-600 hover:bg-slate-100" @click="open = !open" aria-label="Notifikasi">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if ($unreadCount > 0)
                        <span class="absolute -top-0.5 -right-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                    @endif
                </button>
                <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-80 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl sm:w-96">
                    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                        <p class="text-sm font-semibold">Notifikasi</p>
                        @if ($unreadCount > 0)
                            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="text-xs font-medium text-brand-600 hover:underline">Tandai semua dibaca</button></form>
                        @endif
                    </div>
                    <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                        @forelse ($unread as $notification)
                            <a href="{{ route('notifications.open', $notification->id) }}" class="block px-4 py-3 hover:bg-slate-50">
                                <p class="text-sm font-semibold text-slate-800">{{ $notification->data['title'] ?? 'Notifikasi' }}</p>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                                <p class="mt-1 text-[11px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
                            </a>
                        @empty
                            <p class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada notifikasi baru.</p>
                        @endforelse
                    </div>
                    <a href="{{ route('notifications.index') }}" class="block border-t border-slate-100 px-4 py-2.5 text-center text-xs font-semibold text-brand-600 hover:bg-slate-50">Lihat semua notifikasi</a>
                </div>
            </div>

            {{-- Akun: Pengaturan (Profil, Tanda Tangan, Kata Sandi) dan Keluar --}}
            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button class="flex items-center gap-2 rounded-xl p-1.5 hover:bg-slate-100" @click="open = !open">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-700">{{ $user->initials() }}</span>
                    <span class="hidden text-left sm:block">
                        <span class="block text-sm font-semibold text-slate-800">{{ $user->name }}</span>
                        <span class="block text-xs text-slate-500">{{ $user->positionLabel() }}</span>
                    </span>
                </button>
                <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-52 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1 shadow-xl">
                    <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm hover:bg-slate-50">Pengaturan</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="block w-full px-4 py-2 text-left text-sm text-rose-600 hover:bg-slate-50">Keluar</button></form>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition
                     class="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span class="flex-1">{{ session('success') }}</span>
                    <button @click="show = false" class="text-emerald-600">&times;</button>
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">Ada yang perlu diperbaiki:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

{{-- Batas waktu sesi idle (Pengaturan Sistem): peringatan hitung mundur sebelum keluar otomatis --}}
<div x-data="idleTimeout(@js([
        'timeoutSeconds' => $idleTimeoutMinutes * 60,
        'heartbeatSeconds' => \App\Services\IdleSession::HEARTBEAT_SECONDS,
        'heartbeatUrl' => route('session.heartbeat'),
        'expiredUrl' => route('session.expired'),
        'deviceUrl' => route('session.device'),
        'deviceCheckSeconds' => 20,
        'csrf' => csrf_token(),
    ]))" data-idle-timeout>
    <div x-show="warning" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 p-4" role="alertdialog" aria-modal="true" aria-labelledby="idle-warning-title" aria-describedby="idle-warning-text">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
            </span>
            <h2 id="idle-warning-title" class="mt-4 text-lg font-semibold text-slate-900">Sesi akan berakhir</h2>
            <p id="idle-warning-text" class="mt-1 text-sm text-slate-600">
                Tidak ada aktivitas selama hampir {{ $idleTimeoutMinutes }} menit. Anda akan keluar otomatis dalam
                <span class="font-bold text-slate-900 tabular-nums" x-text="remaining"></span> detik.
            </p>
            <div class="mt-5 flex justify-center gap-2">
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-secondary btn-sm">Keluar sekarang</button></form>
                <button type="button" class="btn btn-primary btn-sm" @click="stay()">Tetap masuk</button>
            </div>
        </div>
    </div>
</div>
</body>
</html>
