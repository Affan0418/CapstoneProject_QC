@extends('layouts.workspace')

@section('title', 'Monitoring Agency — QC Monitoring')
@section('breadcrumb', 'Monitoring Agency')

@section('content')
@php
use Illuminate\Support\Facades\Route;

$selectedBranch = (string) ($branchId ?? request('branch_id', ''));
$selectedStatus = (string) ($status ?? request('status', ''));
$selectedMonth  = (string) ($selectedPeriod ?? request('month', 'all'));
$searchQuery    = (string) ($search ?? request('q', request('search', '')));

$scopeBranchLabel = $selectedBranchName ?? 'Semua Branch (Sumbagsel)';
$scopeStatusLabel = $selectedStatusLabel ?? 'Semua Status';
$scopePeriodLabel = $selectedPeriodLabel ?? 'Semua Periode';
$heroScopeBadge   = $selectedBranchName
    ? 'Monitoring Agency (SPV) • ' . $selectedBranchName
    : 'Monitoring Agency (SPV) • Semua Wilayah (Sumbagsel)';
$isFilterActive   = (bool) ($hasActiveFilter ?? (
    $selectedBranch !== ''
    || $selectedStatus !== ''
    || $selectedMonth !== 'all'
    || $searchQuery !== ''
));

$branchList   = collect($branches ?? []);
$monthOptions = collect($periods ?? $months ?? []);

$rawAgencies = $agencies ?? $agencyStats ?? $agencyPerformance ?? [];
$isPaginated = is_object($rawAgencies) && method_exists($rawAgencies, 'items');
$agencyRows  = collect($isPaginated ? $rawAgencies->items() : $rawAgencies);

// Statistik KPI (sinkron dengan controller)
$totalAgencyCount = (int) ($totalAgencies ?? ($isPaginated ? $rawAgencies->total() : $agencyRows->count()));
$activeAgencyCount = (int) ($activeAgencies ?? $agencyRows->filter(function ($ag) {
    $st = data_get($ag, 'status');
    if ($st !== null) {
        return in_array(strtolower((string) $st), ['active', 'aktif', '1'], true);
    }
    return (bool) data_get($ag, 'is_active', true);
})->count());
$inactiveAgencyCount = (int) ($inactiveAgencies ?? max(0, $totalAgencyCount - $activeAgencyCount));

$sumCustomers = (int) ($totalCustomers ?? $agencyRows->sum(fn ($ag) => (int) (data_get($ag, 'total') ?? data_get($ag, 'total_pelanggan') ?? data_get($ag, 'customers_count', 0))));
$sumDone      = (int) ($totalQcDone ?? $agencyRows->sum(fn ($ag) => (int) (data_get($ag, 'sudah_qc') ?? data_get($ag, 'qc_selesai') ?? data_get($ag, 'completed_count', 0))));
$sumEdukasi   = (int) ($perluDiedukasi ?? $agencyRows->sum(fn ($ag) => (int) (data_get($ag, 'perlu_edukasi') ?? data_get($ag, 'perlu_diedukasi', 0))));

$avgQcPct = isset($avgQcCompletion)
    ? (int) round((float) $avgQcCompletion)
    : ($sumCustomers > 0 ? (int) round(($sumDone / $sumCustomers) * 100) : 0);

$pctEdukasi = $sumCustomers > 0 ? (int) round(($sumEdukasi / $sumCustomers) * 100) : 0;
$pctAktif   = $totalAgencyCount > 0 ? (int) round(($activeAgencyCount / $totalAgencyCount) * 100) : 0;

// Prioritaskan Performa Tertinggi dari controller (aman untuk pagination)
$bestAgencyRow = $agencyRows->sortByDesc(function ($ag) {
    $t = (int) (data_get($ag, 'total') ?? data_get($ag, 'total_pelanggan') ?? data_get($ag, 'customers_count', 0));
    $d = (int) (data_get($ag, 'sudah_qc') ?? data_get($ag, 'qc_selesai') ?? data_get($ag, 'completed_count', 0));
    return $t > 0 ? ($d / $t) : -1;
})->first();

$bestAgencyTotal  = (int) (data_get($bestAgencyRow, 'total') ?? data_get($bestAgencyRow, 'total_pelanggan') ?? data_get($bestAgencyRow, 'customers_count', 0));
$bestAgencyDone   = (int) (data_get($bestAgencyRow, 'sudah_qc') ?? data_get($bestAgencyRow, 'qc_selesai') ?? data_get($bestAgencyRow, 'completed_count', 0));
$fallbackBestPct  = $bestAgencyTotal > 0 ? (int) round(($bestAgencyDone / $bestAgencyTotal) * 100) : 0;
$fallbackBestName = $bestAgencyDone > 0
    ? (data_get($bestAgencyRow, 'name') ?? data_get($bestAgencyRow, 'agency_name') ?? data_get($bestAgencyRow, 'nama_agency', '-'))
    : 'Belum ada QC selesai';

$bestAgencyPct  = isset($bestAgencyPct) ? (int) $bestAgencyPct : $fallbackBestPct;
$bestAgencyName = isset($bestAgencyName) ? (string) $bestAgencyName : $fallbackBestName;
@endphp

{{-- 1. HERO BANNER (DINAMIS MENGIKUTI FILTER AKTIF) --}}
<section class="hero-banner dash-hero-refined">
    <div class="hero-content">
        <div class="hero-badge-row">
            <span class="live-dot"></span>
            <span>{{ $heroScopeBadge }}</span>
        </div>
        <h1>Monitoring Kinerja Agency</h1>
        <p>Pemantauan kapasitas, kontak PIC, dan progres pelaksanaan QC pada <strong>{{ $selectedBranchName ? 'Agency di ' . $selectedBranchName : 'seluruh Agency (SPV) di wilayah Sumbagsel' }}</strong>.</p>
        <div class="dash-hero-meta">
            <span>Wilayah: <strong>{{ $scopeBranchLabel }}</strong></span>
            <span class="dash-meta-dot">&bull;</span>
            <span>Status: <strong>{{ $scopeStatusLabel }}</strong></span>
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
    <form method="GET" action="{{ route('region.agencies.index') }}" class="rg-filter-grid">
        @if($searchQuery !== '')
            <input type="hidden" name="q" value="{{ $searchQuery }}">
        @endif

        <div class="rg-filter-item">
            <label for="maBranchSelect">Area / Branch</label>
            <select id="maBranchSelect" name="branch_id" class="rg-select" onchange="this.form.submit()">
                <option value="">Semua Branch (Sumbagsel)</option>
                @foreach($branchList as $brKey => $br)
                @php
                $brId   = is_scalar($br) ? (string) $brKey : (string) data_get($br, 'id', $brKey);
                $brName = is_scalar($br) ? (string) $br : (data_get($br, 'name') ?? data_get($br, 'branch_name') ?? data_get($br, 'nama_branch', '-'));
                @endphp
                <option value="{{ $brId }}" {{ $selectedBranch === $brId ? 'selected' : '' }}>
                    {{ $brName }}
                </option>
                @endforeach
            </select>
        </div>

        <div class="rg-filter-item">
            <label for="maStatusSelect">Status Agency</label>
            <select id="maStatusSelect" name="status" class="rg-select" onchange="this.form.submit()">
                <option value="" {{ $selectedStatus === '' ? 'selected' : '' }}>Semua Status</option>
                <option value="active" {{ $selectedStatus === 'active' ? 'selected' : '' }}>Agency Aktif</option>
                <option value="inactive" {{ $selectedStatus === 'inactive' ? 'selected' : '' }}>Agency Nonaktif</option>
            </select>
        </div>

        <div class="rg-filter-item">
            <label for="maMonthSelect">Periode PS (Bulan)</label>
            <select id="maMonthSelect" name="month" class="rg-select" onchange="this.form.submit()">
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

        @if($isFilterActive)
            <a href="{{ route('region.agencies.index') }}" class="btn btn-outline" style="height: 44px; display: inline-flex; align-items: center; justify-content: center;">
                Reset Filter
            </a>
        @else
            <button type="button" class="btn btn-outline" disabled style="height: 44px; display: inline-flex; align-items: center; justify-content: center; opacity: 0.45; cursor: not-allowed;">
                Reset Filter
            </button>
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
                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2" />
                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
                        </svg>
                    </span>
                    <span class="kpi-label">Agency Terdaftar</span>
                </div>
                <span class="kpi-share-pill">{{ $pctAktif }}% Aktif</span>
            </div>
            <div class="kpi-value">{{ number_format($totalAgencyCount) }}</div>
            <div class="kpi-sub">{{ $activeAgencyCount }} aktif &bull; {{ $inactiveAgencyCount }} nonaktif</div>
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
                    <span class="kpi-label">Rata-rata QC Selesai</span>
                </div>
                <span class="kpi-share-pill">{{ $avgQcPct }}%</span>
            </div>
            <div class="kpi-value">{{ $avgQcPct }}%</div>
            <div class="kpi-sub">{{ number_format($sumDone) }} dari {{ number_format($sumCustomers) }} pelanggan PS</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,27 Q80,25 150,21 T220,16 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                    <path d="M0,27 Q80,25 150,21 T220,16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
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
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                        </svg>
                    </span>
                    <span class="kpi-label">Performa Tertinggi</span>
                </div>
                <span class="kpi-share-pill">{{ $bestAgencyPct }}%</span>
            </div>
            <div class="kpi-value">{{ $bestAgencyPct }}%</div>
            <div class="kpi-sub">{{ $bestAgencyName }}</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                    <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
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
                    <span class="kpi-label">Perlu Edukasi Billing</span>
                </div>
                <span class="kpi-share-pill">{{ $pctEdukasi }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($sumEdukasi) }}</div>
            <div class="kpi-sub">Pelanggan membutuhkan tindak lanjut</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                    <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                </svg>
            </div>
        </div>
    </article>
</section>

{{-- 4. DAFTAR & KINERJA AGENCY (SPV) --}}
<section class="card table-card">
    <div class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent"></span>
            <div>
                <h2>Daftar &amp; Kinerja Agency (SPV)</h2>
                <p>Ringkasan kapasitas tim, kontak PIC, dan tingkat penyelesaian Quality Control per Agency</p>
            </div>
        </div>

        <div class="table-header-tools">
            <form method="GET" action="{{ route('region.agencies.index') }}" class="table-search-box">
                @if($selectedBranch !== '')
                    <input type="hidden" name="branch_id" value="{{ $selectedBranch }}">
                @endif
                @if($selectedStatus !== '')
                    <input type="hidden" name="status" value="{{ $selectedStatus }}">
                @endif
                @if($selectedMonth !== '' && $selectedMonth !== 'all')
                    <input type="hidden" name="month" value="{{ $selectedMonth }}">
                @endif
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="text" id="maAgencySearch" name="q" value="{{ $searchQuery }}"
                    placeholder="Cari agency, PIC, atau branch... (Enter)">
            </form>
            <span class="badge badge-neutral">{{ number_format($totalAgencyCount) }} Agency</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="maAgencyTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Agency &amp; Kontak PIC</th>
                    <th>Area / Branch</th>
                    <th>Status</th>
                    <th>Total PS</th>
                    <th>Progres QC</th>
                    <th>Paham Billing</th>
                    <th>Perlu Edukasi</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($agencyRows as $idx => $ag)
                @php
                $agId     = data_get($ag, 'id');
                $agName   = data_get($ag, 'name') ?? data_get($ag, 'agency_name') ?? data_get($ag, 'nama_agency', '-');
                $agCode   = data_get($ag, 'code') ?? data_get($ag, 'kode_agency');
                $picName  = data_get($ag, 'pic_name') ?? data_get($ag, 'nama_pic') ?? data_get($ag, 'contact_person') ?? data_get($ag, 'user.name');
                $picPhone = data_get($ag, 'pic_phone') ?? data_get($ag, 'no_hp_pic') ?? data_get($ag, 'phone') ?? data_get($ag, 'no_hp') ?? data_get($ag, 'user.phone');
                $brName   = data_get($ag, 'branch.name') ?? data_get($ag, 'branch_name') ?? data_get($ag, 'nama_branch', '-');

                $rawStatus = data_get($ag, 'status');
                $isActive  = $rawStatus !== null
                    ? in_array(strtolower((string) $rawStatus), ['active', 'aktif', '1'], true)
                    : (bool) data_get($ag, 'is_active', true);

                $agTotal   = (int) (data_get($ag, 'total') ?? data_get($ag, 'total_pelanggan') ?? data_get($ag, 'customers_count', 0));
                $agDone    = (int) (data_get($ag, 'sudah_qc') ?? data_get($ag, 'qc_selesai') ?? data_get($ag, 'completed_count', 0));
                $agPaham   = (int) (data_get($ag, 'paham_billing') ?? data_get($ag, 'paham', 0));
                $agEdukasi = (int) (data_get($ag, 'perlu_edukasi') ?? data_get($ag, 'perlu_diedukasi', 0));
                $agPct     = $agTotal > 0 ? (int) round(($agDone / $agTotal) * 100) : 0;

                $rankNum = $isPaginated ? ($rawAgencies->firstItem() + $idx) : ($idx + 1);
                $rankCls = $rankNum === 1 ? 'rank-1' : ($rankNum === 2 ? 'rank-2' : ($rankNum === 3 ? 'rank-3' : 'rank-default'));

                $monitorParams = array_filter([
                    'branch_id' => $selectedBranch !== '' ? $selectedBranch : data_get($ag, 'branch_id'),
                    'agency_id' => $agId,
                    'month'     => $selectedMonth !== 'all' ? $selectedMonth : null,
                ], fn ($v) => $v !== null && $v !== '');
                @endphp
                <tr>
                    <td><span class="rank-badge {{ $rankCls }}">{{ $rankNum }}</span></td>
                    <td>
                        <div class="customer-cell-inline">
                            <strong>{{ $agName }}</strong>
                            @if($agCode)
                            <span class="sid-pill">
                                <span class="sid-pill-prefix">KODE</span>
                                <span class="sid-pill-code">{{ $agCode }}</span>
                            </span>
                            @endif
                        </div>
                        @if($picName || $picPhone)
                        <div class="rg-pic-sub">
                            <span>{{ $picName ?: 'PIC belum diatur' }}</span>
                            @if($picPhone)
                            <span>&bull;</span>
                            <button type="button" class="phone-copy-inline ma-copy-btn" data-copy="{{ $picPhone }}">{{ $picPhone }}</button>
                            @endif
                        </div>
                        @endif
                    </td>
                    <td>{{ $brName }}</td>
                    <td>
                        @if($isActive)
                        <span class="badge badge-success">Aktif</span>
                        @else
                        <span class="badge badge-neutral">Nonaktif</span>
                        @endif
                    </td>
                    <td><strong>{{ number_format($agTotal) }}</strong></td>
                    <td>
                        <div class="inline-bar-cell">
                            <progress class="native-progress" value="{{ $agPct }}" max="100"></progress>
                            <strong>{{ $agPct }}%</strong>
                            <small class="muted">({{ $agDone }}/{{ $agTotal }})</small>
                        </div>
                    </td>
                    <td><span class="badge badge-info">{{ number_format($agPaham) }}</span></td>
                    <td><span class="badge badge-warning">{{ number_format($agEdukasi) }}</span></td>
                    <td class="text-right">
                        @if($agId && Route::has('region.agencies.show'))
                        <a href="{{ route('region.agencies.show', $agId) }}" class="btn btn-sm btn-outline">Detail &rsaquo;</a>
                        @elseif($agId && Route::has('region.dashboard'))
                        <a href="{{ route('region.dashboard', $monitorParams) }}" class="btn btn-sm btn-outline">Monitoring &rsaquo;</a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="empty-cell">
                        @if($searchQuery !== '')
                            Tidak ada data Agency (SPV) yang cocok dengan pencarian "<strong>{{ $searchQuery }}</strong>".
                        @else
                            Belum ada data Agency (SPV) yang sesuai dengan filter yang dipilih.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($isPaginated && $rawAgencies->hasPages())
    <div class="rg-pagination-wrap">
        {{ $rawAgencies->withQueryString()->links() }}
    </div>
    @endif
</section>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.ma-copy-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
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
    });
</script>
@endpush
@endsection