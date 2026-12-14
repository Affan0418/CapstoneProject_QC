@extends('layouts.workspace')

@section('title', 'Dashboard Agency — QC Monitoring')
@section('breadcrumb', 'Dashboard')

@section('content')
@php
    $user = auth()->user();
    $agencyName = data_get($user, 'agency.name') ?? ($agency->name ?? session('agency_name') ?? 'Agency Aktif');
    $branchName = data_get($user, 'agency.branch.name') ?? data_get($user, 'branch.name') ?? ($branchName ?? 'Palembang');

    $total   = (int) ($totalPelanggan ?? $totalCustomers ?? data_get($stats ?? null, 'total', 0));
    $selesai = (int) ($sudahQc ?? $qcSelesai ?? data_get($stats ?? null, 'sudah_qc', 0));
    $belum   = (int) ($belumQc ?? $belumDihubungi ?? max(0, $total - $selesai));
    $paham   = (int) ($pahamBilling ?? data_get($billingStats ?? null, 'paham', 0));
    $edukasi = (int) ($perluDiedukasi ?? data_get($billingStats ?? null, 'perlu_diedukasi', 0));

    $pctSelesai = $total > 0 ? min(100, (int) round(($selesai / $total) * 100)) : 0;
    $pctBelum   = $total > 0 ? min(100, (int) round(($belum / $total) * 100)) : 0;
    $pctPaham   = $total > 0 ? min(100, (int) round(($paham / $total) * 100)) : 0;
    $pctEdukasi = $total > 0 ? min(100, (int) round(($edukasi / $total) * 100)) : 0;

    $activeTab     = (string) request('tab', 'belum_qc');
    $selectedMonth = (string) request('month', $selectedPeriod ?? 'all');

    $queueList = collect($workQueue ?? $pendingCustomers ?? $customers ?? []);
    $sfList    = collect($salesPerformance ?? $sfPerformance ?? []);

    $trendLabels = $trendLabels ?? ['Nov 2026', 'Des 2026'];
    $trendPs     = $trendPs ?? [0, 0];
    $trendQc     = $trendQc ?? [0, 0];

    $callStatsNormalized = collect($callBreakdown ?? [])->map(function ($item) {
        $raw = strtolower(trim((string) data_get($item, 'label', '')));
        $map = [
            'belum_dihubungi' => 'Belum Dihubungi',
            'not_connected'   => 'Gagal Dihubungi',
            'connected'       => 'Tersambung',
        ];
        return [
            'label' => $map[$raw] ?? data_get($item, 'label', 'Belum Dihubungi'),
            'count' => (int) data_get($item, 'count', 0),
            'pct'   => (int) data_get($item, 'pct', 0),
        ];
    });
    $totalCalls = (int) $callStatsNormalized->sum('count');
@endphp

{{-- 1. HERO BANNER (IDENTIK BRANCH) --}}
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

{{-- 2. 4 KARTU KPI (100% IDENTIK BRANCH) --}}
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
            <div class="kpi-sub">Selesai dihubungi &amp; dicatat</div>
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
            <div class="kpi-sub">Antrean panggilan verifikasi billing</div>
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
            <div class="kpi-sub">{{ $edukasi }} pelanggan perlu diedukasi ({{ $pctEdukasi }}%)</div>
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
                    <p>Perbandingan volume pelanggan PS masuk vs selesai QC per bulan</p>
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
                    <p>Distribusi status sambungan dari seluruh upaya call QC</p>
                </div>
            </div>
            <span class="badge badge-neutral">{{ $totalCalls }} Panggilan</span>
        </div>

        <div class="billing-interactive-layout">
            <div class="donut-wrapper">
                <canvas id="agencyCallChart" class="ag-call-donut" width="152" height="152"></canvas>
                <div class="donut-center-label">
                    <strong>{{ $totalCalls }}</strong>
                    <span>Total Call</span>
                </div>
            </div>

            <div class="billing-legend-list">
                @forelse($callStatsNormalized as $idx => $cs)
                    @php
                        $dotCls  = $idx === 0 ? 'dot-green' : ($idx === 1 ? 'dot-amber' : 'dot-blue');
                        $progCls = $idx === 0 ? '' : ($idx === 1 ? 'progress-amber' : 'progress-blue');
                    @endphp
                    <div class="billing-legend-item">
                        <div class="progress-meta">
                            <span class="progress-name"><i class="legend-dot {{ $dotCls }}"></i>{{ $cs['label'] }}</span>
                            <span class="progress-stat"><strong>{{ $cs['pct'] }}%</strong> <small>({{ $cs['count'] }})</small></span>
                        </div>
                        <progress class="native-progress {{ $progCls }}" value="{{ min(100, max(0, $cs['pct'])) }}" max="100"></progress>
                    </div>
                @empty
                    <div class="empty-state">Belum ada riwayat panggilan tercatat.</div>
                @endforelse
            </div>
        </div>
    </section>
</div>

{{-- 4. DAFTAR KERJA PANGGILAN QC (FULL WIDTH) --}}
<section class="card table-card">
    <div class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent"></span>
            <div>
                <h2>Daftar Kerja Panggilan QC</h2>
                <p>Klik baris Sales Force pada tabel di bawah untuk menyaring antrean</p>
            </div>
        </div>
        @if(\Illuminate\Support\Facades\Route::has('agency.customers.index'))
            <a href="{{ route('agency.customers.index') }}" class="btn btn-sm btn-outline">Lihat Semua</a>
        @endif
    </div>

    <div class="ag-queue-toolbar">
        <div class="ag-tab-group">
            <a href="{{ url()->current() }}?tab=belum_qc&month={{ $selectedMonth }}" class="ag-tab-btn {{ $activeTab !== 'perlu_diedukasi' ? 'is-active' : '' }}">
                Belum QC
            </a>
            <a href="{{ url()->current() }}?tab=perlu_diedukasi&month={{ $selectedMonth }}" class="ag-tab-btn {{ $activeTab === 'perlu_diedukasi' ? 'is-active' : '' }}">
                Perlu Diedukasi / Follow Up
            </a>
        </div>

        <div class="table-search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="agQueueSearch" placeholder="Cari nama, MSISDN, SF...">
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="agQueueTable">
            <thead>
                <tr>
                    <th>Pelanggan / Service ID</th>
                    <th>No. HP Utama</th>
                    <th>Tanggal PS</th>
                    <th>Sales Force</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($queueList as $qItem)
                    @php
                        $custName = data_get($qItem, 'nama_pelanggan') ?? data_get($qItem, 'customer_name') ?? data_get($qItem, 'name', '-');
                        $sid      = data_get($qItem, 'service_id') ?? data_get($qItem, 'sid');
                        $phone    = data_get($qItem, 'no_hp_utama') ?? data_get($qItem, 'no_hp') ?? data_get($qItem, 'msisdn') ?? data_get($qItem, 'phone', '');
                        $sfName   = data_get($qItem, 'nama_sf') ?? data_get($qItem, 'sales_name') ?: 'Tanpa SF';
                        $psDate   = data_get($qItem, 'tanggal_ps') ?? data_get($qItem, 'ps_date');
                    @endphp
                    <tr data-sf="{{ strtolower($sfName) }}">
                        <td>
                            <div class="customer-cell-inline">
                                <strong>{{ $custName }}</strong>
                                @if($sid)
                                    <span class="sid-pill">
                                        <span class="sid-pill-prefix">SID</span>
                                        <span class="sid-pill-code">{{ $sid }}</span>
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($phone)
                                <button type="button" class="phone-copy-inline ag-copy-btn" data-copy="{{ $phone }}">{{ $phone }}</button>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td>{{ $psDate ? \Carbon\Carbon::parse($psDate)->format('d M Y') : '-' }}</td>
                        <td>{{ $sfName }}</td>
                        <td class="text-right">
                            @if(\Illuminate\Support\Facades\Route::has('agency.customers.qc.edit'))
                                <a href="{{ route('agency.customers.qc.edit', data_get($qItem, 'id')) }}" class="btn btn-sm btn-primary">Input QC &rsaquo;</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-cell">Tidak ada antrean panggilan QC pada kategori ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- 5. PERFORMA TIM SALES FORCE (FULL WIDTH) --}}
<section class="card table-card">
    <div class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent"></span>
            <div>
                <h2>Performa Tim Sales Force</h2>
                <p>Klik baris Sales Force untuk memfilter daftar panggilan QC di atas</p>
            </div>
        </div>
        <span class="badge badge-neutral">{{ $sfList->count() }} Sales</span>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Nama Sales Force</th>
                    <th>Pelanggan PS</th>
                    <th>QC Complete</th>
                    <th>Paham Billing</th>
                    <th class="text-right">Penyelesaian</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sfList as $idx => $sf)
                    @php
                        $sfLabel = data_get($sf, 'nama_sf') ?: 'Tanpa SF';
                        $sfTot   = (int) data_get($sf, 'total', 0);
                        $sfDone  = (int) data_get($sf, 'sudah_qc', 0);
                        $sfPct   = $sfTot > 0 ? round(($sfDone / $sfTot) * 100) : 0;
                        $rankCls = $idx === 0 ? 'rank-1' : ($idx === 1 ? 'rank-2' : ($idx === 2 ? 'rank-3' : 'rank-default'));
                    @endphp
                    <tr class="ag-sf-row" data-sf-target="{{ strtolower($sfLabel) }}">
                        <td><span class="rank-badge {{ $rankCls }}">{{ $idx + 1 }}</span></td>
                        <td><strong>{{ $sfLabel }}</strong></td>
                        <td><strong>{{ number_format($sfTot) }}</strong></td>
                        <td><span class="badge badge-success">{{ number_format($sfDone) }}</span></td>
                        <td><span class="badge badge-info">{{ number_format((int) data_get($sf, 'paham_billing', 0)) }}</span></td>
                        <td class="text-right">
                            <div class="inline-bar-cell">
                                <progress class="native-progress mini-progress" value="{{ $sfPct }}" max="100"></progress>
                                <strong>{{ $sfPct }}%</strong>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-cell">Belum ada data Sales Force untuk ditampilkan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<script type="application/json" id="agencyChartPayload">
{!! json_encode([
    'trendLabels' => array_values((array) $trendLabels),
    'trendPs'     => array_values((array) $trendPs),
    'trendQc'     => array_values((array) $trendQc),
    'callLabels'  => $callStatsNormalized->pluck('label')->values()->all(),
    'callCounts'  => $callStatsNormalized->pluck('count')->values()->all(),
]) !!}
</script>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const payloadEl = document.getElementById('agencyChartPayload');
        const payload = payloadEl ? JSON.parse(payloadEl.textContent || '{}') : {};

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

        const callCanvas = document.getElementById('agencyCallChart');
        if (callCanvas && typeof Chart !== 'undefined') {
            const counts = payload.callCounts || [];
            const hasCalls = counts.reduce((a, b) => a + b, 0) > 0;
            new Chart(callCanvas, {
                type: 'doughnut',
                data: {
                    labels: payload.callLabels || ['Belum Dihubungi'],
                    datasets: [{
                        data: hasCalls ? counts : [1],
                        backgroundColor: hasCalls ? ['#16a34a', '#f59e0b', '#2563eb', '#e11d2e'] : ['#e2e8f0'],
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

        document.querySelectorAll('.ag-copy-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const val = this.dataset.copy || '';
                navigator.clipboard?.writeText(val);
                this.textContent = 'Tersalin';
                this.classList.add('is-copied');
                setTimeout(() => {
                    this.textContent = val;
                    this.classList.remove('is-copied');
                }, 1200);
            });
        });

        const queueInput = document.getElementById('agQueueSearch');
        const queueRows = document.querySelectorAll('#agQueueTable tbody tr');
        if (queueInput) {
            queueInput.addEventListener('input', function () {
                const q = this.value.toLowerCase().trim();
                queueRows.forEach(function (row) {
                    if (row.children.length === 1) return;
                    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        }

        let activeSf = '';
        document.querySelectorAll('.ag-sf-row').forEach(function (sfRow) {
            sfRow.addEventListener('click', function () {
                const target = this.dataset.sfTarget || '';
                document.querySelectorAll('.ag-sf-row').forEach(r => r.classList.remove('is-selected'));
                activeSf = (activeSf === target) ? '' : target;
                if (activeSf) this.classList.add('is-selected');
                queueRows.forEach(function (row) {
                    if (row.children.length === 1) return;
                    row.style.display = (!activeSf || row.dataset.sf === activeSf) ? '' : 'none';
                });
            });
        });
    });
</script>
@endpush
@endsection