@extends('layouts.workspace')

@section('title', 'Dashboard Region — QC Monitoring')
@section('breadcrumb', 'Dashboard')

@section('content')
@php
$userName = auth()->user()->name ?? 'Admin Region';

$total = (int) ($totalPelanggan ?? $totalCustomers ?? data_get($stats ?? null, 'total', 0));
$selesai = (int) ($qcSelesai ?? $sudahQc ?? $completedQc ?? data_get($stats ?? null, 'sudah_qc', 0));
$inProgress = (int) ($qcInProgress ?? $inProgressQc ?? data_get($stats ?? null, 'in_progress', 0));
$belum = (int) ($belumDihubungi ?? $belumQc ?? $pendingQc ?? max(0, $total - $selesai - $inProgress));

$pctSelesai = $total > 0 ? round(($selesai / $total) * 100) : 0;
$pctInProgress = $total > 0 ? round(($inProgress / $total) * 100) : 0;
$pctBelum = $total > 0 ? round(($belum / $total) * 100) : 0;

$paham = (int) ($pahamBilling ?? data_get($billingStats ?? null, 'paham', 0));
$perluEdukasi = (int) ($perluDiedukasi ?? data_get($billingStats ?? null, 'perlu_diedukasi', 0));
$belumBilling = max(0, $total - $paham - $perluEdukasi);

$pctPaham = $total > 0 ? round(($paham / $total) * 100) : 0;
$pctEdukasi = $total > 0 ? round(($perluEdukasi / $total) * 100) : 0;
$pctBelumBill = $total > 0 ? round(($belumBilling / $total) * 100) : 0;

$selectedBranch = (string) request('branch_id', $branchId ?? '');
$selectedAgency = (string) request('agency_id', $agencyId ?? '');
$selectedMonth = (string) request('month', request('periode', $selectedPeriod ?? 'all'));

$branchList = collect($branches ?? []);
$agencyList = collect($agencies ?? []);
$monthOptions = collect($periods ?? $months ?? []);

$branchProgressList = collect($branchStats ?? $branchProgress ?? $branchSummary ?? []);
if ($branchProgressList->isEmpty() && $branchList->isNotEmpty()) {
$branchProgressList = $branchList->map(function ($b, $key) {
$id = is_scalar($b) ? (string) $key : (string) data_get($b, 'id', $key);
$name = is_scalar($b)
? (string) $b
: (data_get($b, 'name') ?? data_get($b, 'branch_name') ?? data_get($b, 'nama_branch') ?? data_get($b, 'nama', '-'));
return (object) [
'id' => $id,
'name' => $name,
'total' => (int) data_get($b, 'total', 0),
'sudah_qc' => (int) data_get($b, 'sudah_qc', 0),
'percentage' => (int) data_get($b, 'percentage', 0),
];
})->values();
}

$agencyPerfList = collect($agencyPerformance ?? $agencyStats ?? []);
$salesPerfList = collect($salesPerformance ?? $salesStats ?? []);
@endphp

{{-- 1. HERO BANNER (IDENTIK BRANCH) --}}
<section class="hero-banner dash-hero-refined">
    <div class="hero-content">
        <div class="hero-badge-row">
            <span class="live-dot"></span>
            <span>Pemantauan Aktif &bull; Telkomsel Region Sumbagsel</span>
        </div>
        <h1>Selamat Datang, {{ $userName }}!</h1>
        <p>Ringkasan interaktif kualitas layanan dan progres Quality Control <strong>Telkomsel Region Sumbagsel</strong>.</p>
        <div class="dash-hero-meta">
            <span>Wilayah: <strong>Region Sumbagsel</strong></span>
            <span class="dash-meta-dot">&bull;</span>
            <span>Cakupan: <strong>Seluruh Branch &amp; Agency</strong></span>
            <span class="dash-meta-dot">&bull;</span>
            <span>Role: <strong>Monitoring Region</strong></span>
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

{{-- 2. FILTER BAR 3 KOLOM --}}
<section class="card rg-filter-card">
    <form method="GET" action="{{ url()->current() }}" class="rg-filter-grid">
        <div class="rg-filter-item">
            <label for="rgBranchSelect">Area / Branch</label>
            <select id="rgBranchSelect" name="branch_id" class="rg-select" onchange="this.form.submit()">
                <option value="">Semua Branch (Sumbagsel)</option>
                @foreach($branchList as $brKey => $br)
                @php
                $brId = is_scalar($br) ? (string) $brKey : (string) data_get($br, 'id', $brKey);
                $brName = is_scalar($br) ? (string) $br : (data_get($br, 'name') ?? data_get($br, 'branch_name') ?? data_get($br, 'nama_branch', '-'));
                @endphp
                <option value="{{ $brId }}" {{ $selectedBranch === $brId ? 'selected' : '' }}>
                    {{ $brName }}
                </option>
                @endforeach
            </select>
        </div>

        <div class="rg-filter-item">
            <label for="rgAgencySelect">Agency (SPV)</label>
            <select id="rgAgencySelect" name="agency_id" class="rg-select" onchange="this.form.submit()">
                <option value="">Semua Agency</option>
                @foreach($agencyList as $agKey => $ag)
                @php
                $agId = is_scalar($ag) ? (string) $agKey : (string) data_get($ag, 'id', $agKey);
                $agName = is_scalar($ag) ? (string) $ag : (data_get($ag, 'name') ?? data_get($ag, 'agency_name') ?? data_get($ag, 'nama_agency', '-'));
                @endphp
                <option value="{{ $agId }}" {{ $selectedAgency === $agId ? 'selected' : '' }}>
                    {{ $agName }}
                </option>
                @endforeach
            </select>
        </div>

        <div class="rg-filter-item">
            <label for="rgMonthSelect">Periode PS (Bulan)</label>
            <select id="rgMonthSelect" name="month" class="rg-select" onchange="this.form.submit()">
                <option value="all" {{ $selectedMonth === 'all' ? 'selected' : '' }}>Semua Periode</option>
                @foreach($monthOptions as $mOpt)
                @php
                $mVal = (string) data_get($mOpt, 'value', '');
                $mLbl = data_get($mOpt, 'label', $mVal);
                @endphp
                <option value="{{ $mVal }}" {{ $selectedMonth === $mVal ? 'selected' : '' }}>
                    {{ $mLbl }}
                </option>
                @endforeach
            </select>
        </div>

         <a href="{{ url()->current() }}" class="btn btn-outline" style="height: 44px; display: inline-flex; align-items: center; justify-content: center;">
                Reset Filter
            </a>
    </form>
</section>

{{-- 3. 4 KARTU KPI (100% IDENTIK BRANCH) --}}
<section class="kpi-grid">
    <article class="card kpi-card interactive-card kpi-card--clickable tone-red">
        <div class="kpi-card-link">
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
            <div class="kpi-sub">Terinput pada periode terpilih</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,26 Q75,23 145,17 T220,10 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                    <path d="M0,26 Q75,23 145,17 T220,10" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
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
                    <path d="M0,27 Q80,25 150,21 T220,16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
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
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                        </svg>
                    </span>
                    <span class="kpi-label">QC In Progress</span>
                </div>
                <span class="kpi-share-pill">{{ $pctInProgress }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($inProgress) }}</div>
            <div class="kpi-sub">Dalam proses follow-up call</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                    <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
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
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                        </svg>
                    </span>
                    <span class="kpi-label">Belum Dihubungi</span>
                </div>
                <span class="kpi-share-pill">{{ $pctBelum }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($belum) }}</div>
            <div class="kpi-sub">Menunggu percobaan call pertama</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                    <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                </svg>
            </div>
        </div>
    </article>
</section>

{{-- 4. ANALYTICS GRID: % QC PER BRANCH & PEMAHAMAN BILLING --}}
<div class="analytics-grid">
    <section class="card section-card">
        <div class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent"></span>
                <div>
                    <h2>% QC Selesai per Branch</h2>
                    <p>Klik nama branch untuk memfilter wilayah secara langsung</p>
                </div>
            </div>
            <span class="badge badge-neutral">{{ $branchProgressList->count() }} Branch</span>
        </div>

        <div class="progress-list">
            @forelse($branchProgressList as $idx => $item)
            @php
            $bId = data_get($item, 'id', '');
            $bName = data_get($item, 'name') ?? data_get($item, 'nama_branch', '-');
            $bTotal = (int) data_get($item, 'total', 0);
            $bDone = (int) (data_get($item, 'sudah_qc') ?? data_get($item, 'done', 0));
            $bPct = $bTotal > 0 ? round(($bDone / $bTotal) * 100) : (int) data_get($item, 'percentage', 0);
            $rankCls = $idx === 0 ? 'rank-1' : ($idx === 1 ? 'rank-2' : ($idx === 2 ? 'rank-3' : 'rank-default'));
            @endphp
            <a href="{{ url()->current() }}?branch_id={{ $bId }}&month={{ $selectedMonth }}" class="rg-branch-link">
                <span class="rank-badge {{ $rankCls }}">{{ $idx + 1 }}</span>
                <div class="rank-progress-body">
                    <div class="progress-meta">
                        <span class="progress-name">{{ $bName }}</span>
                        <span class="progress-stat"><strong>{{ $bPct }}%</strong> <small>({{ $bDone }}/{{ $bTotal }})</small></span>
                    </div>
                    <progress class="native-progress progress-red" value="{{ min(100, max(0, $bPct)) }}" max="100"></progress>
                </div>
            </a>
            @empty
            <div class="empty-state">Belum ada data branch pada wilayah ini.</div>
            @endforelse
        </div>
    </section>

    <section class="card section-card">
        <div class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent"></span>
                <div>
                    <h2>Pemahaman Billing</h2>
                    <p>Ringkasan tingkat pemahaman tagihan dari {{ number_format($total) }} pelanggan</p>
                </div>
            </div>
        </div>

        <div class="billing-interactive-layout">
            <div class="donut-wrapper">
                <canvas
                    id="regionBillingChart"
                    class="rg-donut-canvas"
                    width="152"
                    height="152"
                    data-paham="{{ $paham }}"
                    data-edukasi="{{ $perluEdukasi }}"
                    data-belum="{{ $belumBilling }}"></canvas>
                <div class="donut-center-label">
                    <strong>{{ $pctPaham }}%</strong>
                    <span>Paham</span>
                    <small>{{ number_format($paham) }}/{{ number_format($total) }}</small>
                </div>
            </div>

            <div class="billing-legend-list">
                <div class="billing-legend-item">
                    <div class="progress-meta">
                        <span class="progress-name"><i class="legend-dot dot-green"></i>Paham</span>
                        <span class="progress-stat"><strong>{{ $pctPaham }}%</strong> <small>({{ $paham }})</small></span>
                    </div>
                    <progress class="native-progress" value="{{ $pctPaham }}" max="100"></progress>
                </div>

                <div class="billing-legend-item">
                    <div class="progress-meta">
                        <span class="progress-name"><i class="legend-dot dot-amber"></i>Perlu Diedukasi</span>
                        <span class="progress-stat"><strong>{{ $pctEdukasi }}%</strong> <small>({{ $perluEdukasi }})</small></span>
                    </div>
                    <progress class="native-progress progress-amber" value="{{ $pctEdukasi }}" max="100"></progress>
                </div>

                <div class="billing-legend-item">
                    <div class="progress-meta">
                        <span class="progress-name"><i class="legend-dot dot-slate"></i>Belum Dikonfirmasi</span>
                        <span class="progress-stat"><strong>{{ $pctBelumBill }}%</strong> <small>({{ $belumBilling }})</small></span>
                    </div>
                    <progress class="native-progress progress-slate" value="{{ $pctBelumBill }}" max="100"></progress>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- 5. TABEL PERFORMA AGENCY (FULL WIDTH) --}}
<section class="card table-card">
    <div class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent"></span>
            <div>
                <h2>Performa Agency</h2>
                <p>Ketik nama agency atau branch untuk mencari instan</p>
            </div>
        </div>

        <div class="table-header-tools">
            <div class="table-search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="text" id="rgAgencySearch" placeholder="Cari Agency atau Branch...">
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="rgAgencyTable">
            <thead>
                <tr>
                    <th>Agency</th>
                    <th>Branch</th>
                    <th>Total</th>
                    <th>QC Selesai</th>
                    <th>Perlu Edukasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($agencyPerfList as $agRow)
                <tr>
                    <td><strong>{{ data_get($agRow, 'name') ?? data_get($agRow, 'agency_name', '-') }}</strong></td>
                    <td>{{ data_get($agRow, 'branch_name', '-') }}</td>
                    <td><strong>{{ number_format((int) data_get($agRow, 'total', 0)) }}</strong></td>
                    <td><span class="badge badge-success">{{ number_format((int) data_get($agRow, 'sudah_qc', 0)) }}</span></td>
                    <td><span class="badge badge-warning">{{ number_format((int) data_get($agRow, 'perlu_edukasi', 0)) }}</span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="empty-cell">Belum ada data performa agency untuk filter yang dipilih.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- 6. TABEL PERFORMA SALES (FULL WIDTH) --}}
<section class="card table-card">
    <div class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent"></span>
            <div>
                <h2>Performa Sales</h2>
                <p>Pencarian instan &amp; pemeringkatan kualitas pelanggan per Sales Force (SF)</p>
            </div>
        </div>

        <div class="table-header-tools">
            <div class="table-search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="text" id="rgSalesSearch" placeholder="Ketik Kode SF / Nama SF...">
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="rgSalesTable">
            <thead>
                <tr>
                    <th>Kode SF</th>
                    <th>Nama Sales (SF)</th>
                    <th>Branch</th>
                    <th>Total Pelanggan</th>
                    <th>QC Selesai</th>
                    <th>Paham Billing</th>
                    <th>Perlu Edukasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($salesPerfList as $sfRow)
                <tr>
                    <td><strong>{{ data_get($sfRow, 'kode_sf', '-') }}</strong></td>
                    <td>{{ data_get($sfRow, 'nama_sf', '-') }}</td>
                    <td>{{ data_get($sfRow, 'branch_name', '-') }}</td>
                    <td><strong>{{ number_format((int) data_get($sfRow, 'total', 0)) }}</strong></td>
                    <td><span class="badge badge-success">{{ number_format((int) data_get($sfRow, 'sudah_qc', 0)) }}</span></td>
                    <td><span class="badge badge-info">{{ number_format((int) data_get($sfRow, 'paham_billing', 0)) }}</span></td>
                    <td><span class="badge badge-warning">{{ number_format((int) data_get($sfRow, 'perlu_edukasi', 0)) }}</span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty-cell">Belum ada data performa sales untuk filter yang dipilih.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const canvas = document.getElementById('regionBillingChart');
        if (canvas && typeof Chart !== 'undefined') {
            const paham = Number(canvas.dataset.paham || 0);
            const edukasi = Number(canvas.dataset.edukasi || 0);
            const belum = Number(canvas.dataset.belum || 0);
            const hasData = (paham + edukasi + belum) > 0;

            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: ['Paham', 'Perlu Diedukasi', 'Belum Dikonfirmasi'],
                    datasets: [{
                        data: hasData ? [paham, edukasi, belum] : [0, 0, 1],
                        backgroundColor: hasData ? ['#16a34a', '#f59e0b', '#e2e8f0'] : ['#e2e8f0', '#e2e8f0', '#e2e8f0'],
                        borderWidth: 0
                    }]
                },
                options: {
                    cutout: '72%',
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: hasData
                        }
                    }
                }
            });
        }

        function bindSearch(inputId, tableId) {
            const input = document.getElementById(inputId);
            const table = document.getElementById(tableId);
            if (!input || !table) return;
            input.addEventListener('input', function() {
                const q = this.value.toLowerCase().trim();
                table.querySelectorAll('tbody tr').forEach(function(row) {
                    if (row.children.length === 1) return;
                    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        }

        bindSearch('rgAgencySearch', 'rgAgencyTable');
        bindSearch('rgSalesSearch', 'rgSalesTable');
    });
</script>
@endpush
@endsection