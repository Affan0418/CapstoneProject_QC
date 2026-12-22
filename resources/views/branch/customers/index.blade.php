@extends('layouts.workspace')

@section('title', 'Data Pelanggan')
@section('breadcrumb', 'Data Pelanggan')

@section('content')
    <style>
        .cust-action-group {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex-wrap: nowrap;
        }

        .cust-action-group .btn-sm {
            white-space: nowrap;
        }
    </style>

    <div class="branch-page branch-customers-page">
        <section class="hero-banner branch-create-hero">
            <div class="hero-content">
                <span class="hero-badge-row">
                    <span class="live-dot" aria-hidden="true"></span>
                    Database Pelanggan PS • {{ $branchName }}
                </span>
                <h1>Data Pelanggan Cabang</h1>
                <p>Pantau seluruh data pelanggan PS cabang Anda, salin ID layanan dengan cepat, dan lakukan atau tinjau
                    Quality Control.</p>
            </div>
            <div class="hero-actions-right">
                <a href="{{ route('branch.customers.create') }}" class="btn btn-primary">
                    + Tambah Pelanggan
                </a>
            </div>
        </section>

        @if (session('success'))
            <div class="branch-alert branch-alert--success" role="status">
                <strong>Berhasil.</strong> {{ session('success') }}
            </div>
        @endif

        @php
            $statCards = [
                ['key' => 'all', 'label' => 'Total Pelanggan', 'value' => $summary['total'], 'sub' => 'Seluruh data PS cabang', 'tone' => 'neutral'],
                ['key' => 'complete', 'label' => 'QC Complete', 'value' => $summary['complete'], 'sub' => 'Selesai diverifikasi QC', 'tone' => 'success'],
                ['key' => 'progress', 'label' => 'In Progress', 'value' => $summary['progress'], 'sub' => 'Dalam proses panggilan', 'tone' => 'warning'],
                ['key' => 'pending', 'label' => 'Belum QC', 'value' => $summary['pending'], 'sub' => 'Menunggu panggilan QC', 'tone' => 'muted'],
            ];
        @endphp

        <section class="cust-stat-strip" aria-label="Ringkasan status pelanggan cabang">
            @foreach ($statCards as $item)
                @php
                    $isActiveCard = $status === $item['key'];
                    $cardQuery = array_filter([
                        'q' => $search !== '' ? $search : null,
                        'agency_id' => $agencyId !== '' ? $agencyId : null,
                        'sort' => $sort !== 'latest' ? $sort : null,
                        'status' => $item['key'] !== 'all' ? $item['key'] : null,
                    ]);
                @endphp
                <a href="{{ route('branch.customers.index', $cardQuery) }}"
                    class="cust-stat-card cust-stat-card--{{ $item['tone'] }} {{ $isActiveCard ? 'is-active' : '' }}">
                    <div class="cust-stat-top">
                        <span class="cust-stat-label">{{ $item['label'] }}</span>
                        <span class="cust-stat-indicator" aria-hidden="true"></span>
                    </div>
                    <strong class="cust-stat-value">{{ number_format($item['value'], 0, ',', '.') }}</strong>
                    <span class="cust-stat-sub">{{ $item['sub'] }}</span>
                </a>
            @endforeach
        </section>

        <section class="card table-card" aria-labelledby="cust-list-title">
            <header class="card-header cust-toolbar-header">
                <div class="card-title-wrap">
                    <span class="title-accent" aria-hidden="true"></span>
                    <div>
                        <h2 id="cust-list-title">Daftar Pelanggan</h2>
                        <p>Menampilkan <strong>{{ $customers->count() }}</strong> dari
                            <strong>{{ number_format($customers->total(), 0, ',', '.') }}</strong> pelanggan</p>
                    </div>
                </div>

                <form method="GET" action="{{ route('branch.customers.index') }}" class="cust-filter-bar"
                    id="cust-filter-form">
                    <label class="cust-search-field" aria-label="Cari pelanggan">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                            stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                        <input type="search" name="q" id="cust-search-input" value="{{ $search }}"
                            placeholder="Cari nama, SID, OID, HP, Sales... (Enter)" autocomplete="off">
                        <kbd class="cust-kbd-hint" title="Tekan / untuk mencari">/</kbd>
                    </label>

                    @php
                        $statusOptions = [
                            'all' => 'Semua Status QC',
                            'complete' => 'QC Complete',
                            'progress' => 'In Progress',
                            'pending' => 'Belum QC',
                        ];
                        $currentStatusLabel = $statusOptions[$status] ?? 'Semua Status QC';
                    @endphp
                    <div class="branch-dropdown cust-filter-dropdown" data-custom-select data-auto-submit="true">
                        <input type="hidden" name="status" value="{{ $status }}" data-select-value>
                        <button type="button" class="branch-input branch-dropdown-trigger cust-filter-trigger"
                            aria-haspopup="listbox" aria-expanded="false" data-select-trigger>
                            <span class="branch-dropdown-text" data-select-label>{{ $currentStatusLabel }}</span>
                            <svg class="branch-dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>
                        <div class="branch-dropdown-menu" role="listbox" aria-label="Filter Status QC" data-select-menu
                            hidden>
                            <div class="branch-dropdown-list">
                                @foreach ($statusOptions as $optVal => $optLabel)
                                    <button type="button" role="option"
                                        class="branch-dropdown-option {{ $status === $optVal ? 'is-selected' : '' }}"
                                        aria-selected="{{ $status === $optVal ? 'true' : 'false' }}"
                                        data-option-value="{{ $optVal }}" data-option-label="{{ $optLabel }}">
                                        <span class="branch-dropdown-option-label">{{ $optLabel }}</span>
                                        <span class="branch-dropdown-check" aria-hidden="true">✓</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    @php
                        $pickedAgency = $agencies->first(fn($a) => (string) $a->id === $agencyId);
                        $currentAgencyLabel = $pickedAgency ? $pickedAgency->name : 'Semua Agency';
                    @endphp
                    <div class="branch-dropdown cust-filter-dropdown" data-custom-select data-auto-submit="true">
                        <input type="hidden" name="agency_id" value="{{ $agencyId }}" data-select-value>
                        <button type="button" class="branch-input branch-dropdown-trigger cust-filter-trigger"
                            aria-haspopup="listbox" aria-expanded="false" data-select-trigger>
                            <span class="branch-dropdown-text {{ $pickedAgency ? '' : 'is-placeholder' }}"
                                data-select-label>{{ $currentAgencyLabel }}</span>
                            <svg class="branch-dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>
                        <div class="branch-dropdown-menu" role="listbox" aria-label="Filter Agency" data-select-menu hidden>
                            <div class="branch-dropdown-list">
                                <button type="button" role="option"
                                    class="branch-dropdown-option {{ $agencyId === '' ? 'is-selected' : '' }}"
                                    aria-selected="{{ $agencyId === '' ? 'true' : 'false' }}" data-option-value=""
                                    data-option-label="Semua Agency">
                                    <span class="branch-dropdown-option-label">Semua Agency</span>
                                    <span class="branch-dropdown-check" aria-hidden="true">✓</span>
                                </button>
                                @foreach ($agencies as $agency)
                                    @php $isPicked = $agencyId === (string) $agency->id; @endphp
                                    <button type="button" role="option"
                                        class="branch-dropdown-option {{ $isPicked ? 'is-selected' : '' }}"
                                        aria-selected="{{ $isPicked ? 'true' : 'false' }}" data-option-value="{{ $agency->id }}"
                                        data-option-label="{{ $agency->name }}">
                                        <span class="branch-dropdown-option-label">{{ $agency->name }}</span>
                                        <span class="branch-dropdown-check" aria-hidden="true">✓</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    @php
                        $sortOptions = [
                            'latest' => 'Terbaru',
                            'oldest' => 'Terlama',
                            'name_asc' => 'Nama A–Z',
                        ];
                        $currentSortLabel = $sortOptions[$sort] ?? 'Terbaru';
                    @endphp
                    <div class="branch-dropdown cust-filter-dropdown cust-filter-dropdown--sm" data-custom-select
                        data-auto-submit="true">
                        <input type="hidden" name="sort" value="{{ $sort }}" data-select-value>
                        <button type="button" class="branch-input branch-dropdown-trigger cust-filter-trigger"
                            aria-haspopup="listbox" aria-expanded="false" data-select-trigger>
                            <span class="branch-dropdown-text" data-select-label>{{ $currentSortLabel }}</span>
                            <svg class="branch-dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>
                        <div class="branch-dropdown-menu" role="listbox" aria-label="Urutkan Data" data-select-menu hidden>
                            <div class="branch-dropdown-list">
                                @foreach ($sortOptions as $sVal => $sLabel)
                                    <button type="button" role="option"
                                        class="branch-dropdown-option {{ $sort === $sVal ? 'is-selected' : '' }}"
                                        aria-selected="{{ $sort === $sVal ? 'true' : 'false' }}" data-option-value="{{ $sVal }}"
                                        data-option-label="{{ $sLabel }}">
                                        <span class="branch-dropdown-option-label">{{ $sLabel }}</span>
                                        <span class="branch-dropdown-check" aria-hidden="true">✓</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm cust-submit-btn">Cari</button>
                </form>
            </header>

            <div class="table-responsive">
                <table class="data-table cust-fixed-table">
                    <caption class="sr-only">Daftar pelanggan cabang {{ $branchName }}</caption>
                    <colgroup>
                        <col style="width: 4%;">
                        <col style="width: 21%;">
                        <col style="width: 14%;">
                        <col style="width: 14%;">
                        <col style="width: 11%;">
                        <col style="width: 9%;">
                        <col style="width: 12%;">
                        <col style="width: 15%;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th scope="col" class="cust-th-center">No</th>
                            <th scope="col">Pelanggan &amp; Layanan</th>
                            <th scope="col">Kontak &amp; Paket</th>
                            <th scope="col">Agency &amp; Area</th>
                            <th scope="col">Sales</th>
                            <th scope="col">Tanggal PS</th>
                            <th scope="col">Status QC</th>
                            <th scope="col" class="cust-th-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $customer)
                            @php
                                $qc = $customer->qcRecord;
                                $qcStatusRaw = strtolower(trim((string) ($qc?->qc_status ?? '')));
                                $callStatusRaw = strtolower(trim((string) ($qc?->final_call_status ?? '')));
                                $isDone = in_array($qcStatusRaw, ['complete', 'selesai', 'done', 'sudah_qc', 'sudah qc'], true);

                                if ($isDone) {
                                    $statusLabel = 'QC Complete';
                                    $statusClass = 'badge-success';
                                } elseif ($callStatusRaw !== '' && $callStatusRaw !== 'belum_dihubungi') {
                                    $statusLabel = 'In Progress';
                                    $statusClass = 'badge-warning';
                                } else {
                                    $statusLabel = 'Belum QC';
                                    $statusClass = 'badge-neutral';
                                }

                                $callLabel = match ($callStatusRaw) {
                                    'terhubung', 'connected' => 'Tersambung',
                                    'in_progress' => 'In Progress',
                                    'gagal_dihubungi', 'not_connected' => 'Gagal Dihubungi',
                                    'belum_dihubungi', '' => 'Belum Dihubungi',
                                    default => ucwords(str_replace('_', ' ', $callStatusRaw)),
                                };

                                $ownerRole = strtolower(trim((string) ($qc?->qcByUser?->role ?? '')));
                                $ownerName = $qc?->qcByUser?->name ?? ($qc?->qc_by ? ($qc?->pic_qc ?? null) : null);
                                $ownerRoleLabel = match ($ownerRole) {
                                    'region' => 'Region',
                                    'admin_branch' => 'Branch',
                                    'agency' => 'Agency',
                                    default => null,
                                };

                                $isLockedByRegion = $ownerRole === 'region';
                                $hasQcActivity = ! empty($qc?->qc_by)
                                    || $isDone
                                    || ($callStatusRaw !== '' && $callStatusRaw !== 'belum_dihubungi');

                                if ($isLockedByRegion) {
                                    $qcBtnLabel = 'Lihat QC';
                                    $qcBtnClass = 'btn-outline';
                                } elseif ($hasQcActivity) {
                                    $qcBtnLabel = 'Edit QC';
                                    $qcBtnClass = 'btn-outline';
                                } else {
                                    $qcBtnLabel = 'Input QC';
                                    $qcBtnClass = 'btn-primary';
                                }

                                $detailUrl = route('branch.customers.show', $customer);
                                $qcUrl = \Illuminate\Support\Facades\Route::has('branch.customers.qc.edit')
                                    ? route('branch.customers.qc.edit', ['customer' => $customer->id, 'return_to' => request()->fullUrl()])
                                    : null;
                            @endphp
                            <tr class="cust-data-row">
                                <td class="cust-col-num cust-td-center">{{ ($customers->firstItem() ?? 1) + $loop->index }}</td>

                                <td class="cust-cell-truncate"
                                    title="{{ $customer->nama_pelanggan }} • Service: {{ $customer->service_id }} • Order: {{ $customer->order_id }}">
                                    <div class="customer-cell-inline">
                                        <strong>{{ $customer->nama_pelanggan }}</strong>
                                        <button type="button" class="sid-pill sid-pill--copyable"
                                            data-copy-text="{{ $customer->service_id }}" title="Klik untuk menyalin Service ID">
                                            <span class="sid-pill-prefix">SID</span>
                                            <span class="sid-pill-code" data-copy-feedback
                                                data-default-label="{{ $customer->service_id }}">{{ $customer->service_id }}</span>
                                        </button>
                                    </div>
                                </td>

                                <td class="cust-cell-truncate"
                                    title="{{ $customer->no_hp_utama ?? '-' }} • {{ $customer->paket ?? '-' }}">
                                    @if ($customer->no_hp_utama)
                                        <div class="cust-phone-line">
                                            <button type="button" class="phone-copy-inline"
                                                data-copy-text="{{ $customer->no_hp_utama }}" title="Klik untuk menyalin Nomor HP">
                                                <span data-copy-feedback
                                                    data-default-label="{{ $customer->no_hp_utama }}">{{ $customer->no_hp_utama }}</span>
                                            </button>
                                        </div>
                                    @else
                                        <span>—</span>
                                    @endif
                                    <span class="cell-sub">{{ $customer->paket ?: 'Paket belum diisi' }}</span>
                                </td>

                                <td class="cust-cell-truncate"
                                    title="{{ $customer->agency?->name ?? '-' }} • {{ $customer->city ?? $customer->cluster ?? '-' }}">
                                    <span>{{ $customer->agency?->name ?? '—' }}</span>
                                    <span
                                        class="cell-sub">{{ collect([$customer->city, $customer->sto])->filter()->implode(' • ') ?: '—' }}</span>
                                </td>

                                <td class="cust-cell-truncate" title="{{ $customer->nama_sf ?? $customer->kode_sf ?? '-' }}">
                                    @if ($customer->nama_sf)
                                        <span>{{ $customer->nama_sf }}</span>
                                        <span class="cell-sub">{{ $customer->kode_sf }}</span>
                                    @else
                                        <span>{{ $customer->kode_sf ?: '—' }}</span>
                                    @endif
                                </td>

                                <td>
                                    <span>{{ $customer->tanggal_ps ? $customer->tanggal_ps->format('d M Y') : '—' }}</span>
                                </td>

                                <td>
                                    <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                    <span class="cell-sub">
                                        @if ($ownerName)
                                            {{ $ownerName }}{{ $ownerRoleLabel ? ' • ' . $ownerRoleLabel : '' }}
                                        @else
                                            {{ $callLabel }}
                                        @endif
                                    </span>
                                </td>

                                <td class="cust-td-center cust-action-cell">
                                    <div class="cust-action-group">
                                        @if ($qcUrl)
                                            <a href="{{ $qcUrl }}" class="btn btn-sm {{ $qcBtnClass }}"
                                                aria-label="{{ $qcBtnLabel }} {{ $customer->nama_pelanggan }}">
                                                {{ $qcBtnLabel }}
                                            </a>
                                        @endif
                                        <a href="{{ $detailUrl }}" class="btn btn-sm btn-outline cust-detail-btn"
                                            aria-label="Lihat detail {{ $customer->nama_pelanggan }}">
                                            <span>Detail</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="empty-cell">
                                    <div class="cust-empty-wrap">
                                        <strong>
                                            @if ($search !== '' || $status !== 'all' || $agencyId !== '')
                                                Data pelanggan tidak ditemukan
                                            @else
                                                Belum ada data pelanggan di cabang {{ $branchName }}
                                            @endif
                                        </strong>
                                        <p>
                                            @if ($search !== '' || $status !== 'all' || $agencyId !== '')
                                                Coba ubah kata kunci pencarian atau pilih kategori status lain pada kartu ringkasan
                                                di atas.
                                            @else
                                                Mulai tambahkan data pelanggan PS baru untuk memantau progres Quality Control.
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($customers->hasPages())
                <footer class="cust-pagination-bar" aria-label="Navigasi halaman data pelanggan">
                    <span class="cust-pagination-info">
                        Halaman <strong>{{ $customers->currentPage() }}</strong> dari
                        <strong>{{ $customers->lastPage() }}</strong>
                    </span>
                    <div class="cust-pagination-links">
                        @if ($customers->onFirstPage())
                            <span class="btn btn-sm btn-outline is-disabled" aria-disabled="true">← Sebelumnya</span>
                        @else
                            <a href="{{ $customers->previousPageUrl() }}" class="btn btn-sm btn-outline">← Sebelumnya</a>
                        @endif

                        @if ($customers->hasMorePages())
                            <a href="{{ $customers->nextPageUrl() }}" class="btn btn-sm btn-outline">Berikutnya →</a>
                        @else
                            <span class="btn btn-sm btn-outline is-disabled" aria-disabled="true">Berikutnya →</span>
                        @endif
                    </div>
                </footer>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const customSelects = Array.from(document.querySelectorAll('[data-custom-select]'));
            const filterForm = document.getElementById('cust-filter-form');
            const searchInput = document.getElementById('cust-search-input');

            const closeAllSelects = (except = null) => {
                customSelects.forEach((selectEl) => {
                    if (selectEl === except) return;
                    const menu = selectEl.querySelector('[data-select-menu]');
                    const trg = selectEl.querySelector('[data-select-trigger]');
                    if (menu) menu.hidden = true;
                    if (trg) trg.setAttribute('aria-expanded', 'false');
                });
            };

            customSelects.forEach((selectEl) => {
                const hiddenInput = selectEl.querySelector('[data-select-value]');
                const trigger = selectEl.querySelector('[data-select-trigger]');
                const label = selectEl.querySelector('[data-select-label]');
                const menu = selectEl.querySelector('[data-select-menu]');
                const options = Array.from(selectEl.querySelectorAll('[data-option-value]'));
                const autoSubmit = selectEl.dataset.autoSubmit === 'true';

                if (!hiddenInput || !trigger || !label || !menu) return;

                trigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const willOpen = menu.hidden;
                    closeAllSelects(selectEl);
                    menu.hidden = !willOpen;
                    trigger.setAttribute('aria-expanded', String(willOpen));
                });

                menu.addEventListener('click', (e) => e.stopPropagation());

                options.forEach((opt) => {
                    opt.addEventListener('click', () => {
                        const val = opt.dataset.optionValue ?? '';
                        const text = opt.dataset.optionLabel || '';

                        hiddenInput.value = val;
                        label.textContent = text;
                        label.classList.toggle('is-placeholder', val === '');

                        options.forEach((item) => {
                            const active = item === opt;
                            item.classList.toggle('is-selected', active);
                            item.setAttribute('aria-selected', String(active));
                        });

                        menu.hidden = true;
                        trigger.setAttribute('aria-expanded', 'false');

                        if (autoSubmit && selectEl.form) {
                            selectEl.form.submit();
                        }
                    });
                });
            });

            if (searchInput && filterForm) {
                searchInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        filterForm.submit();
                    }
                });
                searchInput.addEventListener('search', () => {
                    if (!searchInput.value.trim()) {
                        filterForm.submit();
                    }
                });
            }

            document.querySelectorAll('[data-copy-text]').forEach((btn) => {
                btn.addEventListener('click', async (e) => {
                    e.preventDefault();
                    e.stopPropagation();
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
                    } catch (_) { }
                });
            });

            document.addEventListener('click', () => closeAllSelects());
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAllSelects();
                if (e.key === '/' && searchInput && document.activeElement !== searchInput && !['INPUT', 'TEXTAREA'].includes(document.activeElement?.tagName)) {
                    e.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                }
            });
        });
    </script>
@endpush