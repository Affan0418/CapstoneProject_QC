@extends('layouts.agency')

@section('title', 'Checklist QC — ' . ($customer->nama_pelanggan ?? 'Pelanggan'))
@section('breadcrumb', 'Input Checklist QC')

@section('content')
@php
$qc = $qcRecord ?? (object) [];
$defaultDate = old('tanggal_qc', !empty($qc->tanggal_qc) ? \Carbon\Carbon::parse($qc->tanggal_qc)->format('Y-m-d') : now()->format('Y-m-d'));
$defaultWeek = old('week_qc', $qc->week_qc ?? ('Week ' . ceil(\Carbon\Carbon::parse($defaultDate)->day / 7)));

$rawPhone = preg_replace('/[^0-9]/', '', $customer->no_hp_utama ?? '');
$waPhone = str_starts_with($rawPhone, '0') ? '62' . substr($rawPhone, 1) : $rawPhone;

$hargaFormatted = isset($customer->harga_paket) && $customer->harga_paket !== null
? 'Rp ' . number_format((float) $customer->harga_paket, 0, ',', '.')
: '-';
$psFormatted = !empty($customer->tanggal_ps)
? \Carbon\Carbon::parse($customer->tanggal_ps)->format('d M Y')
: '-';

// Opsi Custom Dropdown
$qcStatusOptions = [
['value' => 'Belum QC', 'label' => 'Belum QC', 'dot' => '#f59e0b'],
['value' => 'In Progress', 'label' => 'In Progress (Follow Up)', 'dot' => '#2563eb'],
['value' => 'Sudah QC', 'label' => 'Sudah QC (Selesai)', 'dot' => '#16a34a'],
];

$attemptOptions = [
['value' => 'Attempt 1', 'label' => 'Attempt 1 — Panggilan Pertama', 'dot' => '#2563eb'],
['value' => 'Attempt 2', 'label' => 'Attempt 2 — Panggilan Kedua', 'dot' => '#f59e0b'],
['value' => 'Attempt 3', 'label' => 'Attempt 3 — Panggilan Ketiga', 'dot' => '#ea580c'],
['value' => '> 3 Attempt', 'label' => '> 3 Attempt — Upaya Lanjutan', 'dot' => '#e11d2e'],
];

$callStatusOptions = [
['value' => 'Tersambung', 'label' => 'Tersambung (Berhasil Terhubung)', 'dot' => '#16a34a'],
['value' => 'Tidak Diangkat', 'label' => 'Tidak Diangkat / Nada Dering', 'dot' => '#f59e0b'],
['value' => 'Nomor Tidak Aktif', 'label' => 'Nomor Tidak Aktif / Di Luar Jangkauan', 'dot' => '#e11d2e'],
['value' => 'Diangkat Orang Lain', 'label' => 'Diangkat Orang Lain / Bukan Ybs', 'dot' => '#2563eb'],
['value' => 'Salah Sambung', 'label' => 'Salah Sambung / Nomor Tidak Terdaftar', 'dot' => '#64748b'],
];

$penerimaOptions = [
['value' => 'Pelanggan Langsung', 'label' => 'Pelanggan Langsung (Sesuai Nama PS)', 'dot' => '#16a34a'],
['value' => 'Keluarga / Pasangan', 'label' => 'Keluarga / Pasangan Serumah', 'dot' => '#2563eb'],
['value' => 'Orang Lain', 'label' => 'Orang Lain / Penghuni Rumah', 'dot' => '#f59e0b'],
['value' => 'Tidak Ada', 'label' => 'Tidak Ada (Panggilan Tidak Tersambung)', 'dot' => '#94a3b8'],
];

$kendalaOptions = [
['value' => 'Tidak Ada Kendala', 'label' => 'Tidak Ada Kendala (Layanan Normal)', 'dot' => '#16a34a'],
['value' => 'Internet Lambat', 'label' => 'Koneksi Internet Lambat / Putus-putus', 'dot' => '#f59e0b'],
['value' => 'Modem / Perangkat', 'label' => 'Kendala Perangkat ONT / Wi-Fi', 'dot' => '#ea580c'],
['value' => 'Administrasi / Tagihan', 'label' => 'Selisih Info Paket / Harga dari SF', 'dot' => '#e11d2e'],
['value' => 'Lainnya', 'label' => 'Kendala Lainnya', 'dot' => '#64748b'],
];

$closeCallOptions = [
['value' => 'Valid & Paham', 'label' => 'Valid & Paham Billing (Selesai)', 'dot' => '#16a34a'],
['value' => 'Valid - Perlu Follow Up', 'label' => 'Valid — Perlu Edukasi Lanjutan', 'dot' => '#2563eb'],
['value' => 'Follow Up Ulang', 'label' => 'Follow Up Ulang (Belum Tersambung)', 'dot' => '#f59e0b'],
['value' => 'Kendala Teknis / Eskalasi', 'label' => 'Eskalasi Kendala Teknis / Paket', 'dot' => '#ea580c'],
['value' => 'Invalid / Batal', 'label' => 'Invalid / Nomor Tidak Valid', 'dot' => '#e11d2e'],
];

$valQcStatus = old('qc_status', $qc->qc_status ?? 'Sudah QC');
$valAttempt = old('attempt_call', $qc->attempt_call ?? 'Attempt 1');
$valCallStatus = old('final_call_status', $qc->final_call_status ?? 'Tersambung');
$valPenerima = old('penerima_telepon', $qc->penerima_telepon ?? 'Pelanggan Langsung');
$valKendala = old('kendala_layanan', $qc->kendala_layanan ?? 'Tidak Ada Kendala');
$valCloseCall = old('hasil_close_call', $qc->hasil_close_call ?? 'Valid & Paham');
@endphp

{{-- Header & Navigasi Cepat Antar-Seksi --}}
<div class="qc-top-header">
    <div>
        <div class="qc-breadcrumb-back">
            <a href="{{ route('agency.customers.index') }}" class="back-link-pill">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <polyline points="15 18 9 12 15 6" />
                </svg>
                <span>Kembali ke Data Pelanggan</span>
            </a>
        </div>
        <h1 class="page-title">Checklist Validasi Quality Control</h1>
        <p class="page-subtitle">Lengkapi hasil verifikasi outbound call dan pemahaman billing pelanggan PS.</p>
    </div>

    <nav class="qc-section-pills" aria-label="Lompat ke Bagian Form">
        <a href="#sec-call" class="sec-jump-pill is-active">01. Panggilan</a>
        <a href="#sec-verify" class="sec-jump-pill">02. Verifikasi Paket</a>
        <a href="#sec-billing" class="sec-jump-pill">03. Edukasi Billing</a>
        <a href="#sec-closing" class="sec-jump-pill">04. Penutupan</a>
    </nav>
</div>

@if ($errors->any())
<div class="alert-error-banner" role="alert">
    <strong>Periksa kembali isian checklist QC:</strong>
    <ul>
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="qc-form-layout">
    {{-- Kolom Kiri: Sticky Profil Pelanggan & Progress Kelengkapan --}}
    <aside class="customer-profile-card qc-sticky-aside">
        <div class="profile-top-row">
            <span class="profile-card-badge">Pelanggan PS</span>
            <span class="qc-status-chip" id="asideStatusChip">{{ $valQcStatus }}</span>
        </div>

        <h2 class="profile-cust-name">{{ $customer->nama_pelanggan ?? '-' }}</h2>

        <div class="profile-phone-box">
            <div>
                <small>Nomor HP Utama</small>
                <strong id="custPhoneText">{{ $customer->no_hp_utama ?? '-' }}</strong>
            </div>
            <div class="phone-quick-actions">
                @if(!empty($customer->no_hp_utama))
                <button type="button" class="icon-action-btn" id="copyCustPhoneBtn" title="Salin Nomor HP">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="9" y="9" width="13" height="13" rx="2" />
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
                    </svg>
                </button>
                <a href="https://wa.me/{{ $waPhone }}" target="_blank" rel="noopener" class="icon-action-btn is-wa" title="Hubungi via WhatsApp">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                    </svg>
                </a>
                @endif
            </div>
        </div>

        {{-- Live Progress Kelengkapan Checklist --}}
        <div class="qc-completion-box">
            <div class="qc-completion-head">
                <span>Kelengkapan Checklist</span>
                <strong id="qcCompletionPct">0%</strong>
            </div>
            <div class="qc-completion-track">
                <div class="qc-completion-fill" id="qcCompletionBar"></div>
            </div>
        </div>

        <dl class="profile-meta-list">
            <div>
                <dt>Service ID / Inet</dt>
                <dd>{{ $customer->service_id ?? '-' }}</dd>
            </div>
            <div>
                <dt>Paket & Tarif Bulanan</dt>
                <dd>{{ $customer->paket ?? '-' }} <span class="price-pill">{{ $hargaFormatted }}</span></dd>
            </div>
            <div>
                <dt>Tanggal PS</dt>
                <dd>{{ $psFormatted }}</dd>
            </div>
            <div>
                <dt>Sales Force (SF)</dt>
                <dd>{{ $customer->nama_sf ?? '-' }} {{ !empty($customer->kode_sf) ? '(' . $customer->kode_sf . ')' : '' }}</dd>
            </div>
            <div>
                <dt>Alamat Pemasangan</dt>
                <dd>{{ $customer->alamat_pemasangan ?? '-' }}</dd>
            </div>
        </dl>
    </aside>

    {{-- Kolom Kanan: Form Checklist Interaktif --}}
    <form method="POST" action="{{ route('agency.customers.qc.update', $customer->id) }}" class="qc-checklist-form" id="qcChecklistForm">
        @csrf
        @method('PUT')

        {{-- SEKSI 01: INFORMASI PANGGILAN & KONEKSI --}}
        <section class="form-section-card" id="sec-call">
            <div class="sec-card-header">
                <span class="sec-number-badge">01</span>
                <div>
                    <h3 class="form-section-title">Informasi Panggilan & Status Koneksi</h3>
                    <p class="sec-card-sub">Catat waktu pelaksanaan panggilan, percobaan ke berapa, dan status tersambung.</p>
                </div>
            </div>

            <div class="form-grid-3">
                {{-- Custom CSS Calendar Datepicker --}}
                <div class="form-group">
                    <label class="form-label">Tanggal Pelaksanaan QC <span class="req">*</span></label>
                    <div class="qc-cal-wrap" id="qcCalendarWrap">
                        <input type="hidden" name="tanggal_qc" id="tanggalQcInput" value="{{ $defaultDate }}" class="js-track-field" required>
                        <button type="button" class="dp-trigger-input has-value qc-cal-trigger" id="qcCalTrigger" aria-expanded="false">
                            <span class="dp-trigger-text" id="qcCalDisplayText">-</span>
                            <svg class="dp-trigger-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                <rect x="3" y="4" width="18" height="18" rx="2.5" />
                                <line x1="16" y1="2" x2="16" y2="6" />
                                <line x1="8" y1="2" x2="8" y2="6" />
                                <line x1="3" y1="10" x2="21" y2="10" />
                            </svg>
                        </button>

                        <div class="qc-cal-popover" id="qcCalPopover" hidden>
                            <div class="dp-header">
                                <button type="button" class="dp-nav-btn" id="qcCalPrevMonth" aria-label="Bulan sebelumnya">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <polyline points="15 18 9 12 15 6" />
                                    </svg>
                                </button>
                                <span class="dp-month-year" id="qcCalMonthYear">-</span>
                                <button type="button" class="dp-nav-btn" id="qcCalNextMonth" aria-label="Bulan berikutnya">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <polyline points="9 18 15 12 9 6" />
                                    </svg>
                                </button>
                            </div>

                            <div class="qc-cal-weekdays">
                                <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                            </div>

                            <div class="qc-cal-days-grid" id="qcCalDaysGrid"></div>

                            <div class="dp-footer">
                                <span class="qc-cal-week-hint" id="qcCalWeekHint">{{ $defaultWeek }}</span>
                                <button type="button" class="dp-today-btn" id="qcCalTodayBtn">Hari Ini</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Week QC (Auto-calculated + Editable) --}}
                <div class="form-group">
                    <label class="form-label" for="weekQcInput">Week QC</label>
                    <div class="input-with-badge">
                        <input type="text" name="week_qc" id="weekQcInput" class="form-control js-track-field" value="{{ $defaultWeek }}" readonly>
                        <span class="input-inline-tag">Otomatis</span>
                    </div>
                </div>

                {{-- Jam Call --}}
                <div class="form-group">
                    <label class="form-label" for="jamCallInput">Jam Panggilan</label>
                    <input
                        type="time"
                        name="jam_call"
                        id="jamCallInput"
                        class="form-control js-track-field"
                        value="{{ old('jam_call', $qc->jam_call ?? now()->format('H:i')) }}">
                </div>
            </div>

            <div class="form-grid-3 mt-16">
                {{-- Custom Dropdown: Status QC --}}
                <div class="form-group">
                    <label class="form-label">Status Pengerjaan QC <span class="req">*</span></label>
                    <div class="custom-select-wrap" data-select-name="qc_status">
                        <input type="hidden" name="qc_status" value="{{ $valQcStatus }}" class="js-custom-select-input js-track-field">
                        <button type="button" class="cs-trigger" aria-expanded="false">
                            <span class="cs-trigger-left">
                                <i class="cs-dot"></i>
                                <span class="cs-label">{{ $valQcStatus }}</span>
                            </span>
                            <svg class="cs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>
                        <ul class="cs-menu" role="listbox" hidden>
                            @foreach($qcStatusOptions as $opt)
                            <li
                                role="option"
                                class="cs-option {{ $valQcStatus === $opt['value'] ? 'is-selected' : '' }}"
                                data-value="{{ $opt['value'] }}"
                                data-label="{{ $opt['label'] }}"
                                data-dot="{{ $opt['dot'] }}">
                                <span class="cs-opt-left">
                                    <i class="cs-dot" data-color="{{ $opt['dot'] }}"></i>
                                    <span>{{ $opt['label'] }}</span>
                                </span>
                                <svg class="cs-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                {{-- Custom Dropdown: Attempt Call --}}
                <div class="form-group">
                    <label class="form-label">Percobaan Panggilan (Attempt)</label>
                    <div class="custom-select-wrap" data-select-name="attempt_call">
                        <input type="hidden" name="attempt_call" value="{{ $valAttempt }}" class="js-custom-select-input js-track-field">
                        <button type="button" class="cs-trigger" aria-expanded="false">
                            <span class="cs-trigger-left">
                                <i class="cs-dot"></i>
                                <span class="cs-label">{{ $valAttempt }}</span>
                            </span>
                            <svg class="cs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>
                        <ul class="cs-menu" role="listbox" hidden>
                            @foreach($attemptOptions as $opt)
                            <li
                                role="option"
                                class="cs-option {{ $valAttempt === $opt['value'] ? 'is-selected' : '' }}"
                                data-value="{{ $opt['value'] }}"
                                data-label="{{ $opt['label'] }}"
                                data-dot="{{ $opt['dot'] }}">
                                <span class="cs-opt-left">
                                    <i class="cs-dot" data-color="{{ $opt['dot'] }}"></i>
                                    <span>{{ $opt['label'] }}</span>
                                </span>
                                <svg class="cs-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                {{-- Custom Dropdown: Final Call Status --}}
                <div class="form-group">
                    <label class="form-label">Status Koneksi Panggilan <span class="req">*</span></label>
                    <div class="custom-select-wrap" data-select-name="final_call_status" id="callStatusDropdown">
                        <input type="hidden" name="final_call_status" id="finalCallStatusInput" value="{{ $valCallStatus }}" class="js-custom-select-input js-track-field">
                        <button type="button" class="cs-trigger" aria-expanded="false">
                            <span class="cs-trigger-left">
                                <i class="cs-dot"></i>
                                <span class="cs-label">{{ $valCallStatus }}</span>
                            </span>
                            <svg class="cs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>
                        <ul class="cs-menu" role="listbox" hidden>
                            @foreach($callStatusOptions as $opt)
                            <li
                                role="option"
                                class="cs-option {{ $valCallStatus === $opt['value'] ? 'is-selected' : '' }}"
                                data-value="{{ $opt['value'] }}"
                                data-label="{{ $opt['label'] }}"
                                data-dot="{{ $opt['dot'] }}">
                                <span class="cs-opt-left">
                                    <i class="cs-dot" data-color="{{ $opt['dot'] }}"></i>
                                    <span>{{ $opt['label'] }}</span>
                                </span>
                                <svg class="cs-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Smart Banner Jika Panggilan Tidak Tersambung --}}
            <div class="smart-unconnected-banner" id="unconnectedSmartBanner" hidden>
                <div>
                    <strong>Panggilan Belum Tersambung ke Pelanggan</strong>
                    <p>Gunakan tombol isi cepat untuk menandai poin verifikasi sebagai <em>Belum Terverifikasi</em> dan menjadwalkan <em>Follow Up Ulang</em>.</p>
                </div>
                <button type="button" class="btn-outline-sm" id="autoFillUnconnectedBtn">Isi Cepat Belum Tersambung</button>
            </div>

            <div class="form-grid-2 mt-16">
                {{-- Custom Dropdown: Penerima Telepon --}}
                <div class="form-group">
                    <label class="form-label">Penerima Telepon</label>
                    <div class="custom-select-wrap" data-select-name="penerima_telepon">
                        <input type="hidden" name="penerima_telepon" id="penerimaTeleponInput" value="{{ $valPenerima }}" class="js-custom-select-input js-track-field">
                        <button type="button" class="cs-trigger" aria-expanded="false">
                            <span class="cs-trigger-left">
                                <i class="cs-dot"></i>
                                <span class="cs-label">{{ $valPenerima }}</span>
                            </span>
                            <svg class="cs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>
                        <ul class="cs-menu" role="listbox" hidden>
                            @foreach($penerimaOptions as $opt)
                            <li
                                role="option"
                                class="cs-option {{ $valPenerima === $opt['value'] ? 'is-selected' : '' }}"
                                data-value="{{ $opt['value'] }}"
                                data-label="{{ $opt['label'] }}"
                                data-dot="{{ $opt['dot'] }}">
                                <span class="cs-opt-left">
                                    <i class="cs-dot" data-color="{{ $opt['dot'] }}"></i>
                                    <span>{{ $opt['label'] }}</span>
                                </span>
                                <svg class="cs-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                {{-- Hubungan Penerima (Muncul jika bukan Pelanggan Langsung) --}}
                <div class="form-group" id="hubunganPenerimaGroup">
                    <label class="form-label" for="hubunganPenerimaInput">Nama / Hubungan Penerima Telepon</label>
                    <input
                        type="text"
                        name="hubungan_penerima"
                        id="hubunganPenerimaInput"
                        class="form-control"
                        placeholder="Contoh: Ibu Siti (Istri Pelanggan)"
                        value="{{ old('hubungan_penerima', $qc->hubungan_penerima ?? '') }}">
                </div>
            </div>
        </section>

        {{-- SEKSI 02: VERIFIKASI DATA & PAKET BERLANGGANAN --}}
        <section class="form-section-card" id="sec-verify">
            <div class="sec-card-header">
                <span class="sec-number-badge">02</span>
                <div>
                    <h3 class="form-section-title">Verifikasi Data Pelanggan & Paket</h3>
                    <p class="sec-card-sub">Pastikan identitas, alamat pemasangan, nama paket, dan tarif bulanan sesuai dengan data PS.</p>
                </div>
            </div>

            <div class="checklist-matrix">
                @php
                $verifyItems = [
                ['name' => 'verifikasi_nama', 'label' => 'Kesesuaian Nama Pelanggan', 'desc' => 'Nama yang terdaftar sesuai dengan identitas pelanggan yang dihubungi'],
                ['name' => 'verifikasi_alamat', 'label' => 'Kesesuaian Alamat Pemasangan', 'desc' => 'Lokasi pemasangan perangkat sesuai dengan alamat pada WO'],
                ['name' => 'verifikasi_paket', 'label' => 'Kesesuaian Paket & Kecepatan', 'desc' => 'Pelanggan mengetahui paket internet yang dipilih saat registrasi'],
                ['name' => 'verifikasi_harga', 'label' => 'Kesesuaian Tarif Bulanan', 'desc' => 'Tarif bulanan (sebelum/sesudah PPN) sesuai info awal Sales Force'],
                ];
                @endphp

                @foreach($verifyItems as $item)
                @php
                $curVal = old($item['name'], $qc->{$item['name']} ?? 'Sesuai');
                @endphp
                <div class="matrix-row">
                    <div class="matrix-question">
                        <strong>{{ $item['label'] }}</strong>
                        <span>{{ $item['desc'] }}</span>
                    </div>
                    <div class="pill-radio-group">
                        <label class="pill-radio tone-green">
                            <input type="radio" name="{{ $item['name'] }}" value="Sesuai" class="js-track-field" {{ $curVal === 'Sesuai' ? 'checked' : '' }}>
                            <span>Sesuai</span>
                        </label>
                        <label class="pill-radio tone-red">
                            <input type="radio" name="{{ $item['name'] }}" value="Tidak Sesuai" class="js-track-field" {{ $curVal === 'Tidak Sesuai' ? 'checked' : '' }}>
                            <span>Tidak Sesuai</span>
                        </label>
                        <label class="pill-radio tone-neutral">
                            <input type="radio" name="{{ $item['name'] }}" value="Belum Terverifikasi" class="js-track-field" {{ $curVal === 'Belum Terverifikasi' ? 'checked' : '' }}>
                            <span>Belum Terverifikasi</span>
                        </label>
                    </div>
                </div>
                @endforeach
            </div>
        </section>

        {{-- SEKSI 03: PEMAHAMAN BILLING & EDUKASI PELANGGAN --}}
        <section class="form-section-card" id="sec-billing">
            <div class="sec-card-header">
                <span class="sec-number-badge">03</span>
                <div>
                    <h3 class="form-section-title">Pemahaman Billing & Edukasi Layanan</h3>
                    <p class="sec-card-sub">Validasi pemahaman pelanggan terkait biaya pasang, tagihan prorata, dan kanal pembayaran resmi.</p>
                </div>
            </div>

            <div class="checklist-matrix">
                @php
                $billingItems = [
                [
                'name' => 'info_biaya_psb',
                'label' => 'Informasi Biaya Pasang Baru (PSB)',
                'desc' => 'Pelanggan memahami ketentuan biaya pasang / promo PSB yang berlaku',
                'opts' => [
                ['val' => 'Sudah Diinfokan SF', 'lbl' => 'Sudah Paham', 'tone' => 'tone-green'],
                ['val' => 'Belum Diinfokan SF', 'lbl' => 'Perlu Edukasi', 'tone' => 'tone-amber'],
                ['val' => 'Tidak Tahu', 'lbl' => 'Belum Terkaji', 'tone' => 'tone-neutral'],
                ],
                ],
                [
                'name' => 'info_prorata',
                'label' => 'Pemahaman Tagihan Bulan Pertama (Prorata)',
                'desc' => 'Penjelasan perhitungan tagihan proporsional sejak tanggal aktif (PS)',
                'opts' => [
                ['val' => 'Sudah Paham', 'lbl' => 'Sudah Paham', 'tone' => 'tone-green'],
                ['val' => 'Perlu Dijelaskan', 'lbl' => 'Perlu Dijelaskan', 'tone' => 'tone-amber'],
                ['val' => 'Belum Terinfo', 'lbl' => 'Belum Terinfo', 'tone' => 'tone-neutral'],
                ],
                ],
                [
                'name' => 'info_tanggal_tagihan',
                'label' => 'Periode Terbit Tagihan & Jatuh Tempo (Tgl 5 - 20)',
                'desc' => 'Pelanggan mengetahui jadwal pembayaran rutin setiap bulan agar terhindar isolir',
                'opts' => [
                ['val' => 'Sudah Paham', 'lbl' => 'Sudah Paham', 'tone' => 'tone-green'],
                ['val' => 'Perlu Dijelaskan', 'lbl' => 'Perlu Dijelaskan', 'tone' => 'tone-amber'],
                ['val' => 'Belum Terinfo', 'lbl' => 'Belum Terinfo', 'tone' => 'tone-neutral'],
                ],
                ],
                [
                'name' => 'info_kanal_pembayaran',
                'label' => 'Kanal Pembayaran Resmi & Aplikasi MyTelkomsel',
                'desc' => 'Edukasi cek tagihan mandiri dan pembayaran melalui kanal resmi',
                'opts' => [
                ['val' => 'Sudah Paham', 'lbl' => 'Sudah Paham', 'tone' => 'tone-green'],
                ['val' => 'Perlu Dijelaskan', 'lbl' => 'Perlu Dijelaskan', 'tone' => 'tone-amber'],
                ['val' => 'Belum Terinfo', 'lbl' => 'Belum Terinfo', 'tone' => 'tone-neutral'],
                ],
                ],
                ];
                @endphp

                @foreach($billingItems as $bItem)
                @php
                $curBVal = old($bItem['name'], $qc->{$bItem['name']} ?? $bItem['opts'][0]['val']);
                @endphp
                <div class="matrix-row">
                    <div class="matrix-question">
                        <strong>{{ $bItem['label'] }}</strong>
                        <span>{{ $bItem['desc'] }}</span>
                    </div>
                    <div class="pill-radio-group">
                        @foreach($bItem['opts'] as $opt)
                        <label class="pill-radio {{ $opt['tone'] }}">
                            <input type="radio" name="{{ $bItem['name'] }}" value="{{ $opt['val'] }}" class="js-track-field" {{ $curBVal === $opt['val'] ? 'checked' : '' }}>
                            <span>{{ $opt['lbl'] }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>

            {{-- Kesimpulan Pemahaman Billing & Status Edukasi --}}
            <div class="form-grid-2 mt-20">
                @php
                $valPemahaman = old('pemahaman_billing', $qc->pemahaman_billing ?? 'Paham');
                $valEdukasi = old('edukasi_diberikan', $qc->edukasi_diberikan ?? 'Ya, Sudah Diedukasi');
                @endphp
                <div class="form-group">
                    <label class="form-label">Kesimpulan Pemahaman Billing <span class="req">*</span></label>
                    <div class="radio-card-group">
                        <label class="radio-card tone-green">
                            <input type="radio" name="pemahaman_billing" value="Paham" class="js-track-field" {{ $valPemahaman === 'Paham' ? 'checked' : '' }}>
                            <div>
                                <strong>Paham Billing</strong>
                                <small>Pelanggan mengerti paket, tarif & jatuh tempo</small>
                            </div>
                        </label>
                        <label class="radio-card tone-amber">
                            <input type="radio" name="pemahaman_billing" value="Perlu Diedukasi" class="js-track-field" {{ $valPemahaman === 'Perlu Diedukasi' ? 'checked' : '' }}>
                            <div>
                                <strong>Perlu Diedukasi</strong>
                                <small>Masih butuh penjelasan ulang / follow up</small>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Tindakan Edukasi oleh Petugas QC</label>
                    <div class="radio-card-group">
                        <label class="radio-card tone-blue">
                            <input type="radio" name="edukasi_diberikan" value="Ya, Sudah Diedukasi" class="js-track-field" {{ $valEdukasi === 'Ya, Sudah Diedukasi' ? 'checked' : '' }}>
                            <div>
                                <strong>Sudah Diedukasi</strong>
                                <small>Telah dijelaskan lengkap saat telepon</small>
                            </div>
                        </label>
                        <label class="radio-card tone-neutral">
                            <input type="radio" name="edukasi_diberikan" value="Belum Dapat Diedukasi" class="js-track-field" {{ $valEdukasi === 'Belum Dapat Diedukasi' ? 'checked' : '' }}>
                            <div>
                                <strong>Belum Dapat Diedukasi</strong>
                                <small>Panggilan terputus / belum tersambung</small>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
        </section>

        {{-- SEKSI 04: KENDALA, PENUTUPAN & CATATAN (TEXTAREA NON-RESIZABLE) --}}
        <section class="form-section-card" id="sec-closing">
            <div class="sec-card-header">
                <span class="sec-number-badge">04</span>
                <div>
                    <h3 class="form-section-title">Kendala Layanan, Hasil Close Call & Catatan</h3>
                    <p class="sec-card-sub">Pilih hasil akhir validasi panggilan dan tuliskan ringkasan percakapan.</p>
                </div>
            </div>

            <div class="form-grid-2">
                {{-- Custom Dropdown: Kendala Layanan --}}
                <div class="form-group">
                    <label class="form-label">Temuan Kendala Layanan / Paket</label>
                    <div class="custom-select-wrap" data-select-name="kendala_layanan">
                        <input type="hidden" name="kendala_layanan" value="{{ $valKendala }}" class="js-custom-select-input js-track-field">
                        <button type="button" class="cs-trigger" aria-expanded="false">
                            <span class="cs-trigger-left">
                                <i class="cs-dot"></i>
                                <span class="cs-label">{{ $valKendala }}</span>
                            </span>
                            <svg class="cs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>
                        <ul class="cs-menu" role="listbox" hidden>
                            @foreach($kendalaOptions as $opt)
                            <li
                                role="option"
                                class="cs-option {{ $valKendala === $opt['value'] ? 'is-selected' : '' }}"
                                data-value="{{ $opt['value'] }}"
                                data-label="{{ $opt['label'] }}"
                                data-dot="{{ $opt['dot'] }}">
                                <span class="cs-opt-left">
                                    <i class="cs-dot" data-color="{{ $opt['dot'] }}"></i>
                                    <span>{{ $opt['label'] }}</span>
                                </span>
                                <svg class="cs-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                {{-- Custom Dropdown: Hasil Close Call --}}
                <div class="form-group">
                    <label class="form-label">Hasil Close Call <span class="req">*</span></label>
                    <div class="custom-select-wrap" data-select-name="hasil_close_call">
                        <input type="hidden" name="hasil_close_call" id="hasilCloseCallInput" value="{{ $valCloseCall }}" class="js-custom-select-input js-track-field">
                        <button type="button" class="cs-trigger" aria-expanded="false">
                            <span class="cs-trigger-left">
                                <i class="cs-dot"></i>
                                <span class="cs-label">{{ $valCloseCall }}</span>
                            </span>
                            <svg class="cs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>
                        <ul class="cs-menu" role="listbox" hidden>
                            @foreach($closeCallOptions as $opt)
                            <li
                                role="option"
                                class="cs-option {{ $valCloseCall === $opt['value'] ? 'is-selected' : '' }}"
                                data-value="{{ $opt['value'] }}"
                                data-label="{{ $opt['label'] }}"
                                data-dot="{{ $opt['dot'] }}">
                                <span class="cs-opt-left">
                                    <i class="cs-dot" data-color="{{ $opt['dot'] }}"></i>
                                    <span>{{ $opt['label'] }}</span>
                                </span>
                                <svg class="cs-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Kepuasan Pelanggan --}}
            @php
            $valKepuasan = old('kepuasan_pelanggan', $qc->kepuasan_pelanggan ?? 'Puas');
            @endphp
            <div class="form-group mt-16">
                <label class="form-label">Respon & Kepuasan Pelanggan</label>
                <div class="pill-radio-group">
                    <label class="pill-radio tone-green">
                        <input type="radio" name="kepuasan_pelanggan" value="Puas" class="js-track-field" {{ $valKepuasan === 'Puas' ? 'checked' : '' }}>
                        <span>Puas</span>
                    </label>
                    <label class="pill-radio tone-blue">
                        <input type="radio" name="kepuasan_pelanggan" value="Cukup Puas" class="js-track-field" {{ $valKepuasan === 'Cukup Puas' ? 'checked' : '' }}>
                        <span>Cukup Puas</span>
                    </label>
                    <label class="pill-radio tone-amber">
                        <input type="radio" name="kepuasan_pelanggan" value="Kurang Puas" class="js-track-field" {{ $valKepuasan === 'Kurang Puas' ? 'checked' : '' }}>
                        <span>Kurang Puas</span>
                    </label>
                    <label class="pill-radio tone-neutral">
                        <input type="radio" name="kepuasan_pelanggan" value="Belum Dinilai" class="js-track-field" {{ $valKepuasan === 'Belum Dinilai' ? 'checked' : '' }}>
                        <span>Belum Dinilai</span>
                    </label>
                </div>
            </div>

            {{-- Textarea Catatan (Terkunci resize: none + Quick Note Chips) --}}
            <div class="form-group mt-16">
                <div class="textarea-label-row">
                    <label class="form-label" for="catatanQcTextarea">Catatan Hasil Panggilan QC</label>
                    <span class="char-counter" id="catatanCharCounter">0 / 500</span>
                </div>

                <div class="quick-notes-bar" aria-label="Template Catatan Cepat">
                    <button type="button" class="quick-note-chip" data-note="Pelanggan terhubung langsung, sudah paham detail paket, tarif bulanan, serta jadwal pembayaran tgl 5-20.">+ Paham Lengkap</button>
                    <button type="button" class="quick-note-chip" data-note="Sudah diberikan edukasi ulang terkait tagihan prorata bulan pertama dan pembayaran via MyTelkomsel.">+ Sudah Diedukasi</button>
                    <button type="button" class="quick-note-chip" data-note="Nomor berdering namun belum diangkat, dijadwalkan panggilan follow up ulang.">+ Tidak Diangkat</button>
                    <button type="button" class="quick-note-chip" data-note="Terdapat ketidaksesuaian informasi harga paket dari SF, perlu tindak lanjut.">+ Selisih Info SF</button>
                </div>

                <textarea
                    name="catatan"
                    id="catatanQcTextarea"
                    class="form-control form-textarea-fixed js-track-field"
                    rows="4"
                    maxlength="500"
                    placeholder="Tuliskan ringkasan hasil verifikasi, pertanyaan pelanggan, atau tindak lanjut yang diperlukan...">{{ old('catatan', $qc->catatan ?? '') }}</textarea>
            </div>

            <div class="form-actions-bar">
                <a href="{{ route('agency.customers.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary-red btn-submit-qc">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polyline points="20 6 9 17 4 12" />
                    </svg>
                    <span>Simpan Hasil Checklist QC</span>
                </button>
            </div>
        </section>
    </form>
</div>

<script>
    // 1. Custom CSS Calendar Datepicker (Indonesian)
    (function() {
        const wrap = document.getElementById('qcCalendarWrap');
        const trigger = document.getElementById('qcCalTrigger');
        const popover = document.getElementById('qcCalPopover');
        const hiddenInput = document.getElementById('tanggalQcInput');
        const displayText = document.getElementById('qcCalDisplayText');
        const monthYearLabel = document.getElementById('qcCalMonthYear');
        const daysGrid = document.getElementById('qcCalDaysGrid');
        const weekInput = document.getElementById('weekQcInput');
        const weekHint = document.getElementById('qcCalWeekHint');

        if (!wrap || !trigger || !popover || !hiddenInput) return;

        const monthNamesFull = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const monthNamesShort = [
            'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
        ];

        function parseIsoDate(isoStr) {
            const parts = (isoStr || '').split('-').map(Number);
            if (parts.length === 3 && parts[0] && parts[1] && parts[2]) {
                return new Date(parts[0], parts[1] - 1, parts[2]);
            }
            return new Date();
        }

        function toIsoDate(dateObj) {
            const y = dateObj.getFullYear();
            const m = String(dateObj.getMonth() + 1).padStart(2, '0');
            const d = String(dateObj.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function calcWeekLabel(dateObj) {
            const weekNum = Math.ceil(dateObj.getDate() / 7);
            return `Week ${weekNum}`;
        }

        let selectedDate = parseIsoDate(hiddenInput.value);
        let viewYear = selectedDate.getFullYear();
        let viewMonth = selectedDate.getMonth();

        function updateSelectedDisplay() {
            const iso = toIsoDate(selectedDate);
            hiddenInput.value = iso;
            displayText.textContent = `${String(selectedDate.getDate()).padStart(2, '0')} ${monthNamesShort[selectedDate.getMonth()]} ${selectedDate.getFullYear()}`;
            const wk = calcWeekLabel(selectedDate);
            if (weekInput) weekInput.value = wk;
            if (weekHint) weekHint.textContent = wk;
            hiddenInput.dispatchEvent(new Event('change'));
        }

        function renderCalendarGrid() {
            monthYearLabel.textContent = `${monthNamesFull[viewMonth]} ${viewYear}`;
            daysGrid.innerHTML = '';

            const firstDayIndex = new Date(viewYear, viewMonth, 1).getDay();
            const totalDaysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            const today = new Date();

            for (let i = 0; i < firstDayIndex; i++) {
                const blank = document.createElement('span');
                blank.className = 'qc-cal-day is-empty';
                daysGrid.appendChild(blank);
            }

            for (let day = 1; day <= totalDaysInMonth; day++) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'qc-cal-day';
                btn.textContent = day;

                const isSelected =
                    selectedDate.getFullYear() === viewYear &&
                    selectedDate.getMonth() === viewMonth &&
                    selectedDate.getDate() === day;

                const isToday =
                    today.getFullYear() === viewYear &&
                    today.getMonth() === viewMonth &&
                    today.getDate() === day;

                if (isSelected) btn.classList.add('is-selected');
                if (isToday && !isSelected) btn.classList.add('is-today');

                btn.addEventListener('click', () => {
                    selectedDate = new Date(viewYear, viewMonth, day);
                    updateSelectedDisplay();
                    renderCalendarGrid();
                    popover.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                });

                daysGrid.appendChild(btn);
            }
        }

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = popover.hidden;
            closeAllCustomDropdowns();
            popover.hidden = !willOpen;
            trigger.setAttribute('aria-expanded', String(willOpen));
            if (willOpen) {
                viewYear = selectedDate.getFullYear();
                viewMonth = selectedDate.getMonth();
                renderCalendarGrid();
            }
        });

        document.getElementById('qcCalPrevMonth').addEventListener('click', (e) => {
            e.stopPropagation();
            viewMonth -= 1;
            if (viewMonth < 0) {
                viewMonth = 11;
                viewYear -= 1;
            }
            renderCalendarGrid();
        });

        document.getElementById('qcCalNextMonth').addEventListener('click', (e) => {
            e.stopPropagation();
            viewMonth += 1;
            if (viewMonth > 11) {
                viewMonth = 0;
                viewYear += 1;
            }
            renderCalendarGrid();
        });

        document.getElementById('qcCalTodayBtn').addEventListener('click', () => {
            selectedDate = new Date();
            viewYear = selectedDate.getFullYear();
            viewMonth = selectedDate.getMonth();
            updateSelectedDisplay();
            renderCalendarGrid();
            popover.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        });

        document.addEventListener('click', (e) => {
            if (!wrap.contains(e.target)) {
                popover.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

        updateSelectedDisplay();
        renderCalendarGrid();
    })();

    // 2. Custom Styled Select Dropdowns
    function closeAllCustomDropdowns(exceptWrap) {
        document.querySelectorAll('.custom-select-wrap').forEach((wrap) => {
            if (exceptWrap && wrap === exceptWrap) return;
            const menu = wrap.querySelector('.cs-menu');
            const trig = wrap.querySelector('.cs-trigger');
            if (menu) menu.hidden = true;
            if (trig) trig.setAttribute('aria-expanded', 'false');
        });
    }

    function setCustomSelectValue(wrap, newValue) {
        const input = wrap.querySelector('.js-custom-select-input');
        const labelEl = wrap.querySelector('.cs-trigger .cs-label');
        const dotEl = wrap.querySelector('.cs-trigger .cs-dot');
        const options = wrap.querySelectorAll('.cs-option');

        let matchedOption = null;
        options.forEach((opt) => {
            const isMatch = opt.dataset.value === newValue;
            opt.classList.toggle('is-selected', isMatch);
            if (isMatch) matchedOption = opt;
        });

        if (matchedOption) {
            if (input) input.value = matchedOption.dataset.value;
            if (labelEl) labelEl.textContent = matchedOption.dataset.label;
            if (dotEl && matchedOption.dataset.dot) {
                dotEl.style.backgroundColor = matchedOption.dataset.dot;
            }
            if (input) input.dispatchEvent(new Event('change'));
        }
    }

    document.querySelectorAll('.custom-select-wrap').forEach((wrap) => {
        const trigger = wrap.querySelector('.cs-trigger');
        const menu = wrap.querySelector('.cs-menu');
        const input = wrap.querySelector('.js-custom-select-input');

        wrap.querySelectorAll('.cs-option .cs-dot[data-color]').forEach((dot) => {
            dot.style.backgroundColor = dot.dataset.color;
        });

        if (input) {
            setCustomSelectValue(wrap, input.value);
        }

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = menu.hidden;
            closeAllCustomDropdowns(wrap);
            const calPopover = document.getElementById('qcCalPopover');
            if (calPopover) calPopover.hidden = true;

            menu.hidden = !willOpen;
            trigger.setAttribute('aria-expanded', String(willOpen));
        });

        wrap.querySelectorAll('.cs-option').forEach((opt) => {
            opt.addEventListener('click', (e) => {
                e.stopPropagation();
                setCustomSelectValue(wrap, opt.dataset.value);
                menu.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
            });
        });
    });

    document.addEventListener('click', () => closeAllCustomDropdowns());
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllCustomDropdowns();
            const calPopover = document.getElementById('qcCalPopover');
            if (calPopover) calPopover.hidden = true;
        }
    });

    // 3. Interaktivitas: Smart Call Status, Penerima Telepon, Quick Notes & Live Progress
    (function() {
        const callStatusInput = document.getElementById('finalCallStatusInput');
        const unconnectedBanner = document.getElementById('unconnectedSmartBanner');
        const autoFillBtn = document.getElementById('autoFillUnconnectedBtn');
        const penerimaInput = document.getElementById('penerimaTeleponInput');
        const hubunganGroup = document.getElementById('hubunganPenerimaGroup');
        const qcStatusInput = document.querySelector('input[name="qc_status"]');
        const asideChip = document.getElementById('asideStatusChip');

        function syncCallStatusState() {
            const val = callStatusInput ? callStatusInput.value : 'Tersambung';
            const isConnected = val === 'Tersambung' || val === 'Diangkat Orang Lain';
            if (unconnectedBanner) {
                unconnectedBanner.hidden = isConnected;
            }
        }

        function syncPenerimaState() {
            if (!penerimaInput || !hubunganGroup) return;
            const showHubungan = penerimaInput.value === 'Keluarga / Pasangan' || penerimaInput.value === 'Orang Lain';
            hubunganGroup.style.opacity = showHubungan ? '1' : '0.55';
        }

        if (callStatusInput) {
            callStatusInput.addEventListener('change', syncCallStatusState);
            syncCallStatusState();
        }

        if (penerimaInput) {
            penerimaInput.addEventListener('change', syncPenerimaState);
            syncPenerimaState();
        }

        if (qcStatusInput && asideChip) {
            qcStatusInput.addEventListener('change', () => {
                asideChip.textContent = qcStatusInput.value;
            });
        }

        if (autoFillBtn) {
            autoFillBtn.addEventListener('click', () => {
                ['verifikasi_nama', 'verifikasi_alamat', 'verifikasi_paket', 'verifikasi_harga'].forEach((name) => {
                    const radio = document.querySelector(`input[name="${name}"][value="Belum Terverifikasi"]`);
                    if (radio) radio.checked = true;
                });

                const psb = document.querySelector('input[name="info_biaya_psb"][value="Tidak Tahu"]');
                if (psb) psb.checked = true;

                ['info_prorata', 'info_tanggal_tagihan', 'info_kanal_pembayaran'].forEach((name) => {
                    const radio = document.querySelector(`input[name="${name}"][value="Belum Terinfo"]`);
                    if (radio) radio.checked = true;
                });

                const edukasi = document.querySelector('input[name="edukasi_diberikan"][value="Belum Dapat Diedukasi"]');
                if (edukasi) edukasi.checked = true;

                const kepuasan = document.querySelector('input[name="kepuasan_pelanggan"][value="Belum Dinilai"]');
                if (kepuasan) kepuasan.checked = true;

                const closeWrap = document.querySelector('.custom-select-wrap[data-select-name="hasil_close_call"]');
                if (closeWrap) setCustomSelectValue(closeWrap, 'Follow Up Ulang');

                const statusWrap = document.querySelector('.custom-select-wrap[data-select-name="qc_status"]');
                if (statusWrap) setCustomSelectValue(statusWrap, 'In Progress');

                updateCompletionMeter();
            });
        }

        // Salin nomor HP pelanggan
        const copyBtn = document.getElementById('copyCustPhoneBtn');
        const phoneText = document.getElementById('custPhoneText');
        if (copyBtn && phoneText) {
            copyBtn.addEventListener('click', () => {
                const num = phoneText.textContent.trim();
                if (!num || num === '-') return;
                navigator.clipboard?.writeText(num).then(() => {
                    copyBtn.classList.add('is-copied');
                    setTimeout(() => copyBtn.classList.remove('is-copied'), 1300);
                });
            });
        }

        // Quick Note Chips + Character Counter untuk Textarea Non-Resizable
        const catatanArea = document.getElementById('catatanQcTextarea');
        const charCounter = document.getElementById('catatanCharCounter');

        function updateCharCounter() {
            if (!catatanArea || !charCounter) return;
            charCounter.textContent = `${catatanArea.value.length} / 500`;
        }

        if (catatanArea) {
            catatanArea.addEventListener('input', () => {
                updateCharCounter();
                updateCompletionMeter();
            });
            updateCharCounter();
        }

        document.querySelectorAll('.quick-note-chip').forEach((chip) => {
            chip.addEventListener('click', () => {
                if (!catatanArea) return;
                const template = chip.dataset.note || '';
                const current = catatanArea.value.trim();
                catatanArea.value = current ? `${current} ${template}` : template;
                catatanArea.focus();
                updateCharCounter();
                updateCompletionMeter();
            });
        });

        // Live Completion Progress Bar
        const pctEl = document.getElementById('qcCompletionPct');
        const barEl = document.getElementById('qcCompletionBar');

        function updateCompletionMeter() {
            const radioNames = new Set();
            document.querySelectorAll('#qcChecklistForm input[type="radio"].js-track-field').forEach((r) => {
                radioNames.add(r.name);
            });

            let totalItems = radioNames.size + 4; // + tanggal_qc, final_call_status, hasil_close_call, catatan
            let filledItems = 0;

            radioNames.forEach((name) => {
                if (document.querySelector(`#qcChecklistForm input[name="${name}"]:checked`)) {
                    filledItems += 1;
                }
            });

            if (document.getElementById('tanggalQcInput')?.value) filledItems += 1;
            if (document.getElementById('finalCallStatusInput')?.value) filledItems += 1;
            if (document.getElementById('hasilCloseCallInput')?.value) filledItems += 1;
            if ((catatanArea?.value || '').trim().length > 0) filledItems += 1;

            const pct = Math.min(100, Math.round((filledItems / totalItems) * 100));
            if (pctEl) pctEl.textContent = `${pct}%`;
            if (barEl) barEl.style.width = `${pct}%`;
        }

        document.querySelectorAll('#qcChecklistForm .js-track-field').forEach((el) => {
            el.addEventListener('change', updateCompletionMeter);
        });

        updateCompletionMeter();

        // Highlight active section pill saat scroll
        const jumpPills = document.querySelectorAll('.sec-jump-pill');
        jumpPills.forEach((pill) => {
            pill.addEventListener('click', () => {
                jumpPills.forEach((p) => p.classList.remove('is-active'));
                pill.classList.add('is-active');
            });
        });
    })();
</script>
@endsection