<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'QC Monitoring — Telkomsel Sumbagsel')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- 1. CSS Master Bersama --}}
    <link rel="stylesheet" href="{{ asset('css/branch.css') }}">

    {{-- 2. CSS Tambahan Khusus Role --}}
    @php
        $roleCssKey = strtolower((string) (auth()->user()->role ?? 'branch'));
    @endphp
    @if(str_contains($roleCssKey, 'region'))
        <link rel="stylesheet" href="{{ asset('css/region.css') }}">
    @elseif(str_contains($roleCssKey, 'agency'))
        <link rel="stylesheet" href="{{ asset('css/agency.css') }}">
    @endif

    @stack('styles')
</head>

<body class="{{ request()->routeIs('dashboard', '*.dashboard') ? 'is-dashboard-page' : 'is-subpage' }}">
    {{-- SVG Sprite Definitions --}}
    <svg class="svg-defs" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <symbol id="icon-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </symbol>
            <symbol id="users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </symbol>
            <symbol id="icon-check-circle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                <polyline points="22 4 12 14.01 9 11.01" />
            </symbol>
            <symbol id="check-circle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                <polyline points="22 4 12 14.01 9 11.01" />
            </symbol>
            <symbol id="icon-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                <polyline points="22 4 12 14.01 9 11.01" />
            </symbol>
            <symbol id="check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                <polyline points="22 4 12 14.01 9 11.01" />
            </symbol>
            <symbol id="icon-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" />
                <polyline points="12 6 12 12 16 14" />
            </symbol>
            <symbol id="clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" />
                <polyline points="12 6 12 12 16 14" />
            </symbol>
            <symbol id="icon-phone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
            </symbol>
            <symbol id="phone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
            </symbol>
        </defs>
    </svg>

    @php
        use Illuminate\Support\Facades\Route;

        $user = auth()->user();
        $roleKey = strtolower((string) ($user->role ?? 'branch'));

        $isRegion = str_contains($roleKey, 'region');
        $isAgency = str_contains($roleKey, 'agency');

        $workspaceSub = $isRegion ? 'Workspace Region' : ($isAgency ? 'Workspace Agency' : 'Workspace Branch');
        $scopeLabel = $isRegion
            ? 'Region Sumbagsel'
            : ($isAgency
                ? (data_get($user, 'agency.name') ?? session('agency_name') ?? 'Agency Aktif')
                : (data_get($user, 'branch.name') ?? session('branch_name') ?? 'Palembang'));
        $scopeCaption = $isRegion ? 'REGION AKTIF' : ($isAgency ? 'AGENCY AKTIF' : 'BRANCH AKTIF');
        $roleDisplay = $isRegion ? 'Admin Region' : ($isAgency ? 'SPV Agency' : 'Admin Branch');

        $initials = collect(explode(' ', trim((string) ($user->name ?? 'US'))))
            ->filter()
            ->take(2)
            ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
            ->implode('');

        $branchTransferRoute = collect([
            'branch.customers.import-export',
            'branch.customers.import',
            'branch.customers.import.form',
            'branch.import.index',
            'branch.import',
            'branch.customers.export',
        ])->first(fn ($r) => Route::has($r));
    @endphp

    <div class="app-shell">
        <button type="button" class="sidebar-overlay" id="wsSidebarOverlay" aria-label="Tutup menu" hidden></button>

        {{-- SIDEBAR UNIVERSAL --}}
        <aside class="sidebar" id="wsSidebar">
            <div class="sidebar-brand">
                <div class="brand-logo" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                        <polyline points="9 12 11 14 15 10" />
                    </svg>
                </div>
                <div>
                    <span class="brand-title">QC Monitoring</span>
                    <span class="brand-subtitle">{{ $workspaceSub }}</span>
                </div>
            </div>

            <div class="sidebar-section-label">Menu Utama</div>

            <nav class="sidebar-nav" aria-label="Navigasi Utama">
                @if($isRegion)
                    <a href="{{ route('region.dashboard') }}" class="nav-item {{ request()->routeIs('region.dashboard') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                            <polyline points="9 22 9 12 15 12 15 22" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    @if(Route::has('region.agencies.index'))
                        <a href="{{ route('region.agencies.index') }}" class="nav-item {{ request()->routeIs('region.agencies.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="7" height="7" />
                                <rect x="14" y="3" width="7" height="7" />
                                <rect x="14" y="14" width="7" height="7" />
                                <rect x="3" y="14" width="7" height="7" />
                            </svg>
                            <span>Monitoring Agency</span>
                        </a>
                    @endif

                    @if(Route::has('region.reports.index'))
                        <a href="{{ route('region.reports.index') }}" class="nav-item {{ request()->routeIs('region.reports.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="20" x2="18" y2="10" />
                                <line x1="12" y1="20" x2="12" y2="4" />
                                <line x1="6" y1="20" x2="6" y2="14" />
                            </svg>
                            <span>Laporan</span>
                        </a>
                    @endif
                @elseif($isAgency)
                    <a href="{{ route('agency.dashboard') }}" class="nav-item {{ request()->routeIs('agency.dashboard') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                            <polyline points="9 22 9 12 15 12 15 22" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    @if(Route::has('agency.customers.index'))
                        <a href="{{ route('agency.customers.index') }}" class="nav-item {{ request()->routeIs('agency.customers.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                            </svg>
                            <span>Data Pelanggan</span>
                        </a>
                    @endif
                @else
                    {{-- MENU WORKSPACE BRANCH --}}
                    <a href="{{ route('branch.dashboard') }}" class="nav-item {{ request()->routeIs('branch.dashboard') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                            <polyline points="9 22 9 12 15 12 15 22" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    @if(Route::has('branch.customers.index'))
                        <a href="{{ route('branch.customers.index') }}" class="nav-item {{ request()->routeIs('branch.customers.index', 'branch.customers.show', 'branch.customers.edit') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                            <span>Data Pelanggan</span>
                        </a>
                    @endif

                    @if(Route::has('branch.customers.create'))
                        <a href="{{ route('branch.customers.create') }}" class="nav-item {{ request()->routeIs('branch.customers.create') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="8.5" cy="7" r="4" />
                                <line x1="20" y1="8" x2="20" y2="14" />
                                <line x1="23" y1="11" x2="17" y2="11" />
                            </svg>
                            <span>Tambah Pelanggan</span>
                        </a>
                    @endif

                    @if($branchTransferRoute)
                        <a href="{{ route($branchTransferRoute) }}" class="nav-item {{ request()->routeIs('*import*', '*export*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                                <polyline points="8 13 12 9 16 13" />
                                <polyline points="16 17 12 21 8 17" />
                            </svg>
                            <span>Import &amp; Export</span>
                        </a>
                    @endif
                @endif
            </nav>

            <div class="sidebar-branch-card">
                <span class="sidebar-branch-label">{{ $scopeCaption }}</span>
                <span class="sidebar-branch-name">{{ $scopeLabel }}</span>
            </div>

            <div class="sidebar-footer-wave">
                <svg class="sidebar-wave-bg" viewBox="0 0 234 76" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0,26 C60,4 165,48 234,20 L234,76 L0,76 Z" fill="#ffe4e6" opacity="0.65" />
                </svg>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            <polyline points="16 17 21 12 16 7" />
                            <line x1="21" y1="12" x2="9" y2="12" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- KONTEN UTAMA --}}
        <div class="main-wrapper">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" id="wsMobileMenuBtn" aria-label="Buka menu">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="3" y1="12" x2="21" y2="12" />
                            <line x1="3" y1="6" x2="21" y2="6" />
                            <line x1="3" y1="18" x2="21" y2="18" />
                        </svg>
                    </button>

                    <div class="topbar-context-group">
                        <span class="region-pill">
                            <span>{{ $scopeLabel }}</span>
                        </span>
                        <svg class="topbar-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                        <span class="topbar-page-title">@yield('breadcrumb', 'Dashboard')</span>
                    </div>
                </div>

                <div class="topbar-right">
                    <div class="topbar-date-chip">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                            <line x1="16" y1="2" x2="16" y2="6" />
                            <line x1="8" y1="2" x2="8" y2="6" />
                            <line x1="3" y1="10" x2="21" y2="10" />
                        </svg>
                        <span>{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d M Y') }}</span>
                    </div>

                    <div class="user-profile">
                        <span class="user-avatar-wrap">
                            <span class="user-avatar">{{ $initials ?: 'US' }}</span>
                            <span class="user-online-dot"></span>
                        </span>
                        <div class="user-meta">
                            <span class="user-name">{{ $user->name ?? 'User' }}</span>
                            <span class="user-role">{{ $roleDisplay }}</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="content-container">
                @yield('content')

                <footer class="page-footer">
                    QC Monitoring System &bull; {{ $workspaceSub }} &bull; {{ $scopeLabel }}
                </footer>
            </main>
        </div>
    </div>

    @include('partials.import-notification')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // =========================================================
            // 1. MOBILE SIDEBAR TOGGLE
            // =========================================================
            const btn = document.getElementById('wsMobileMenuBtn');
            const sidebar = document.getElementById('wsSidebar');
            const overlay = document.getElementById('wsSidebarOverlay');

            function closeMenu() {
                sidebar?.classList.remove('open');
                if (overlay) overlay.hidden = true;
            }

            btn?.addEventListener('click', function() {
                sidebar?.classList.toggle('open');
                if (overlay) overlay.hidden = !sidebar?.classList.contains('open');
            });
            overlay?.addEventListener('click', closeMenu);

            // =========================================================
            // 2. GLOBAL AUTO-UPGRADE PANAH TEKS (← / →)
            // =========================================================
            const PREV_SVG = '<svg class="qc-btn-icon qc-icon-prev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><polyline points="12 19 5 12 12 5"/></svg>';
            const NEXT_SVG = '<svg class="qc-btn-icon qc-icon-next" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><polyline points="12 5 19 12 12 19"/></svg>';

            document.querySelectorAll('a, button').forEach(function(el) {
                if (el.querySelector('svg')) return;
                const raw = (el.textContent || '').trim();
                if (!raw) return;

                if (raw.startsWith('←')) {
                    const label = raw.replace(/^←\s*/, '').trim();
                    el.classList.add('qc-btn-nav');
                    el.innerHTML = PREV_SVG + '<span>' + label + '</span>';
                } else if (raw.endsWith('→')) {
                    const label = raw.replace(/\s*→$/, '').trim();
                    el.classList.add('qc-btn-nav');
                    el.innerHTML = '<span>' + label + '</span>' + NEXT_SVG;
                }
            });

            // =========================================================
            // 3. SHARED POPOVER STATE (DROPDOWN, CALENDAR, TIME PICKER)
            // =========================================================
            const ICONS = {
                branch: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
                agency: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>',
                status: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
                billing: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
                month: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
                clock: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
                chevron: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><polyline points="6 9 12 15 18 9"/></svg>',
                chevLeft: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><polyline points="15 18 9 12 15 6"/></svg>',
                chevRight: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><polyline points="9 18 15 12 9 6"/></svg>',
                search: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
                check: '<svg class="qc-dd-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>'
            };

            const DAYS_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const MONTHS_FULL = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

            let activePanel = null;
            let activeTrigger = null;

            function closeActivePopover() {
                if (activePanel) {
                    activePanel.remove();
                    activePanel = null;
                }
                if (activeTrigger) {
                    activeTrigger.classList.remove('is-open');
                    activeTrigger = null;
                }
            }

            function positionPanel(trigger, panel, useTriggerMinWidth) {
                const rect = trigger.getBoundingClientRect();
                const panelWidth = useTriggerMinWidth
                    ? Math.max(rect.width, panel.offsetWidth || 220)
                    : (panel.offsetWidth || 248);

                let left = rect.left;
                if (left + panelWidth > window.innerWidth - 12) {
                    left = Math.max(12, window.innerWidth - panelWidth - 12);
                }
                if (useTriggerMinWidth) {
                    panel.style.minWidth = rect.width + 'px';
                }
                panel.style.left = left + 'px';

                const spaceBelow = window.innerHeight - rect.bottom;
                const panelHeight = panel.offsetHeight || 260;
                if (spaceBelow < panelHeight + 10 && rect.top > panelHeight + 10) {
                    panel.style.top = (rect.top - panelHeight - 6) + 'px';
                } else {
                    panel.style.top = (rect.bottom + 6) + 'px';
                }
            }

            // =========================================================
            // 4. CUSTOM DROPDOWN & MONTH PICKER
            // =========================================================
            function lockFilterLabel(wrap, nativeEl) {
                const wrappingLabel = wrap.closest('label');
                if (wrappingLabel) {
                    wrappingLabel.removeAttribute('for');
                    wrappingLabel.classList.add('qc-filter-label-static');

                    if (wrappingLabel.dataset.qcWrapLocked !== '1') {
                        wrappingLabel.dataset.qcWrapLocked = '1';
                        wrappingLabel.addEventListener('click', function(e) {
                            if (!e.target.closest('.qc-dd-wrap, .qc-dt-wrap, button, input, select, a')) {
                                e.preventDefault();
                                e.stopPropagation();
                            }
                        });
                    }
                }

                if (nativeEl.id) {
                    document.querySelectorAll('label[for]').forEach(function(lbl) {
                        if (lbl.htmlFor === nativeEl.id && !lbl.contains(wrap)) {
                            lbl.removeAttribute('for');
                            lbl.classList.add('qc-filter-label-static');
                        }
                    });
                }

                const parent = wrap.parentElement;
                if (parent && parent.tagName !== 'LABEL') {
                    parent.querySelectorAll(':scope > label').forEach(function(lbl) {
                        if (!lbl.contains(wrap)) {
                            lbl.removeAttribute('for');
                            lbl.classList.add('qc-filter-label-static');
                        }
                    });
                }
            }

            function detectType(select) {
                const key = ((select.name || '') + ' ' + (select.id || '') + ' ' + (select.className || '')).toLowerCase();
                const firstOpt = (select.options[0]?.text || '').toLowerCase();
                const hasYmOptions = Array.from(select.options).some(o => /^\d{4}-\d{2}$/.test(o.value));

                if (key.includes('branch')) return 'branch';
                if (key.includes('agency')) return 'agency';
                if (key.includes('billing')) return 'billing';
                if (
                    hasYmOptions ||
                    key.includes('month') ||
                    key.includes('period') ||
                    key.includes('periode') ||
                    key.includes('bulan') ||
                    firstOpt.includes('periode') ||
                    firstOpt.includes('bulan')
                ) {
                    return 'month';
                }
                return 'status';
            }

            function getDotClass(val) {
                const v = String(val || '').toLowerCase();
                if (['active', 'aktif', 'complete', 'sudah_qc', 'selesai', 'paham', 'sudah_paham'].includes(v)) return 'qc-dd-dot--green';
                if (['in_progress', 'perlu_edukasi', 'perlu_diedukasi'].includes(v)) return 'qc-dd-dot--amber';
                if (['inactive', 'nonaktif', 'belum_qc', 'belum_dihubungi', 'belum_dikonfirmasi'].includes(v)) return 'qc-dd-dot--slate';
                return '';
            }

            function commitSelection(select, value, customLabel) {
                let opt = Array.from(select.options).find(o => o.value === value);
                if (!opt) {
                    opt = new Option(customLabel || value, value, true, true);
                    select.add(opt);
                }
                select.value = value;

                if (typeof select._qcUpdateTrigger === 'function') {
                    select._qcUpdateTrigger(customLabel || opt.text.trim());
                }

                select.dispatchEvent(new Event('change', { bubbles: true }));

                if (
                    select.form &&
                    (select.form.method || 'get').toLowerCase() === 'get' &&
                    !select.getAttribute('onchange') &&
                    !select.form.querySelector('button[type="submit"], input[type="submit"]')
                ) {
                    select.form.submit();
                }
            }

            function openMonthPanel(select, trigger) {
                const panel = document.createElement('div');
                panel.className = 'qc-dd-panel qc-dd-month-panel';

                const firstOpt = select.options[0];
                const resetValue = firstOpt && (firstOpt.value === '' || firstOpt.value === 'all') ? firstOpt.value : 'all';
                const resetLabel = firstOpt && (firstOpt.value === '' || firstOpt.value === 'all')
                    ? firstOpt.text.trim()
                    : 'Semua Periode';

                const currentVal = select.value || resetValue;
                const now = new Date();
                const currentYm = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
                let viewYear = /^\d{4}-\d{2}/.test(currentVal)
                    ? parseInt(currentVal.slice(0, 4), 10)
                    : now.getFullYear();

                const existingVals = Array.from(select.options)
                    .map(o => o.value)
                    .filter(v => v && v !== 'all');
                const usesMonthOnly = existingVals.length > 0 && existingVals.every(v => /^\d{1,2}$/.test(v));

                function renderMonthGrid() {
                    panel.innerHTML = '';

                    const yearBar = document.createElement('div');
                    yearBar.className = 'qc-dd-year-bar';

                    const prevBtn = document.createElement('button');
                    prevBtn.type = 'button';
                    prevBtn.className = 'qc-dd-year-btn';
                    prevBtn.innerHTML = '&lsaquo;';
                    prevBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        viewYear--;
                        renderMonthGrid();
                    });

                    const yearLbl = document.createElement('span');
                    yearLbl.className = 'qc-dd-year-label';
                    yearLbl.textContent = String(viewYear);

                    const nextBtn = document.createElement('button');
                    nextBtn.type = 'button';
                    nextBtn.className = 'qc-dd-year-btn';
                    nextBtn.innerHTML = '&rsaquo;';
                    nextBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        viewYear++;
                        renderMonthGrid();
                    });

                    yearBar.append(prevBtn, yearLbl, nextBtn);
                    panel.appendChild(yearBar);

                    const grid = document.createElement('div');
                    grid.className = 'qc-dd-month-grid';

                    MONTHS_SHORT.forEach(function(mShort, idx) {
                        const mm = String(idx + 1).padStart(2, '0');
                        const ym = viewYear + '-' + mm;
                        const targetVal = usesMonthOnly ? mm : ym;

                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'qc-dd-month-btn';
                        if (ym === currentYm) btn.classList.add('is-current');
                        if (targetVal === currentVal || ym === currentVal) btn.classList.add('is-selected');
                        btn.textContent = mShort;

                        btn.addEventListener('click', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            closeActivePopover();
                            commitSelection(select, targetVal, MONTHS_FULL[idx] + ' ' + viewYear);
                        });

                        grid.appendChild(btn);
                    });
                    panel.appendChild(grid);

                    const footer = document.createElement('div');
                    footer.className = 'qc-dd-month-footer';

                    const allBtn = document.createElement('button');
                    allBtn.type = 'button';
                    allBtn.className = 'qc-dd-quick-btn' + (currentVal === resetValue ? ' is-active' : '');
                    allBtn.textContent = resetLabel;
                    allBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        closeActivePopover();
                        commitSelection(select, resetValue, resetLabel);
                    });

                    const thisMonthBtn = document.createElement('button');
                    thisMonthBtn.type = 'button';
                    thisMonthBtn.className = 'qc-dd-quick-btn' + (currentVal === currentYm ? ' is-active' : '');
                    thisMonthBtn.textContent = 'Bulan Ini';
                    thisMonthBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const curMm = String(now.getMonth() + 1).padStart(2, '0');
                        const targetVal = usesMonthOnly ? curMm : currentYm;
                        closeActivePopover();
                        commitSelection(select, targetVal, MONTHS_FULL[now.getMonth()] + ' ' + now.getFullYear());
                    });

                    footer.append(allBtn, thisMonthBtn);
                    panel.appendChild(footer);
                }

                renderMonthGrid();
                document.body.appendChild(panel);
                positionPanel(trigger, panel, true);
                activePanel = panel;
                activeTrigger = trigger;
            }

            function openListPanel(select, trigger, type) {
                const panel = document.createElement('div');
                panel.className = 'qc-dd-panel';

                const options = Array.from(select.options);
                const showSearch = options.length >= 5;
                let searchInput = null;

                if (showSearch) {
                    const searchWrap = document.createElement('div');
                    searchWrap.className = 'qc-dd-search-wrap';
                    searchWrap.innerHTML = ICONS.search;

                    searchInput = document.createElement('input');
                    searchInput.type = 'text';
                    searchInput.className = 'qc-dd-search';
                    searchInput.placeholder = type === 'branch'
                        ? 'Cari branch...'
                        : (type === 'agency' ? 'Cari agency...' : 'Cari pilihan...');

                    searchWrap.appendChild(searchInput);
                    panel.appendChild(searchWrap);
                }

                const list = document.createElement('div');
                list.className = 'qc-dd-list';

                function renderOptions(query) {
                    list.innerHTML = '';
                    const q = (query || '').toLowerCase().trim();
                    const filtered = options.filter(o => o.text.toLowerCase().includes(q));

                    if (filtered.length === 0) {
                        const empty = document.createElement('div');
                        empty.className = 'qc-dd-empty';
                        empty.textContent = 'Pilihan tidak ditemukan';
                        list.appendChild(empty);
                        return;
                    }

                    filtered.forEach(function(opt) {
                        const isSelected = opt.value === select.value;
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'qc-dd-option' + (isSelected ? ' is-selected' : '');

                        const left = document.createElement('span');
                        left.className = 'qc-dd-opt-left';

                        const dotCls = getDotClass(opt.value);
                        if (dotCls) {
                            const dot = document.createElement('span');
                            dot.className = 'qc-dd-dot ' + dotCls;
                            left.appendChild(dot);
                        }

                        const txt = document.createElement('span');
                        txt.className = 'qc-dd-opt-text';
                        txt.textContent = opt.text.trim();
                        left.appendChild(txt);

                        item.appendChild(left);
                        if (isSelected) {
                            item.insertAdjacentHTML('beforeend', ICONS.check);
                        }

                        item.addEventListener('click', function() {
                            closeActivePopover();
                            commitSelection(select, opt.value, opt.text.trim());
                        });

                        list.appendChild(item);
                    });
                }

                renderOptions('');
                panel.appendChild(list);
                document.body.appendChild(panel);
                positionPanel(trigger, panel, true);

                if (searchInput) {
                    searchInput.addEventListener('input', function() {
                        renderOptions(this.value);
                    });
                    setTimeout(() => searchInput.focus(), 10);
                }

                activePanel = panel;
                activeTrigger = trigger;
            }

            document.querySelectorAll('.content-container select:not([data-native="true"])').forEach(function(select) {
                if (select.dataset.qcEnhanced === '1') return;
                select.dataset.qcEnhanced = '1';

                const type = detectType(select);
                const isHero = select.classList.contains('ag-period-select');

                // Sinkronkan nilai periode dari query URL (?period=, ?periode=, ?month=, ?bulan=)
                if (type === 'month' && (!select.value || select.value === 'all')) {
                    const params = new URLSearchParams(window.location.search);
                    const urlVal =
                        params.get(select.name || '') ||
                        params.get('period') ||
                        params.get('periode') ||
                        params.get('month') ||
                        params.get('bulan');

                    if (urlVal && /^\d{4}-\d{2}$/.test(urlVal)) {
                        const [yStr, mStr] = urlVal.split('-');
                        const mIdx = parseInt(mStr, 10) - 1;
                        if (mIdx >= 0 && mIdx < 12) {
                            const optLabel = MONTHS_FULL[mIdx] + ' ' + yStr;
                            let existing = Array.from(select.options).find(o => o.value === urlVal);
                            if (!existing) {
                                existing = new Option(optLabel, urlVal, true, true);
                                select.add(existing);
                            }
                            select.value = urlVal;
                        }
                    }
                }

                const selectedOpt = select.options[select.selectedIndex];
                const isFiltered = select.value !== '' && select.value !== 'all';

                const wrap = document.createElement('div');
                wrap.className = 'qc-dd-wrap' + (isHero ? ' qc-dd-wrap--hero' : '');

                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'qc-dd-trigger' + (isFiltered ? ' is-filtered' : '');

                const iconSpan = document.createElement('span');
                iconSpan.className = 'qc-dd-icon';
                iconSpan.innerHTML = ICONS[type] || ICONS.status;

                const labelSpan = document.createElement('span');
                labelSpan.className = 'qc-dd-label';
                labelSpan.textContent = selectedOpt ? selectedOpt.text.trim() : 'Pilih...';

                trigger.append(iconSpan, labelSpan);

                if (isFiltered) {
                    const activeDot = document.createElement('span');
                    activeDot.className = 'qc-dd-active-dot';
                    trigger.appendChild(activeDot);
                }

                const chevSpan = document.createElement('span');
                chevSpan.className = 'qc-dd-chevron';
                chevSpan.innerHTML = ICONS.chevron;
                trigger.appendChild(chevSpan);

                select._qcUpdateTrigger = function(newLabel) {
                    const activeNow = select.value !== '' && select.value !== 'all';
                    labelSpan.textContent = newLabel || (select.options[select.selectedIndex]?.text.trim() || 'Pilih...');
                    trigger.classList.toggle('is-filtered', activeNow);

                    let dot = trigger.querySelector('.qc-dd-active-dot');
                    if (activeNow && !dot) {
                        dot = document.createElement('span');
                        dot.className = 'qc-dd-active-dot';
                        trigger.insertBefore(dot, chevSpan);
                    } else if (!activeNow && dot) {
                        dot.remove();
                    }
                };

                select.parentNode.insertBefore(wrap, select);
                wrap.appendChild(trigger);
                wrap.appendChild(select);
                select.classList.add('qc-dd-native-hidden');
                lockFilterLabel(wrap, select);

                select._qcSyncDisabled = function() {
                    const isDisabled = Boolean(select.disabled);
                    trigger.disabled = isDisabled;
                    trigger.setAttribute('aria-disabled', isDisabled ? 'true' : 'false');
                    trigger.classList.toggle('is-disabled', isDisabled);
                    wrap.classList.toggle('is-disabled', isDisabled);
                    if (isDisabled) {
                        trigger.style.opacity = '0.6';
                        trigger.style.cursor = 'not-allowed';
                        if (activeTrigger === trigger) closeActivePopover();
                    } else {
                        trigger.style.opacity = '';
                        trigger.style.cursor = '';
                    }
                };
                select._qcSyncDisabled();

                const ddObserver = new MutationObserver(function() {
                    select._qcSyncDisabled();
                });
                ddObserver.observe(select, { attributes: true, attributeFilter: ['disabled'] });

                trigger.addEventListener('click', function(e) {
                    if (select.disabled || trigger.disabled) return;
                    e.stopPropagation();
                    const alreadyOpen = activeTrigger === trigger;
                    closeActivePopover();
                    if (alreadyOpen) return;

                    trigger.classList.add('is-open');
                    if (type === 'month') {
                        openMonthPanel(select, trigger);
                    } else {
                        openListPanel(select, trigger, type);
                    }
                });
            });

            // =========================================================
            // 5. CUSTOM DATE PICKER (KALENDER COMPACT) & TIME PICKER
            // =========================================================
            function parseYmd(str) {
                if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
                const p = str.split('-').map(Number);
                return new Date(p[0], p[1] - 1, p[2]);
            }

            function toYmd(dateObj) {
                const y = dateObj.getFullYear();
                const m = String(dateObj.getMonth() + 1).padStart(2, '0');
                const d = String(dateObj.getDate()).padStart(2, '0');
                return y + '-' + m + '-' + d;
            }

            function formatIndonesianDate(ymd) {
                const dt = parseYmd(ymd);
                if (!dt) return 'Pilih tanggal...';
                const dayName = DAYS_SHORT[dt.getDay()];
                return dayName + ', ' + dt.getDate() + ' ' + MONTHS_FULL[dt.getMonth()] + ' ' + dt.getFullYear();
            }

            function openCalendarPanel(input, trigger, updateDisplay) {
                const panel = document.createElement('div');
                panel.className = 'qc-dt-panel';

                const today = new Date();
                const todayYmd = toYmd(today);
                const selectedDate = parseYmd(input.value) || today;
                let viewYear = selectedDate.getFullYear();
                let viewMonth = selectedDate.getMonth();

                function renderCalendar() {
                    panel.innerHTML = '';

                    const header = document.createElement('div');
                    header.className = 'qc-cal-header';

                    const title = document.createElement('span');
                    title.className = 'qc-cal-title';
                    title.textContent = MONTHS_FULL[viewMonth] + ' ' + viewYear;

                    const navGroup = document.createElement('div');
                    navGroup.className = 'qc-cal-nav-group';

                    const prevBtn = document.createElement('button');
                    prevBtn.type = 'button';
                    prevBtn.className = 'qc-cal-nav-btn';
                    prevBtn.title = 'Bulan sebelumnya';
                    prevBtn.innerHTML = ICONS.chevLeft;
                    prevBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        viewMonth--;
                        if (viewMonth < 0) {
                            viewMonth = 11;
                            viewYear--;
                        }
                        renderCalendar();
                    });

                    const nextBtn = document.createElement('button');
                    nextBtn.type = 'button';
                    nextBtn.className = 'qc-cal-nav-btn';
                    nextBtn.title = 'Bulan berikutnya';
                    nextBtn.innerHTML = ICONS.chevRight;
                    nextBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        viewMonth++;
                        if (viewMonth > 11) {
                            viewMonth = 0;
                            viewYear++;
                        }
                        renderCalendar();
                    });

                    navGroup.append(prevBtn, nextBtn);
                    header.append(title, navGroup);
                    panel.appendChild(header);

                    const weekRow = document.createElement('div');
                    weekRow.className = 'qc-cal-weekdays';
                    ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].forEach(function(dName, idx) {
                        const cell = document.createElement('span');
                        cell.className = 'qc-cal-weekday' + (idx >= 5 ? ' is-weekend' : '');
                        cell.textContent = dName;
                        weekRow.appendChild(cell);
                    });
                    panel.appendChild(weekRow);

                    const daysGrid = document.createElement('div');
                    daysGrid.className = 'qc-cal-days';

                    const firstOfMonth = new Date(viewYear, viewMonth, 1);
                    const startOffset = (firstOfMonth.getDay() + 6) % 7;
                    const startDate = new Date(viewYear, viewMonth, 1 - startOffset);

                    for (let i = 0; i < 42; i++) {
                        const cellDate = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate() + i);
                        const cellYmd = toYmd(cellDate);

                        const dayBtn = document.createElement('button');
                        dayBtn.type = 'button';
                        dayBtn.className = 'qc-cal-day';
                        if (cellDate.getMonth() !== viewMonth) dayBtn.classList.add('is-outside');
                        if (cellYmd === todayYmd) dayBtn.classList.add('is-today');
                        if (cellYmd === input.value) dayBtn.classList.add('is-selected');
                        dayBtn.textContent = String(cellDate.getDate());

                        dayBtn.addEventListener('click', function() {
                            input.value = cellYmd;
                            updateDisplay();
                            input.dispatchEvent(new Event('input', { bubbles: true }));
                            input.dispatchEvent(new Event('change', { bubbles: true }));
                            closeActivePopover();
                        });

                        daysGrid.appendChild(dayBtn);
                    }
                    panel.appendChild(daysGrid);

                    const footer = document.createElement('div');
                    footer.className = 'qc-dt-footer';

                    const todayBtn = document.createElement('button');
                    todayBtn.type = 'button';
                    todayBtn.className = 'qc-dt-action-btn';
                    todayBtn.textContent = 'Hari Ini';
                    todayBtn.addEventListener('click', function() {
                        input.value = todayYmd;
                        updateDisplay();
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                        closeActivePopover();
                    });

                    const closeBtn = document.createElement('button');
                    closeBtn.type = 'button';
                    closeBtn.className = 'qc-dt-action-btn qc-dt-action-btn--primary';
                    closeBtn.textContent = 'Selesai';
                    closeBtn.addEventListener('click', closeActivePopover);

                    footer.append(todayBtn, closeBtn);
                    panel.appendChild(footer);
                }

                renderCalendar();
                document.body.appendChild(panel);
                positionPanel(trigger, panel, false);
                activePanel = panel;
                activeTrigger = trigger;
            }

            function openTimePanel(input, trigger, updateDisplay) {
                const panel = document.createElement('div');
                panel.className = 'qc-dt-panel qc-time-panel';

                const currentParts = /^\d{2}:\d{2}/.test(input.value || '')
                    ? input.value.slice(0, 5).split(':')
                    : ['09', '00'];
                let selHour = currentParts[0];
                let selMin = currentParts[1];

                function commitTime(closeAfter) {
                    input.value = selHour + ':' + selMin;
                    updateDisplay();
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                    if (closeAfter) closeActivePopover();
                }

                const header = document.createElement('div');
                header.className = 'qc-time-header';

                const title = document.createElement('span');
                title.className = 'qc-time-header-title';
                title.textContent = 'Jam Panggilan';

                const readout = document.createElement('span');
                readout.className = 'qc-time-readout';
                readout.textContent = selHour + ':' + selMin;

                header.append(title, readout);
                panel.appendChild(header);

                const cols = document.createElement('div');
                cols.className = 'qc-time-columns';

                const hourCol = document.createElement('div');
                hourCol.className = 'qc-time-col';
                hourCol.innerHTML = '<div class="qc-time-col-label">Jam</div>';
                const hourScroll = document.createElement('div');
                hourScroll.className = 'qc-time-scroll';

                for (let h = 0; h < 24; h++) {
                    const hh = String(h).padStart(2, '0');
                    const opt = document.createElement('button');
                    opt.type = 'button';
                    opt.className = 'qc-time-opt' + (hh === selHour ? ' is-selected' : '');
                    opt.dataset.val = hh;
                    opt.textContent = hh;
                    opt.addEventListener('click', function(e) {
                        e.stopPropagation();
                        selHour = hh;
                        readout.textContent = selHour + ':' + selMin;
                        syncActiveColumns();
                        commitTime(false);
                    });
                    hourScroll.appendChild(opt);
                }
                hourCol.appendChild(hourScroll);

                const minCol = document.createElement('div');
                minCol.className = 'qc-time-col';
                minCol.innerHTML = '<div class="qc-time-col-label">Menit</div>';
                const minScroll = document.createElement('div');
                minScroll.className = 'qc-time-scroll';

                for (let m = 0; m < 60; m++) {
                    const mm = String(m).padStart(2, '0');
                    const opt = document.createElement('button');
                    opt.type = 'button';
                    opt.className = 'qc-time-opt' + (mm === selMin ? ' is-selected' : '');
                    opt.dataset.val = mm;
                    opt.textContent = mm;
                    opt.addEventListener('click', function(e) {
                        e.stopPropagation();
                        selMin = mm;
                        readout.textContent = selHour + ':' + selMin;
                        syncActiveColumns();
                        commitTime(false);
                    });
                    minScroll.appendChild(opt);
                }
                minCol.appendChild(minScroll);

                cols.append(hourCol, minCol);
                panel.appendChild(cols);

                function syncActiveColumns() {
                    hourScroll.querySelectorAll('.qc-time-opt').forEach(el => {
                        el.classList.toggle('is-selected', el.dataset.val === selHour);
                    });
                    minScroll.querySelectorAll('.qc-time-opt').forEach(el => {
                        el.classList.toggle('is-selected', el.dataset.val === selMin);
                    });
                }

                const footer = document.createElement('div');
                footer.className = 'qc-dt-footer';

                const nowBtn = document.createElement('button');
                nowBtn.type = 'button';
                nowBtn.className = 'qc-dt-action-btn';
                nowBtn.textContent = 'Sekarang';
                nowBtn.addEventListener('click', function() {
                    const now = new Date();
                    selHour = String(now.getHours()).padStart(2, '0');
                    selMin = String(now.getMinutes()).padStart(2, '0');
                    commitTime(true);
                });

                const doneBtn = document.createElement('button');
                doneBtn.type = 'button';
                doneBtn.className = 'qc-dt-action-btn qc-dt-action-btn--primary';
                doneBtn.textContent = 'Selesai';
                doneBtn.addEventListener('click', () => commitTime(true));

                footer.append(nowBtn, doneBtn);
                panel.appendChild(footer);

                document.body.appendChild(panel);
                positionPanel(trigger, panel, false);

                const activeHourEl = hourScroll.querySelector('.is-selected');
                const activeMinEl = minScroll.querySelector('.is-selected');
                if (activeHourEl) hourScroll.scrollTop = Math.max(0, activeHourEl.offsetTop - 48);
                if (activeMinEl) minScroll.scrollTop = Math.max(0, activeMinEl.offsetTop - 48);

                activePanel = panel;
                activeTrigger = trigger;
            }

            document.querySelectorAll('.content-container input[type="date"]:not([data-native="true"]), .content-container input[type="time"]:not([data-native="true"])').forEach(function(input) {
                if (input.dataset.qcDtEnhanced === '1') return;
                input.dataset.qcDtEnhanced = '1';

                const isTime = input.type === 'time';

                const wrap = document.createElement('div');
                wrap.className = 'qc-dt-wrap';

                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'qc-dt-trigger';

                const left = document.createElement('span');
                left.className = 'qc-dt-left';

                const iconBox = document.createElement('span');
                iconBox.className = 'qc-dt-icon-box';
                iconBox.innerHTML = isTime ? ICONS.clock : ICONS.month;

                const valSpan = document.createElement('span');
                valSpan.className = 'qc-dt-value';

                left.append(iconBox, valSpan);

                const right = document.createElement('span');
                right.className = 'qc-dt-right';

                if (isTime) {
                    const zonePill = document.createElement('span');
                    zonePill.className = 'qc-dt-zone-pill';
                    zonePill.textContent = 'WIB';
                    right.appendChild(zonePill);
                }

                const chev = document.createElement('span');
                chev.className = 'qc-dt-chevron';
                chev.innerHTML = ICONS.chevron;
                right.appendChild(chev);

                trigger.append(left, right);

                function updateDisplay() {
                    if (isTime) {
                        const v = (input.value || '').slice(0, 5);
                        valSpan.textContent = v || 'Pilih jam...';
                        valSpan.classList.toggle('is-placeholder', !v);
                    } else {
                        const hasVal = Boolean(input.value);
                        valSpan.textContent = hasVal ? formatIndonesianDate(input.value) : 'Pilih tanggal...';
                        valSpan.classList.toggle('is-placeholder', !hasVal);
                    }
                }

                updateDisplay();

                input.parentNode.insertBefore(wrap, input);
                wrap.appendChild(trigger);
                wrap.appendChild(input);
                input.classList.add('qc-dt-native-hidden');
                lockFilterLabel(wrap, input);

                input._qcSyncDisabled = function() {
                    const isLocked = Boolean(input.disabled || input.readOnly);
                    trigger.disabled = isLocked;
                    trigger.setAttribute('aria-disabled', isLocked ? 'true' : 'false');
                    trigger.classList.toggle('is-disabled', isLocked);
                    wrap.classList.toggle('is-disabled', isLocked);
                    if (isLocked) {
                        trigger.style.opacity = '0.6';
                        trigger.style.cursor = 'not-allowed';
                        if (activeTrigger === trigger) closeActivePopover();
                    } else {
                        trigger.style.opacity = '';
                        trigger.style.cursor = '';
                    }
                };
                input._qcSyncDisabled();

                const dtObserver = new MutationObserver(function() {
                    input._qcSyncDisabled();
                });
                dtObserver.observe(input, { attributes: true, attributeFilter: ['disabled', 'readonly'] });

                input.addEventListener('change', updateDisplay);
                input.addEventListener('invalid', function() {
                    trigger.focus();
                });

                trigger.addEventListener('click', function(e) {
                    if (input.disabled || input.readOnly || trigger.disabled) return;
                    e.stopPropagation();
                    const alreadyOpen = activeTrigger === trigger;
                    closeActivePopover();
                    if (alreadyOpen) return;

                    trigger.classList.add('is-open');
                    if (isTime) {
                        openTimePanel(input, trigger, updateDisplay);
                    } else {
                        openCalendarPanel(input, trigger, updateDisplay);
                    }
                });
            });

            document.addEventListener('click', function(e) {
                if (activePanel && !activePanel.contains(e.target)) {
                    closeActivePopover();
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closeActivePopover();
            });

            window.addEventListener('resize', closeActivePopover);
            window.addEventListener('scroll', function(e) {
                if (activePanel && e.target !== activePanel && !activePanel.contains(e.target)) {
                    closeActivePopover();
                }
            }, true);

            // =========================================================
            // 6. CLEANUP SUBPAGE BANNER (HILANGKAN META ROLE & GRAFIK DEKORATIF)
            // =========================================================
            if (document.body.classList.contains('is-subpage')) {
                document.querySelectorAll('.hero-banner').forEach(function(banner) {
                    banner.querySelectorAll('div, span, p, ul').forEach(function(el) {
                        if (el.closest('.hero-badge-row')) return;
                        if (el.querySelector('h1, p, a, button, select, input')) return;
                        const txt = (el.textContent || '').trim();
                        if (/^(Agency|Cabang|Region|Role)\s*:/i.test(txt) || /\bRole\s*:/i.test(txt)) {
                            el.remove();
                        }
                    });

                    const rightBox = banner.querySelector('.hero-actions-right');
                    if (rightBox) {
                        Array.from(rightBox.children).forEach(function(child) {
                            if (!child.matches('a, button, form, select, input') && !child.querySelector('a, button, form, select, input')) {
                                child.remove();
                            }
                        });
                    }
                });
            }
        });
    </script>
    @stack('scripts')
</body>

</html>