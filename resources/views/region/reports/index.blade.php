@extends('layouts.workspace')

@section('title', 'Laporan Hasil Quality Control — QC Monitoring')
@section('breadcrumb', 'Laporan')

@section('content')
@php
use Illuminate\Support\Facades\Route;

$selectedBranch = (string) request('branch_id', $branchId ?? '');
$selectedAgency = (string) request('agency_id', $agencyId ?? '');
$selectedQc = (string) request('qc_status', request('status_qc', request('status', '')));
$selectedBilling = (string) request('billing_status', request('pemahaman_billing', ''));
$selectedMonth = (string) request('month', request('periode', $selectedPeriod ?? 'all'));

$hasActiveFilter = $selectedBranch !== ''
|| $selectedAgency !== ''
|| $selectedQc !== ''
|| $selectedBilling !== ''
|| ($selectedMonth !== '' && $selectedMonth !== 'all');

$branchList = collect($branches ?? []);
$agencyList = collect($agencies ?? []);
$monthOptions = collect($periods ?? $months ?? []);

if ($monthOptions->isEmpty()) {
$monthOptions = collect(range(0, 5))->map(function ($i) {
$dt = \Carbon\Carbon::create(2026, 12, 1)->subMonths($i);
return [
'value' => $dt->format('Y-m'),
'label' => $dt->locale('id')->translatedFormat('F Y'),
];
});
}

$activeMonthLabel = $selectedMonth === 'all'
? 'Semua Periode'
: (data_get($monthOptions->firstWhere('value', $selectedMonth), 'label') ?? $selectedMonth);

$rawReports = $reports ?? $customers ?? $qcReports ?? $records ?? $data ?? [];
$isPaginated = is_object($rawReports) && method_exists($rawReports, 'items');
$reportRows = collect($isPaginated ? $rawReports->items() : $rawReports);

// Statistik KPI (mengambil dari controller jika tersedia, atau hitung otomatis dari koleksi)
$totalData = (int) ($totalPelanggan ?? $totalCustomers ?? data_get($stats ?? null, 'total', $isPaginated ? $rawReports->total() : $reportRows->count()));
$qcSelesai = (int) ($qcSelesai ?? $sudahQc ?? data_get($stats ?? null, 'sudah_qc', $reportRows->filter(function ($r) {
$st = strtolower((string) (data_get($r, 'qc_status') ?? data_get($r, 'status_qc') ?? ''));
return str_contains($st, 'complete') || str_contains($st, 'selesai') || $st === 'sudah_qc';
})->count()));

$pahamCount = (int) ($pahamBilling ?? data_get($stats ?? null, 'paham_billing', $reportRows->filter(function ($r) {
$b = strtolower((string) (data_get($r, 'billing_status') ?? data_get($r, 'pemahaman_billing') ?? ''));
return str_contains($b, 'paham') && !str_contains($b, 'belum') && !str_contains($b, 'tidak');
})->count()));

$edukasiCount = (int) ($perluDiedukasi ?? data_get($stats ?? null, 'perlu_edukasi', $reportRows->filter(function ($r) {
$b = strtolower((string) (data_get($r, 'billing_status') ?? data_get($r, 'pemahaman_billing') ?? ''));
return str_contains($b, 'edukasi') || str_contains($b, 'tidak_paham');
})->count()));

$pctSelesai = $totalData > 0 ? (int) round(($qcSelesai / $totalData) * 100) : 0;
$pctPaham = $totalData > 0 ? (int) round(($pahamCount / $totalData) * 100) : 0;
$pctEdukasi = $totalData > 0 ? (int) round(($edukasiCount / $totalData) * 100) : 0;

// Resolusi URL Export CSV / Excel
$exportRouteName = collect([
'region.reports.export',
'region.reports.excel',
'region.reports.csv',
'region.report.export',
])->first(fn ($r) => Route::has($r));

$exportUrl = $exportRouteName
? route($exportRouteName, request()->query())
: url()->current() . '?' . http_build_query(array_merge(request()->query(), ['export' => 'csv']));
@endphp

{{-- 1. HERO BANNER (IDENTIK DASHBOARD REGION & MONITORING AGENCY) --}}
<section class="hero-banner dash-hero-refined">
    <div class="hero-content">
        <div class="hero-badge-row">
            <span class="live-dot"></span>
            <span>Rekapitulasi &amp; Export Data &bull; {{ $activeMonthLabel }}</span>
        </div>
        <h1>Laporan Hasil Quality Control</h1>
        <p>Unduh dan audit rincian hasil panggilan QC pelanggan, pemahaman tagihan, serta catatan verifikasi per <strong>Branch</strong> dan <strong>Agency</strong>.</p>
        <div class="dash-hero-meta">
            <span>Wilayah: <strong>Region Sumbagsel</strong></span>
            <span class="dash-meta-dot">&bull;</span>
            <span>Periode: <strong>{{ $activeMonthLabel }}</strong></span>
            <span class="dash-meta-dot">&bull;</span>
            <span>Total Rekaman: <strong>{{ number_format($totalData) }} Data</strong></span>
        </div>
    </div>

    <div class="hero-actions-right no-print">
        <a href="{{ $exportUrl }}" class="btn btn-primary rg-hero-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
            </svg>
            <span>Export CSV / Excel</span>
        </a>

        <button type="button" onclick="window.print()" class="btn btn-outline rg-hero-btn rg-btn-white">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="6 9 6 2 18 2 18 9" />
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                <rect x="6" y="14" width="12" height="8" />
            </svg>
            <span>Cetak</span>
        </button>
    </div>
</section>

{{-- 2. FILTER BAR 5 KOLOM SEJAJAR --}}
<section class="card rg-filter-card no-print">
    <div class="rg-filter-top">
        <span class="rg-filter-caption">Filter Audit &amp; Rekapitulasi Laporan</span>
        <div class="rg-filter-top-actions">
            <a href="{{ url()->current() }}" class="btn btn-outline" style="height: 44px; display: inline-flex; align-items: center; justify-content: center;">
                Reset Filter
            </a>
        </div>
    </div>

    <form method="GET" action="{{ url()->current() }}" class="rg-report-filter-grid">
        <div class="rg-filter-item">
            <label for="rpBranchSelect">Area / Branch</label>
            <select id="rpBranchSelect" name="branch_id" class="rg-select" onchange="this.form.submit()">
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
            <label for="rpAgencySelect">Agency (SPV)</label>
            <select id="rpAgencySelect" name="agency_id" class="rg-select" onchange="this.form.submit()">
                <option value="">Semua Agency (SPV)</option>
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
            <label for="rpQcSelect">Status QC</label>
            <select id="rpQcSelect" name="qc_status" class="rg-select" onchange="this.form.submit()">
                <option value="" {{ $selectedQc === '' ? 'selected' : '' }}>Semua Status QC</option>
                <option value="complete" {{ in_array($selectedQc, ['complete', 'sudah_qc', 'selesai'], true) ? 'selected' : '' }}>QC Selesai</option>
                <option value="in_progress" {{ $selectedQc === 'in_progress' ? 'selected' : '' }}>QC In Progress</option>
                <option value="belum_qc" {{ in_array($selectedQc, ['belum_qc', 'belum_dihubungi'], true) ? 'selected' : '' }}>Belum Dihubungi</option>
            </select>
        </div>

        <div class="rg-filter-item">
            <label for="rpBillingSelect">Pemahaman Billing</label>
            <select id="rpBillingSelect" name="billing_status" class="rg-select" onchange="this.form.submit()">
                <option value="" {{ $selectedBilling === '' ? 'selected' : '' }}>Semua Status Billing</option>
                <option value="paham" {{ in_array($selectedBilling, ['paham', 'sudah_paham'], true) ? 'selected' : '' }}>Sudah Paham</option>
                <option value="perlu_edukasi" {{ in_array($selectedBilling, ['perlu_edukasi', 'perlu_diedukasi'], true) ? 'selected' : '' }}>Perlu Diedukasi</option>
                <option value="belum_dikonfirmasi" {{ $selectedBilling === 'belum_dikonfirmasi' ? 'selected' : '' }}>Belum Dikonfirmasi</option>
            </select>
        </div>

        <div class="rg-filter-item">
            <label for="rpMonthSelect">Periode PS (Bulan)</label>
            <select id="rpMonthSelect" name="month" class="rg-select" onchange="this.form.submit()">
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
    </form>
</section>

{{-- 3. 4 KARTU KPI RINGKASAN LAPORAN --}}
<section class="kpi-grid">
    <article class="card kpi-card interactive-card kpi-card--clickable tone-red">
        <div class="kpi-card-link">
            <div class="kpi-header kpi-header--spread">
                <div class="kpi-header-left">
                    <span class="kpi-icon icon-red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <polyline points="14 2 14 8 20 8" />
                            <line x1="16" y1="13" x2="8" y2="13" />
                            <line x1="16" y1="17" x2="8" y2="17" />
                        </svg>
                    </span>
                    <span class="kpi-label">Total Data Laporan</span>
                </div>
                <span class="kpi-share-pill">100%</span>
            </div>
            <div class="kpi-value">{{ number_format($totalData) }}</div>
            <div class="kpi-sub">Sesuai kriteria filter terpilih</div>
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
            <div class="kpi-value">{{ number_format($qcSelesai) }}</div>
            <div class="kpi-sub">Terverifikasi lengkap oleh Agency</div>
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
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            <polyline points="9 12 11 14 15 10" />
                        </svg>
                    </span>
                    <span class="kpi-label">Sudah Paham Billing</span>
                </div>
                <span class="kpi-share-pill">{{ $pctPaham }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($pahamCount) }}</div>
            <div class="kpi-sub">Pelanggan memahami rincian tagihan</div>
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
                    <span class="kpi-label">Perlu Diedukasi</span>
                </div>
                <span class="kpi-share-pill">{{ $pctEdukasi }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($edukasiCount) }}</div>
            <div class="kpi-sub">Membutuhkan edukasi tagihan lanjutan</div>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                    <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                    <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                </svg>
            </div>
        </div>
    </article>
</section>

{{-- 4. TABEL RINCIAN AUDIT & HASIL QC --}}
<section class="card table-card">
    <div class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent"></span>
            <div>
                <h2>Rincian Hasil Panggilan &amp; Verifikasi QC</h2>
                <p>Daftar pelanggan beserta status panggilan, pemahaman billing, dan catatan verifikasi</p>
            </div>
        </div>

        <div class="table-header-tools no-print">
            <div class="table-search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="text" id="rpTableSearch" placeholder="Cari pelanggan, SID, no HP, agency...">
            </div>
            <span class="badge badge-neutral">{{ number_format($totalData) }} Data</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="rpReportTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Pelanggan / Service ID</th>
                    <th>No. HP Utama</th>
                    <th>Branch &amp; Agency</th>
                    <th>Tanggal PS</th>
                    <th>Status QC</th>
                    <th>Pemahaman Billing</th>
                    <th>Catatan Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportRows as $idx => $row)
                @php
                $rowNum = $isPaginated ? ($rawReports->firstItem() + $idx) : ($idx + 1);
                $cName = data_get($row, 'nama_pelanggan') ?? data_get($row, 'customer_name') ?? data_get($row, 'name', '-');
                $cSid = data_get($row, 'service_id') ?? data_get($row, 'sid');
                $cPhone = data_get($row, 'no_hp_utama') ?? data_get($row, 'no_hp') ?? data_get($row, 'msisdn') ?? data_get($row, 'phone', '');
                $brName = data_get($row, 'branch.name') ?? data_get($row, 'branch_name', '-');
                $agName = data_get($row, 'agency.name') ?? data_get($row, 'agency_name', '-');
                $psDate = data_get($row, 'tanggal_ps') ?? data_get($row, 'ps_date');

                $rawQc = strtolower((string) (data_get($row, 'qc_status') ?? data_get($row, 'status_qc') ?? 'belum_qc'));
                if (str_contains($rawQc, 'complete') || str_contains($rawQc, 'selesai') || $rawQc === 'sudah_qc') {
                $qcLabel = 'QC Selesai';
                $qcBadge = 'badge-success';
                } elseif (str_contains($rawQc, 'progress')) {
                $qcLabel = 'In Progress';
                $qcBadge = 'badge-warning';
                } else {
                $qcLabel = 'Belum Dihubungi';
                $qcBadge = 'badge-neutral';
                }

                $rawBill = strtolower((string) (data_get($row, 'billing_status') ?? data_get($row, 'pemahaman_billing') ?? ''));
                if (str_contains($rawBill, 'paham') && !str_contains($rawBill, 'belum') && !str_contains($rawBill, 'tidak')) {
                $billLabel = 'Sudah Paham';
                $billBadge = 'badge-info';
                } elseif (str_contains($rawBill, 'edukasi') || str_contains($rawBill, 'tidak_paham')) {
                $billLabel = 'Perlu Diedukasi';
                $billBadge = 'badge-warning';
                } else {
                $billLabel = 'Belum Dikonfirmasi';
                $billBadge = 'badge-neutral';
                }

                $notes = data_get($row, 'qc_notes')
                ?? data_get($row, 'catatan_qc')
                ?? data_get($row, 'catatan')
                ?? data_get($row, 'notes')
                ?? data_get($row, 'latestQcLog.notes')
                ?? '—';
                @endphp
                <tr>
                    <td><span class="muted">{{ $rowNum }}</span></td>
                    <td>
                        <div class="customer-cell-inline">
                            <strong>{{ $cName }}</strong>
                            @if($cSid)
                            <span class="sid-pill">
                                <span class="sid-pill-prefix">SID</span>
                                <span class="sid-pill-code">{{ $cSid }}</span>
                            </span>
                            @endif
                        </div>
                    </td>
                    <td>
                        @if($cPhone)
                        <button type="button" class="phone-copy-inline rp-copy-btn" data-copy="{{ $cPhone }}">{{ $cPhone }}</button>
                        @else
                        <span class="muted">-</span>
                        @endif
                    </td>
                    <td>
                        <div><strong>{{ $brName }}</strong></div>
                        <small class="muted">{{ $agName }}</small>
                    </td>
                    <td>{{ $psDate ? \Carbon\Carbon::parse($psDate)->format('d M Y') : '-' }}</td>
                    <td><span class="badge {{ $qcBadge }}">{{ $qcLabel }}</span></td>
                    <td><span class="badge {{ $billBadge }}">{{ $billLabel }}</span></td>
                    <td class="rg-note-cell">{{ $notes }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="empty-cell">Belum ada data laporan QC yang sesuai dengan filter yang dipilih.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($isPaginated && $rawReports->hasPages())
    <div class="rg-pagination-wrap no-print">
        {{ $rawReports->withQueryString()->links() }}
    </div>
    @endif
</section>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('rpTableSearch');
        const table = document.getElementById('rpReportTable');
        if (searchInput && table) {
            searchInput.addEventListener('input', function() {
                const q = this.value.toLowerCase().trim();
                table.querySelectorAll('tbody tr').forEach(function(row) {
                    if (row.children.length === 1) return;
                    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        }

        document.querySelectorAll('.rp-copy-btn').forEach(function(btn) {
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