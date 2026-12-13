<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard Agency') — QC Monitoring</title>
    <link rel="stylesheet" href="{{ asset('css/branch-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/agency-dashboard.css') }}">
</head>

<body>
    @php
    $agencyName = auth()->user()->agency?->name ?? 'Agency Mitra';
    $branchName = auth()->user()->agency?->branch?->name ?? 'Palembang';
    @endphp

    <div class="app-shell">
        <aside class="sidebar" id="agency-sidebar" aria-label="Navigasi Agency">
            <a href="{{ route('agency.dashboard') }}" class="sidebar-brand">
                <span class="brand-logo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6z" />
                        <path d="m8 12 3 3 5-6" />
                    </svg>
                </span>
                <span class="brand-text-group">
                    <span class="brand-text">QC Monitoring</span>
                    <span class="brand-subtext">Workspace Agency</span>
                </span>
            </a>

            <div class="sidebar-menu-section">
                <span class="sidebar-menu-heading">MENU UTAMA</span>

                <nav class="sidebar-nav" aria-label="Menu Utama Agency">
                    <a href="{{ route('agency.dashboard') }}" class="nav-item {{ request()->routeIs('agency.dashboard') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    @if(\Illuminate\Support\Facades\Route::has('agency.customers.index'))
                    <a href="{{ route('agency.customers.index') }}" class="nav-item {{ request()->routeIs('agency.customers.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1.5" />
                            <rect x="14" y="3" width="7" height="7" rx="1.5" />
                            <rect x="3" y="14" width="7" height="7" rx="1.5" />
                            <rect x="14" y="14" width="7" height="7" rx="1.5" />
                        </svg>
                        <span>Data Pelanggan</span>
                    </a>
                    @endif
                </nav>
            </div>

            <div class="sidebar-agency-card">
                <span class="sidebar-agency-label">AGENCY AKTIF</span>
                <strong class="sidebar-agency-name">{{ $agencyName }}</strong>
                <span class="sidebar-agency-branch">Cabang {{ $branchName }}</span>
            </div>

            <div class="sidebar-footer-wave">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 3H4v18h5M10 12h12m-4-4 4 4-4 4" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="main-wrapper">
            <header class="topbar">
                <div class="topbar-left">
                    <div class="topbar-context-group">
                        <span class="region-pill">
                            <span class="region-pill-dot" aria-hidden="true"></span>
                            <span>{{ $agencyName }}</span>
                        </span>
                        <svg class="topbar-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" />
                        </svg>
                        <span class="topbar-page-title">@yield('breadcrumb', 'Dashboard')</span>
                    </div>
                </div>

                <div class="topbar-right">
                    <div class="topbar-date-chip">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                        </svg>
                        <span>{{ now()->translatedFormat('l, d M Y') }}</span>
                    </div>

                    <div class="user-profile">
                        <div class="user-avatar-wrap">
                            <span class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 2)) }}</span>
                            <span class="user-online-dot"></span>
                        </div>
                        <div class="user-meta">
                            <span class="user-name">{{ auth()->user()->name }}</span>
                            <span class="user-role">SPV Agency</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="content-area">
                @if(session('success'))
                <div class="alert-success-banner" role="status">
                    {{ session('success') }}
                </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>

</html>