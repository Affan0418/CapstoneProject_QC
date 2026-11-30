<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard Branch') | QC Monitoring</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/branch-dashboard.css') }}?v=branch-polished-3">
    @stack('styles')
</head>

<body>
    @php
    $branchLabel = auth()->user()->branch?->name ?? 'Branch';
    $customerMenu = [
    [
    'label' => 'Data Pelanggan',
    'route' => 'branch.customers.index',
    'active_patterns' => ['branch.customers.index', 'branch.customers.show', 'branch.customers.edit'],
    'icon' => 'grid',
    ],
    [
    'label' => 'Tambah Pelanggan',
    'route' => 'branch.customers.create',
    'active_patterns' => ['branch.customers.create'],
    'icon' => 'plus',
    ],
    [
    'label' => 'Import Excel',
    'route' => 'branch.customers.import',
    'active_patterns' => ['branch.customers.import*'],
    'icon' => 'file',
    ],
    ];
    @endphp

    <svg xmlns="http://www.w3.org/2000/svg" class="svg-defs" aria-hidden="true">
        <defs>
            <symbol id="icon-home" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z" />
            </symbol>
            <symbol id="icon-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="9" cy="8" r="3" />
                <path d="M3 21v-3a6 6 0 0 1 12 0v3M17 5a3 3 0 0 1 0 6M21 21v-3a6 6 0 0 0-4-5.65" />
            </symbol>
            <symbol id="icon-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9" />
                <path d="m8 12 3 3 6-7" />
            </symbol>
            <symbol id="icon-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 7v5l3 2" />
            </symbol>
            <symbol id="icon-phone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 16.9v3a2 2 0 0 1-2.2 2A20 20 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3l2 5-2 2a16 16 0 0 0 8 8l2-2z" />
            </symbol>
            <symbol id="icon-grid" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7" rx="1" />
                <rect x="14" y="3" width="7" height="7" rx="1" />
                <rect x="3" y="14" width="7" height="7" rx="1" />
                <rect x="14" y="14" width="7" height="7" rx="1" />
            </symbol>
            <symbol id="icon-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="9" cy="7" r="3" />
                <path d="M3 21v-3a6 6 0 0 1 11-3M19 14v8M15 18h8" />
            </symbol>
            <symbol id="icon-file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h6" />
            </symbol>
            <symbol id="icon-refresh" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 7a9 9 0 0 0-15-1L2 9M2 3v6h6M4 17a9 9 0 0 0 15 1l3-3M22 21v-6h-6" />
            </symbol>
            <symbol id="icon-logout" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 3H4v18h5M10 12h12m-4-4 4 4-4 4" />
            </symbol>
            <symbol id="icon-menu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 6h18M3 12h18M3 18h18" />
            </symbol>
            <symbol id="icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6z" />
                <path d="m8 12 3 3 5-6" />
            </symbol>
            <symbol id="icon-chart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 3v18h18M8 17v-5M13 17V8M18 17V5" />
            </symbol>
        </defs>
    </svg>

    <div class="app-shell">
        <button class="sidebar-overlay" id="sidebar-overlay" aria-label="Tutup navigasi" hidden></button>
        <aside class="sidebar" id="branch-sidebar" aria-label="Navigasi utama">
            <a href="{{ route('branch.dashboard') }}" class="sidebar-brand">
                <span class="brand-logo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6z" />
                        <path d="m8 12 3 3 5-6" />
                    </svg>
                </span>
                <span>
                    <span class="brand-title">QC Monitoring</span>
                    <span class="brand-subtitle">Workspace Branch</span>
                </span>
            </a>

            <div class="sidebar-section-label">Menu Utama</div>
            <nav class="sidebar-nav" aria-label="Navigasi Branch">
                <a href="{{ route('branch.dashboard') }}" class="nav-item {{ request()->routeIs('branch.dashboard') ? 'active' : '' }}" @if(request()->routeIs('branch.dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                @foreach($customerMenu as $item)
                @php
                $isActive = request()->routeIs(...$item['active_patterns']);
                @endphp
                @if(\Illuminate\Support\Facades\Route::has($item['route']))
                <a href="{{ route($item['route']) }}" class="nav-item {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                    <svg aria-hidden="true">
                        <use href="#icon-{{ $item['icon'] }}"></use>
                    </svg>
                    <span>{{ $item['label'] }}</span>
                </a>
                @else
                <span class="nav-item nav-disabled" aria-disabled="true">
                    <svg aria-hidden="true">
                        <use href="#icon-{{ $item['icon'] }}"></use>
                    </svg>
                    <span>{{ $item['label'] }}</span>
                    <small>Segera</small>
                </span>
                @endif
                @endforeach
            </nav>

            <div class="sidebar-branch-card" aria-label="Informasi cabang aktif">
                <span class="sidebar-branch-label">Cabang Aktif</span>
                <strong class="sidebar-branch-name">{{ $branchLabel }}</strong>
            </div>

            <div class="sidebar-footer-wave">
                <svg class="sidebar-wave-bg" viewBox="0 0 240 90" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 45 C 70 15, 160 75, 240 30 L 240 90 L 0 90 Z" fill="#ffe4e6" />
                    <path d="M0 62 C 85 40, 155 85, 240 52 L 240 90 L 0 90 Z" fill="#fecdd3" opacity="0.55" />
                </svg>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 3H4v18h5M10 12h12m-4-4 4 4-4 4" />
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="main-wrapper">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" id="sidebar-toggle" aria-controls="branch-sidebar" aria-expanded="false" aria-label="Buka navigasi">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 6h18M3 12h18M3 18h18" />
                        </svg>
                    </button>

                    <div class="topbar-context-group">
                        <span class="region-pill">
                            <span class="region-pill-dot" aria-hidden="true"></span>
                            <span>{{ $branchLabel }}</span>
                        </span>

                        @hasSection('breadcrumb')
                        <svg class="topbar-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" />
                        </svg>
                        <span class="topbar-page-title">@yield('breadcrumb')</span>
                        @endif
                    </div>
                </div>

                <div class="topbar-right">
                    <div class="topbar-date-chip" aria-label="Tanggal hari ini">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                        </svg>
                        <span>{{ now()->translatedFormat('l, d M Y') }}</span>
                    </div>

                    <div class="user-profile">
                        <div class="user-avatar-wrap">
                            <span class="user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 2)) }}</span>
                            <span class="user-online-dot" aria-hidden="true"></span>
                        </div>
                        <div class="user-meta">
                            <span class="user-name">{{ auth()->user()->name }}</span>
                            <span class="user-role">Admin Branch</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="content-container">
                @if(session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                @endif
                @if($errors->any() && !request()->routeIs('branch.customers.create', 'branch.customers.edit'))
                <div class="alert alert-danger" role="alert">
                    <p>Periksa kembali data berikut:</p>
                    <ul>
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @yield('content')

                <footer class="page-footer">QC Monitoring System · Workspace Branch · {{ $branchLabel }}</footer>
            </main>
        </div>
    </div>

    <script>
        (() => {
            const toggle = document.getElementById('sidebar-toggle');
            const sidebar = document.getElementById('branch-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const setOpen = (open) => {
                sidebar.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', String(open));
                overlay.hidden = !open;
            };
            toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
            overlay.addEventListener('click', () => setOpen(false));
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    setOpen(false);
                    toggle.focus();
                }
            });
            window.matchMedia('(max-width: 768px)').addEventListener('change', () => setOpen(false));
        })();
    </script>
    @stack('scripts')
</body>

</html>