@extends('layouts.agency')

@section('title', 'Data Pelanggan Agency')
@section('breadcrumb', 'Daftar Pelanggan & Status QC')

@section('content')
@if(session('success'))
<div class="alert-success-banner" role="status">
    {{ session('success') }}
</div>
@endif

<div class="page-header-row">
    <div>
        <h1 class="page-title">Data Pelanggan PS Agency</h1>
        <p class="page-subtitle">Kelola panggilan verifikasi dan lengkapi checklist QC seluruh pelanggan yang ditugaskan.</p>
    </div>
</div>

<section class="table-card">
    <form method="GET" action="{{ route('agency.customers.index') }}" class="customer-filter-bar">
        <div class="search-input-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Cari nama pelanggan, no HP, service ID, atau SF..."
                class="search-field">
        </div>

        <div class="status-pills-wrap">
            @php
            $tabs = [
            'all' => 'Semua',
            'belum_qc' => 'Belum QC',
            'sudah_qc' => 'Sudah QC',
            'perlu_diedukasi' => 'Perlu Diedukasi',
            ];
            @endphp
            @foreach($tabs as $key => $label)
            <a
                href="{{ route('agency.customers.index', array_filter(['search' => $search, 'status' => $key])) }}"
                class="status-tab-pill {{ $status === $key ? 'is-active' : '' }}">
                {{ $label }}
            </a>
            @endforeach
        </div>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Pelanggan & Kontak</th>
                    <th>Paket & Service ID</th>
                    <th>Sales Force</th>
                    <th>Tgl PS</th>
                    <th>Status QC</th>
                    <th>Pemahaman Billing</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $item)
                @php
                $isDone = ($item->qc_status === 'Sudah QC');
                @endphp
                <tr>
                    <td>
                        <strong class="cell-primary">{{ $item->nama_pelanggan }}</strong>
                        <span class="cell-secondary">{{ $item->no_hp_utama ?? '-' }}</span>
                    </td>
                    <td>
                        <strong class="cell-primary">{{ $item->paket ?? '-' }}</strong>
                        <span class="cell-secondary">SID: {{ $item->service_id ?? '-' }}</span>
                    </td>
                    <td>
                        <strong class="cell-primary">{{ $item->nama_sf ?: '-' }}</strong>
                        <span class="cell-secondary">{{ $item->kode_sf ?? '' }}</span>
                    </td>
                    <td>{{ $item->tanggal_ps ? \Carbon\Carbon::parse($item->tanggal_ps)->format('d M Y') : '-' }}</td>
                    <td>
                        @if($isDone)
                        <span class="badge-status-done">Sudah QC</span>
                        @else
                        <span class="badge-status-pending">Belum QC</span>
                        @endif
                    </td>
                    <td>
                        @if($item->pemahaman_billing === 'Paham')
                        <span class="badge-paham">Paham</span>
                        @elseif($item->pemahaman_billing === 'Perlu Diedukasi')
                        <span class="badge-edukasi">Perlu Diedukasi</span>
                        @else
                        <span class="cell-secondary">-</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <a
                            href="{{ route('agency.customers.qc.edit', $item->id) }}"
                            class="{{ $isDone ? 'btn-outline-sm' : 'btn-qc-action' }}">
                            {{ $isDone ? 'Edit QC' : 'Input QC' }}
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty-state-cell">
                        Tidak ada data pelanggan yang sesuai dengan filter pencarian.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($customers->hasPages())
    <div class="pagination-wrap">
        {{ $customers->links() }}
    </div>
    @endif
</section>
@endsection