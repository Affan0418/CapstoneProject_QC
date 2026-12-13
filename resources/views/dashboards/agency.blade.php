@extends('layouts.agency')

@section('title', 'Dashboard Agency')
@section('breadcrumb', 'Dashboard')

@section('content')
@php
$agencyName = auth()->user()->agency?->name ?? 'Agency Mitra';
$branchName = auth()->user()->agency?->branch?->name ?? 'Palembang';

$monthShort = [
'01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
'05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
'09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
];
$monthFull = [
'01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
'05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
'09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
];
$isAllPeriod = ($periode === 'all' || !preg_match('/^\d{4}-\d{2}$/', $periode));
$activeYear = $isAllPeriod ? now()->format('Y') : substr($periode, 0, 4);
$activeMonth = $isAllPeriod ? '' : substr($periode, 5, 2);
$periodDisplayLabel = $isAllPeriod
? 'Semua Periode'
: (($monthFull[$activeMonth] ?? $activeMonth) . ' ' . $activeYear);

$totalCallRecords = array_sum($callStatusData);
@endphp

{{-- Welcome Hero Banner (Selaras Branch Dashboard) --}}
<section class="agency-hero-banner" aria-label="Sambutan Dashboard Agency">
    <div class="hero-banner-left">
        <span class="hero-status-pill">
            <span class="hero-status-dot"></span>
            Monitoring QC &bull; {{ $agencyName }}
        </span>

        <h1 class="hero-welcome-title">Selamat Datang, {{ auth()->user()->name }}!</h1>
        <p class="hero-welcome-sub">
            Ringkasan pelanggan PS dan progres Quality Control <strong>{{ $agencyName }}</strong>.
        </p>

        <div class="hero-meta-strip">
            <span>Agency: <strong>{{ $agencyName }}</strong></span>
            <span class="hero-meta-dot">&bull;</span>
            <span>Cabang: <strong>{{ $branchName }}</strong></span>
            <span class="hero-meta-dot">&bull;</span>
            <span>Role: <strong>SPV Agency</strong></span>
        </div>
    </div>

    <div class="hero-banner-right">
        <form method="GET" action="{{ route('agency.dashboard') }}" id="monthFilterForm" class="custom-datepicker-wrap">
            <input type="hidden" name="periode" id="periodeHiddenInput" value="{{ $periode }}">

            <button type="button" class="dp-trigger-input {{ !$isAllPeriod ? 'has-value' : '' }}" id="mpTriggerBtn" aria-expanded="false">
                <span class="dp-trigger-text">{{ $periodDisplayLabel }}</span>
                <svg class="dp-trigger-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                    <rect x="3" y="4" width="18" height="18" rx="2.5" />
                    <line x1="16" y1="2" x2="16" y2="6" />
                    <line x1="8" y1="2" x2="8" y2="6" />
                    <line x1="3" y1="10" x2="21" y2="10" />
                </svg>
            </button>

            <div class="dp-popover-card" id="mpPopoverCard" hidden>
                <div class="dp-header">
                    <button type="button" class="dp-nav-btn" id="mpPrevYear" aria-label="Tahun sebelumnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polyline points="15 18 9 12 15 6" />
                        </svg>
                    </button>
                    <span
                        class="dp-month-year"
                        id="mpYearLabel"
                        data-year="{{ $activeYear }}"
                        data-active-year="{{ $activeYear }}"
                        data-active-month="{{ $activeMonth }}"
                        data-now-year="{{ now()->format('Y') }}"
                        data-now-month="{{ now()->format('m') }}">{{ $activeYear }}</span>
                    <button type="button" class="dp-nav-btn" id="mpNextYear" aria-label="Tahun berikutnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                    </button>
                </div>

                <div class="mp-months-grid">
                    @foreach($monthShort as $num => $label)
                    <button
                        type="button"
                        class="mp-month-btn {{ (!$isAllPeriod && $activeMonth === $num) ? 'is-selected' : '' }}"
                        data-month="{{ $num }}">
                        {{ $label }}
                    </button>
                    @endforeach
                </div>

                <div class="dp-footer">
                    <button type="button" class="dp-clear-btn" id="mpAllPeriodBtn">Semua Periode</button>
                    <button type="button" class="dp-today-btn" id="mpThisMonthBtn">Bulan Ini</button>
                </div>
            </div>
        </form>

        <div class="hero-visual-badge" aria-hidden="true">
            <div class="hero-bars-group">
                <span class="hbar hbar-1"></span>
                <span class="hbar hbar-2"></span>
                <span class="hbar hbar-3"></span>
            </div>
            <span class="hero-check-circle">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
            </span>
        </div>
    </div>
</section>

{{-- 4 Kartu KPI Interaktif dengan Gelombang Bawah --}}
<section class="kpi-grid" aria-label="Ringkasan KPI Agency">
    @foreach($cards as $card)
    <article
        class="card kpi-card kpi-card--interactive tone-{{ $card['tone'] }}"
        role="button"
        tabindex="0"
        data-kpi-key="{{ $card['key'] }}"
        data-sudah-qc-url="{{ \Illuminate\Support\Facades\Route::has('agency.customers.index') ? route('agency.customers.index', ['status' => 'sudah_qc']) : '' }}">
        <div class="kpi-header kpi-header--spread">
            <div class="kpi-header-left">
                <span class="kpi-icon icon-{{ $card['tone'] }}">
                    @if($card['icon'] === 'users')
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                    @elseif($card['icon'] === 'clock')
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="12" r="10" />
                        <polyline points="12 6 12 12 16 14" />
                    </svg>
                    @elseif($card['icon'] === 'check-circle')
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <polyline points="22 4 12 14.01 9 11.01" />
                    </svg>
                    @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6z" />
                        <path d="m8 12 3 3 5-6" />
                    </svg>
                    @endif
                </span>
                <h2 class="kpi-label">{{ $card['label'] }}</h2>
            </div>
            <span class="kpi-share-pill">{{ $card['badge'] }}</span>
        </div>
        <div class="kpi-value">{{ number_format($card['value'], 0, ',', '.') }}</div>
        <div class="kpi-foot-meta">
            <p class="kpi-sub">{{ $card['sub'] }}</p>
            <span class="kpi-hover-hint">{{ $card['action'] }} &rarr;</span>
        </div>

        <svg class="kpi-wave-svg" viewBox="0 0 260 28" preserveAspectRatio="none" aria-hidden="true">
            <path class="kpi-wave-fill" d="M0,22 C65,26 130,10 195,14 C225,16 245,10 260,7 L260,28 L0,28 Z" />
            <path class="kpi-wave-stroke" d="M0,22 C65,26 130,10 195,14 C225,16 245,10 260,7" fill="none" stroke-width="2.2" />
        </svg>
    </article>
    @endforeach
</section>

{{-- Baris Grafik Analitik Interaktif --}}
<section class="analytics-two-col" aria-label="Grafik Analitik QC">
    <article class="chart-card">
        <div class="card-head-row">
            <div class="section-head-accent">
                <h2 class="card-title">Tren Pelanggan PS vs. Selesai QC</h2>
                <p class="card-sub">{{ $trendSubtitle }}</p>
            </div>
            <div class="chart-controls-group">
                <div class="chart-legend-inline">
                    <span class="legend-dot-item"><i class="dot-ps"></i> PS</span>
                    <span class="legend-dot-item"><i class="dot-qc"></i> QC</span>
                </div>
                <div class="chart-type-switch" role="group" aria-label="Tipe Grafik">
                    <button type="button" class="chart-switch-btn is-active" data-chart-type="bar">Batang</button>
                    <button type="button" class="chart-switch-btn" data-chart-type="line">Garis</button>
                </div>
            </div>
        </div>
        <div class="chart-canvas-wrap">
            <canvas
                id="psVsQcTrendChart"
                data-labels="{{ json_encode($trendLabels) }}"
                data-ps="{{ json_encode($trendPsData) }}"
                data-qc="{{ json_encode($trendQcData) }}"></canvas>
        </div>
    </article>

    <article class="chart-card">
        <div class="card-head-row">
            <div class="section-head-accent">
                <h2 class="card-title">Status Koneksi Panggilan</h2>
                <p class="card-sub">Arahkan kursor atau klik item untuk melihat porsi koneksi.</p>
            </div>
            <span class="kpi-share-pill">{{ $totalCallRecords }} Panggilan</span>
        </div>

        @if($totalCallRecords > 0)
        <div class="donut-layout-wrap">
            <div class="chart-canvas-wrap--donut">
                <canvas
                    id="callStatusDonutChart"
                    data-labels="{{ json_encode($callStatusLabels) }}"
                    data-values="{{ json_encode($callStatusData) }}"></canvas>
                <div class="donut-center-stat" id="donutCenterStat">
                    <strong id="donutCenterValue">{{ $totalCallRecords }}</strong>
                    <span id="donutCenterLabel">Total Call</span>
                </div>
            </div>
            <ul class="donut-legend-list" id="callStatusLegend"></ul>
        </div>
        @else
        <div class="chart-empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z" />
            </svg>
            <strong>Belum Ada Riwayat Panggilan</strong>
            <span>Grafik distribusi koneksi akan muncul otomatis setelah hasil QC pertama disimpan.</span>
        </div>
        @endif
    </article>
</section>

{{-- Dua Kolom Tabel Operasional dengan Cross-Filter --}}
<div class="agency-two-col" id="worklistSection">
    <section class="table-card">
        <div class="card-head-row">
            <div class="section-head-accent">
                <h2 class="card-title">Daftar Kerja Panggilan QC</h2>
                <p class="card-sub">Klik nama pelanggan untuk pratinjau paket, atau klik nama SF di kanan untuk menyaring.</p>
            </div>
            @if(\Illuminate\Support\Facades\Route::has('agency.customers.index'))
            <a href="{{ route('agency.customers.index') }}" class="btn-outline-sm">Lihat Semua</a>
            @endif
        </div>

        <div class="worklist-toolbar">
            <div class="card-mini-tabs" role="tablist">
                <button type="button" class="mini-tab-btn is-active" data-tab-target="tabPendingList">
                    Belum QC <span class="mini-tab-count" id="pendingCountBadge">{{ $pendingCustomers->count() }}</span>
                </button>
                <button type="button" class="mini-tab-btn" data-tab-target="tabFollowUpList">
                    Perlu Diedukasi / Follow Up <span class="mini-tab-count" id="followUpCountBadge">{{ $followUpCustomers->count() }}</span>
                </button>
            </div>

            <div class="mini-search-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input
                    type="text"
                    id="worklistSearchInput"
                    placeholder="Filter cepat nama / HP / SF..."
                    autocomplete="off">
            </div>
        </div>

        <div class="active-filter-bar" id="activeSfFilterBar" hidden>
            <span>Menampilkan pelanggan milik SF: <strong id="activeSfFilterName">-</strong></span>
            <button type="button" id="clearSfFilterBtn" aria-label="Hapus filter SF">Hapus Filter &times;</button>
        </div>

        <div class="table-responsive" id="tabPendingList">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pelanggan & MSISDN</th>
                        <th>Sales Force</th>
                        <th>Tgl PS</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="pendingTableBody">
                    @forelse($pendingCustomers as $cust)
                    @php
                    $sfLabel = $cust->sales_name ?: 'Tanpa SF';
                    $psFormatted = $cust->ps_date ? \Carbon\Carbon::parse($cust->ps_date)->format('d M Y') : '-';
                    $hargaFormatted = isset($cust->harga_paket) && $cust->harga_paket !== null
                    ? 'Rp ' . number_format((float) $cust->harga_paket, 0, ',', '.')
                    : '-';
                    @endphp
                    <tr
                        class="worklist-row"
                        data-sf="{{ mb_strtolower($sfLabel) }}"
                        data-search="{{ mb_strtolower($cust->name . ' ' . $cust->msisdn . ' ' . $sfLabel) }}">
                        <td>
                            <button
                                type="button"
                                class="cell-primary-btn js-open-drawer"
                                data-name="{{ $cust->name }}"
                                data-msisdn="{{ $cust->msisdn ?? '-' }}"
                                data-sid="{{ $cust->service_id ?? '-' }}"
                                data-paket="{{ $cust->paket ?? '-' }}"
                                data-harga="{{ $hargaFormatted }}"
                                data-ps="{{ $psFormatted }}"
                                data-sf="{{ $sfLabel }}"
                                data-alamat="{{ $cust->alamat_pemasangan ?? '-' }}"
                                data-notes="{{ $cust->notes ?? '' }}"
                                data-qc-url="{{ route('agency.customers.qc.edit', $cust->id) }}">
                                {{ $cust->name }}
                            </button>
                            <div class="msisdn-copy-row">
                                <span class="cell-secondary">{{ $cust->msisdn }}</span>
                                @if(!empty($cust->msisdn))
                                <button type="button" class="btn-copy-msisdn" data-copy="{{ $cust->msisdn }}" title="Salin nomor HP">
                                    Salin
                                </button>
                                @endif
                            </div>
                        </td>
                        <td>{{ $sfLabel }}</td>
                        <td>{{ $psFormatted }}</td>
                        <td class="text-right">
                            <a href="{{ route('agency.customers.qc.edit', $cust->id) }}" class="btn-qc-action">
                                Input QC
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr class="static-empty-row">
                        <td colspan="4" class="empty-state-cell">
                            Semua pelanggan pada periode ini sudah selesai di-QC.
                        </td>
                    </tr>
                    @endforelse
                    <tr id="pendingFilterEmptyRow" hidden>
                        <td colspan="4" class="empty-state-cell">
                            Tidak ada pelanggan dalam antrean yang cocok dengan filter aktif.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-responsive" id="tabFollowUpList" hidden>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pelanggan & MSISDN</th>
                        <th>Sales Force</th>
                        <th>Keterangan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="followUpTableBody">
                    @forelse($followUpCustomers as $item)
                    @php
                    $sfLabel = $item->sales_name ?: 'Tanpa SF';
                    $psFormatted = $item->ps_date ? \Carbon\Carbon::parse($item->ps_date)->format('d M Y') : '-';
                    $hargaFormatted = isset($item->harga_paket) && $item->harga_paket !== null
                    ? 'Rp ' . number_format((float) $item->harga_paket, 0, ',', '.')
                    : '-';
                    @endphp
                    <tr
                        class="worklist-row"
                        data-sf="{{ mb_strtolower($sfLabel) }}"
                        data-search="{{ mb_strtolower($item->name . ' ' . $item->msisdn . ' ' . $sfLabel) }}">
                        <td>
                            <button
                                type="button"
                                class="cell-primary-btn js-open-drawer"
                                data-name="{{ $item->name }}"
                                data-msisdn="{{ $item->msisdn ?? '-' }}"
                                data-sid="{{ $item->service_id ?? '-' }}"
                                data-paket="{{ $item->paket ?? '-' }}"
                                data-harga="{{ $hargaFormatted }}"
                                data-ps="{{ $psFormatted }}"
                                data-sf="{{ $sfLabel }}"
                                data-alamat="{{ $item->alamat_pemasangan ?? '-' }}"
                                data-notes="{{ $item->notes ?? '' }}"
                                data-qc-url="{{ route('agency.customers.qc.edit', $item->id) }}">
                                {{ $item->name }}
                            </button>
                            <div class="msisdn-copy-row">
                                <span class="cell-secondary">{{ $item->msisdn }}</span>
                                @if(!empty($item->msisdn))
                                <button type="button" class="btn-copy-msisdn" data-copy="{{ $item->msisdn }}" title="Salin nomor HP">
                                    Salin
                                </button>
                                @endif
                            </div>
                        </td>
                        <td>{{ $sfLabel }}</td>
                        <td>
                            <span class="badge-edukasi">{{ $item->pemahaman_billing ?? $item->hasil_close_call }}</span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('agency.customers.qc.edit', $item->id) }}" class="btn-outline-sm">
                                Update QC
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr class="static-empty-row">
                        <td colspan="4" class="empty-state-cell">
                            Tidak ada pelanggan yang memerlukan edukasi atau follow up ulang.
                        </td>
                    </tr>
                    @endforelse
                    <tr id="followUpFilterEmptyRow" hidden>
                        <td colspan="4" class="empty-state-cell">
                            Tidak ada pelanggan tindak lanjut yang cocok dengan filter aktif.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="table-card">
        <div class="card-head-row">
            <div class="section-head-accent">
                <h2 class="card-title">Performa Tim Sales Force</h2>
                <p class="card-sub">Klik baris SF untuk menyaring antrean pelanggan di sebelah kiri.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="sfPerformanceTable">
                <thead>
                    <tr>
                        <th>Nama Sales Force</th>
                        <th class="text-center">Total PS</th>
                        <th class="text-center">Sudah QC</th>
                        <th class="text-center">Paham</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salesPerformance as $sf)
                    @php
                    $sfPct = $sf->total_ps > 0 ? round(($sf->sudah_qc / $sf->total_ps) * 100) : 0;
                    @endphp
                    <tr
                        class="sf-selectable-row"
                        data-sf-filter="{{ mb_strtolower($sf->name) }}"
                        data-sf-display="{{ $sf->name }}"
                        title="Klik untuk menyaring pelanggan milik {{ $sf->name }}">
                        <td>
                            <strong class="cell-primary">{{ $sf->name }}</strong>
                            <div class="mini-progress-track">
                                <div class="mini-progress-fill js-bar" data-width="{{ $sfPct }}"></div>
                            </div>
                        </td>
                        <td class="text-center">{{ $sf->total_ps }}</td>
                        <td class="text-center">{{ $sf->sudah_qc }} <small class="muted-pct">({{ $sfPct }}%)</small></td>
                        <td class="text-center">
                            <span class="badge-paham">{{ (int) $sf->paham }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="empty-state-cell">Belum ada data Sales Force pada Agency ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- Slide-Over Quick Preview Drawer --}}
<div class="drawer-backdrop" id="customerDrawerBackdrop" hidden></div>
<aside class="customer-drawer" id="customerDrawer" aria-hidden="true">
    <div class="drawer-header">
        <div>
            <span class="profile-card-badge">Pratinjau Pelanggan PS</span>
            <h3 id="drawerCustName">-</h3>
        </div>
        <button type="button" class="qc-modal-close" id="closeDrawerBtn" aria-label="Tutup">&times;</button>
    </div>

    <div class="drawer-body">
        <div class="drawer-phone-card">
            <div>
                <small>Nomor HP Utama</small>
                <strong id="drawerCustMsisdn">-</strong>
            </div>
            <button type="button" class="btn-outline-sm" id="drawerCopyPhoneBtn">Salin Nomor</button>
        </div>

        <dl class="profile-meta-list">
            <div>
                <dt>Service ID</dt>
                <dd id="drawerCustSid">-</dd>
            </div>
            <div>
                <dt>Paket & Harga Bulanan</dt>
                <dd id="drawerCustPaket">-</dd>
            </div>
            <div>
                <dt>Tanggal PS</dt>
                <dd id="drawerCustPs">-</dd>
            </div>
            <div>
                <dt>Sales Force</dt>
                <dd id="drawerCustSf">-</dd>
            </div>
            <div>
                <dt>Alamat Pemasangan</dt>
                <dd id="drawerCustAlamat">-</dd>
            </div>
            <div>
                <dt>Catatan Terakhir</dt>
                <dd id="drawerCustNotes">-</dd>
            </div>
        </dl>
    </div>

    <div class="drawer-footer">
        <button type="button" class="btn-secondary" id="cancelDrawerBtn">Tutup</button>
        <a href="#" class="btn-primary-red" id="drawerQcLink">Mulai Input Checklist QC &rarr;</a>
    </div>
</aside>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    // 1. Progress bar SF
    document.querySelectorAll('.js-bar[data-width]').forEach((el) => {
        el.style.width = `${el.dataset.width}%`;
    });

    // 2. State Management untuk Tab, Pencarian, dan Cross-Filter SF
    let activeSfKey = '';
    let activeSfDisplay = '';

    function switchWorklistTab(targetId) {
        document.querySelectorAll('.mini-tab-btn').forEach((b) => {
            b.classList.toggle('is-active', b.dataset.tabTarget === targetId);
        });
        ['tabPendingList', 'tabFollowUpList'].forEach((id) => {
            const panel = document.getElementById(id);
            if (panel) panel.hidden = (id !== targetId);
        });
    }

    function applyWorklistFilters() {
        const searchInput = document.getElementById('worklistSearchInput');
        const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();

        const filterBar = document.getElementById('activeSfFilterBar');
        const filterNameEl = document.getElementById('activeSfFilterName');
        if (filterBar && filterNameEl) {
            filterBar.hidden = activeSfKey === '';
            filterNameEl.textContent = activeSfDisplay;
        }

        document.querySelectorAll('.sf-selectable-row').forEach((row) => {
            row.classList.toggle('is-selected-sf', activeSfKey !== '' && row.dataset.sfFilter === activeSfKey);
        });

        [{
                bodyId: 'pendingTableBody',
                badgeId: 'pendingCountBadge',
                emptyId: 'pendingFilterEmptyRow'
            },
            {
                bodyId: 'followUpTableBody',
                badgeId: 'followUpCountBadge',
                emptyId: 'followUpFilterEmptyRow'
            }
        ].forEach(({
            bodyId,
            badgeId,
            emptyId
        }) => {
            const tbody = document.getElementById(bodyId);
            if (!tbody) return;

            const rows = tbody.querySelectorAll('tr.worklist-row');
            let visibleCount = 0;

            rows.forEach((row) => {
                const matchSf = !activeSfKey || row.dataset.sf === activeSfKey;
                const matchKeyword = !keyword || row.dataset.search.includes(keyword);
                const show = matchSf && matchKeyword;
                row.hidden = !show;
                if (show) visibleCount += 1;
            });

            const badge = document.getElementById(badgeId);
            if (badge) badge.textContent = visibleCount;

            const emptyRow = document.getElementById(emptyId);
            if (emptyRow) {
                emptyRow.hidden = !(rows.length > 0 && visibleCount === 0);
            }
        });
    }

    document.querySelectorAll('.mini-tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => switchWorklistTab(btn.dataset.tabTarget));
    });

    const searchInputEl = document.getElementById('worklistSearchInput');
    if (searchInputEl) {
        searchInputEl.addEventListener('input', applyWorklistFilters);
    }

    document.querySelectorAll('.sf-selectable-row').forEach((row) => {
        row.addEventListener('click', () => {
            const clickedKey = row.dataset.sfFilter;
            if (activeSfKey === clickedKey) {
                activeSfKey = '';
                activeSfDisplay = '';
            } else {
                activeSfKey = clickedKey;
                activeSfDisplay = row.dataset.sfDisplay;
            }
            applyWorklistFilters();
        });
    });

    const clearSfBtn = document.getElementById('clearSfFilterBtn');
    if (clearSfBtn) {
        clearSfBtn.addEventListener('click', () => {
            activeSfKey = '';
            activeSfDisplay = '';
            applyWorklistFilters();
        });
    }

    // 3. Interaksi Kartu KPI
    document.querySelectorAll('.kpi-card--interactive').forEach((card) => {
        function handleKpiActivate() {
            const key = card.dataset.kpiKey;
            const worklist = document.getElementById('worklistSection');

            if (key === 'sudah_qc' && card.dataset.sudahQcUrl) {
                window.location.href = card.dataset.sudahQcUrl;
                return;
            }

            if (key === 'total') {
                activeSfKey = '';
                activeSfDisplay = '';
                if (searchInputEl) searchInputEl.value = '';
                applyWorklistFilters();
                switchWorklistTab('tabPendingList');
            } else if (key === 'belum_qc') {
                switchWorklistTab('tabPendingList');
            } else if (key === 'paham') {
                switchWorklistTab('tabFollowUpList');
            }

            if (worklist) {
                worklist.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }

        card.addEventListener('click', handleKpiActivate);
        card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handleKpiActivate();
            }
        });
    });

    // 4. Salin Nomor HP Sekali Klik
    function copyTextWithFeedback(text, buttonEl, defaultLabel) {
        if (!text || text === '-') return;
        navigator.clipboard?.writeText(text).then(() => {
            buttonEl.textContent = 'Tersalin!';
            buttonEl.classList.add('is-copied');
            setTimeout(() => {
                buttonEl.textContent = defaultLabel;
                buttonEl.classList.remove('is-copied');
            }, 1400);
        });
    }

    document.querySelectorAll('.btn-copy-msisdn').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            copyTextWithFeedback(btn.dataset.copy, btn, 'Salin');
        });
    });

    // 5. Slide-Over Customer Preview Drawer
    (function() {
        const drawer = document.getElementById('customerDrawer');
        const backdrop = document.getElementById('customerDrawerBackdrop');
        const copyPhoneBtn = document.getElementById('drawerCopyPhoneBtn');
        let currentDrawerPhone = '';

        if (!drawer || !backdrop) return;

        function openDrawer(trigger) {
            currentDrawerPhone = trigger.dataset.msisdn || '-';
            document.getElementById('drawerCustName').textContent = trigger.dataset.name || '-';
            document.getElementById('drawerCustMsisdn').textContent = currentDrawerPhone;
            document.getElementById('drawerCustSid').textContent = trigger.dataset.sid || '-';
            document.getElementById('drawerCustPaket').textContent = `${trigger.dataset.paket || '-'} (${trigger.dataset.harga || '-'})`;
            document.getElementById('drawerCustPs').textContent = trigger.dataset.ps || '-';
            document.getElementById('drawerCustSf').textContent = trigger.dataset.sf || '-';
            document.getElementById('drawerCustAlamat').textContent = trigger.dataset.alamat || '-';
            document.getElementById('drawerCustNotes').textContent = trigger.dataset.notes || 'Belum ada catatan sebelumnya.';
            document.getElementById('drawerQcLink').href = trigger.dataset.qcUrl || '#';

            backdrop.hidden = false;
            drawer.classList.add('is-open');
            drawer.setAttribute('aria-hidden', 'false');
        }

        function closeDrawer() {
            drawer.classList.remove('is-open');
            drawer.setAttribute('aria-hidden', 'true');
            backdrop.hidden = true;
        }

        document.querySelectorAll('.js-open-drawer').forEach((btn) => {
            btn.addEventListener('click', () => openDrawer(btn));
        });

        document.getElementById('closeDrawerBtn')?.addEventListener('click', closeDrawer);
        document.getElementById('cancelDrawerBtn')?.addEventListener('click', closeDrawer);
        backdrop.addEventListener('click', closeDrawer);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && drawer.classList.contains('is-open')) closeDrawer();
        });

        copyPhoneBtn?.addEventListener('click', () => {
            copyTextWithFeedback(currentDrawerPhone, copyPhoneBtn, 'Salin Nomor');
        });
    })();

    // 6. Monthly Picker Popover
    (function() {
        const wrap = document.querySelector('.custom-datepicker-wrap');
        const triggerBtn = document.getElementById('mpTriggerBtn');
        const popover = document.getElementById('mpPopoverCard');
        const form = document.getElementById('monthFilterForm');
        const hiddenInput = document.getElementById('periodeHiddenInput');
        const yearLabel = document.getElementById('mpYearLabel');
        const monthButtons = document.querySelectorAll('.mp-month-btn');

        if (!wrap || !triggerBtn || !popover || !yearLabel) return;

        let viewYear = parseInt(yearLabel.dataset.year, 10);
        const activeYear = yearLabel.dataset.activeYear;
        const activeMonth = yearLabel.dataset.activeMonth;
        const nowYear = yearLabel.dataset.nowYear;
        const nowMonth = yearLabel.dataset.nowMonth;

        function syncMonthState() {
            yearLabel.textContent = viewYear;
            monthButtons.forEach((btn) => {
                const m = btn.dataset.month;
                const isSelected = activeMonth !== '' && String(viewYear) === activeYear && m === activeMonth;
                const isCurrent = String(viewYear) === nowYear && m === nowMonth;
                btn.classList.toggle('is-selected', isSelected);
                btn.classList.toggle('is-current', isCurrent && !isSelected);
            });
        }

        triggerBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = popover.hidden;
            popover.hidden = !willOpen;
            triggerBtn.setAttribute('aria-expanded', String(willOpen));
            if (willOpen) syncMonthState();
        });

        document.getElementById('mpPrevYear').addEventListener('click', (e) => {
            e.stopPropagation();
            viewYear -= 1;
            syncMonthState();
        });

        document.getElementById('mpNextYear').addEventListener('click', (e) => {
            e.stopPropagation();
            viewYear += 1;
            syncMonthState();
        });

        monthButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                hiddenInput.value = `${viewYear}-${btn.dataset.month}`;
                form.submit();
            });
        });

        document.getElementById('mpAllPeriodBtn').addEventListener('click', () => {
            hiddenInput.value = 'all';
            form.submit();
        });

        document.getElementById('mpThisMonthBtn').addEventListener('click', () => {
            hiddenInput.value = `${nowYear}-${nowMonth}`;
            form.submit();
        });

        document.addEventListener('click', (e) => {
            if (!wrap.contains(e.target)) {
                popover.hidden = true;
                triggerBtn.setAttribute('aria-expanded', 'false');
            }
        });

        syncMonthState();
    })();

    // 7. Grafik Interaktif Chart.js
    (function() {
        if (typeof Chart === 'undefined') return;

        Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, -apple-system, sans-serif";
        Chart.defaults.color = '#64748b';

        const trendCanvas = document.getElementById('psVsQcTrendChart');
        if (trendCanvas) {
            const trendLabels = JSON.parse(trendCanvas.dataset.labels || '[]');
            const trendPsData = JSON.parse(trendCanvas.dataset.ps || '[]');
            const trendQcData = JSON.parse(trendCanvas.dataset.qc || '[]');
            let trendChartInstance = null;

            function renderTrendChart(chartType) {
                if (trendChartInstance) trendChartInstance.destroy();
                const isLine = chartType === 'line';

                trendChartInstance = new Chart(trendCanvas, {
                    type: chartType,
                    data: {
                        labels: trendLabels,
                        datasets: [{
                                label: 'Pelanggan PS',
                                data: trendPsData,
                                backgroundColor: isLine ? 'rgba(225, 29, 46, 0.14)' : 'rgba(225, 29, 46, 0.85)',
                                borderColor: '#e11d2e',
                                borderWidth: isLine ? 2.5 : 0,
                                fill: isLine,
                                tension: 0.35,
                                pointRadius: isLine ? 3.5 : 0,
                                pointHoverRadius: 5,
                                borderRadius: 6,
                                maxBarThickness: 22,
                            },
                            {
                                label: 'Selesai QC',
                                data: trendQcData,
                                backgroundColor: isLine ? 'rgba(37, 99, 235, 0.14)' : 'rgba(37, 99, 235, 0.85)',
                                borderColor: '#2563eb',
                                borderWidth: isLine ? 2.5 : 0,
                                fill: isLine,
                                tension: 0.35,
                                pointRadius: isLine ? 3.5 : 0,
                                pointHoverRadius: 5,
                                borderRadius: 6,
                                maxBarThickness: 22,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 10,
                                cornerRadius: 10,
                            }
                        },
                        scales: {
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    maxRotation: 0,
                                    autoSkip: true,
                                    maxTicksLimit: 12,
                                    font: {
                                        size: 11,
                                        weight: '600'
                                    }
                                }
                            },
                            y: {
                                beginAtZero: true,
                                border: {
                                    display: false
                                },
                                grid: {
                                    color: '#f1f5f9'
                                },
                                ticks: {
                                    precision: 0,
                                    font: {
                                        size: 11
                                    }
                                }
                            }
                        }
                    }
                });
            }

            renderTrendChart('bar');

            document.querySelectorAll('.chart-switch-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.chart-switch-btn').forEach((b) => b.classList.remove('is-active'));
                    btn.classList.add('is-active');
                    renderTrendChart(btn.dataset.chartType);
                });
            });
        }

        const donutCanvas = document.getElementById('callStatusDonutChart');
        if (donutCanvas) {
            const statusLabels = JSON.parse(donutCanvas.dataset.labels || '[]');
            const statusData = JSON.parse(donutCanvas.dataset.values || '[]');
            const totalCalls = statusData.reduce((acc, n) => acc + n, 0);
            const centerValEl = document.getElementById('donutCenterValue');
            const centerLblEl = document.getElementById('donutCenterLabel');

            const colorPalette = ['#16a34a', '#f59e0b', '#e11d2e', '#2563eb', '#64748b'];

            function setDonutCenter(idx) {
                if (!centerValEl || !centerLblEl) return;
                if (idx === null || idx === undefined) {
                    centerValEl.textContent = totalCalls;
                    centerLblEl.textContent = 'Total Call';
                } else {
                    const count = statusData[idx];
                    const pct = totalCalls > 0 ? Math.round((count / totalCalls) * 100) : 0;
                    centerValEl.textContent = `${pct}%`;
                    centerLblEl.textContent = statusLabels[idx];
                }
            }

            const donutChart = new Chart(donutCanvas, {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusData,
                        backgroundColor: statusLabels.map((_, idx) => colorPalette[idx % colorPalette.length]),
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 5,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    onHover: (_, elements) => {
                        setDonutCenter(elements.length ? elements[0].index : null);
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 10,
                        }
                    }
                }
            });

            const legendContainer = document.getElementById('callStatusLegend');
            if (legendContainer) {
                statusLabels.forEach((label, idx) => {
                    const count = statusData[idx];
                    const pct = totalCalls > 0 ? Math.round((count / totalCalls) * 100) : 0;
                    const color = colorPalette[idx % colorPalette.length];

                    const li = document.createElement('li');
                    li.className = 'donut-legend-interactive';
                    li.innerHTML = `
                        <span class="donut-legend-left">
                            <i style="background:${color}"></i>
                            <span>${label}</span>
                        </span>
                        <strong>${count} <small>(${pct}%)</small></strong>
                    `;

                    li.addEventListener('mouseenter', () => {
                        setDonutCenter(idx);
                        donutChart.setActiveElements([{
                            datasetIndex: 0,
                            index: idx
                        }]);
                        donutChart.update();
                    });
                    li.addEventListener('mouseleave', () => {
                        setDonutCenter(null);
                        donutChart.setActiveElements([]);
                        donutChart.update();
                    });

                    legendContainer.appendChild(li);
                });
            }
        }
    })();
</script>
@endsection