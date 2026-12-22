@extends('layouts.workspace')

@section('title', 'Dashboard Branch — QC Monitoring')
@section('breadcrumb', 'Dashboard')

@section('content')
    @php
        use Illuminate\Support\Facades\Route;

        $user = auth()->user();
        $userName = $user->name ?? 'Admin Branch';
        $branchName = data_get($user, 'branch.name') ?? ($branch->name ?? session('branch_name') ?? 'Palembang');

        $total = (int) ($totalPelanggan ?? $totalCustomers ?? data_get($stats ?? null, 'total', 0));
        $selesai = (int) ($qcSelesai ?? $sudahQc ?? $completedQc ?? data_get($stats ?? null, 'sudah_qc', 0));
        $inProgress = (int) ($qcInProgress ?? $inProgressQc ?? data_get($stats ?? null, 'in_progress', 0));
        $belum = (int) ($belumQc ?? $belumDihubungi ?? $pendingQc ?? max(0, $total - $selesai - $inProgress));

        $pctSelesai = $total > 0 ? (int) round(($selesai / $total) * 100) : 0;
        $pctInProgress = $total > 0 ? (int) round(($inProgress / $total) * 100) : 0;
        $pctBelum = $total > 0 ? (int) round(($belum / $total) * 100) : 0;

        $connected = (int) ($connectedCalls ?? $connected ?? data_get($callStats ?? null, 'connected', 0));
        $notConnected = (int) ($notConnectedCalls ?? $notConnected ?? data_get($callStats ?? null, 'not_connected', 0));

        $agencyList = collect($agencyStats ?? $agencyPerformance ?? $agencies ?? []);
        $salesList = collect($salesStats ?? $salesPerformance ?? []);

        $completeStop = $pctSelesai;
        $processedStop = min(100, $pctSelesai + $pctInProgress);

        $customersIndexUrl = Route::has('branch.customers.index') ? route('branch.customers.index') : '#';
        $customersCreateUrl = Route::has('branch.customers.create') ? route('branch.customers.create') : '#';

        $importRouteName = collect(['branch.customers.import', 'branch.customers.import.form', 'branch.import.index', 'branch.import'])
            ->first(fn($r) => Route::has($r));
        $exportRouteName = collect(['branch.customers.export', 'branch.export.index', 'branch.export'])
            ->first(fn($r) => Route::has($r));

        $importUrl = $importRouteName ? route($importRouteName) : '#';
        $exportUrl = $exportRouteName ? route($exportRouteName) : '#';
    @endphp

    {{-- 1. HERO BANNER --}}
    <section class="hero-banner dash-hero-refined">
        <div class="hero-content">
            <div class="hero-badge-row">
                <span class="live-dot"></span>
                <span>Monitoring QC &bull; {{ $branchName }}</span>
            </div>
            <h1>Selamat Datang, {{ $userName }}!</h1>
            <p>Ringkasan pelanggan PS dan progres Quality Control <strong>{{ $branchName }}</strong>.</p>
            <div class="dash-hero-meta">
                <span>Cabang: <strong>{{ $branchName }}</strong></span>
                <span class="dash-meta-dot">&bull;</span>
                <span>Cakupan: <strong>Seluruh Pelanggan PS</strong></span>
                <span class="dash-meta-dot">&bull;</span>
                <span>Role: <strong>Monitoring Branch</strong></span>
            </div>
        </div>

        <div class="hero-actions-right">
            <div class="hero-graphic-card" aria-hidden="true">
                <span class="bar b1"></span>
                <span class="bar b2"></span>
                <span class="bar b3"></span>
                <span class="shield-badge">&#10003;</span>
            </div>
        </div>
    </section>

    {{-- 2. 4 KARTU KPI (UKURAN & IKON 100% SAMA DENGAN REGION & AGENCY) --}}
    <section class="kpi-grid">
        <article class="card kpi-card interactive-card kpi-card--clickable tone-red">
            <a href="{{ $customersIndexUrl }}" class="kpi-card-link">
                <div class="kpi-header kpi-header--spread">
                    <div class="kpi-header-left">
                        <span class="kpi-icon icon-red">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </span>
                        <span class="kpi-label">Total Pelanggan</span>
                    </div>
                    <span class="kpi-share-pill">100%</span>
                </div>
                <div class="kpi-value">{{ number_format($total) }}</div>
                <div class="kpi-sub">Seluruh pelanggan PS cabang</div>
                <div class="kpi-sparkline" aria-hidden="true">
                    <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                        <path d="M0,26 Q75,23 145,17 T220,10 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                        <path d="M0,26 Q75,23 145,17 T220,10" fill="none" stroke="currentColor" stroke-width="2.2"
                            stroke-linecap="round" />
                    </svg>
                </div>
            </a>
        </article>

        <article class="card kpi-card interactive-card kpi-card--clickable tone-green">
            <a href="{{ $customersIndexUrl }}?status=complete" class="kpi-card-link">
                <div class="kpi-header kpi-header--spread">
                    <div class="kpi-header-left">
                        <span class="kpi-icon icon-green">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                <polyline points="22 4 12 14.01 9 11.01" />
                            </svg>
                        </span>
                        <span class="kpi-label">QC Selesai</span>
                    </div>
                    <span class="kpi-share-pill">{{ $pctSelesai }}%</span>
                </div>
                <div class="kpi-value">{{ number_format($selesai) }}</div>
                <div class="kpi-sub">Pelanggan terverifikasi lengkap</div>
                <div class="kpi-sparkline" aria-hidden="true">
                    <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                        <path d="M0,27 Q80,25 150,21 T220,16 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                        <path d="M0,27 Q80,25 150,21 T220,16" fill="none" stroke="currentColor" stroke-width="2.2"
                            stroke-linecap="round" />
                    </svg>
                </div>
            </a>
        </article>

        <article class="card kpi-card interactive-card kpi-card--clickable tone-amber">
            <a href="{{ $customersIndexUrl }}?status=in_progress" class="kpi-card-link">
                <div class="kpi-header kpi-header--spread">
                    <div class="kpi-header-left">
                        <span class="kpi-icon icon-amber">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <circle cx="12" cy="12" r="10" />
                                <polyline points="12 6 12 12 16 14" />
                            </svg>
                        </span>
                        <span class="kpi-label">QC In Progress</span>
                    </div>
                    <span class="kpi-share-pill">{{ $pctInProgress }}%</span>
                </div>
                <div class="kpi-value">{{ number_format($inProgress) }}</div>
                <div class="kpi-sub">Dalam proses panggilan QC</div>
                <div class="kpi-sparkline" aria-hidden="true">
                    <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                        <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                        <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2"
                            stroke-linecap="round" />
                    </svg>
                </div>
            </a>
        </article>

        <article class="card kpi-card interactive-card kpi-card--clickable tone-blue">
            <a href="{{ $customersIndexUrl }}?status=belum_qc" class="kpi-card-link">
                <div class="kpi-header kpi-header--spread">
                    <div class="kpi-header-left">
                        <span class="kpi-icon icon-blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path
                                    d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                            </svg>
                        </span>
                        <span class="kpi-label">Belum QC</span>
                    </div>
                    <span class="kpi-share-pill">{{ $pctBelum }}%</span>
                </div>
                <div class="kpi-value">{{ number_format($belum) }}</div>
                <div class="kpi-sub">Menunggu pemeriksaan awal</div>
                <div class="kpi-sparkline" aria-hidden="true">
                    <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                        <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                        <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2"
                            stroke-linecap="round" />
                    </svg>
                </div>
            </a>
        </article>
    </section>

    {{-- 3. ANALYTICS GRID: PENYELESAIAN QC PER AGENCY & STATUS PEMERIKSAAN QC --}}
    <div class="analytics-grid">
        <section class="card section-card">
            <div class="card-header">
                <div class="card-title-wrap">
                    <span class="title-accent"></span>
                    <div>
                        <h2>Penyelesaian QC per Agency</h2>
                        <p>Ringkasan performa Agency yang menangani pelanggan cabang</p>
                    </div>
                </div>
                <span class="badge badge-neutral">{{ $agencyList->count() }} Agency</span>
            </div>

            <div class="progress-list">
                @forelse($agencyList as $idx => $ag)
                    @php
                        $agName = data_get($ag, 'name') ?? data_get($ag, 'agency_name') ?? data_get($ag, 'nama_agency', '-');
                        $agTotal = (int) (data_get($ag, 'total') ?? data_get($ag, 'customers_count', 0));
                        $agDone = (int) (data_get($ag, 'sudah_qc') ?? data_get($ag, 'completed_count') ?? data_get($ag, 'done', 0));
                        $agPct = $agTotal > 0 ? (int) round(($agDone / $agTotal) * 100) : (int) data_get($ag, 'percentage', 0);
                        $rankCls = $idx === 0 ? 'rank-1' : ($idx === 1 ? 'rank-2' : ($idx === 2 ? 'rank-3' : 'rank-default'));
                    @endphp
                    <div class="rank-progress-row">
                        <span class="rank-badge {{ $rankCls }}">{{ $idx + 1 }}</span>
                        <div class="rank-progress-body">
                            <div class="progress-meta">
                                <span class="progress-name">{{ $agName }}</span>
                                <span class="progress-stat"><strong>{{ $agPct }}%</strong>
                                    <small>({{ $agDone }}/{{ $agTotal }})</small></span>
                            </div>
                            <progress class="native-progress" value="{{ min(100, max(0, $agPct)) }}" max="100"></progress>
                        </div>
                    </div>
                @empty
                    <div class="empty-state">Belum ada data Agency pada cabang ini.</div>
                @endforelse
            </div>
        </section>

        <section class="card section-card">
            <div class="card-header">
                <div class="card-title-wrap">
                    <span class="title-accent"></span>
                    <div>
                        <h2>Status Pemeriksaan QC</h2>
                        <p>Arahkan kursor pada kategori untuk melihat detail dari {{ number_format($total) }} pelanggan</p>
                    </div>
                </div>
            </div>

            <div class="billing-interactive-layout">
                <div class="donut-wrapper">
                    <div class="donut-ring" id="branchQcDonut" data-complete="{{ $completeStop }}"
                        data-processed="{{ $processedStop }}"></div>
                    <div class="donut-center-label" id="branchDonutCenter">
                        <strong>{{ $pctSelesai }}%</strong>
                        <span>QC Selesai</span>
                        <small>{{ $selesai }}/{{ $total }} data</small>
                    </div>
                </div>

                <div class="billing-legend-list">
                    <div class="billing-legend-item" tabindex="0" data-pct="{{ $pctSelesai }}%" data-label="QC Selesai"
                        data-sub="{{ $selesai }}/{{ $total }} data">
                        <div class="progress-meta">
                            <span class="progress-name"><i class="legend-dot dot-green"></i>QC Selesai</span>
                            <span class="progress-stat"><strong>{{ $pctSelesai }}%</strong>
                                <small>({{ $selesai }})</small></span>
                        </div>
                        <progress class="native-progress" value="{{ $pctSelesai }}" max="100"></progress>
                    </div>

                    <div class="billing-legend-item" tabindex="0" data-pct="{{ $pctInProgress }}%" data-label="In Progress"
                        data-sub="{{ $inProgress }}/{{ $total }} data">
                        <div class="progress-meta">
                            <span class="progress-name"><i class="legend-dot dot-amber"></i>In Progress</span>
                            <span class="progress-stat"><strong>{{ $pctInProgress }}%</strong>
                                <small>({{ $inProgress }})</small></span>
                        </div>
                        <progress class="native-progress progress-amber" value="{{ $pctInProgress }}" max="100"></progress>
                    </div>

                    <div class="billing-legend-item" tabindex="0" data-pct="{{ $pctBelum }}%" data-label="Belum QC"
                        data-sub="{{ $belum }}/{{ $total }} data">
                        <div class="progress-meta">
                            <span class="progress-name"><i class="legend-dot dot-red"></i>Belum QC</span>
                            <span class="progress-stat"><strong>{{ $pctBelum }}%</strong>
                                <small>({{ $belum }})</small></span>
                        </div>
                        <progress class="native-progress progress-red" value="{{ $pctBelum }}" max="100"></progress>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- 4. RINGKASAN PANGGILAN (CONNECTED / NOT CONNECTED / PENYELESAIAN) --}}
    <section class="card call-summary">
        <div class="call-summary-item">
            <div class="call-summary-info">
                <span class="call-dot dot-green"></span>
                <div>
                    <span>Connected</span>
                    <small>Pelanggan berhasil dihubungi</small>
                </div>
            </div>
            <strong>{{ number_format($connected) }}</strong>
        </div>

        <div class="call-summary-item">
            <div class="call-summary-info">
                <span class="call-dot dot-red"></span>
                <div>
                    <span>Not Connected</span>
                    <small>Pelanggan belum berhasil dihubungi</small>
                </div>
            </div>
            <strong>{{ number_format($notConnected) }}</strong>
        </div>

        <div class="call-summary-item">
            <div class="call-summary-info">
                <div>
                    <span>Penyelesaian QC</span>
                    <small>QC Complete dibanding total pelanggan PS</small>
                </div>
            </div>
            <strong>{{ $pctSelesai }}%</strong>
        </div>
    </section>

    {{-- 5. PENGELOLAAN PELANGGAN (QUICK TILES DENGAN INLINE SVG) --}}
    <section class="card section-card">
        <div class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent"></span>
                <div>
                    <h2>Pengelolaan Pelanggan</h2>
                    <p>Akses cepat administrasi data pelanggan cabang</p>
                </div>
            </div>
        </div>

        <div class="dash-quick-tiles">
            <a href="{{ $customersCreateUrl }}" class="dash-quick-tile">
                <span class="kpi-icon icon-red">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                        <circle cx="8.5" cy="7" r="4" />
                        <line x1="20" y1="8" x2="20" y2="14" />
                        <line x1="23" y1="11" x2="17" y2="11" />
                    </svg>
                </span>
                <div class="dash-quick-tile__body">
                    <h3>Tambah Pelanggan</h3>
                    <p>Input pelanggan PS baru secara manual</p>
                </div>
                <span class="dash-quick-tile__arrow">&rarr;</span>
            </a>

            <a href="{{ $importUrl }}" class="dash-quick-tile {{ $importUrl === '#' ? 'is-disabled' : '' }}">
                <span class="kpi-icon icon-green">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <polyline points="14 2 14 8 20 8" />
                        <line x1="12" y1="18" x2="12" y2="12" />
                        <polyline points="9 15 12 12 15 15" />
                    </svg>
                </span>
                <div class="dash-quick-tile__body">
                    <h3>Import Excel</h3>
                    <p>Unggah massal dari template Excel</p>
                </div>
                <span class="dash-quick-tile__arrow">&rarr;</span>
            </a>

            <a href="{{ $exportUrl }}" class="dash-quick-tile {{ $exportUrl === '#' ? 'is-disabled' : '' }}">
                <span class="kpi-icon icon-amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <polyline points="14 2 14 8 20 8" />
                        <line x1="12" y1="12" x2="12" y2="18" />
                        <polyline points="9 15 12 18 15 15" />
                    </svg>
                </span>
                <div class="dash-quick-tile__body">
                    <h3>Export Excel</h3>
                    <p>Unduh laporan pelanggan cabang</p>
                </div>
                <span class="dash-quick-tile__arrow">&rarr;</span>
            </a>

            <a href="{{ $customersIndexUrl }}" class="dash-quick-tile">
                <span class="kpi-icon icon-blue">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7" />
                        <rect x="14" y="3" width="7" height="7" />
                        <rect x="14" y="14" width="7" height="7" />
                        <rect x="3" y="14" width="7" height="7" />
                    </svg>
                </span>
                <div class="dash-quick-tile__body">
                    <h3>Data Pelanggan</h3>
                    <p>Kelola &amp; telusuri seluruh pelanggan</p>
                </div>
                <span class="dash-quick-tile__arrow">&rarr;</span>
            </a>
        </div>
    </section>

    {{-- 6. PERFORMA SALES (TOP 10 DEFAULT + SEARCH SELURUH SALES) --}}
@php
    $salesLimit      = 10;
    $totalSalesCount = $salesList->count();
@endphp
<section class="card table-card">
    <div class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent"></span>
            <div>
                <h2>Performa Sales</h2>
                <p>Menampilkan peringkat 1&ndash;10 secara default &bull; gunakan pencarian untuk cek seluruh Sales</p>
            </div>
        </div>

        <div class="table-header-tools">
            <div class="table-search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="search" id="branchSalesSearch" placeholder="Cari kode atau nama sales..." autocomplete="off">
            </div>
            <span class="badge badge-neutral" id="branchSalesCountBadge">
                @if($totalSalesCount > $salesLimit)
                    Top {{ $salesLimit }} / {{ $totalSalesCount }} Sales
                @else
                    {{ $totalSalesCount }} Sales
                @endif
            </span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="branchSalesTable">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Kode Sales</th>
                    <th>Nama Sales</th>
                    <th>Pelanggan PS</th>
                    <th>QC Complete</th>
                    <th class="text-right">Penyelesaian</th>
                </tr>
            </thead>
            <tbody>
                @forelse($salesList as $idx => $sf)
                    @php
                        $rankNum = $idx + 1;
                        $sfCode  = (string) (data_get($sf, 'kode_sf') ?? data_get($sf, 'sales_code', '-'));
                        $sfName  = (string) (data_get($sf, 'nama_sf') ?? data_get($sf, 'sales_name', '-'));
                        $sfTotal = (int) data_get($sf, 'total', 0);
                        $sfDone  = (int) (data_get($sf, 'sudah_qc') ?? data_get($sf, 'complete', 0));
                        $sfPct   = $sfTotal > 0 ? (int) round(($sfDone / $sfTotal) * 100) : 0;
                        $rankCls = $rankNum === 1 ? 'rank-1' : ($rankNum === 2 ? 'rank-2' : ($rankNum === 3 ? 'rank-3' : 'rank-default'));
                        $searchText = strtolower(trim($sfCode . ' ' . $sfName));
                    @endphp
                    <tr
                        data-sales-row="1"
                        data-rank="{{ $rankNum }}"
                        data-search="{{ $searchText }}"
                        @if($rankNum > $salesLimit) style="display: none;" @endif>
                        <td><span class="rank-badge {{ $rankCls }}">{{ $rankNum }}</span></td>
                        <td><strong>{{ $sfCode }}</strong></td>
                        <td>{{ $sfName }}</td>
                        <td><strong>{{ number_format($sfTotal) }}</strong></td>
                        <td><span class="badge badge-success">{{ number_format($sfDone) }}</span></td>
                        <td class="text-right">
                            <div class="inline-bar-cell">
                                <progress class="native-progress mini-progress" value="{{ $sfPct }}" max="100"></progress>
                                <strong>{{ $sfPct }}%</strong>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-cell">Belum ada data Sales untuk ditampilkan.</td>
                    </tr>
                @endforelse

                @if($totalSalesCount > 0)
                    <tr id="branchSalesEmptySearch" style="display: none;">
                        <td colspan="6" class="empty-cell">Sales tidak ditemukan untuk kata kunci tersebut.</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    @if($totalSalesCount > $salesLimit)
        <div id="branchSalesFooter" style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 20px; border-top: 1px solid #f1f5f9; flex-wrap: wrap;">
            <small class="muted" id="branchSalesFooterText">
                Menampilkan peringkat 1&ndash;{{ $salesLimit }} dari {{ $totalSalesCount }} Sales.
            </small>
            <button type="button" class="btn btn-sm btn-outline" id="branchSalesToggleBtn">
                Tampilkan Semua ({{ $totalSalesCount }} Sales)
            </button>
        </div>
    @endif
</section>

    @push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const donut = document.getElementById('branchQcDonut');
        const center = document.getElementById('branchDonutCenter');
        if (donut) {
            if (donut.dataset.empty === '1') {
                donut.style.background = '#e2e8f0';
            } else {
                donut.style.setProperty('--complete', (donut.dataset.complete || 0) + '%');
                donut.style.setProperty('--processed', (donut.dataset.processed || 0) + '%');
            }
        }

        if (center) {
            const defaultHtml = center.innerHTML;
            document.querySelectorAll('.billing-legend-item[data-pct]').forEach(function (item) {
                function activate() {
                    center.innerHTML = '<strong>' + item.dataset.pct + '</strong><span>' + item.dataset.label + '</span><small>' + item.dataset.sub + '</small>';
                }
                function reset() {
                    center.innerHTML = defaultHtml;
                }
                item.addEventListener('mouseenter', activate);
                item.addEventListener('focus', activate);
                item.addEventListener('mouseleave', reset);
                item.addEventListener('blur', reset);
            });
        }

        // Top 10 Default + Search seluruh Sales + Toggle Lihat Semua
        const SALES_LIMIT = 10;
        const salesTable  = document.getElementById('branchSalesTable');
        const salesSearch = document.getElementById('branchSalesSearch');
        const salesBadge  = document.getElementById('branchSalesCountBadge');
        const emptyRow    = document.getElementById('branchSalesEmptySearch');
        const footerText  = document.getElementById('branchSalesFooterText');
        const toggleBtn   = document.getElementById('branchSalesToggleBtn');

        if (salesTable) {
            const salesRows = Array.from(salesTable.querySelectorAll('tbody tr[data-sales-row="1"]'));
            const totalRows = salesRows.length;
            let showAll = false;

            function renderSalesTable() {
                const q = (salesSearch?.value || '').toLowerCase().trim();
                let visibleCount = 0;

                salesRows.forEach(function (row) {
                    const rank = Number(row.dataset.rank || 0);
                    const haystack = row.dataset.search || '';
                    const isVisible = q !== ''
                        ? haystack.includes(q)
                        : (showAll || rank <= SALES_LIMIT);

                    row.style.display = isVisible ? '' : 'none';
                    if (isVisible) visibleCount++;
                });

                if (emptyRow) {
                    emptyRow.style.display = (q !== '' && visibleCount === 0) ? '' : 'none';
                }

                if (salesBadge) {
                    if (q !== '') {
                        salesBadge.textContent = visibleCount + ' ditemukan';
                    } else if (showAll || totalRows <= SALES_LIMIT) {
                        salesBadge.textContent = totalRows + ' Sales';
                    } else {
                        salesBadge.textContent = 'Top ' + SALES_LIMIT + ' / ' + totalRows + ' Sales';
                    }
                }

                if (footerText) {
                    if (q !== '') {
                        footerText.textContent = 'Menampilkan ' + visibleCount + ' hasil dari total ' + totalRows + ' Sales (nomor peringkat asli tetap dipertahankan).';
                    } else if (showAll) {
                        footerText.textContent = 'Menampilkan seluruh ' + totalRows + ' Sales.';
                    } else {
                        footerText.textContent = 'Menampilkan peringkat 1–' + SALES_LIMIT + ' dari ' + totalRows + ' Sales.';
                    }
                }

                if (toggleBtn) {
                    toggleBtn.style.display = q !== '' ? 'none' : '';
                    toggleBtn.textContent = showAll
                        ? 'Ringkas ke Top ' + SALES_LIMIT
                        : 'Tampilkan Semua (' + totalRows + ' Sales)';
                }
            }

            salesSearch?.addEventListener('input', renderSalesTable);
            toggleBtn?.addEventListener('click', function () {
                showAll = !showAll;
                renderSalesTable();
            });
        }
    });
</script>
@endpush
@endsection