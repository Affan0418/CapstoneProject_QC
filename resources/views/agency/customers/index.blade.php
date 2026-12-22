@extends('layouts.workspace')

@section('title', 'Data Pelanggan PS Agency — QC Monitoring')
@section('breadcrumb', 'Daftar Pelanggan & Status QC')

@section('content')
    @php
        use Illuminate\Support\Facades\Route;

        $user = auth()->user();
        $agencyName = data_get($user, 'agency.name') ?? ($agency->name ?? session('agency_name') ?? 'Agency Uji Palembang');
        $branchName = data_get($user, 'agency.branch.name')
            ?? data_get($user, 'branch.name')
            ?? ($branch->name ?? session('branch_name') ?? 'Palembang');

        $activeFilter = strtolower((string) request('status', request('tab', request('filter', 'all'))));
        if ($activeFilter === '') {
            $activeFilter = 'all';
        }

        $searchQuery = (string) request('search', request('q', ''));
        $selectedMonth = (string) request('month', request('periode', $selectedPeriod ?? 'all'));

        $monthOptions = collect($periods ?? $months ?? []);
        if ($monthOptions->isEmpty()) {
            $monthOptions = collect(range(0, 5))->map(function ($i) {
                $dt = \Carbon\Carbon::now()->startOfMonth()->subMonths($i);
                return [
                    'value' => $dt->format('Y-m'),
                    'label' => $dt->locale('id')->translatedFormat('F Y'),
                ];
            });
        }

        $isCompleteQc = function ($raw): bool {
            $st = strtolower(trim((string) $raw));
            return in_array($st, ['complete', 'selesai', 'done', 'sudah_qc', 'sudah qc'], true);
        };

        $rawCustomers = $customers ?? $records ?? $data ?? [];
        $isPaginated = is_object($rawCustomers) && method_exists($rawCustomers, 'items');
        $customerRows = collect($isPaginated ? $rawCustomers->items() : $rawCustomers);

        // Hitung ringkasan jumlah untuk KPI & Tab Pill
        $totalCount = (int) ($totalPelanggan ?? $totalCustomers ?? data_get($counts ?? $stats ?? null, 'total', $isPaginated ? $rawCustomers->total() : $customerRows->count()));

        $belumCount = (int) ($belumQc ?? data_get($counts ?? $stats ?? null, 'belum_qc', $customerRows->filter(function ($c) use ($isCompleteQc) {
            $st = data_get($c, 'qc_status') ?? data_get($c, 'status_qc') ?? '';
            return ! $isCompleteQc($st);
        })->count()));

        $sudahCount = (int) ($sudahQc ?? $qcSelesai ?? data_get($counts ?? $stats ?? null, 'sudah_qc', $customerRows->filter(function ($c) use ($isCompleteQc) {
            $st = data_get($c, 'qc_status') ?? data_get($c, 'status_qc') ?? '';
            return $isCompleteQc($st);
        })->count()));

        $edukasiCount = (int) ($perluDiedukasi ?? $perluEdukasi ?? data_get($counts ?? $stats ?? null, 'perlu_edukasi', $customerRows->filter(function ($c) {
            $b = strtolower((string) (data_get($c, 'billing_status') ?? data_get($c, 'pemahaman_billing') ?? ''));
            return str_contains($b, 'edukasi') || str_contains($b, 'tidak_paham');
        })->count()));

        $pctBelum = $totalCount > 0 ? (int) round(($belumCount / $totalCount) * 100) : 0;
        $pctSudah = $totalCount > 0 ? (int) round(($sudahCount / $totalCount) * 100) : 0;
        $pctEdukasi = $totalCount > 0 ? (int) round(($edukasiCount / $totalCount) * 100) : 0;

        // Resolusi rute form Input / Edit / Lihat QC milik Agency
        $qcRouteName = collect([
            'agency.customers.qc.edit',
            'agency.customers.qc',
            'agency.customers.qc.form',
            'agency.customers.edit',
            'agency.customers.show',
            'agency.qc.edit',
            'agency.qc.create',
        ])->first(fn($r) => Route::has($r));
    @endphp

    <style>
        .ag-alert-success {
            padding: 12px 16px;
            margin-bottom: 16px;
            border-radius: 12px;
            background: #f0fdf4;
            border: 1px solid #86efac;
            color: #166534;
            font-size: 13.5px;
        }
    </style>

    {{-- 1. HERO BANNER (IDENTIK DASHBOARD AGENCY) --}}
    <section class="hero-banner dash-hero-refined">
        <div class="hero-content">
            <div class="hero-badge-row">
                <span class="live-dot"></span>
                <span>Daftar Pelanggan &amp; Status QC &bull; {{ $agencyName }}</span>
            </div>
            <h1>Data Pelanggan PS Agency</h1>
            <p>Kelola panggilan verifikasi dan lengkapi checklist QC seluruh pelanggan yang ditugaskan ke
                <strong>{{ $agencyName }}</strong>.
            </p>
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
                @if($activeFilter !== 'all')
                    <input type="hidden" name="status" value="{{ $activeFilter }}">
                @endif
                @if($searchQuery !== '')
                    <input type="hidden" name="search" value="{{ $searchQuery }}">
                @endif
                <select name="month" class="ag-period-select" aria-label="Filter Periode PS" onchange="this.form.submit()">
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
            </form>

            <div class="hero-graphic-card" aria-hidden="true">
                <span class="bar b1"></span>
                <span class="bar b2"></span>
                <span class="bar b3"></span>
                <span class="shield-badge">&#10003;</span>
            </div>
        </div>
    </section>

    @if(session('success'))
        <div class="ag-alert-success" role="status">
            <strong>Berhasil.</strong> {{ session('success') }}
        </div>
    @endif

    {{-- 2. 4 KARTU KPI RINGKASAN ANTREAN QC --}}
    <section class="kpi-grid">
        <article class="card kpi-card interactive-card kpi-card--clickable tone-red">
            <a href="{{ request()->fullUrlWithQuery(['status' => null, 'tab' => null, 'page' => null]) }}"
                class="kpi-card-link">
                <div class="kpi-header kpi-header--spread">
                    <div class="kpi-header-left">
                        <span class="kpi-icon icon-red">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                            </svg>
                        </span>
                        <span class="kpi-label">Total Pelanggan</span>
                    </div>
                    <span class="kpi-share-pill">100%</span>
                </div>
                <div class="kpi-value">{{ number_format($totalCount) }}</div>
                <div class="kpi-sub">Pelanggan PS ditugaskan ke Agency</div>
                <div class="kpi-sparkline" aria-hidden="true">
                    <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                        <path d="M0,26 Q75,23 145,17 T220,10 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                        <path d="M0,26 Q75,23 145,17 T220,10" fill="none" stroke="currentColor" stroke-width="2.2"
                            stroke-linecap="round" />
                    </svg>
                </div>
            </a>
        </article>

        <article class="card kpi-card interactive-card kpi-card--clickable tone-amber">
            <a href="{{ request()->fullUrlWithQuery(['status' => 'belum_qc', 'page' => null]) }}" class="kpi-card-link">
                <div class="kpi-header kpi-header--spread">
                    <div class="kpi-header-left">
                        <span class="kpi-icon icon-amber">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <circle cx="12" cy="12" r="10" />
                                <polyline points="12 6 12 12 16 14" />
                            </svg>
                        </span>
                        <span class="kpi-label">Belum QC</span>
                    </div>
                    <span class="kpi-share-pill">{{ $pctBelum }}%</span>
                </div>
                <div class="kpi-value">{{ number_format($belumCount) }}</div>
                <div class="kpi-sub">Antrean panggilan verifikasi QC</div>
                <div class="kpi-sparkline" aria-hidden="true">
                    <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                        <path d="M0,26 Q75,24 145,19 T220,13 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                        <path d="M0,26 Q75,24 145,19 T220,13" fill="none" stroke="currentColor" stroke-width="2.2"
                            stroke-linecap="round" />
                    </svg>
                </div>
            </a>
        </article>

        <article class="card kpi-card interactive-card kpi-card--clickable tone-green">
            <a href="{{ request()->fullUrlWithQuery(['status' => 'sudah_qc', 'page' => null]) }}" class="kpi-card-link">
                <div class="kpi-header kpi-header--spread">
                    <div class="kpi-header-left">
                        <span class="kpi-icon icon-green">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                <polyline points="22 4 12 14.01 9 11.01" />
                            </svg>
                        </span>
                        <span class="kpi-label">Sudah QC</span>
                    </div>
                    <span class="kpi-share-pill">{{ $pctSudah }}%</span>
                </div>
                <div class="kpi-value">{{ number_format($sudahCount) }}</div>
                <div class="kpi-sub">Selesai dihubungi &amp; dicatat</div>
                <div class="kpi-sparkline" aria-hidden="true">
                    <svg viewBox="0 0 220 32" preserveAspectRatio="none">
                        <path d="M0,27 Q80,25 150,21 T220,16 L220,32 L0,32 Z" fill="currentColor" fill-opacity="0.10" />
                        <path d="M0,27 Q80,25 150,21 T220,16" fill="none" stroke="currentColor" stroke-width="2.2"
                            stroke-linecap="round" />
                    </svg>
                </div>
            </a>
        </article>

        <article class="card kpi-card interactive-card kpi-card--clickable tone-blue">
            <a href="{{ request()->fullUrlWithQuery(['status' => 'perlu_diedukasi', 'page' => null]) }}"
                class="kpi-card-link">
                <div class="kpi-header kpi-header--spread">
                    <div class="kpi-header-left">
                        <span class="kpi-icon icon-blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                <polyline points="9 12 11 14 15 10" />
                            </svg>
                        </span>
                        <span class="kpi-label">Perlu Diedukasi</span>
                    </div>
                    <span class="kpi-share-pill">{{ $pctEdukasi }}%</span>
                </div>
                <div class="kpi-value">{{ number_format($edukasiCount) }}</div>
                <div class="kpi-sub">Pelanggan membutuhkan edukasi billing</div>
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

    {{-- 3. TABEL DATA PELANGGAN & FILTER PILL TABS --}}
    <section class="card table-card">
        <div class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent"></span>
                <div>
                    <h2>Daftar Pelanggan &amp; Verifikasi QC</h2>
                    <p>Klik <strong>Input QC</strong> untuk mencatat panggilan baru, <strong>Edit QC</strong> untuk
                        memperbarui hasil, atau <strong>Lihat QC</strong> jika sudah diverifikasi Branch/Region.</p>
                </div>
            </div>

            <div class="table-header-tools">
                <form method="GET" action="{{ url()->current() }}" class="table-search-box">
                    @if($activeFilter !== 'all')
                        <input type="hidden" name="status" value="{{ $activeFilter }}">
                    @endif
                    @if($selectedMonth !== 'all')
                        <input type="hidden" name="month" value="{{ $selectedMonth }}">
                    @endif
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <line x1="21" y1="21" x2="16.65" y2="16.65" />
                    </svg>
                    <input type="text" id="agCustomerSearch" name="search" value="{{ $searchQuery }}"
                        placeholder="Cari nama, no HP, paket, SID... (Enter)">
                </form>
            </div>
        </div>

        {{-- TOOLBAR TAB STATUS --}}
        <div class="ag-queue-toolbar">
            <div class="ag-tab-group" role="tablist" aria-label="Filter Status QC">
                <a href="{{ request()->fullUrlWithQuery(['status' => null, 'tab' => null, 'page' => null]) }}"
                    data-tab="all" class="ag-tab-btn {{ $activeFilter === 'all' ? 'is-active' : '' }}">
                    <span>Semua</span>
                    <span class="ag-tab-count">{{ number_format($totalCount) }}</span>
                </a>

                <a href="{{ request()->fullUrlWithQuery(['status' => 'belum_qc', 'page' => null]) }}" data-tab="belum_qc"
                    class="ag-tab-btn {{ $activeFilter === 'belum_qc' ? 'is-active' : '' }}">
                    <span>Belum QC</span>
                    <span class="ag-tab-count">{{ number_format($belumCount) }}</span>
                </a>

                <a href="{{ request()->fullUrlWithQuery(['status' => 'sudah_qc', 'page' => null]) }}" data-tab="sudah_qc"
                    class="ag-tab-btn {{ in_array($activeFilter, ['sudah_qc', 'complete', 'selesai', 'done'], true) ? 'is-active' : '' }}">
                    <span>Sudah QC</span>
                    <span class="ag-tab-count">{{ number_format($sudahCount) }}</span>
                </a>

                <a href="{{ request()->fullUrlWithQuery(['status' => 'perlu_diedukasi', 'page' => null]) }}"
                    data-tab="perlu_diedukasi"
                    class="ag-tab-btn {{ in_array($activeFilter, ['perlu_edukasi', 'perlu_diedukasi', 'edukasi'], true) ? 'is-active' : '' }}">
                    <span>Perlu Diedukasi</span>
                    <span class="ag-tab-count">{{ number_format($edukasiCount) }}</span>
                </a>
            </div>

            <span
                class="badge badge-neutral">{{ number_format($isPaginated ? $rawCustomers->total() : $customerRows->count()) }}
                Pelanggan</span>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="agCustomerTable">
                <thead>
                    <tr>
                        <th>Pelanggan &amp; Kontak</th>
                        <th>Paket &amp; Service ID</th>
                        <th>Sales Force</th>
                        <th>Tgl PS</th>
                        <th>Status QC</th>
                        <th>Pemahaman Billing</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customerRows as $cust)
                        @php
                            $cId = data_get($cust, 'id');
                            $cName = data_get($cust, 'nama_pelanggan') ?? data_get($cust, 'customer_name') ?? data_get($cust, 'name', '-');
                            $cPhone = data_get($cust, 'no_hp_utama') ?? data_get($cust, 'no_hp') ?? data_get($cust, 'phone') ?? data_get($cust, 'msisdn', '');
                            $cPaket = data_get($cust, 'paket') ?? data_get($cust, 'nama_paket') ?? data_get($cust, 'package_name') ?? data_get($cust, 'service_package', '-');
                            $cSid = data_get($cust, 'service_id') ?? data_get($cust, 'sid');
                            $cSales = data_get($cust, 'nama_sf') ?? data_get($cust, 'sales_name') ?? data_get($cust, 'kode_sf') ?: '—';
                            $cDate = data_get($cust, 'tanggal_ps') ?? data_get($cust, 'ps_date');

                            $rawQc = data_get($cust, 'qc_status') ?? data_get($cust, 'status_qc') ?? '';
                            $rawCall = strtolower(trim((string) (data_get($cust, 'final_call_status') ?? 'belum_dihubungi')));
                            $isDone = $isCompleteQc($rawQc);
                            $isProg = ! $isDone && $rawCall !== '' && $rawCall !== 'belum_dihubungi';

                            if ($isDone) {
                                $qcLabel = 'Sudah QC';
                                $qcBadge = 'badge-success';
                                $qcKey = 'sudah_qc';
                            } elseif ($isProg) {
                                $qcLabel = 'In Progress';
                                $qcBadge = 'badge-warning';
                                $qcKey = 'belum_qc';
                            } else {
                                $qcLabel = 'Belum QC';
                                $qcBadge = 'badge-neutral';
                                $qcKey = 'belum_qc';
                            }

                            $rawBill = strtolower((string) (data_get($cust, 'billing_status') ?? data_get($cust, 'pemahaman_billing') ?? ''));
                            $isEdukasi = str_contains($rawBill, 'edukasi') || str_contains($rawBill, 'tidak_paham');
                            $isPaham = str_contains($rawBill, 'paham') && ! str_contains($rawBill, 'belum') && ! $isEdukasi;

                            if ($isPaham) {
                                $billLabel = 'Paham';
                                $billBadge = 'badge-info';
                                $billKey = 'paham';
                            } elseif ($isEdukasi) {
                                $billLabel = 'Perlu Diedukasi';
                                $billBadge = 'badge-warning';
                                $billKey = 'perlu_diedukasi';
                            } else {
                                $billLabel = 'Belum Dikonfirmasi';
                                $billBadge = 'badge-neutral';
                                $billKey = 'belum';
                            }

                            $qcById = data_get($cust, 'qc_by');
                            $ownerRole = strtolower(trim((string) data_get($cust, 'qc_by_role', '')));
                            $ownerName = data_get($cust, 'qc_by_name') ?? ($qcById ? data_get($cust, 'pic_qc') : null);
                            $ownerRoleLabel = match ($ownerRole) {
                                'region' => 'Region',
                                'admin_branch' => 'Branch',
                                'agency' => 'Agency',
                                default => null,
                            };

                            $isLockedByHigherRole = ! empty($qcById) && in_array($ownerRole, ['region', 'admin_branch'], true);
                            $hasQcActivity = ! empty($qcById) || $isDone || $isProg;

                            if ($isLockedByHigherRole) {
                                $qcBtnLabel = 'Lihat QC';
                                $qcBtnClass = 'btn-outline';
                            } elseif ($hasQcActivity) {
                                $qcBtnLabel = 'Edit QC';
                                $qcBtnClass = 'btn-outline';
                            } else {
                                $qcBtnLabel = 'Input QC';
                                $qcBtnClass = 'btn-primary';
                            }

                            $actionUrl = ($cId && $qcRouteName)
                                ? route($qcRouteName, ['customer' => $cId, 'return_to' => request()->fullUrl()])
                                : '#';
                        @endphp
                        <tr data-qc="{{ $qcKey }}" data-billing="{{ $billKey }}">
                            <td>
                                <div><strong>{{ $cName }}</strong></div>
                                @if($cPhone)
                                    <div class="ag-sub-contact">
                                        <button type="button" class="phone-copy-inline ag-copy-btn" data-copy="{{ $cPhone }}"
                                            title="Salin Nomor HP">
                                            {{ $cPhone }}
                                        </button>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="customer-cell-inline">
                                    <strong>{{ $cPaket }}</strong>
                                    @if($cSid)
                                        <span class="sid-pill">
                                            <span class="sid-pill-prefix">SID</span>
                                            <span class="sid-pill-code">{{ $cSid }}</span>
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $cSales }}</td>
                            <td>{{ $cDate ? \Carbon\Carbon::parse($cDate)->format('d M Y') : '-' }}</td>
                            <td>
                                <div><span class="badge {{ $qcBadge }}">{{ $qcLabel }}</span></div>
                                @if($ownerName)
                                    <small style="display:block; margin-top:3px; font-size:11.5px; color:#64748b;">
                                        {{ $ownerName }}{{ $ownerRoleLabel ? ' • ' . $ownerRoleLabel : '' }}
                                    </small>
                                @endif
                            </td>
                            <td><span class="badge {{ $billBadge }}">{{ $billLabel }}</span></td>
                            <td class="text-right" style="white-space: nowrap;">
                                <a href="{{ $actionUrl }}" class="btn btn-sm {{ $qcBtnClass }}">{{ $qcBtnLabel }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-cell">
                                @if($searchQuery !== '')
                                    Tidak ada pelanggan yang cocok dengan pencarian "<strong>{{ $searchQuery }}</strong>".
                                @else
                                    Belum ada data pelanggan PS yang ditugaskan ke Agency ini.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($isPaginated && $rawCustomers->hasPages())
            <div class="rg-pagination-wrap">
                {{ $rawCustomers->withQueryString()->links() }}
            </div>
        @endif
    </section>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Salin nomor HP saat diklik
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
            });
        </script>
    @endpush
@endsection