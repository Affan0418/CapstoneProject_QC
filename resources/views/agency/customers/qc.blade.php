@extends('layouts.workspace')

@section('title', 'Input Checklist QC — QC Monitoring')
@section('breadcrumb', 'Input Checklist QC')

@section('content')
@php
use Illuminate\Support\Facades\Route;

$user = auth()->user();
$agencyName = data_get($user, 'agency.name') ?? session('agency_name') ?? 'Agency Aktif';

$cust = $customer ?? $record ?? $data ?? (object) [];
$log = $qcLog ?? $latestLog ?? data_get($cust, 'latestQcLog') ?? (object) [];

$cId = data_get($cust, 'id');
$cName = data_get($cust, 'nama_pelanggan') ?? data_get($cust, 'customer_name') ?? data_get($cust, 'name', '-');
$cPhone = data_get($cust, 'no_hp_utama') ?? data_get($cust, 'no_hp') ?? data_get($cust, 'phone') ?? data_get($cust, 'msisdn', '');
$cPhone2 = old('no_hp_alternatif', data_get($cust, 'no_hp_alternatif') ?? data_get($cust, 'no_hp_cadangan', ''));
$cSid = data_get($cust, 'service_id') ?? data_get($cust, 'inet') ?? data_get($cust, 'sid', '-');
$cPaket = data_get($cust, 'paket') ?? data_get($cust, 'nama_paket') ?? data_get($cust, 'package_name', '-');
$cTarif = data_get($cust, 'tarif') ?? data_get($cust, 'harga_paket') ?? data_get($cust, 'biaya_bulanan');
$cPsDate = data_get($cust, 'tanggal_ps') ?? data_get($cust, 'ps_date');
$cAlamat = data_get($cust, 'alamat_pemasangan') ?? data_get($cust, 'alamat') ?? data_get($cust, 'address', '-');

// 1. tanggal_qc
$rawQcDate = old('tanggal_qc', old('qc_date', data_get($cust, 'tanggal_qc') ?? data_get($cust, 'qc_date') ?? data_get($log, 'tanggal_qc') ?? data_get($log, 'qc_date') ?? now()->format('Y-m-d')));
try {
$qcDateVal = $rawQcDate ? \Carbon\Carbon::parse($rawQcDate)->format('Y-m-d') : now()->format('Y-m-d');
$calcWeek = 'Week ' . (int) ceil(\Carbon\Carbon::parse($qcDateVal)->day / 7);
} catch (\Throwable $e) {
$qcDateVal = now()->format('Y-m-d');
$calcWeek = 'Week ' . (int) ceil(now()->day / 7);
}

$weekQcVal = old('week_qc', data_get($cust, 'week_qc') ?? data_get($log, 'week_qc') ?? $calcWeek);
$callTimeVal = old('jam_panggilan', old('call_time', data_get($cust, 'jam_panggilan') ?? data_get($cust, 'call_time') ?? data_get($log, 'call_time') ?? now()->format('H:i')));
$attemptVal = (string) old('percobaan_ke', old('call_attempt', data_get($cust, 'percobaan_ke') ?? data_get($cust, 'call_attempt') ?? data_get($log, 'call_attempt') ?? '1'));

// Status QC
$rawQcStatus = strtolower((string) old('qc_status', old('status_qc', data_get($cust, 'qc_status') ?? data_get($cust, 'status_qc') ?? 'belum_qc')));
if (str_contains($rawQcStatus, 'complete') || str_contains($rawQcStatus, 'selesai') || $rawQcStatus === 'sudah_qc') {
$qcStatusVal = 'complete';
$statusLabel = 'Sudah QC';
$statusBadge = 'badge-success';
} elseif (str_contains($rawQcStatus, 'progress')) {
$qcStatusVal = 'in_progress';
$statusLabel = 'In Progress';
$statusBadge = 'badge-warning';
} else {
$qcStatusVal = 'belum_qc';
$statusLabel = 'Belum QC';
$statusBadge = 'badge-neutral';
}

// 2. final_call_status
$rawCallStatus = strtolower((string) old('final_call_status', old('call_status', data_get($cust, 'final_call_status') ?? data_get($cust, 'call_status') ?? data_get($log, 'final_call_status') ?? data_get($log, 'call_status') ?? 'connected')));
$callStatusVal = (str_contains($rawCallStatus, 'not') || str_contains($rawCallStatus, 'tidak')) ? 'not_connected' : 'connected';

$pkgMatchVal = old('kesesuaian_paket', old('package_verified', data_get($cust, 'kesesuaian_paket') ?? data_get($cust, 'package_verified') ?? data_get($log, 'package_verified') ?? 'sesuai'));
$instMatchVal = old('kondisi_pemasangan', old('installation_verified', data_get($cust, 'kondisi_pemasangan') ?? data_get($cust, 'installation_verified') ?? data_get($log, 'installation_verified') ?? 'baik'));

// 3. pemahaman_billing
$rawBilling = strtolower((string) old('pemahaman_billing', old('billing_status', data_get($cust, 'pemahaman_billing') ?? data_get($cust, 'billing_status') ?? data_get($log, 'pemahaman_billing') ?? data_get($log, 'billing_status') ?? 'paham')));
if (str_contains($rawBilling, 'edukasi') || str_contains($rawBilling, 'tidak')) {
$billingVal = 'perlu_edukasi';
} elseif (str_contains($rawBilling, 'belum')) {
$billingVal = 'belum_dikonfirmasi';
} else {
$billingVal = 'paham';
}

// 4. hasil_close_call (dibatasi maksimal 80 karakter sesuai aturan Controller)
$rawCloseCall = (string) old('hasil_close_call', data_get($cust, 'hasil_close_call') ?? data_get($log, 'hasil_close_call') ?? '');
$closeCallVal = mb_substr($rawCloseCall, 0, 80);

// Catatan tambahan panjang (opsional)
$notesVal = (string) old('catatan_qc', old('qc_notes', data_get($cust, 'catatan_qc') ?? data_get($cust, 'qc_notes') ?? data_get($log, 'notes', '')));

$waDigits = preg_replace('/\D+/', '', (string) $cPhone);
if (str_starts_with($waDigits, '0')) {
$waDigits = '62' . substr($waDigits, 1);
}

$backUrl = Route::has('agency.customers.index') ? route('agency.customers.index') : url('/agency/customers');

$updateRouteName = collect([
'agency.customers.qc.update',
'agency.customers.qc.store',
'agency.customers.update',
'agency.qc.update',
'agency.qc.store',
])->first(fn ($r) => Route::has($r));

$formAction = ($cId && $updateRouteName) ? route($updateRouteName, $cId) : url()->current();
$routeObj = $updateRouteName ? Route::getRoutes()->getByName($updateRouteName) : null;
$usePut = $routeObj && in_array('PUT', $routeObj->methods(), true) && !in_array('POST', $routeObj->methods(), true);
@endphp

{{-- 1. HERO BANNER --}}
<section class="hero-banner dash-hero-refined">
    <div class="hero-content">
        <div class="hero-badge-row">
            <span class="live-dot"></span>
            <span>Checklist Validasi QC &bull; {{ $agencyName }}</span>
        </div>
        <h1>Input Checklist QC</h1>
        <p>Lengkapi hasil verifikasi outbound call dalam 3 langkah ringkas untuk memperbarui status Quality Control pelanggan.</p>
    </div>

    <div class="hero-actions-right">
        <a href="{{ $backUrl }}" class="ag-wiz-back-btn">
            <svg class="ag-wiz-btn-icon ag-wiz-icon-prev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 12H5" />
                <polyline points="12 19 5 12 12 5" />
            </svg>
            <span>Kembali ke Daftar</span>
        </a>
    </div>
</section>

@if($errors->any())
<div class="ag-wiz-error-box">
    <strong>Periksa kembali isian formulir:</strong>
    <ul style="margin: 6px 0 0 18px;">
        @foreach($errors->all() as $err)
        <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

{{-- 2. LAYOUT 2 KOLOM: KIRI WIZARD 3 LANGKAH, KANAN PRATINJAU DATA --}}
<form method="POST" action="{{ $formAction }}" class="ag-wiz-layout" id="agQcWizardForm">
    @csrf
    @if($usePut)
    @method('PUT')
    @endif

    {{-- Alias tersembunyi untuk kompatibilitas kolom lama/baru --}}
    <input type="hidden" name="qc_date" id="aliasQcDate" value="{{ $qcDateVal }}">
    <input type="hidden" name="call_time" id="aliasCallTime" value="{{ $callTimeVal }}">
    <input type="hidden" name="call_attempt" id="aliasCallAttempt" value="{{ $attemptVal }}">
    <input type="hidden" name="call_status" id="aliasCallStatus" value="{{ $callStatusVal }}">
    <input type="hidden" name="status_qc" id="aliasStatusQc" value="{{ $qcStatusVal }}">
    <input type="hidden" name="billing_status" id="aliasBillingStatus" value="{{ $billingVal }}">
    <input type="hidden" name="qc_notes" id="aliasQcNotes" value="{{ $notesVal ?: $closeCallVal }}">

    {{-- KOLOM KIRI --}}
    <div class="ag-wiz-left">
        {{-- Stepper Bar --}}
        <div class="ag-wiz-stepper" role="tablist" aria-label="Langkah Validasi QC">
            <button type="button" class="ag-wiz-step-btn is-active" data-step-target="1">
                <span class="ag-wiz-step-num">1</span>
                <span>Panggilan &amp; Status</span>
            </button>

            <button type="button" class="ag-wiz-step-btn" data-step-target="2">
                <span class="ag-wiz-step-num">2</span>
                <span>Verifikasi Paket</span>
            </button>

            <button type="button" class="ag-wiz-step-btn" data-step-target="3">
                <span class="ag-wiz-step-num">3</span>
                <span>Edukasi &amp; Catatan</span>
            </button>
        </div>

        {{-- Kartu Form Langkah Aktif --}}
        <section class="card section-card">
            <div class="card-header">
                <div class="card-title-wrap">
                    <span class="title-accent"></span>
                    <div>
                        <h2 id="agWizCardTitle">Informasi Panggilan &amp; Status Koneksi</h2>
                        <p id="agWizCardSub">Catat waktu pelaksanaan panggilan, percobaan ke berapa, dan status tersambung.</p>
                    </div>
                </div>
                <span class="badge badge-neutral" id="agWizStepPill">Langkah 1 dari 3</span>
            </div>

            <div class="ag-wiz-card-body">
                {{-- LANGKAH 1: PANGGILAN & STATUS --}}
                <div class="ag-wiz-step-pane" data-step-pane="1">
                    <div class="ag-wiz-grid-2">
                        <div class="ag-wiz-field">
                            <label class="ag-wiz-label" for="qcDateInput">Tanggal Pelaksanaan QC <span class="ag-wiz-req">*</span></label>
                            <input type="date" id="qcDateInput" name="tanggal_qc" class="ag-wiz-input" value="{{ $qcDateVal }}" required>
                        </div>

                        <div class="ag-wiz-field">
                            <label class="ag-wiz-label" for="weekQcInput">Week QC</label>
                            <div class="ag-wiz-input-box">
                                <input type="text" id="weekQcInput" name="week_qc" class="ag-wiz-input" value="{{ $weekQcVal }}" readonly>
                                <span class="ag-wiz-auto-tag">Otomatis</span>
                            </div>
                        </div>

                        <div class="ag-wiz-field">
                            <label class="ag-wiz-label" for="callTimeInput">Jam Panggilan <span class="ag-wiz-req">*</span></label>
                            <input type="time" id="callTimeInput" name="jam_panggilan" class="ag-wiz-input" value="{{ $callTimeVal }}" required>
                        </div>

                        <div class="ag-wiz-field">
                            <label class="ag-wiz-label" for="callAttemptSelect">Percobaan Panggilan Ke-</label>
                            <select id="callAttemptSelect" name="percobaan_ke" class="rg-select">
                                <option value="1" {{ $attemptVal === '1' ? 'selected' : '' }}>Percobaan Ke-1 (Call Pertama)</option>
                                <option value="2" {{ $attemptVal === '2' ? 'selected' : '' }}>Percobaan Ke-2 (Follow Up 1)</option>
                                <option value="3" {{ $attemptVal === '3' ? 'selected' : '' }}>Percobaan Ke-3 (Follow Up 2)</option>
                                <option value="4" {{ (int) $attemptVal >= 4 ? 'selected' : '' }}>Percobaan Ke-4 atau lebih</option>
                            </select>
                        </div>

                        <div class="ag-wiz-field ag-wiz-field--full">
                            <span class="ag-wiz-label">Status Akhir Panggilan (Final Call Status) <span class="ag-wiz-req">*</span></span>
                            <div class="ag-wiz-radio-row">
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="final_call_status" value="connected" {{ $callStatusVal === 'connected' ? 'checked' : '' }}>
                                    <span>Tersambung (Connected)</span>
                                </label>
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="final_call_status" value="not_connected" {{ $callStatusVal === 'not_connected' ? 'checked' : '' }}>
                                    <span>Tidak Tersambung (Not Connected)</span>
                                </label>
                            </div>
                        </div>

                        <div class="ag-wiz-field ag-wiz-field--full">
                            <span class="ag-wiz-label">Status Pengerjaan QC <span class="ag-wiz-req">*</span></span>
                            <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="qc_status" value="complete" {{ $qcStatusVal === 'complete' ? 'checked' : '' }}>
                                    <span>Sudah QC (Selesai)</span>
                                </label>
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="qc_status" value="in_progress" {{ $qcStatusVal === 'in_progress' ? 'checked' : '' }}>
                                    <span>In Progress</span>
                                </label>
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="qc_status" value="belum_qc" {{ $qcStatusVal === 'belum_qc' ? 'checked' : '' }}>
                                    <span>Belum QC</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="ag-wiz-footer">
                        <span class="ag-wiz-required-note">Kolom bertanda <span>*</span> wajib diisi.</span>
                        <div class="ag-wiz-footer-btns">
                            <button type="button" class="btn btn-primary ag-wiz-btn-nav" data-go-step="2">
                                <span>Lanjut ke Verifikasi Paket</span>
                                <svg class="ag-wiz-btn-icon ag-wiz-icon-next" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12h14" />
                                    <polyline points="12 5 19 12 12 19" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- LANGKAH 2: VERIFIKASI PAKET & KONTAK --}}
                <div class="ag-wiz-step-pane" data-step-pane="2" hidden>
                    <div class="ag-wiz-grid-2">
                        <div class="ag-wiz-field">
                            <label class="ag-wiz-label">Paket Terdaftar Pelanggan</label>
                            <div class="ag-wiz-input-box">
                                <input type="text" class="ag-wiz-input" value="{{ $cPaket }}" readonly>
                                <span class="ag-wiz-auto-tag">Data PS</span>
                            </div>
                        </div>

                        <div class="ag-wiz-field">
                            <label class="ag-wiz-label" for="altPhoneInput">Nomor HP Alternatif</label>
                            <input type="text" id="altPhoneInput" name="no_hp_alternatif" class="ag-wiz-input" value="{{ $cPhone2 }}" placeholder="Contoh: 0812xxxxxxxx">
                        </div>

                        <div class="ag-wiz-field ag-wiz-field--full">
                            <span class="ag-wiz-label">Kesesuaian Paket &amp; Tarif Bulanan</span>
                            <div class="ag-wiz-radio-row">
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="kesesuaian_paket" value="sesuai" {{ $pkgMatchVal === 'sesuai' ? 'checked' : '' }}>
                                    <span>Sesuai Penawaran Sales</span>
                                </label>
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="kesesuaian_paket" value="tidak_sesuai" {{ $pkgMatchVal === 'tidak_sesuai' ? 'checked' : '' }}>
                                    <span>Tidak Sesuai Penawaran</span>
                                </label>
                            </div>
                        </div>

                        <div class="ag-wiz-field ag-wiz-field--full">
                            <span class="ag-wiz-label">Kondisi Layanan &amp; Perangkat Terpasang</span>
                            <div class="ag-wiz-radio-row">
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="kondisi_pemasangan" value="baik" {{ $instMatchVal === 'baik' ? 'checked' : '' }}>
                                    <span>Aktif &amp; Berfungsi Normal</span>
                                </label>
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="kondisi_pemasangan" value="kendala" {{ $instMatchVal === 'kendala' ? 'checked' : '' }}>
                                    <span>Ada Kendala Teknis</span>
                                </label>
                            </div>
                        </div>

                        <div class="ag-wiz-field ag-wiz-field--full">
                            <label class="ag-wiz-label">Alamat Pemasangan</label>
                            <div class="ag-wiz-input-box">
                                <input type="text" class="ag-wiz-input" value="{{ $cAlamat }}" readonly>
                                <span class="ag-wiz-auto-tag">Lokasi PS</span>
                            </div>
                        </div>
                    </div>

                    <div class="ag-wiz-footer">
                        <span class="ag-wiz-required-note">Langkah 2 dari 3 &bull; Verifikasi layanan</span>
                        <div class="ag-wiz-footer-btns">
                            <button type="button" class="btn btn-outline ag-wiz-btn-nav" data-go-step="1">
                                <svg class="ag-wiz-btn-icon ag-wiz-icon-prev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 12H5" />
                                    <polyline points="12 19 5 12 12 5" />
                                </svg>
                                <span>Sebelumnya</span>
                            </button>
                            <button type="button" class="btn btn-primary ag-wiz-btn-nav" data-go-step="3">
                                <span>Lanjut ke Edukasi &amp; Catatan</span>
                                <svg class="ag-wiz-btn-icon ag-wiz-icon-next" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12h14" />
                                    <polyline points="12 5 19 12 12 19" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- LANGKAH 3: EDUKASI BILLING & HASIL CLOSE CALL --}}
                <div class="ag-wiz-step-pane" data-step-pane="3" hidden>
                    <div class="ag-wiz-grid-2">
                        <div class="ag-wiz-field ag-wiz-field--full">
                            <span class="ag-wiz-label">Status Pemahaman Billing Pelanggan <span class="ag-wiz-req">*</span></span>
                            <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="pemahaman_billing" value="paham" {{ $billingVal === 'paham' ? 'checked' : '' }}>
                                    <span>Sudah Paham</span>
                                </label>
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="pemahaman_billing" value="perlu_edukasi" {{ $billingVal === 'perlu_edukasi' ? 'checked' : '' }}>
                                    <span>Perlu Diedukasi</span>
                                </label>
                                <label class="ag-wiz-radio-pill">
                                    <input type="radio" name="pemahaman_billing" value="belum_dikonfirmasi" {{ $billingVal === 'belum_dikonfirmasi' ? 'checked' : '' }}>
                                    <span>Belum Dikonfirmasi</span>
                                </label>
                            </div>
                        </div>

                        <div class="ag-wiz-field ag-wiz-field--full">
                            <span class="ag-wiz-label">Poin Edukasi yang Disampaikan</span>
                            <div class="ag-wiz-check-grid">
                                <label class="ag-wiz-check-pill">
                                    <input type="checkbox" name="edu_points[]" value="tarif_ppn" {{ $billingVal === 'paham' ? 'checked' : '' }}>
                                    <span>Tarif paket &amp; PPN 11%</span>
                                </label>
                                <label class="ag-wiz-check-pill">
                                    <input type="checkbox" name="edu_points[]" value="prorata" {{ $billingVal === 'paham' ? 'checked' : '' }}>
                                    <span>Tagihan prorata &amp; PSB</span>
                                </label>
                                <label class="ag-wiz-check-pill">
                                    <input type="checkbox" name="edu_points[]" value="jatuh_tempo" {{ $billingVal === 'paham' ? 'checked' : '' }}>
                                    <span>Jatuh tempo tgl 20</span>
                                </label>
                            </div>
                        </div>

                        {{-- Hasil Close Call (Maksimal 80 karakter sesuai validasi server) --}}
                        <div class="ag-wiz-field ag-wiz-field--full">
                            <div class="ag-wiz-label-row">
                                <label class="ag-wiz-label" for="hasilCloseCallInput">Hasil Close Call (Maks. 80 Karakter) <span class="ag-wiz-req">*</span></label>
                                <span class="ag-wiz-meta-count" id="closeCallCharCount">{{ mb_strlen($closeCallVal) }} / 80 karakter</span>
                            </div>
                            <div class="ag-wiz-chips">
                                <button type="button" class="ag-wiz-chip" data-close-call="Valid - Sesuai & Paham Billing">Valid - Sesuai &amp; Paham</button>
                                <button type="button" class="ag-wiz-chip" data-close-call="Valid - Sudah Diedukasi Prorata">Valid - Diedukasi Prorata</button>
                                <button type="button" class="ag-wiz-chip" data-close-call="Follow Up - Tidak Diangkat (RNA)">Tidak Diangkat (RNA)</button>
                                <button type="button" class="ag-wiz-chip" data-close-call="Follow Up - Nomor Tidak Aktif">Nomor Tidak Aktif</button>
                                <button type="button" class="ag-wiz-chip" data-close-call="Kendala - Paket Tidak Sesuai">Paket Tidak Sesuai</button>
                            </div>
                            <input
                                type="text"
                                id="hasilCloseCallInput"
                                name="hasil_close_call"
                                class="ag-wiz-input"
                                maxlength="80"
                                value="{{ $closeCallVal }}"
                                placeholder="Pilih chip di atas atau ketik ringkasan singkat (maks. 80 karakter)..."
                                required>
                        </div>

                        {{-- Catatan Tambahan Opsional untuk Detail Panjang --}}
                        <div class="ag-wiz-field ag-wiz-field--full">
                            <div class="ag-wiz-label-row">
                                <label class="ag-wiz-label" for="catatanQcArea">Catatan Tambahan QC (Opsional)</label>
                                <span class="ag-wiz-meta-count" id="qcNotesCharCount">{{ mb_strlen($notesVal) }} karakter</span>
                            </div>
                            <textarea
                                id="catatanQcArea"
                                name="catatan_qc"
                                class="ag-wiz-textarea"
                                rows="3"
                                style="resize: none;"
                                placeholder="Tambahkan detail keterangan percakapan jika diperlukan...">{{ $notesVal }}</textarea>
                        </div>
                    </div>

                    <div class="ag-wiz-footer">
                        <span class="ag-wiz-required-note">Kolom bertanda <span>*</span> wajib diisi.</span>
                        <div class="ag-wiz-footer-btns">
                            <button type="button" class="btn btn-outline ag-wiz-btn-nav" data-go-step="2">
                                <svg class="ag-wiz-btn-icon ag-wiz-icon-prev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 12H5" />
                                    <polyline points="12 19 5 12 12 5" />
                                </svg>
                                <span>Sebelumnya</span>
                            </button>
                            <button type="submit" class="btn btn-primary ag-wiz-btn-nav">
                                <svg class="ag-wiz-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                                <span>Simpan Hasil QC</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- KOLOM KANAN: PRATINJAU DATA OTOMATIS --}}
    <aside class="card section-card ag-wiz-preview">
        <div class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent"></span>
                <div>
                    <h2>Pratinjau Data</h2>
                    <p>Ringkasan otomatis sebelum disimpan.</p>
                </div>
            </div>
            <span class="badge {{ $statusBadge }}" id="pvStatusBadge">{{ $statusLabel }}</span>
        </div>

        <div class="ag-wiz-preview-body">
            {{-- Kotak Highlight Pink Pelanggan --}}
            <div class="ag-wiz-highlight-box">
                <div class="ag-wiz-hl-top">
                    <span>Pelanggan PS &bull; {{ $cPhone ?: 'Tanpa No. HP' }}</span>
                    <strong id="pvCompletionPct">100%</strong>
                </div>
                <div class="ag-wiz-hl-name">{{ $cName }}</div>
                <div class="ag-wiz-hl-sub">
                    SID: {{ $cSid }} &bull; Tgl PS: {{ $cPsDate ? \Carbon\Carbon::parse($cPsDate)->format('d M Y') : '-' }}
                </div>

                @if($cPhone)
                <div class="ag-wiz-hl-actions">
                    <button type="button" class="ag-wiz-mini-action" id="qcCopyPhoneBtn" data-copy="{{ $cPhone }}">
                        <span>Salin No. HP</span>
                    </button>
                    <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener" class="ag-wiz-mini-action ag-wiz-mini-action--wa">
                        <span>WhatsApp</span>
                    </a>
                </div>
                @endif
            </div>

            {{-- Baris Ringkasan Key-Value --}}
            <div class="ag-wiz-kv-row">
                <span>Paket &amp; Tarif</span>
                <strong>
                    {{ $cPaket }}
                    @if($cTarif)
                    ({{ is_numeric($cTarif) ? 'Rp ' . number_format((float) $cTarif, 0, ',', '.') : $cTarif }})
                    @endif
                </strong>
            </div>

            <div class="ag-wiz-kv-row">
                <span>Tanggal &amp; Week QC</span>
                <strong id="pvDateWeek">{{ \Carbon\Carbon::parse($qcDateVal)->format('d M Y') }} ({{ $weekQcVal }})</strong>
            </div>

            <div class="ag-wiz-kv-row">
                <span>Jam &amp; Percobaan</span>
                <strong id="pvTimeAttempt">{{ $callTimeVal }} &bull; Ke-{{ $attemptVal }}</strong>
            </div>

            <div class="ag-wiz-kv-row">
                <span>Status Koneksi</span>
                <strong id="pvCallStatus">{{ $callStatusVal === 'connected' ? 'Tersambung' : 'Tidak Tersambung' }}</strong>
            </div>

            <div class="ag-wiz-kv-row">
                <span>Pemahaman Billing</span>
                <strong id="pvBilling">{{ $billingVal === 'paham' ? 'Sudah Paham' : ($billingVal === 'perlu_edukasi' ? 'Perlu Diedukasi' : 'Belum Dikonfirmasi') }}</strong>
            </div>

            <div class="ag-wiz-kv-row">
                <span>Hasil Close Call</span>
                <strong id="pvCloseCall">{{ $closeCallVal ?: 'Belum diisi' }}</strong>
            </div>
        </div>
    </aside>
</form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const STEP_META = {
            1: {
                title: 'Informasi Panggilan & Status Koneksi',
                sub: 'Catat waktu pelaksanaan panggilan, percobaan ke berapa, dan status tersambung.'
            },
            2: {
                title: 'Verifikasi Paket & Pemasangan',
                sub: 'Pastikan paket layanan, tarif bulanan, dan kondisi perangkat di lokasi sudah sesuai.'
            },
            3: {
                title: 'Edukasi Billing & Hasil Close Call',
                sub: 'Konfirmasi pemahaman tagihan pelanggan dan pilih hasil close call (maks. 80 karakter).'
            }
        };

        const stepBtns = document.querySelectorAll('.ag-wiz-step-btn');
        const stepPanes = document.querySelectorAll('.ag-wiz-step-pane');
        const cardTitle = document.getElementById('agWizCardTitle');
        const cardSub = document.getElementById('agWizCardSub');
        const stepPill = document.getElementById('agWizStepPill');

        function setStep(stepNum) {
            const num = Number(stepNum);
            stepBtns.forEach(function(btn) {
                const target = Number(btn.dataset.stepTarget);
                btn.classList.toggle('is-active', target === num);
                btn.classList.toggle('is-done', target < num);
            });

            stepPanes.forEach(function(pane) {
                pane.hidden = Number(pane.dataset.stepPane) !== num;
            });

            if (STEP_META[num]) {
                if (cardTitle) cardTitle.textContent = STEP_META[num].title;
                if (cardSub) cardSub.textContent = STEP_META[num].sub;
            }
            if (stepPill) stepPill.textContent = 'Langkah ' + num + ' dari 3';
        }

        stepBtns.forEach(btn => btn.addEventListener('click', () => setStep(btn.dataset.stepTarget)));
        document.querySelectorAll('[data-go-step]').forEach(btn => {
            btn.addEventListener('click', () => setStep(btn.dataset.goStep));
        });

        // Update Pratinjau & Alias Otomatis
        const form = document.getElementById('agQcWizardForm');
        const dateInput = document.getElementById('qcDateInput');
        const weekInput = document.getElementById('weekQcInput');
        const timeInput = document.getElementById('callTimeInput');
        const attemptSel = document.getElementById('callAttemptSelect');
        const closeCallInput = document.getElementById('hasilCloseCallInput');
        const closeCallCount = document.getElementById('closeCallCharCount');
        const notesArea = document.getElementById('catatanQcArea');
        const charCount = document.getElementById('qcNotesCharCount');

        const aliasQcDate = document.getElementById('aliasQcDate');
        const aliasCallTime = document.getElementById('aliasCallTime');
        const aliasCallAttempt = document.getElementById('aliasCallAttempt');
        const aliasCallStatus = document.getElementById('aliasCallStatus');
        const aliasStatusQc = document.getElementById('aliasStatusQc');
        const aliasBillingStatus = document.getElementById('aliasBillingStatus');
        const aliasQcNotes = document.getElementById('aliasQcNotes');

        const pvStatusBadge = document.getElementById('pvStatusBadge');
        const pvCompletionPct = document.getElementById('pvCompletionPct');
        const pvDateWeek = document.getElementById('pvDateWeek');
        const pvTimeAttempt = document.getElementById('pvTimeAttempt');
        const pvCallStatus = document.getElementById('pvCallStatus');
        const pvBilling = document.getElementById('pvBilling');
        const pvCloseCall = document.getElementById('pvCloseCall');

        const MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        function syncPreview() {
            if (dateInput && dateInput.value && weekInput) {
                const parts = dateInput.value.split('-');
                const day = parseInt(parts[2] || '1', 10);
                const mIdx = Math.max(0, parseInt(parts[1] || '1', 10) - 1);
                const weekStr = 'Week ' + Math.max(1, Math.ceil(day / 7));
                weekInput.value = weekStr;
                if (aliasQcDate) aliasQcDate.value = dateInput.value;
                if (pvDateWeek) {
                    pvDateWeek.textContent = day + ' ' + MONTHS_ID[mIdx] + ' ' + parts[0] + ' (' + weekStr + ')';
                }
            }

            if (timeInput && aliasCallTime) aliasCallTime.value = timeInput.value || '';
            if (attemptSel && aliasCallAttempt) aliasCallAttempt.value = attemptSel.value || '1';

            if (pvTimeAttempt && timeInput && attemptSel) {
                pvTimeAttempt.textContent = (timeInput.value || '-') + ' \u2022 Ke-' + (attemptSel.value || '1');
            }

            const callVal = form?.querySelector('[name="final_call_status"]:checked')?.value;
            if (aliasCallStatus && callVal) aliasCallStatus.value = callVal;
            if (pvCallStatus) {
                pvCallStatus.textContent = callVal === 'not_connected' ? 'Tidak Tersambung' : 'Tersambung';
            }

            const billVal = form?.querySelector('[name="pemahaman_billing"]:checked')?.value;
            if (aliasBillingStatus && billVal) aliasBillingStatus.value = billVal;
            if (pvBilling) {
                pvBilling.textContent = billVal === 'perlu_edukasi' ?
                    'Perlu Diedukasi' :
                    (billVal === 'belum_dikonfirmasi' ? 'Belum Dikonfirmasi' : 'Sudah Paham');
            }

            const qcVal = form?.querySelector('[name="qc_status"]:checked')?.value;
            if (aliasStatusQc && qcVal) aliasStatusQc.value = qcVal;
            if (pvStatusBadge && qcVal) {
                pvStatusBadge.className = 'badge ' + (qcVal === 'complete' ? 'badge-success' : (qcVal === 'in_progress' ? 'badge-warning' : 'badge-neutral'));
                pvStatusBadge.textContent = qcVal === 'complete' ? 'Sudah QC' : (qcVal === 'in_progress' ? 'In Progress' : 'Belum QC');
            }

            if (closeCallInput) {
                if (closeCallInput.value.length > 80) {
                    closeCallInput.value = closeCallInput.value.slice(0, 80);
                }
                const ccLen = closeCallInput.value.length;
                if (closeCallCount) closeCallCount.textContent = ccLen + ' / 80 karakter';
                if (pvCloseCall) pvCloseCall.textContent = closeCallInput.value.trim() || 'Belum diisi';
            }

            if (notesArea && aliasQcNotes) {
                aliasQcNotes.value = notesArea.value.trim() || (closeCallInput?.value.trim() || '');
            }
            if (charCount && notesArea) {
                charCount.textContent = notesArea.value.length + ' karakter';
            }

            let score = 0;
            if (dateInput?.value) score += 20;
            if (timeInput?.value) score += 15;
            if (callVal) score += 20;
            if (qcVal) score += 20;
            if (billVal) score += 15;
            if (closeCallInput?.value.trim()) score += 10;
            if (pvCompletionPct) pvCompletionPct.textContent = score + '%';
        }

        form?.addEventListener('change', syncPreview);
        form?.addEventListener('input', syncPreview);
        syncPreview();

        // Jika validasi browser gagal pada langkah tersembunyi, arahkan otomatis ke langkah terkait
        form?.addEventListener('invalid', function(e) {
            const pane = e.target.closest('.ag-wiz-step-pane');
            if (pane && pane.dataset.stepPane) {
                setStep(pane.dataset.stepPane);
            }
        }, true);

        // Quick-select Hasil Close Call (mengisi langsung, tidak menumpuk > 80 karakter)
        document.querySelectorAll('[data-close-call]').forEach(function(chip) {
            chip.addEventListener('click', function() {
                if (!closeCallInput) return;
                closeCallInput.value = (this.dataset.closeCall || '').slice(0, 80);
                closeCallInput.focus();
                syncPreview();
            });
        });

        // Salin No HP
        const copyBtn = document.getElementById('qcCopyPhoneBtn');
        if (copyBtn) {
            copyBtn.addEventListener('click', function() {
                navigator.clipboard?.writeText(this.dataset.copy || '');
                const span = this.querySelector('span');
                if (span) {
                    span.textContent = 'Tersalin';
                    setTimeout(() => {
                        span.textContent = 'Salin No. HP';
                    }, 1200);
                }
            });
        }
    });
</script>
@endpush
@endsection