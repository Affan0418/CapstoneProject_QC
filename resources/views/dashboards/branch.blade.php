@extends('layouts.branch')
@section('title', 'Dashboard Branch')
@section('breadcrumb', 'Dashboard')
@section('content')
@php
    $total = (int) $qcProgress['total'];
    $complete = (int) $qcProgress['complete'];
    $inProgress = (int) $qcProgress['in_progress'];
    $pending = (int) $qcProgress['belum_qc'];
    $rate = max(0, min(100, (float) $qcProgress['rate']));
    $inProgressRate = $total > 0 ? round(($inProgress / $total) * 100, 1) : 0;
    $pendingRate = $total > 0 ? round(($pending / $total) * 100, 1) : 0;
    $donutProcessed = min(100, $rate + $inProgressRate);

    $hasCustomersIndex = \Illuminate\Support\Facades\Route::has('branch.customers.index');

    $cards = [
        [
            'label' => 'Total Pelanggan',
            'value' => $total,
            'sub' => 'Seluruh pelanggan PS cabang',
            'tone' => 'red',
            'icon' => 'users',
            'share' => $total > 0 ? 100 : 0,
            'badge' => '100%',
            'href' => $hasCustomersIndex ? route('branch.customers.index') : null,
        ],
        [
            'label' => 'QC Selesai',
            'value' => $complete,
            'sub' => 'Pelanggan terverifikasi lengkap',
            'tone' => 'green',
            'icon' => 'check',
            'share' => $rate,
            'badge' => $rate . '%',
            'href' => $hasCustomersIndex ? route('branch.customers.index', ['status' => 'complete']) : null,
        ],
        [
            'label' => 'QC In Progress',
            'value' => $inProgress,
            'sub' => 'Dalam proses panggilan QC',
            'tone' => 'amber',
            'icon' => 'clock',
            'share' => $inProgressRate,
            'badge' => $inProgressRate . '%',
            'href' => $hasCustomersIndex ? route('branch.customers.index', ['status' => 'progress']) : null,
        ],
        [
            'label' => 'Belum QC',
            'value' => $pending,
            'sub' => 'Menunggu pemeriksaan awal',
            'tone' => 'blue',
            'icon' => 'phone',
            'share' => $pendingRate,
            'badge' => $pendingRate . '%',
            'href' => $hasCustomersIndex ? route('branch.customers.index', ['status' => 'pending']) : null,
        ],
    ];

    $actions = [
        ['title' => 'Tambah Pelanggan', 'sub' => 'Input pelanggan PS baru secara manual', 'route' => 'branch.customers.create', 'icon' => 'plus', 'tone' => 'red'],
        ['title' => 'Import Excel', 'sub' => 'Unggah massal dari template Excel', 'route' => 'branch.customers.import', 'icon' => 'file', 'tone' => 'green'],
        ['title' => 'Export Excel', 'sub' => 'Unduh laporan pelanggan cabang', 'route' => 'branch.customers.export', 'icon' => 'file', 'tone' => 'amber'],
        ['title' => 'Data Pelanggan', 'sub' => 'Kelola & telusuri seluruh pelanggan', 'route' => 'branch.customers.index', 'icon' => 'grid', 'tone' => 'blue'],
    ];

    $statusBreakdown = [
        ['key' => 'complete', 'label' => 'QC Selesai', 'count' => $complete, 'rate' => $rate, 'tone' => 'green'],
        ['key' => 'in_progress', 'label' => 'In Progress', 'count' => $inProgress, 'rate' => $inProgressRate, 'tone' => 'amber'],
        ['key' => 'belum_qc', 'label' => 'Belum QC', 'count' => $pending, 'rate' => $pendingRate, 'tone' => 'red'],
    ];
@endphp

<section class="hero-banner dash-hero-refined">
    <div class="hero-content">
        <span class="hero-badge-row"><span class="live-dot" aria-hidden="true"></span>Monitoring QC • {{ $branchName }}</span>
        <h1>Selamat Datang, {{ auth()->user()->name }}!</h1>
        <p>Ringkasan pelanggan PS dan progres Quality Control <strong>{{ $branchName }}</strong>.</p>
        <div class="dash-hero-meta" aria-label="Informasi cakupan cabang">
            <span><strong>Cabang:</strong> {{ $branchName }}</span>
            <span class="dash-meta-dot" aria-hidden="true">•</span>
            <span><strong>Cakupan:</strong> Seluruh Pelanggan PS</span>
            <span class="dash-meta-dot" aria-hidden="true">•</span>
            <span><strong>Role:</strong> Monitoring Branch</span>
        </div>
    </div>
    <div class="hero-actions-right">
        <div class="hero-graphic-card" aria-hidden="true">
            <span class="bar b1"></span>
            <span class="bar b2"></span>
            <span class="bar b3"></span>
            <span class="shield-badge">✓</span>
        </div>
    </div>
</section>

<section class="kpi-grid" aria-label="Ringkasan pelanggan dan QC">
    @foreach($cards as $card)
        @php
            $share = max(0, min(100, (float) $card['share']));
            $endY = round(22 - ($share / 100 * 17), 1);
            $midY = round(22 - (($share * 0.55) / 100 * 17), 1);
        @endphp
        <article class="card kpi-card interactive-card tone-{{ $card['tone'] }} {{ $card['href'] ? 'kpi-card--clickable' : '' }}">
            @if($card['href'])
                <a href="{{ $card['href'] }}" class="kpi-card-link" aria-label="Lihat daftar {{ $card['label'] }}">
            @endif
            <div class="kpi-header kpi-header--spread">
                <div class="kpi-header-left">
                    <span class="kpi-icon icon-{{ $card['tone'] }}">
                        <svg aria-hidden="true">
                            <use href="#icon-{{ $card['icon'] }}"></use>
                        </svg>
                    </span>
                    <h2 class="kpi-label">{{ $card['label'] }}</h2>
                </div>
                <span class="kpi-share-pill">{{ $card['badge'] }}</span>
            </div>
            <div class="kpi-value">{{ number_format($card['value'], 0, ',', '.') }}</div>
            <p class="kpi-sub">{{ $card['sub'] }}</p>
            <div class="kpi-sparkline" aria-hidden="true">
                <svg viewBox="0 0 300 28" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="grad-{{ $card['tone'] }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="currentColor" stop-opacity="0.22" />
                            <stop offset="100%" stop-color="currentColor" stop-opacity="0.0" />
                        </linearGradient>
                    </defs>
                    <path d="M0 24 Q 90 {{ $midY + 2 }}, 165 {{ $midY }} T 300 {{ $endY }} L 300 28 L 0 28 Z" fill="url(#grad-{{ $card['tone'] }})" />
                    <path d="M0 24 Q 90 {{ $midY + 2 }}, 165 {{ $midY }} T 300 {{ $endY }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </div>
            @if($card['href'])
                </a>
            @endif
        </article>
    @endforeach
</section>

<div class="analytics-grid">
    <section class="card section-card" aria-labelledby="agency-title">
        <header class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent" aria-hidden="true"></span>
                <div>
                    <h2 id="agency-title">Penyelesaian QC per Agency</h2>
                    <p>Ringkasan performa Agency yang menangani pelanggan cabang</p>
                </div>
            </div>
            @if($agencyStats->count() > 0)
                <span class="badge badge-neutral">{{ $agencyStats->count() }} Agency</span>
            @endif
        </header>
        <div class="progress-list">
            @forelse($agencyStats as $agency)
                @php
                    $agencyRate = $agency->total_pelanggan > 0 ? round($agency->qc_complete / $agency->total_pelanggan * 100, 1) : 0;
                    $rankNum = $loop->iteration;
                    $rankClass = $rankNum <= 3 ? 'rank-' . $rankNum : 'rank-default';
                @endphp
                <div class="rank-progress-row">
                    <span class="rank-badge {{ $rankClass }}" aria-hidden="true">{{ $rankNum }}</span>
                    <div class="rank-progress-body">
                        <div class="progress-meta">
                            <span class="progress-name">{{ $agency->name }}</span>
                            <span class="progress-stat">{{ $agencyRate }}% <small>({{ $agency->qc_complete }}/{{ $agency->total_pelanggan }})</small></span>
                        </div>
                        <progress class="native-progress" value="{{ max(0, min(100, $agencyRate)) }}" max="100" aria-label="Penyelesaian QC {{ $agency->name }}">{{ $agencyRate }}%</progress>
                    </div>
                </div>
            @empty
                <div class="empty-state">Belum ada Agency yang memiliki pelanggan di cabang ini.</div>
            @endforelse
        </div>
    </section>

    <section class="card section-card" aria-labelledby="progress-title">
        <header class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent" aria-hidden="true"></span>
                <div>
                    <h2 id="progress-title">Status Pemeriksaan QC</h2>
                    <p>Arahkan kursor pada kategori untuk melihat detail dari {{ number_format($total, 0, ',', '.') }} pelanggan</p>
                </div>
            </div>
        </header>
        <div class="billing-interactive-layout" data-qc-donut-widget>
            <div class="donut-wrapper" role="img" aria-label="QC selesai {{ $rate }} persen, {{ $complete }} dari {{ $total }} pelanggan">
                @if($total === 0)
                    <div class="donut-ring" style="background:#e2e8f0;"></div>
                @else
                    <div class="donut-ring" data-donut-ring style="--complete: {{ $rate }}%; --processed: {{ $donutProcessed }}%;"></div>
                @endif
                <div class="donut-center-label" aria-live="polite">
                    <strong data-donut-value data-default-value="{{ $rate }}%">{{ $rate }}%</strong>
                    <span data-donut-label data-default-label="QC Selesai">QC Selesai</span>
                    <small data-donut-sub data-default-sub="{{ number_format($complete, 0, ',', '.') }}/{{ number_format($total, 0, ',', '.') }} data">{{ number_format($complete, 0, ',', '.') }}/{{ number_format($total, 0, ',', '.') }} data</small>
                </div>
            </div>
            <div class="billing-legend-list">
                @foreach($statusBreakdown as $status)
                    <div class="billing-legend-item"
                        tabindex="0"
                        data-status-item
                        data-rate="{{ $status['rate'] }}%"
                        data-label="{{ $status['label'] }}"
                        data-sub="{{ number_format($status['count'], 0, ',', '.') }} pelanggan">
                        <div class="progress-meta">
                            <span><i class="legend-dot dot-{{ $status['tone'] }}" aria-hidden="true"></i>{{ $status['label'] }}</span>
                            <span class="progress-stat">{{ $status['rate'] }}% <small>({{ number_format($status['count'], 0, ',', '.') }})</small></span>
                        </div>
                        <progress class="native-progress progress-{{ $status['tone'] }}" value="{{ max(0, min(100, $status['rate'])) }}" max="100" aria-label="{{ $status['label'] }}">{{ $status['rate'] }}%</progress>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</div>

<section class="card call-summary" aria-label="Ringkasan hasil panggilan">
    @foreach($metrics as $metric)
        @if(in_array($metric['label'], ['Connected', 'Not Connected', 'Penyelesaian QC'], true))
            @php
                $summaryTone = match($metric['label']) {
                    'Connected' => 'green',
                    'Not Connected' => 'red',
                    default => 'blue',
                };
            @endphp
            <div class="call-summary-item">
                <div class="call-summary-info">
                    <span class="call-dot dot-{{ $summaryTone }}" aria-hidden="true"></span>
                    <div>
                        <span>{{ $metric['label'] }}</span>
                        <small>{{ $metric['description'] }}</small>
                    </div>
                </div>
                <strong>{{ $metric['value'] }}</strong>
            </div>
        @endif
    @endforeach
</section>

<section class="card section-card">
    <header class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent" aria-hidden="true"></span>
            <div>
                <h2>Pengelolaan Pelanggan</h2>
                <p>Akses cepat administrasi data pelanggan cabang</p>
            </div>
        </div>
    </header>
    <div class="dash-quick-tiles">
        @foreach($actions as $action)
            @php $routeExists = \Illuminate\Support\Facades\Route::has($action['route']); @endphp
            @if($routeExists)
                <a href="{{ route($action['route']) }}" class="dash-quick-tile">
                    <span class="kpi-icon icon-{{ $action['tone'] }}">
                        <svg aria-hidden="true">
                            <use href="#icon-{{ $action['icon'] }}"></use>
                        </svg>
                    </span>
                    <div class="dash-quick-tile__body">
                        <h3>{{ $action['title'] }}</h3>
                        <p>{{ $action['sub'] }}</p>
                    </div>
                    <span class="dash-quick-tile__arrow" aria-hidden="true">→</span>
                </a>
            @else
                <div class="dash-quick-tile is-disabled" aria-disabled="true">
                    <span class="kpi-icon icon-{{ $action['tone'] }}">
                        <svg aria-hidden="true">
                            <use href="#icon-{{ $action['icon'] }}"></use>
                        </svg>
                    </span>
                    <div class="dash-quick-tile__body">
                        <h3>{{ $action['title'] }}</h3>
                        <p>{{ $action['sub'] }}</p>
                    </div>
                    <span class="dash-quick-tile__soon">Segera</span>
                </div>
            @endif
        @endforeach
    </div>
</section>

<section class="card table-card" aria-labelledby="customers-title">
    <header class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent" aria-hidden="true"></span>
            <div>
                <h2 id="customers-title">Pelanggan Terbaru</h2>
                <p>Sepuluh pelanggan terbaru yang tersedia pada cabang</p>
            </div>
        </div>
        <div class="table-header-tools">
            @if($recentCustomers->count() > 0)
                <label class="table-search-box" aria-label="Cari pelanggan terbaru">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-3.5-3.5" />
                    </svg>
                    <input type="search" placeholder="Cari nama, ID, agency..." data-table-filter="recent-customers-table">
                </label>
            @endif
            @if($hasCustomersIndex)
                <a href="{{ route('branch.customers.index') }}" class="btn btn-sm btn-outline">Lihat Semua</a>
            @endif
        </div>
    </header>
    <div class="table-responsive">
        <table class="data-table" id="recent-customers-table">
            <caption class="sr-only">Pelanggan terbaru cabang</caption>
            <thead>
                <tr>
                    <th scope="col">Pelanggan / Service ID</th>
                    <th scope="col">Tanggal PS</th>
                    <th scope="col">Agency</th>
                    <th scope="col">Sales</th>
                    <th scope="col">Status QC</th>
                    <th scope="col" class="cust-th-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentCustomers as $customer)
                    @php
                        $qcStatus = $customer->qcRecord?->qc_status;
                        $callStatus = $customer->qcRecord?->final_call_status;
                        if ($qcStatus === 'complete') {
                            $statusLabel = 'QC Complete';
                            $statusClass = 'badge-success';
                        } elseif ($callStatus && $callStatus !== 'belum_dihubungi') {
                            $statusLabel = 'In Progress';
                            $statusClass = 'badge-warning';
                        } else {
                            $statusLabel = 'Belum QC';
                            $statusClass = 'badge-neutral';
                        }
                    @endphp
                    <tr data-filter-row>
                        <td>
                            <div class="customer-cell-inline">
                                <strong>{{ $customer->nama_pelanggan }}</strong>
                                <button
                                    type="button"
                                    class="sid-pill sid-pill--copyable"
                                    data-copy-text="{{ $customer->service_id }}"
                                    title="Klik untuk menyalin Service ID">
                                    <span class="sid-pill-prefix">SID</span>
                                    <span class="sid-pill-code" data-copy-feedback data-default-label="{{ $customer->service_id }}">{{ $customer->service_id }}</span>
                                </button>
                            </div>
                        </td>
                        <td>{{ $customer->tanggal_ps ? $customer->tanggal_ps->format('d M Y') : '—' }}</td>
                        <td>{{ $customer->agency?->name ?? '—' }}</td>
                        <td>
                            @if($customer->nama_sf)
                                {{ $customer->nama_sf }}
                                <span class="cell-sub">{{ $customer->kode_sf }}</span>
                            @else
                                {{ $customer->kode_sf ?? '—' }}
                            @endif
                        </td>
                        <td><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                        <td class="cust-td-center">
                            @if(\Illuminate\Support\Facades\Route::has('branch.customers.show'))
                                <a href="{{ route('branch.customers.show', $customer) }}" class="btn btn-sm btn-outline cust-detail-btn">
                                    <span>Detail</span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m9 18 6-6-6-6" />
                                    </svg>
                                </a>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-cell">Belum ada data pelanggan pada cabang ini.</td>
                    </tr>
                @endforelse
                @if($recentCustomers->count() > 0)
                    <tr data-filter-empty hidden>
                        <td colspan="6" class="empty-cell">Tidak ada pelanggan yang cocok dengan kata kunci pencarian.</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</section>

<section class="card table-card" aria-labelledby="sales-title">
    <header class="card-header">
        <div class="card-title-wrap">
            <span class="title-accent" aria-hidden="true"></span>
            <div>
                <h2 id="sales-title">Performa Sales</h2>
                <p>Perbandingan penyelesaian QC berdasarkan Sales</p>
            </div>
        </div>
        <div class="table-header-tools">
            @if($salesPerformance->count() > 0)
                <label class="table-search-box" aria-label="Cari sales">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-3.5-3.5" />
                    </svg>
                    <input type="search" placeholder="Cari kode atau nama sales..." data-table-filter="sales-performance-table">
                </label>
            @endif
            <span class="badge badge-neutral">{{ $salesPerformance->count() }} Sales</span>
        </div>
    </header>
    <div class="table-responsive">
        <table class="data-table" id="sales-performance-table">
            <caption class="sr-only">Performa QC Sales cabang</caption>
            <thead>
                <tr>
                    <th scope="col">Peringkat</th>
                    <th scope="col">Kode Sales</th>
                    <th scope="col">Nama Sales</th>
                    <th scope="col" class="text-right">Pelanggan PS</th>
                    <th scope="col" class="text-right">QC Complete</th>
                    <th scope="col" class="text-right">Penyelesaian</th>
                </tr>
            </thead>
            <tbody>
                @forelse($salesPerformance as $sale)
                    @php
                        $salesRate = $sale->total_pelanggan > 0 ? round($sale->qc_complete / $sale->total_pelanggan * 100, 1) : 0;
                        $rankNum = $loop->iteration;
                        $rankClass = $rankNum <= 3 ? 'rank-' . $rankNum : 'rank-default';
                    @endphp
                    <tr data-filter-row>
                        <td><span class="rank-badge {{ $rankClass }}">{{ $rankNum }}</span></td>
                        <td><strong>{{ $sale->kode_sf }}</strong></td>
                        <td>{{ $sale->nama_sf }}</td>
                        <td class="text-right">{{ $sale->total_pelanggan }}</td>
                        <td class="text-right">{{ $sale->qc_complete }}</td>
                        <td class="text-right">
                            <span class="inline-bar-cell">
                                <progress class="native-progress mini-progress" value="{{ max(0, min(100, $salesRate)) }}" max="100" aria-label="Penyelesaian QC Sales {{ $sale->nama_sf }}">{{ $salesRate }}%</progress>
                                <span>{{ $salesRate }}%</span>
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-cell">Belum ada data Sales untuk ditampilkan.</td>
                    </tr>
                @endforelse
                @if($salesPerformance->count() > 0)
                    <tr data-filter-empty hidden>
                        <td colspan="6" class="empty-cell">Tidak ada data Sales yang cocok dengan kata kunci pencarian.</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (() => {
        const donutWidget = document.querySelector('[data-qc-donut-widget]');
        if (donutWidget) {
            const valueEl = donutWidget.querySelector('[data-donut-value]');
            const labelEl = donutWidget.querySelector('[data-donut-label]');
            const subEl = donutWidget.querySelector('[data-donut-sub]');
            const items = donutWidget.querySelectorAll('[data-status-item]');

            const resetDonut = () => {
                if (!valueEl || !labelEl || !subEl) return;
                valueEl.textContent = valueEl.dataset.defaultValue || '';
                labelEl.textContent = labelEl.dataset.defaultLabel || '';
                subEl.textContent = subEl.dataset.defaultSub || '';
                items.forEach((el) => el.classList.remove('is-focused'));
            };

            items.forEach((item) => {
                const activate = () => {
                    if (!valueEl || !labelEl || !subEl) return;
                    items.forEach((el) => el.classList.remove('is-focused'));
                    item.classList.add('is-focused');
                    valueEl.textContent = item.dataset.rate || '';
                    labelEl.textContent = item.dataset.label || '';
                    subEl.textContent = item.dataset.sub || '';
                };

                item.addEventListener('mouseenter', activate);
                item.addEventListener('focus', activate);
                item.addEventListener('mouseleave', resetDonut);
                item.addEventListener('blur', resetDonut);
            });
        }

        document.querySelectorAll('[data-table-filter]').forEach((input) => {
            const tableId = input.dataset.tableFilter;
            const table = document.getElementById(tableId);
            if (!table) return;

            const rows = Array.from(table.querySelectorAll('tbody tr[data-filter-row]'));
            const emptyRow = table.querySelector('tbody tr[data-filter-empty]');

            input.addEventListener('input', () => {
                const keyword = input.value.trim().toLowerCase();
                let visibleCount = 0;

                rows.forEach((row) => {
                    const match = row.textContent.toLowerCase().includes(keyword);
                    row.hidden = !match;
                    if (match) visibleCount++;
                });

                if (emptyRow) {
                    emptyRow.hidden = visibleCount !== 0;
                }
            });
        });

        document.querySelectorAll('[data-copy-text]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const text = btn.dataset.copyText || '';
                const feedback = btn.querySelector('[data-copy-feedback]');
                if (!text) return;

                try {
                    await navigator.clipboard.writeText(text);
                    if (feedback) {
                        const prev = feedback.dataset.defaultLabel || feedback.textContent;
                        feedback.textContent = 'Tersalin!';
                        btn.classList.add('is-copied');
                        setTimeout(() => {
                            feedback.textContent = prev;
                            btn.classList.remove('is-copied');
                        }, 1400);
                    }
                } catch (_) {}
            });
        });
    })();
</script>
@endpush