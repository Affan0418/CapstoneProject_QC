@extends('layouts.workspace')

@section('title', 'Dashboard Agency — QC Monitoring')
@section('breadcrumb', 'Dashboard')

@section('content')
@php
    $user = auth()->user();
    $agencyName = data_get($user, 'agency.name') ?? session('agency_name') ?? 'Agency Aktif';
    $branchName = data_get($user, 'agency.branch.name') ?? data_get($user, 'branch.name') ?? '-';

    $total   = (int) ($totalPelanggan ?? 0);
    $selesai = (int) ($sudahQc ?? 0);
    $belum   = (int) ($belumQc ?? max(0, $total - $selesai));
    $paham   = (int) ($pahamBilling ?? 0);
    $edukasi = (int) ($perluDiedukasi ?? 0);

    $pctSelesai = $total > 0 ? min(100, (int) round(($selesai / $total) * 100)) : 0;
    $pctBelum   = $total > 0 ? min(100, (int) round(($belum / $total) * 100)) : 0;
    $pctPaham   = $total > 0 ? min(100, (int) round(($paham / $total) * 100)) : 0;
    $pctEdukasi = $total > 0 ? min(100, (int) round(($edukasi / $total) * 100)) : 0;

    $selectedMonth = (string) ($selectedPeriod ?? 'all');
    $sfList        = collect($salesPerformance ?? []);
    $salesLimit    = 10;
    $totalSalesCount = $sfList->count();

    $trendLabels   = $trendLabels ?? [];
    $trendPs       = $trendPs ?? [];
    $trendQc       = $trendQc ?? [];
    $trendSub      = $trendSubtitle ?? 'Perbandingan volume pelanggan PS masuk vs selesai QC per bulan';

    $callStatsNormalized = collect($callBreakdown ?? []);
    $totalCalls = (int) $callStatsNormalized->sum('count');
@endphp

<style>
    .ag-dot-red { background: #e11d2e; }
    .ag-dot-slate { background: #64748b; }
    .native-progress.ag-progress-red { accent-color: #e11d2e; }
    .native-progress.ag-progress-red::-webkit-progress-value { background: #e11d2e; }
    .native-progress.ag-progress-red::-moz-progress-bar { background: #e11d2e; }
    .native-progress.ag-progress-slate { accent-color: #64748b; }
    .native-progress.ag-progress-slate::-webkit-progress-value { background: #64748b; }
    .native-progress.ag-progress-slate::-moz-progress-bar { background: #64748b; }
</style>

{{-- 1. HERO BANNER --}}
<section class="hero-banner dash-hero-refined">
    <div class="hero-content">
        <div class="hero-badge-row">
            <span class="live-dot"></span>
            <span>Monitoring QC &bull; {{ $agencyName }}</span>
        </div>
        <h1>Selamat Datang, {{ $user->name ?? 'User Agency' }}!</h1>
        <p>Ringkasan pelanggan PS dan progres Quality Control <strong>{{ $agencyName }}</strong>.</p>
        <div class="dash-hero-meta">
            <span>Agency: <strong>{{ $agencyName }}</strong></span>
            <span class="dash-meta-dot">&bull;</span>
            <span>Cabang: <strong>{{ $branchName }}</strong></span>
            <span class="dash-meta-dot">&bull;</span>
            <span>Role: <strong>SPV Agency</strong></span>
        </div>
    </div>

    <div class="hero-actions-right">
        <form method="GET" action="{{ url()->current() }}">
            <select name="month" class="ag-period-select" onchange="this.form.submit()">
                <option value="all" {{ $selectedMonth === 'all' ? 'selected' : '' }}>Semua Periode</option>
                @foreach(($periods ?? []) as $p)
                    <option value="{{ data_get($p, 'value') }}" {{ $selectedMonth === (string) data_get($p, 'value') ? 'selected' : '' }}>
                        {{ data_get($p, 'label') }}
                    </option>
                @endforeach
            </select>
        </form>

        <div class="hero-graphic-card" aria-hidden="true">
            <span class="bar b1"></span>
            <span class="bar b2"></span>
            <span class="bar b3"></span>
            <span class="shield-badge">&#10003;</span>
        </div>
    </div>
</section>

{{-- 2. 4 KARTU KPI --}}
<section class="kpi-grid">
    <article class="card kpi-card interactive-card kpi-card--clickable tone-red">
        <div class="kpi-card-link">
            <div class="kpi-header kpi-header--spread">
                <div class="kpi-header-left">
                    <span class="kpi-icon icon-red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        </svg>
                    </span>
                    <span class="kpi-label">Total Pelanggan</span>
                </div>
                <span class="kpi-share-pill">100%</span>
            </div>
            <div class="kpi-value">{{ number_format($total) }}</div>
            <div class="kpi-sub">Pelanggan PS ditugaskan ke Agency</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,26 Q75,23 145,17 T220,10 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10"/>
                    <path d="M0,26 Q75,23 145,17 T220,10" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
            </div>
        </div>
    </article>

    <article class="card kpi-card interactive-card kpi-card--clickable tone-green">
        <div class="kpi-card-link">
            <div class="kpi-header kpi-header--spread">
                <div class="kpi-header-left">
                    <span class="kpi-icon icon-green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                    </span>
                    <span class="kpi-label">Sudah QC</span>
                </div>
                <span class="kpi-share-pill">{{ $pctSelesai }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($selesai) }}</div>
            <div class="kpi-sub">Selesai dihubungi &amp; seluruh tahap valid</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,27 Q80,25 150,21 T220,16 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10"/>
                    <path d="M0,27 Q80,25 150,21 T220,16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
            </div>
        </div>
    </article>

    <article class="card kpi-card interactive-card kpi-card--clickable tone-amber">
        <div class="kpi-card-link">
            <div class="kpi-header kpi-header--spread">
                <div class="kpi-header-left">
                    <span class="kpi-icon icon-amber">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                        </svg>
                    </span>
                    <span class="kpi-label">Belum QC</span>
                </div>
                <span class="kpi-share-pill">{{ $pctBelum }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($belum) }}</div>
            <div class="kpi-sub">Belum selesai QC (termasuk In Progress)</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10"/>
                    <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
            </div>
        </div>
    </article>

    <article class="card kpi-card interactive-card kpi-card--clickable tone-blue">
        <div class="kpi-card-link">
            <div class="kpi-header kpi-header--spread">
                <div class="kpi-header-left">
                    <span class="kpi-icon icon-blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                    </span>
                    <span class="kpi-label">Paham Billing</span>
                </div>
                <span class="kpi-share-pill">{{ $pctPaham }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($paham) }}</div>
            <div class="kpi-sub">{{ number_format($edukasi) }} pelanggan perlu diedukasi ({{ $pctEdukasi }}%)</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10"/>
                    <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
            </div>
        </div>
    </article>
</section>

{{-- 3. ANALYTICS GRID: TREN PS VS QC & STATUS KONEKSI PANGGILAN --}}
<div class="analytics-grid">
    <section class="card section-card">
        <div class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent"></span>
                <div>
                    <h2>Tren Pelanggan PS vs. Selesai QC</h2>
                    <p>{{ $trendSub }}</p>
                </div>
            </div>
            <div class="ag-tab-group">
                <button type="button" class="ag-tab-btn is-active" data-chart-type="bar">Batang</button>
                <button type="button" class="ag-tab-btn" data-chart-type="line">Garis</button>
            </div>
        </div>

        <div class="ag-chart-wrap">
            <canvas id="agencyTrendChart"></canvas>
        </div>
    </section>

    <section class="card section-card">
        <div class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent"></span>
                <div>
                    <h2>Status Koneksi Panggilan</h2>
                    <p>Distribusi status sambungan terakhir per pelanggan</p>
                </div>
            </div>
            <span class="badge badge-neutral">{{ number_format($totalCalls) }} Pelanggan</span>
        </div>

        <div class="billing-interactive-layout">
            <div class="donut-wrapper">
                <canvas id="agencyCallChart" class="ag-call-donut" width="152" height="152"></canvas>
                <div class="donut-center-label">
                    <strong>{{ number_format($totalCalls) }}</strong>
                    <span>Total Data</span>
                </div>
            </div>

            <div class="billing-legend-list">
                @forelse($callStatsNormalized as $cs)
                    <div class="billing-legend-item">
                        <div class="progress-meta">
                            <span class="progress-name"><i class="legend-dot {{ $cs['dot_class'] }}"></i>{{ $cs['label'] }}</span>
                            <span class="progress-stat"><strong>{{ $cs['pct'] }}%</strong> <small>({{ number_format($cs['count']) }})</small></span>
                        </div>
                        <progress class="native-progress {{ $cs['progress_class'] }}" value="{{ min(100, max(0, $cs['pct'])) }}" max="100"></progress>
                    </div>
                @empty
                    <div class="empty-state">Belum ada data status panggilan.</div>
                @endforelse
            </div>
        </div>
    </section>
</div>

{{-- 4. PERFORMA TIM SALES FORCE (TOP 10 DEFAULT + SEARCH SELURUH SALES + PAHAM BILLING) --}}
<section class="card table-card">
    <div class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent"></span>
            <div>
                <h2>Performa Tim Sales Force</h2>
                <p>Menampilkan peringkat 1&ndash;{{ $salesLimit }} secara default &bull; gunakan pencarian untuk cek seluruh Sales</p>
            </div>
        </div>

        <div class="table-header-tools">
            <div class="table-search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="search" id="agencySalesSearch" placeholder="Cari kode atau nama sales..." autocomplete="off">
            </div>
            <span class="badge badge-neutral" id="agencySalesCountBadge">
                @if($totalSalesCount > $salesLimit)
                    Top {{ $salesLimit }} / {{ $totalSalesCount }} Sales
                @else
                    {{ $totalSalesCount }} Sales
                @endif
            </span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="agencySalesTable">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Kode Sales</th>
                    <th>Nama Sales</th>
                    <th>Pelanggan PS</th>
                    <th>QC Complete</th>
                    <th>Paham Billing</th>
                    <th class="text-right">Penyelesaian</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sfList as $idx => $sf)
                    @php
                        $rankNum    = $idx + 1;
                        $sfCode     = (string) data_get($sf, 'kode_sf', '-');
                        $sfName     = (string) data_get($sf, 'nama_sf', 'Tanpa SF');
                        $sfTot      = (int) data_get($sf, 'total', 0);
                        $sfDone     = (int) data_get($sf, 'sudah_qc', 0);
                        $sfPaham    = (int) data_get($sf, 'paham_billing', 0);
                        $sfPct      = $sfTot > 0 ? (int) round(($sfDone / $sfTot) * 100) : 0;
                        $rankCls    = $rankNum === 1 ? 'rank-1' : ($rankNum === 2 ? 'rank-2' : ($rankNum === 3 ? 'rank-3' : 'rank-default'));
                        $searchText = mb_strtolower(trim($sfCode . ' ' . $sfName));
                    @endphp
                    <tr
                        data-sales-row="1"
                        data-rank="{{ $rankNum }}"
                        data-search="{{ $searchText }}"
                        @if($rankNum > $salesLimit) style="display: none;" @endif>
                        <td><span class="rank-badge {{ $rankCls }}">{{ $rankNum }}</span></td>
                        <td><strong>{{ $sfCode }}</strong></td>
                        <td>{{ $sfName }}</td>
                        <td><strong>{{ number_format($sfTot) }}</strong></td>
                        <td><span class="badge badge-success">{{ number_format($sfDone) }}</span></td>
                        <td><span class="badge badge-info">{{ number_format($sfPaham) }}</span></td>
                        <td class="text-right">
                            <div class="inline-bar-cell">
                                <progress class="native-progress mini-progress" value="{{ $sfPct }}" max="100"></progress>
                                <strong>{{ $sfPct }}%</strong>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-cell">Belum ada data Sales Force untuk ditampilkan.</td>
                    </tr>
                @endforelse

                @if($totalSalesCount > 0)
                    <tr id="agencySalesEmptySearch" style="display: none;">
                        <td colspan="7" class="empty-cell">Sales tidak ditemukan untuk kata kunci tersebut.</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    @if($totalSalesCount > $salesLimit)
        <div id="agencySalesFooter" style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 20px; border-top: 1px solid #f1f5f9; flex-wrap: wrap;">
            <small class="muted" id="agencySalesFooterText">
                Menampilkan peringkat 1&ndash;{{ $salesLimit }} dari {{ $totalSalesCount }} Sales.
            </small>
            <button type="button" class="btn btn-sm btn-outline" id="agencySalesToggleBtn">
                Tampilkan Semua ({{ $totalSalesCount }} Sales)
            </button>
        </div>
    @endif
</section>

<script type="application/json" id="agencyChartPayload">
{!! json_encode([
    'trendLabels' => array_values((array) $trendLabels),
    'trendPs'     => array_values((array) $trendPs),
    'trendQc'     => array_values((array) $trendQc),
    'callLabels'  => $callStatsNormalized->pluck('label')->values()->all(),
    'callCounts'  => $callStatsNormalized->pluck('count')->values()->all(),
    'callColors'  => $callStatsNormalized->pluck('color')->values()->all(),
]) !!}
</script>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const payloadEl = document.getElementById('agencyChartPayload');
        const payload = payloadEl ? JSON.parse(payloadEl.textContent || '{}') : {};

        // 1. Grafik Tren PS vs Selesai QC
        const trendCanvas = document.getElementById('agencyTrendChart');
        let trendChart = null;
        if (trendCanvas && typeof Chart !== 'undefined') {
            function renderTrend(type) {
                if (trendChart) trendChart.destroy();
                trendChart = new Chart(trendCanvas, {
                    type: type,
                    data: {
                        labels: payload.trendLabels || [],
                        datasets: [
                            {
                                label: 'PS',
                                data: payload.trendPs || [],
                                backgroundColor: '#e11d2e',
                                borderColor: '#e11d2e',
                                borderRadius: 6,
                                tension: 0.3
                            },
                            {
                                label: 'QC',
                                data: payload.trendQc || [],
                                backgroundColor: '#2563eb',
                                borderColor: '#2563eb',
                                borderRadius: 6,
                                tension: 0.3
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } }
                        }
                    }
                });
            }
            renderTrend('bar');

            document.querySelectorAll('[data-chart-type]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('[data-chart-type]').forEach(b => b.classList.remove('is-active'));
                    this.classList.add('is-active');
                    renderTrend(this.dataset.chartType);
                });
            });
        }

        // 2. Grafik Donut Status Koneksi Panggilan
        const callCanvas = document.getElementById('agencyCallChart');
        if (callCanvas && typeof Chart !== 'undefined') {
            const counts = payload.callCounts || [];
            const colors = payload.callColors || ['#16a34a', '#f59e0b', '#e11d2e', '#64748b'];
            const hasCalls = counts.reduce((a, b) => a + b, 0) > 0;
            new Chart(callCanvas, {
                type: 'doughnut',
                data: {
                    labels: payload.callLabels || ['Belum Dihubungi'],
                    datasets: [{
                        data: hasCalls ? counts : [1],
                        backgroundColor: hasCalls ? colors : ['#e2e8f0'],
                        borderWidth: 0
                    }]
                },
                options: {
                    cutout: '70%',
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: hasCalls }
                    }
                }
            });
        }

        // 3. Performa Tim Sales Force (Top 10 Default + Search seluruh Sales + Toggle Lihat Semua)
        const SALES_LIMIT = 10;
        const salesTable  = document.getElementById('agencySalesTable');
        const salesSearch = document.getElementById('agencySalesSearch');
        const salesBadge  = document.getElementById('agencySalesCountBadge');
        const emptyRow    = document.getElementById('agencySalesEmptySearch');
        const footerText  = document.getElementById('agencySalesFooterText');
        const toggleBtn   = document.getElementById('agencySalesToggleBtn');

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