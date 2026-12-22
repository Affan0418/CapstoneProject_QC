@extends('layouts.workspace')

@section('title', 'Dashboard Region — QC Monitoring')
@section('breadcrumb', 'Dashboard')

@section('content')
@php
$userName = auth()->user()->name ?? 'Admin Region';
$fmtPct = fn (float $val): string => rtrim(rtrim(number_format($val, 1, ',', '.'), '0'), ',');

$total = (int) ($totalPelanggan ?? $totalCustomers ?? data_get($stats ?? null, 'total', 0));
$selesai = (int) ($qcSelesai ?? $sudahQc ?? $completedQc ?? data_get($stats ?? null, 'sudah_qc', 0));
$inProgress = (int) ($qcInProgress ?? $inProgressQc ?? data_get($stats ?? null, 'in_progress', 0));
$belum = (int) ($belumDihubungi ?? $belumQc ?? $pendingQc ?? max(0, $total - $selesai - $inProgress));

$pctSelesai = $total > 0 ? round(($selesai / $total) * 100, 1) : 0.0;
$pctInProgress = $total > 0 ? round(($inProgress / $total) * 100, 1) : 0.0;
$pctBelum = $total > 0 ? round(($belum / $total) * 100, 1) : 0.0;

$paham = (int) ($pahamBilling ?? data_get($billingStats ?? null, 'paham', 0));
$perluEdukasi = (int) ($perluDiedukasi ?? data_get($billingStats ?? null, 'perlu_diedukasi', 0));
$belumBilling = max(0, $total - $paham - $perluEdukasi);

$pctPaham = $total > 0 ? round(($paham / $total) * 100, 1) : 0.0;
$pctEdukasi = $total > 0 ? round(($perluEdukasi / $total) * 100, 1) : 0.0;
$pctBelumBill = $total > 0 ? round(($belumBilling / $total) * 100, 1) : 0.0;

$selectedBranch = (string) ($branchId ?? '');
$selectedAgency = (string) ($agencyId ?? '');
$selectedMonth = (string) ($selectedPeriod ?? 'all');
$initSalesSearch = (string) ($salesSearch ?? '');
$initSalesSort = (string) ($salesSort ?? 'total_desc');

$scopeBranchLabel = $selectedBranchName ?? 'Semua Branch (Sumbagsel)';
$scopeAgencyLabel = $selectedAgencyName ?? 'Semua Agency';
$scopePeriodLabel = $selectedPeriodLabel ?? 'Semua Periode';
$heroScopeBadge = $selectedBranchName ? $selectedBranchName . ' • Region Sumbagsel' : 'Telkomsel Region Sumbagsel';
$heroScopeText = $selectedBranchName ? $selectedBranchName . ' (Region Sumbagsel)' : 'Telkomsel Region Sumbagsel';
$isFilterActive = (bool) ($hasActiveFilter ?? ($selectedBranch !== '' || $selectedAgency !== '' || $selectedMonth !== 'all'));

$branchList = collect($branches ?? []);
$agencyList = collect($agencies ?? []);
$monthOptions = collect($periods ?? $months ?? []);

$branchProgressList = collect($branchStats ?? $branchProgress ?? $branchSummary ?? []);
if ($branchProgressList->isEmpty() && $branchList->isNotEmpty()) {
    $branchProgressList = $branchList->map(function ($b, $key) {
        $id = is_scalar($b) ? (string) $key : (string) data_get($b, 'id', $key);
        $name = is_scalar($b) ? (string) $b : (data_get($b, 'name') ?? data_get($b, 'branch_name') ?? data_get($b, 'nama_branch') ?? data_get($b, 'nama', '-'));
        return (object) [
            'id' => $id,
            'name' => $name,
            'total' => (int) data_get($b, 'total', 0),
            'sudah_qc' => (int) data_get($b, 'sudah_qc', 0),
            'percentage' => (float) data_get($b, 'percentage', 0),
        ];
    })->values();
}

$agencyPayload = $agencyPerformancePayload ?? collect($agencyPerformance ?? $agencyStats ?? [])->map(function ($a) {
    $t = (int) data_get($a, 'total', 0);
    $d = (int) data_get($a, 'sudah_qc', 0);
    $e = (int) data_get($a, 'perlu_edukasi', 0);
    return [
        'id' => (int) data_get($a, 'id', 0),
        'name' => (string) (data_get($a, 'name') ?? data_get($a, 'agency_name', '-')),
        'branch_name' => (string) data_get($a, 'branch_name', '-'),
        'is_active' => (bool) data_get($a, 'is_active', true),
        'total' => $t,
        'qc_selesai' => $d,
        'qc_pct' => $t > 0 ? round(($d / $t) * 100, 1) : 0.0,
        'paham_billing' => (int) data_get($a, 'paham_billing', 0),
        'perlu_edukasi' => $e,
        'edukasi_pct' => $t > 0 ? round(($e / $t) * 100, 1) : 0.0,
    ];
})->values()->all();

$salesPayload = $salesPerformancePayload ?? collect($salesPerformance ?? $salesStats ?? [])->map(function ($s) {
    $t = (int) data_get($s, 'total', 0);
    $d = (int) data_get($s, 'sudah_qc', 0);
    $e = (int) data_get($s, 'perlu_edukasi', 0);
    return [
        'kode_sf' => (string) data_get($s, 'kode_sf', '-'),
        'nama_sf' => (string) data_get($s, 'nama_sf', '-'),
        'branch_name' => (string) data_get($s, 'branch_name', '-'),
        'total' => $t,
        'qc_selesai' => $d,
        'qc_pct' => $t > 0 ? round(($d / $t) * 100, 1) : 0.0,
        'paham_billing' => (int) data_get($s, 'paham_billing', 0),
        'perlu_edukasi' => $e,
        'edukasi_pct' => $t > 0 ? round(($e / $t) * 100, 1) : 0.0,
    ];
})->values()->all();

$monitoringAgencyUrl = \Illuminate\Support\Facades\Route::has('region.agencies.index')
    ? route('region.agencies.index', array_filter([
        'branch_id' => $selectedBranch !== '' ? $selectedBranch : null,
        'month' => $selectedMonth !== 'all' ? $selectedMonth : null,
    ]))
    : null;
@endphp

{{-- 1. HERO BANNER --}}
<section class="hero-banner dash-hero-refined">
    <div class="hero-content">
        <div class="hero-badge-row">
            <span class="live-dot"></span>
            <span>Pemantauan Aktif &bull; {{ $heroScopeBadge }}</span>
        </div>
        <h1>Selamat Datang, {{ $userName }}!</h1>
        <p>Ringkasan interaktif kualitas layanan dan progres Quality Control <strong>{{ $heroScopeText }}</strong>.</p>
        <div class="dash-hero-meta">
            <span>Wilayah: <strong>{{ $scopeBranchLabel }}</strong></span>
            <span class="dash-meta-dot">&bull;</span>
            <span>Agency: <strong>{{ $scopeAgencyLabel }}</strong></span>
            <span class="dash-meta-dot">&bull;</span>
            <span>Periode: <strong>{{ $scopePeriodLabel }}</strong></span>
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
    <form method="GET" action="{{ route('region.dashboard') }}" class="rg-filter-grid">
        <div class="rg-filter-item">
            <label for="rgBranchSelect">Area / Branch</label>
            <select id="rgBranchSelect" name="branch_id" class="rg-select"
                onchange="const ag = document.getElementById('rgAgencySelect'); if (ag) ag.value = ''; this.form.submit();">
                <option value="">Semua Branch (Sumbagsel)</option>
                @foreach($branchList as $brKey => $br)
                @php
                $brId = is_scalar($br) ? (string) $brKey : (string) data_get($br, 'id', $brKey);
                $brName = is_scalar($br) ? (string) $br : (data_get($br, 'name') ?? data_get($br, 'branch_name') ?? data_get($br, 'nama_branch', '-'));
                @endphp
                <option value="{{ $brId }}" {{ $selectedBranch === $brId ? 'selected' : '' }}>{{ $brName }}</option>
                @endforeach
            </select>
        </div>

        <div class="rg-filter-item">
            <label for="rgAgencySelect">Agency (SPV)</label>
            <select id="rgAgencySelect" name="agency_id" class="rg-select" onchange="this.form.submit()">
                <option value="">{{ $selectedBranchName ? 'Semua Agency di ' . $selectedBranchName : 'Semua Agency' }}</option>
                @foreach($agencyList as $agKey => $ag)
                @php
                $agId = is_scalar($ag) ? (string) $agKey : (string) data_get($ag, 'id', $agKey);
                $agName = is_scalar($ag) ? (string) $ag : (data_get($ag, 'name') ?? data_get($ag, 'agency_name') ?? data_get($ag, 'nama_agency', '-'));
                @endphp
                <option value="{{ $agId }}" {{ $selectedAgency === $agId ? 'selected' : '' }}>{{ $agName }}</option>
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
                <option value="{{ $mVal }}" {{ $selectedMonth === $mVal ? 'selected' : '' }}>{{ $mLbl }}</option>
                @endforeach
            </select>
        </div>

        @if($isFilterActive)
            <a href="{{ route('region.dashboard') }}" class="btn btn-outline rg-reset-btn">Reset Filter</a>
        @else
            <button type="button" class="btn btn-outline rg-reset-btn" disabled>Reset Filter</button>
        @endif
    </form>
</section>

{{-- 3. 4 KARTU KPI --}}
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
            <div class="kpi-value">{{ number_format($total, 0, ',', '.') }}</div>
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
                <span class="kpi-share-pill">{{ $fmtPct($pctSelesai) }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($selesai, 0, ',', '.') }}</div>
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
                <span class="kpi-share-pill">{{ $fmtPct($pctInProgress) }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($inProgress, 0, ',', '.') }}</div>
            <div class="kpi-sub">Sudah dihubungi / dalam follow-up</div>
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
                <span class="kpi-share-pill">{{ $fmtPct($pctBelum) }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($belum, 0, ',', '.') }}</div>
            <div class="kpi-sub">Belum ada percobaan panggilan</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                    <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                </svg>
            </div>
        </div>
    </article>
</section>

{{-- 4. ANALYTICS GRID --}}
<div class="analytics-grid">
    <section class="card section-card">
        <div class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent"></span>
                <div>
                    <h2>% QC Selesai per Branch</h2>
                    <p>Klik branch untuk pindah filter cepat (klik lagi untuk semua branch)</p>
                </div>
            </div>
            <span class="badge badge-neutral">{{ $branchProgressList->count() }} Branch</span>
        </div>

        <div class="progress-list">
            @forelse($branchProgressList as $idx => $item)
            @php
            $bId = (string) data_get($item, 'id', '');
            $bName = data_get($item, 'name') ?? data_get($item, 'nama_branch', '-');
            $bTotal = (int) data_get($item, 'total', 0);
            $bDone = (int) (data_get($item, 'sudah_qc') ?? data_get($item, 'done', 0));
            $bPct = $bTotal > 0 ? round(($bDone / $bTotal) * 100, 1) : (float) data_get($item, 'percentage', 0);
            $isActiveBranch = $selectedBranch !== '' && $selectedBranch === $bId;
            $rankCls = $idx === 0 ? 'rank-1' : ($idx === 1 ? 'rank-2' : ($idx === 2 ? 'rank-3' : 'rank-default'));
            $branchParams = $isActiveBranch
                ? array_filter(['month' => $selectedMonth !== 'all' ? $selectedMonth : null])
                : array_filter(['branch_id' => $bId, 'month' => $selectedMonth !== 'all' ? $selectedMonth : null]);
            @endphp
            <a href="{{ route('region.dashboard', $branchParams) }}"
               class="rg-branch-link {{ $isActiveBranch ? 'is-active' : '' }}"
               title="{{ $isActiveBranch ? 'Klik untuk menampilkan semua branch' : 'Filter ke ' . $bName }}">
                <span class="rank-badge {{ $rankCls }}">{{ $idx + 1 }}</span>
                <div class="rank-progress-body">
                    <div class="progress-meta">
                        <span class="progress-name rg-branch-name">
                            <span>{{ $bName }}</span>
                            @if($isActiveBranch)
                                <span class="badge rg-branch-active-badge">Aktif</span>
                            @endif
                        </span>
                        <span class="progress-stat"><strong>{{ $fmtPct($bPct) }}%</strong> <small>({{ number_format($bDone, 0, ',', '.') }}/{{ number_format($bTotal, 0, ',', '.') }})</small></span>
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
                    <p>Ringkasan tingkat pemahaman tagihan dari {{ number_format($total, 0, ',', '.') }} pelanggan</p>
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
                    <strong>{{ $fmtPct($pctPaham) }}%</strong>
                    <span>Paham</span>
                    <small>{{ number_format($paham, 0, ',', '.') }}/{{ number_format($total, 0, ',', '.') }}</small>
                </div>
            </div>

            <div class="billing-legend-list">
                <div class="billing-legend-item">
                    <div class="progress-meta">
                        <span class="progress-name"><i class="legend-dot dot-green"></i>Paham</span>
                        <span class="progress-stat"><strong>{{ $fmtPct($pctPaham) }}%</strong> <small>({{ number_format($paham, 0, ',', '.') }})</small></span>
                    </div>
                    <progress class="native-progress" value="{{ min(100, max(0, $pctPaham)) }}" max="100"></progress>
                </div>

                <div class="billing-legend-item">
                    <div class="progress-meta">
                        <span class="progress-name"><i class="legend-dot dot-amber"></i>Perlu Diedukasi</span>
                        <span class="progress-stat"><strong>{{ $fmtPct($pctEdukasi) }}%</strong> <small>({{ number_format($perluEdukasi, 0, ',', '.') }})</small></span>
                    </div>
                    <progress class="native-progress progress-amber" value="{{ min(100, max(0, $pctEdukasi)) }}" max="100"></progress>
                </div>

                <div class="billing-legend-item">
                    <div class="progress-meta">
                        <span class="progress-name"><i class="legend-dot dot-slate"></i>Belum Dikonfirmasi</span>
                        <span class="progress-stat"><strong>{{ $fmtPct($pctBelumBill) }}%</strong> <small>({{ number_format($belumBilling, 0, ',', '.') }})</small></span>
                    </div>
                    <progress class="native-progress progress-slate" value="{{ min(100, max(0, $pctBelumBill)) }}" max="100"></progress>
                </div>
            </div>
        </div>

        <p class="rg-donut-note">
            <span class="rg-donut-note-icon" aria-hidden="true">i</span>
            <span>Status pemahaman tagihan dapat terisi saat QC masih <em>In Progress</em>, sehingga total <strong>Paham + Perlu Diedukasi</strong> bisa berbeda dari angka <strong>QC Selesai</strong>.</span>
        </p>
    </section>
</div>

{{-- 5. TABEL PERFORMA AGENCY (5 BARIS/HALAMAN) --}}
<section class="card table-card">
    <div class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent"></span>
            <div>
                <h2>
                    Performa Agency
                    <span class="rg-count-chip" id="rgAgencyCountChip">{{ count($agencyPayload) }} agency</span>
                </h2>
                <p>Termasuk agency aktif dengan 0 PS. Gunakan cari (Enter), urutkan, atau buka Monitoring Agency untuk rincian penuh.</p>
            </div>
        </div>

        <div class="table-header-tools rg-perf-tools">
            <div class="table-search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" id="rgAgencySearch" placeholder="Cari Agency atau Branch... (Enter)" autocomplete="off">
            </div>

            <select id="rgAgencySort" class="rg-sort-select" aria-label="Urutkan Performa Agency">
                <option value="qc_pct_desc">% QC Tertinggi</option>
                <option value="qc_pct_asc">% QC Terendah</option>
                <option value="total_desc">Total Pelanggan Terbanyak</option>
                <option value="edukasi_desc">Perlu Edukasi Terbanyak</option>
            </select>

            @if($monitoringAgencyUrl)
                <a href="{{ $monitoringAgencyUrl }}" class="rg-view-all-link">Lihat Semua &rarr;</a>
            @endif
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
            <tbody id="rgAgencyTbody">
                <tr>
                    <td colspan="5" class="empty-cell">Memuat data performa agency...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <footer class="rg-table-footer">
        <span class="rg-table-meta" id="rgAgencyMeta">Menampilkan 0 data</span>
        <div class="rg-pager" id="rgAgencyPager" hidden>
            <button type="button" class="rg-page-btn" id="rgAgencyPrev">&larr; Sebelumnya</button>
            <span class="rg-page-info" id="rgAgencyPageInfo">1 / 1</span>
            <button type="button" class="rg-page-btn" id="rgAgencyNext">Berikutnya &rarr;</button>
        </div>
    </footer>
</section>

{{-- 6. TABEL PERFORMA SALES (10 BARIS/HALAMAN) --}}
<section class="card table-card">
    <div class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent"></span>
            <div>
                <h2>
                    Performa Sales
                    <span class="rg-count-chip" id="rgSalesCountChip">{{ count($salesPayload) }} SF</span>
                </h2>
                <p>Pencarian seluruh Sales Force (SF) dengan tekan Enter &amp; pemeringkatan kualitas penjualan.</p>
            </div>
        </div>

        <div class="table-header-tools rg-perf-tools">
            <div class="table-search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" id="rgSalesSearch" value="{{ $initSalesSearch }}" placeholder="Ketik Kode SF / Nama SF / Branch... (Enter)" autocomplete="off">
            </div>

            <select id="rgSalesSort" class="rg-sort-select" aria-label="Urutkan Performa Sales">
                <option value="total_desc" {{ $initSalesSort === 'total_desc' ? 'selected' : '' }}>Total Pelanggan Terbanyak</option>
                <option value="edukasi_desc" {{ $initSalesSort === 'edukasi_desc' ? 'selected' : '' }}>Perlu Edukasi Terbanyak</option>
                <option value="qc_pct_desc" {{ $initSalesSort === 'qc_pct_desc' ? 'selected' : '' }}>% QC Selesai Tertinggi</option>
                <option value="qc_pct_asc" {{ $initSalesSort === 'qc_pct_asc' ? 'selected' : '' }}>% QC Selesai Terendah</option>
                <option value="paham_desc" {{ $initSalesSort === 'paham_desc' ? 'selected' : '' }}>Paham Billing Terbanyak</option>
            </select>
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
            <tbody id="rgSalesTbody">
                <tr>
                    <td colspan="7" class="empty-cell">Memuat data performa sales...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <footer class="rg-table-footer">
        <span class="rg-table-meta" id="rgSalesMeta">Menampilkan 0 data</span>
        <div class="rg-pager" id="rgSalesPager" hidden>
            <button type="button" class="rg-page-btn" id="rgSalesPrev">&larr; Sebelumnya</button>
            <span class="rg-page-info" id="rgSalesPageInfo">1 / 1</span>
            <button type="button" class="rg-page-btn" id="rgSalesNext">Berikutnya &rarr;</button>
        </div>
    </footer>
</section>

<script id="rgAgencyJson" type="application/json">@json($agencyPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
<script id="rgSalesJson" type="application/json">@json($salesPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>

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
                    plugins: { legend: { display: false }, tooltip: { enabled: hasData } }
                }
            });
        }

        const numFmt = new Intl.NumberFormat('id-ID');
        const pctFmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const badge = (n, cls) => `<span class="badge ${n > 0 ? cls : 'rg-pill-zero'}">${numFmt.format(n)}</span>`;
        const parseJson = (id) => {
            try {
                const parsed = JSON.parse(document.getElementById(id)?.textContent || '[]');
                return Array.isArray(parsed) ? parsed : [];
            } catch (_) {
                return [];
            }
        };

        const mountPagedTable = (cfg) => {
            const el = (id) => document.getElementById(id);
            const tbody = el(cfg.tbodyId);
            if (!tbody) return;

            const searchEl = el(cfg.searchId);
            const sortEl = el(cfg.sortId);
            const metaEl = el(cfg.metaId);
            const pagerEl = el(cfg.pagerId);
            const prevBtn = el(cfg.prevId);
            const nextBtn = el(cfg.nextId);
            const infoEl = el(cfg.infoId);
            const chipEl = el(cfg.chipId);
            let page = 1;

            const render = () => {
                const q = (searchEl?.value || '').trim().toLowerCase();
                const filtered = (q ? cfg.data.filter((item) => cfg.matchFn(item, q)) : cfg.data.slice())
                    .sort((a, b) => cfg.sortFn(a, b, sortEl?.value || cfg.defaultSort));

                const total = filtered.length;
                const totalPages = Math.max(1, Math.ceil(total / cfg.pageSize));
                page = Math.min(page, totalPages);

                const start = (page - 1) * cfg.pageSize;
                const slice = filtered.slice(start, start + cfg.pageSize);

                if (chipEl) {
                    chipEl.textContent = q
                        ? `${numFmt.format(total)}/${numFmt.format(cfg.data.length)} ${cfg.unit}`
                        : `${numFmt.format(cfg.data.length)} ${cfg.unit}`;
                }

                if (!slice.length) {
                    tbody.innerHTML = `<tr><td colspan="${cfg.colspan}" class="empty-cell">${esc(cfg.emptyText)}</td></tr>`;
                    if (metaEl) metaEl.textContent = q ? `Tidak ada hasil untuk "${q}".` : 'Belum ada data.';
                    if (pagerEl) pagerEl.hidden = true;
                    return;
                }

                tbody.innerHTML = slice.map(cfg.rowHtml).join('');
                if (metaEl) metaEl.textContent = `Menampilkan ${numFmt.format(start + 1)}–${numFmt.format(start + slice.length)} dari ${numFmt.format(total)} ${cfg.unit}`;
                if (pagerEl) {
                    pagerEl.hidden = totalPages <= 1;
                    if (infoEl) infoEl.textContent = `${page} / ${totalPages}`;
                    if (prevBtn) prevBtn.disabled = page <= 1;
                    if (nextBtn) nextBtn.disabled = page >= totalPages;
                }
            };

            searchEl?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    page = 1;
                    render();
                }
            });
            searchEl?.addEventListener('search', () => {
                if (!searchEl.value.trim()) {
                    page = 1;
                    render();
                }
            });
            sortEl?.addEventListener('change', () => { page = 1; render(); });
            prevBtn?.addEventListener('click', () => { if (page > 1) { page--; render(); } });
            nextBtn?.addEventListener('click', () => { page++; render(); });
            render();
        };

        const cmpName = (a, b) => String(a || '').localeCompare(String(b || ''), 'id');

        mountPagedTable({
            data: parseJson('rgAgencyJson'),
            pageSize: 5,
            colspan: 5,
            unit: 'agency',
            defaultSort: 'qc_pct_desc',
            tbodyId: 'rgAgencyTbody',
            searchId: 'rgAgencySearch',
            sortId: 'rgAgencySort',
            metaId: 'rgAgencyMeta',
            pagerId: 'rgAgencyPager',
            prevId: 'rgAgencyPrev',
            nextId: 'rgAgencyNext',
            infoId: 'rgAgencyPageInfo',
            chipId: 'rgAgencyCountChip',
            emptyText: 'Belum ada data performa agency untuk filter yang dipilih.',
            matchFn: (a, q) => String(a.name || '').toLowerCase().includes(q) || String(a.branch_name || '').toLowerCase().includes(q),
            sortFn: (a, b, mode) => {
                if (mode === 'qc_pct_asc') return ((a.total === 0) - (b.total === 0)) || (a.qc_pct - b.qc_pct) || (b.total - a.total) || cmpName(a.name, b.name);
                if (mode === 'total_desc') return (b.total - a.total) || (b.qc_pct - a.qc_pct) || cmpName(a.name, b.name);
                if (mode === 'edukasi_desc') return (b.perlu_edukasi - a.perlu_edukasi) || (b.edukasi_pct - a.edukasi_pct) || (b.total - a.total) || cmpName(a.name, b.name);
                return (b.qc_pct - a.qc_pct) || (b.qc_selesai - a.qc_selesai) || (b.total - a.total) || cmpName(a.name, b.name);
            },
            rowHtml: (a) => `
                <tr class="${a.perlu_edukasi > 0 ? 'rg-flag-row' : ''}">
                    <td><strong>${esc(a.name)}</strong>${a.is_active ? '' : '<span class="rg-tag-inactive">Nonaktif</span>'}</td>
                    <td>${esc(a.branch_name)}</td>
                    <td><strong>${numFmt.format(a.total)}</strong></td>
                    <td>
                        <div class="rg-progress-cell">
                            ${badge(a.qc_selesai, 'badge-success')}
                            <div class="rg-mini-bar" aria-hidden="true">
                                <div class="rg-mini-bar-fill" style="width:${Math.min(100, Math.max(0, Number(a.qc_pct) || 0))}%;"></div>
                            </div>
                            <span class="rg-pct-label">${pctFmt.format(a.qc_pct)}%</span>
                        </div>
                    </td>
                    <td>${badge(a.perlu_edukasi, 'badge-warning')}${a.total > 0 && a.perlu_edukasi > 0 ? `<span class="rg-sub-pct">${pctFmt.format(a.edukasi_pct)}%</span>` : ''}</td>
                </tr>`
        });

        mountPagedTable({
            data: parseJson('rgSalesJson'),
            pageSize: 10,
            colspan: 7,
            unit: 'SF',
            defaultSort: 'total_desc',
            tbodyId: 'rgSalesTbody',
            searchId: 'rgSalesSearch',
            sortId: 'rgSalesSort',
            metaId: 'rgSalesMeta',
            pagerId: 'rgSalesPager',
            prevId: 'rgSalesPrev',
            nextId: 'rgSalesNext',
            infoId: 'rgSalesPageInfo',
            chipId: 'rgSalesCountChip',
            emptyText: 'Belum ada data performa sales untuk filter yang dipilih.',
            matchFn: (s, q) => String(s.kode_sf || '').toLowerCase().includes(q) || String(s.nama_sf || '').toLowerCase().includes(q) || String(s.branch_name || '').toLowerCase().includes(q),
            sortFn: (a, b, mode) => {
                if (mode === 'edukasi_desc') return (b.perlu_edukasi - a.perlu_edukasi) || (b.edukasi_pct - a.edukasi_pct) || (b.total - a.total) || cmpName(a.nama_sf, b.nama_sf);
                if (mode === 'qc_pct_desc') return (b.qc_pct - a.qc_pct) || (b.qc_selesai - a.qc_selesai) || (b.total - a.total) || cmpName(a.nama_sf, b.nama_sf);
                if (mode === 'qc_pct_asc') return ((a.total === 0) - (b.total === 0)) || (a.qc_pct - b.qc_pct) || (b.total - a.total) || cmpName(a.nama_sf, b.nama_sf);
                if (mode === 'paham_desc') return (b.paham_billing - a.paham_billing) || (b.qc_selesai - a.qc_selesai) || (b.total - a.total) || cmpName(a.nama_sf, b.nama_sf);
                return (b.total - a.total) || (b.perlu_edukasi - a.perlu_edukasi) || (b.qc_selesai - a.qc_selesai) || cmpName(a.nama_sf, b.nama_sf);
            },
            rowHtml: (s) => `
                <tr class="${s.perlu_edukasi > 0 ? 'rg-flag-row' : ''}">
                    <td><strong>${esc(s.kode_sf)}</strong></td>
                    <td>${esc(s.nama_sf)}</td>
                    <td>${esc(s.branch_name)}</td>
                    <td><strong>${numFmt.format(s.total)}</strong></td>
                    <td>${badge(s.qc_selesai, 'badge-success')}${s.total > 0 && s.qc_selesai > 0 ? `<span class="rg-sub-pct">${pctFmt.format(s.qc_pct)}%</span>` : ''}</td>
                    <td>${badge(s.paham_billing, 'badge-info')}</td>
                    <td>${badge(s.perlu_edukasi, 'badge-warning')}${s.total > 0 && s.perlu_edukasi > 0 ? `<span class="rg-sub-pct">${pctFmt.format(s.edukasi_pct)}%</span>` : ''}</td>
                </tr>`
        });
    });
</script>
@endpush
@endsection