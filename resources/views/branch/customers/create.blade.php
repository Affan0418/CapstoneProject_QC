@extends('layouts.workspace')

@php
    use Illuminate\Support\Facades\Route;

    $user       = auth()->user();
    $branchName = data_get($user, 'branch.name') ?? session('branch_name') ?? 'Palembang';
    $cust       = $customer ?? $record ?? $data ?? null;
    $isEdit     = filled(data_get($cust, 'id'));

    $pageTitle  = $isEdit ? 'Edit Data Pelanggan' : 'Tambah Pelanggan Baru';
    $backUrl    = Route::has('branch.customers.index') ? route('branch.customers.index') : url('/branch/customers');

    if ($isEdit) {
        $updateRoute = collect(['branch.customers.update', 'branch.customer.update'])->first(fn ($r) => Route::has($r));
        $formAction  = $updateRoute ? route($updateRoute, data_get($cust, 'id')) : url()->current();
    } else {
        $storeRoute  = collect(['branch.customers.store', 'branch.customer.store'])->first(fn ($r) => Route::has($r));
        $formAction  = $storeRoute ? route($storeRoute) : url()->current();
    }

    $nameVal    = old('nama_pelanggan', data_get($cust, 'nama_pelanggan') ?? data_get($cust, 'customer_name') ?? data_get($cust, 'name', ''));
    $phoneVal   = old('no_hp_utama', data_get($cust, 'no_hp_utama') ?? data_get($cust, 'no_hp') ?? data_get($cust, 'phone', ''));
    $phone2Val  = old('no_hp_alternatif', data_get($cust, 'no_hp_alternatif', ''));
    $sidVal     = old('service_id', data_get($cust, 'service_id') ?? data_get($cust, 'inet', ''));
    $paketVal   = old('paket', data_get($cust, 'paket') ?? data_get($cust, 'nama_paket', ''));
    $tarifVal   = old('tarif', data_get($cust, 'tarif') ?? data_get($cust, 'harga_paket', ''));
    $agencyVal  = (string) old('agency_id', data_get($cust, 'agency_id', ''));
    $alamatVal  = old('alamat_pemasangan', data_get($cust, 'alamat_pemasangan') ?? data_get($cust, 'alamat', ''));

    $rawPsDate  = old('tanggal_ps', data_get($cust, 'tanggal_ps') ?? data_get($cust, 'ps_date') ?? now()->format('Y-m-d'));
    try {
        $psDateVal = $rawPsDate ? \Carbon\Carbon::parse($rawPsDate)->format('Y-m-d') : now()->format('Y-m-d');
    } catch (\Throwable $e) {
        $psDateVal = now()->format('Y-m-d');
    }

    $rawStatus = strtolower((string) old('qc_status', data_get($cust, 'qc_status', 'belum_qc')));
    $statusVal = str_contains($rawStatus, 'complete') ? 'complete' : (str_contains($rawStatus, 'progress') ? 'in_progress' : 'belum_qc');

    $agencyList = $agencies ?? collect();
@endphp

@section('title', $pageTitle . ' — QC Monitoring')
@section('breadcrumb', $pageTitle)

@section('content')
{{-- 1. HERO BANNER --}}
<section class="hero-banner dash-hero-refined">
    <div class="hero-content">
        <div class="hero-badge-row">
            <span class="live-dot"></span>
            <span>Manajemen Pelanggan PS &bull; Branch {{ $branchName }}</span>
        </div>
        <h1>{{ $pageTitle }}</h1>
        <p>Lengkapi informasi pelanggan Put In Service (PS) dalam 3 langkah ringkas untuk didistribusikan ke tim QC Agency.</p>
    </div>

    <div class="hero-actions-right">
        <a href="{{ $backUrl }}" class="br-wiz-back-btn">
            <svg class="br-wiz-btn-icon br-wiz-icon-prev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 12H5"/>
                <polyline points="12 19 5 12 12 5"/>
            </svg>
            <span>Kembali ke Daftar</span>
        </a>
    </div>
</section>

@if($errors->any())
    <div class="br-wiz-error-box">
        <strong>Periksa kembali isian formulir:</strong>
        <ul style="margin: 6px 0 0 18px;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- 2. LAYOUT 2 KOLOM: KIRI WIZARD 3 LANGKAH, KANAN PRATINJAU DATA --}}
<form method="POST" action="{{ $formAction }}" class="br-wiz-layout" id="brCustomerWizardForm">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    {{-- Alias kompatibilitas nama kolom --}}
    <input type="hidden" name="customer_name" id="aliasBrName" value="{{ $nameVal }}">
    <input type="hidden" name="no_hp" id="aliasBrPhone" value="{{ $phoneVal }}">
    <input type="hidden" name="ps_date" id="aliasBrPsDate" value="{{ $psDateVal }}">
    <input type="hidden" name="alamat" id="aliasBrAlamat" value="{{ $alamatVal }}">

    {{-- KOLOM KIRI --}}
    <div class="br-wiz-left">
        <div class="br-wiz-stepper" role="tablist" aria-label="Langkah Input Pelanggan">
            <button type="button" class="br-wiz-step-btn is-active" data-step-target="1">
                <span class="br-wiz-step-num">1</span>
                <span>Identitas &amp; Kontak</span>
            </button>
            <button type="button" class="br-wiz-step-btn" data-step-target="2">
                <span class="br-wiz-step-num">2</span>
                <span>Layanan &amp; Tanggal PS</span>
            </button>
            <button type="button" class="br-wiz-step-btn" data-step-target="3">
                <span class="br-wiz-step-num">3</span>
                <span>Agency &amp; Alamat</span>
            </button>
        </div>

        <section class="card section-card">
            <div class="card-header">
                <div class="card-title-wrap">
                    <span class="title-accent"></span>
                    <div>
                        <h2 id="brWizCardTitle">Identitas &amp; Kontak Pelanggan</h2>
                        <p id="brWizCardSub">Masukkan nama lengkap pelanggan dan nomor telepon aktif yang dapat dihubungi.</p>
                    </div>
                </div>
                <span class="badge badge-neutral" id="brWizStepPill">Langkah 1 dari 3</span>
            </div>

            <div class="br-wiz-card-body">
                {{-- LANGKAH 1 --}}
                <div class="br-wiz-step-pane" data-step-pane="1">
                    <div class="br-wiz-grid-2">
                        <div class="br-wiz-field br-wiz-field--full">
                            <label class="br-wiz-label" for="brNameInput">Nama Lengkap Pelanggan <span class="br-wiz-req">*</span></label>
                            <input type="text" id="brNameInput" name="nama_pelanggan" class="br-wiz-input" value="{{ $nameVal }}" placeholder="Contoh: Budi Santoso" required>
                        </div>

                        <div class="br-wiz-field">
                            <label class="br-wiz-label" for="brPhoneInput">Nomor HP Utama (WhatsApp) <span class="br-wiz-req">*</span></label>
                            <input type="text" id="brPhoneInput" name="no_hp_utama" class="br-wiz-input" value="{{ $phoneVal }}" placeholder="Contoh: 0812xxxxxxxx" required>
                        </div>

                        <div class="br-wiz-field">
                            <label class="br-wiz-label" for="brPhone2Input">Nomor HP Alternatif</label>
                            <input type="text" id="brPhone2Input" name="no_hp_alternatif" class="br-wiz-input" value="{{ $phone2Val }}" placeholder="Opsional: 0821xxxxxxxx">
                        </div>
                    </div>

                    <div class="br-wiz-footer">
                        <span class="br-wiz-required-note">Kolom bertanda <span>*</span> wajib diisi.</span>
                        <div class="br-wiz-footer-btns">
                            <button type="button" class="btn btn-primary br-wiz-btn-nav" data-go-step="2">
                                <span>Lanjut ke Layanan &amp; PS</span>
                                <svg class="br-wiz-btn-icon br-wiz-icon-next" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12h14"/>
                                    <polyline points="12 5 19 12 12 19"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- LANGKAH 2 --}}
                <div class="br-wiz-step-pane" data-step-pane="2" hidden>
                    <div class="br-wiz-grid-2">
                        <div class="br-wiz-field">
                            <label class="br-wiz-label" for="brSidInput">Service ID / Nomor Internet <span class="br-wiz-req">*</span></label>
                            <input type="text" id="brSidInput" name="service_id" class="br-wiz-input" value="{{ $sidVal }}" placeholder="Contoh: 122345678901" required>
                        </div>

                        <div class="br-wiz-field">
                            <label class="br-wiz-label" for="brPsDateInput">Tanggal PS (Put In Service) <span class="br-wiz-req">*</span></label>
                            <input type="date" id="brPsDateInput" name="tanggal_ps" class="br-wiz-input" value="{{ $psDateVal }}" required>
                        </div>

                        <div class="br-wiz-field">
                            <label class="br-wiz-label" for="brPaketInput">Nama Paket Layanan <span class="br-wiz-req">*</span></label>
                            <input type="text" id="brPaketInput" name="paket" class="br-wiz-input" value="{{ $paketVal }}" placeholder="Contoh: IndiHome 50 Mbps" required>
                        </div>

                        <div class="br-wiz-field">
                            <label class="br-wiz-label" for="brTarifInput">Tarif Bulanan (Rp)</label>
                            <input type="number" id="brTarifInput" name="tarif" class="br-wiz-input" value="{{ $tarifVal }}" placeholder="Contoh: 315000">
                        </div>
                    </div>

                    <div class="br-wiz-footer">
                        <span class="br-wiz-required-note">Langkah 2 dari 3 &bull; Data layanan PS</span>
                        <div class="br-wiz-footer-btns">
                            <button type="button" class="btn btn-outline br-wiz-btn-nav" data-go-step="1">
                                <svg class="br-wiz-btn-icon br-wiz-icon-prev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 12H5"/>
                                    <polyline points="12 19 5 12 12 5"/>
                                </svg>
                                <span>Sebelumnya</span>
                            </button>
                            <button type="button" class="btn btn-primary br-wiz-btn-nav" data-go-step="3">
                                <span>Lanjut ke Agency &amp; Alamat</span>
                                <svg class="br-wiz-btn-icon br-wiz-icon-next" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12h14"/>
                                    <polyline points="12 5 19 12 12 19"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- LANGKAH 3 --}}
                <div class="br-wiz-step-pane" data-step-pane="3" hidden>
                    <div class="br-wiz-grid-2">
                        <div class="br-wiz-field">
                            <label class="br-wiz-label" for="brAgencySelect">Agency Pelaksana QC <span class="br-wiz-req">*</span></label>
                            <select id="brAgencySelect" name="agency_id" class="rg-select" required>
                                <option value="">-- Pilih Agency --</option>
                                @foreach($agencyList as $ag)
                                    @php
                                        $agId   = (string) data_get($ag, 'id');
                                        $agName = data_get($ag, 'name') ?? data_get($ag, 'nama_agency', 'Agency');
                                    @endphp
                                    <option value="{{ $agId }}" {{ $agencyVal === $agId ? 'selected' : '' }}>{{ $agName }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="br-wiz-field">
                            <label class="br-wiz-label">Branch Asal</label>
                            <div class="br-wiz-input-box">
                                <input type="text" class="br-wiz-input" value="{{ $branchName }}" readonly>
                                <span class="br-wiz-auto-tag">Otomatis</span>
                            </div>
                        </div>

                        <div class="br-wiz-field br-wiz-field--full">
                            <span class="br-wiz-label">Status Awal QC</span>
                            <div class="br-wiz-radio-row br-wiz-radio-row--3">
                                <label class="br-wiz-radio-pill">
                                    <input type="radio" name="qc_status" value="belum_qc" {{ $statusVal === 'belum_qc' ? 'checked' : '' }}>
                                    <span>Belum QC</span>
                                </label>
                                <label class="br-wiz-radio-pill">
                                    <input type="radio" name="qc_status" value="in_progress" {{ $statusVal === 'in_progress' ? 'checked' : '' }}>
                                    <span>In Progress</span>
                                </label>
                                <label class="br-wiz-radio-pill">
                                    <input type="radio" name="qc_status" value="complete" {{ $statusVal === 'complete' ? 'checked' : '' }}>
                                    <span>Sudah QC</span>
                                </label>
                            </div>
                        </div>

                        <div class="br-wiz-field br-wiz-field--full">
                            <label class="br-wiz-label" for="brAlamatArea">Alamat Pemasangan <span class="br-wiz-req">*</span></label>
                            <textarea id="brAlamatArea" name="alamat_pemasangan" class="br-wiz-textarea" placeholder="Masukkan alamat lengkap pemasangan pelanggan..." required>{{ $alamatVal }}</textarea>
                        </div>
                    </div>

                    <div class="br-wiz-footer">
                        <span class="br-wiz-required-note">Kolom bertanda <span>*</span> wajib diisi.</span>
                        <div class="br-wiz-footer-btns">
                            <button type="button" class="btn btn-outline br-wiz-btn-nav" data-go-step="2">
                                <svg class="br-wiz-btn-icon br-wiz-icon-prev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 12H5"/>
                                    <polyline points="12 19 5 12 12 5"/>
                                </svg>
                                <span>Sebelumnya</span>
                            </button>
                            <button type="submit" class="btn btn-primary br-wiz-btn-nav">
                                <svg class="br-wiz-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                                <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pelanggan' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- KOLOM KANAN: PRATINJAU DATA OTOMATIS --}}
    <aside class="card section-card br-wiz-preview">
        <div class="card-header">
            <div class="card-title-wrap">
                <span class="title-accent"></span>
                <div>
                    <h2>Pratinjau Data</h2>
                    <p>Ringkasan otomatis sebelum disimpan.</p>
                </div>
            </div>
            <span class="badge badge-neutral" id="pvBrStatusBadge">Belum QC</span>
        </div>

        <div class="br-wiz-preview-body">
            <div class="br-wiz-highlight-box">
                <div class="br-wiz-hl-top">
                    <span>Branch {{ $branchName }} &bull; <span id="pvBrPhone">{{ $phoneVal ?: 'No. HP belum diisi' }}</span></span>
                    <strong id="pvBrCompletion">0%</strong>
                </div>
                <div class="br-wiz-hl-name" id="pvBrName">{{ $nameVal ?: 'Nama Pelanggan' }}</div>
                <div class="br-wiz-hl-sub">
                    SID: <span id="pvBrSid">{{ $sidVal ?: '-' }}</span> &bull; Tgl PS: <span id="pvBrPsDate">{{ \Carbon\Carbon::parse($psDateVal)->format('d M Y') }}</span>
                </div>
            </div>

            <div class="br-wiz-kv-row">
                <span>Paket Layanan</span>
                <strong id="pvBrPaket">{{ $paketVal ?: '-' }}</strong>
            </div>

            <div class="br-wiz-kv-row">
                <span>Tarif Bulanan</span>
                <strong id="pvBrTarif">{{ $tarifVal ? 'Rp ' . number_format((float) $tarifVal, 0, ',', '.') : '-' }}</strong>
            </div>

            <div class="br-wiz-kv-row">
                <span>Agency Pelaksana</span>
                <strong id="pvBrAgency">Belum dipilih</strong>
            </div>

            <div class="br-wiz-kv-row">
                <span>Alamat Pemasangan</span>
                <strong id="pvBrAlamat">{{ $alamatVal ? \Illuminate\Support\Str::limit($alamatVal, 45) : '-' }}</strong>
            </div>
        </div>
    </aside>
</form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const STEP_META = {
            1: {
                title: 'Identitas & Kontak Pelanggan',
                sub: 'Masukkan nama lengkap pelanggan dan nomor telepon aktif yang dapat dihubungi.'
            },
            2: {
                title: 'Layanan & Tanggal PS',
                sub: 'Isi Service ID, tanggal Put In Service (PS), paket internet, dan tarif bulanan.'
            },
            3: {
                title: 'Agency Pelaksana & Alamat',
                sub: 'Pilih agency yang bertugas melakukan validasi QC dan lengkapi alamat pemasangan.'
            }
        };

        const stepBtns  = document.querySelectorAll('.br-wiz-step-btn');
        const stepPanes = document.querySelectorAll('.br-wiz-step-pane');
        const cardTitle = document.getElementById('brWizCardTitle');
        const cardSub   = document.getElementById('brWizCardSub');
        const stepPill  = document.getElementById('brWizStepPill');

        function setStep(stepNum) {
            const num = Number(stepNum);
            stepBtns.forEach(btn => {
                const target = Number(btn.dataset.stepTarget);
                btn.classList.toggle('is-active', target === num);
                btn.classList.toggle('is-done', target < num);
            });
            stepPanes.forEach(pane => {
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

        const form        = document.getElementById('brCustomerWizardForm');
        const nameInput   = document.getElementById('brNameInput');
        const phoneInput  = document.getElementById('brPhoneInput');
        const sidInput    = document.getElementById('brSidInput');
        const psDateInput = document.getElementById('brPsDateInput');
        const paketInput  = document.getElementById('brPaketInput');
        const tarifInput  = document.getElementById('brTarifInput');
        const agencySel   = document.getElementById('brAgencySelect');
        const alamatArea  = document.getElementById('brAlamatArea');

        const MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        function syncPreview() {
            const nVal = nameInput?.value.trim() || '';
            const pVal = phoneInput?.value.trim() || '';
            const sVal = sidInput?.value.trim() || '';
            const dVal = psDateInput?.value || '';
            const pkVal = paketInput?.value.trim() || '';
            const trVal = tarifInput?.value.trim() || '';
            const alVal = alamatArea?.value.trim() || '';

            document.getElementById('aliasBrName').value = nVal;
            document.getElementById('aliasBrPhone').value = pVal;
            document.getElementById('aliasBrPsDate').value = dVal;
            document.getElementById('aliasBrAlamat').value = alVal;

            document.getElementById('pvBrName').textContent = nVal || 'Nama Pelanggan';
            document.getElementById('pvBrPhone').textContent = pVal || 'No. HP belum diisi';
            document.getElementById('pvBrSid').textContent = sVal || '-';
            document.getElementById('pvBrPaket').textContent = pkVal || '-';
            document.getElementById('pvBrAlamat').textContent = alVal ? (alVal.length > 45 ? alVal.slice(0, 45) + '...' : alVal) : '-';

            if (trVal && !isNaN(Number(trVal))) {
                document.getElementById('pvBrTarif').textContent = 'Rp ' + Number(trVal).toLocaleString('id-ID');
            } else {
                document.getElementById('pvBrTarif').textContent = '-';
            }

            if (dVal) {
                const parts = dVal.split('-');
                const day = parseInt(parts[2] || '1', 10);
                const mIdx = Math.max(0, parseInt(parts[1] || '1', 10) - 1);
                document.getElementById('pvBrPsDate').textContent = day + ' ' + MONTHS_ID[mIdx] + ' ' + parts[0];
            }

            if (agencySel) {
                const opt = agencySel.options[agencySel.selectedIndex];
                document.getElementById('pvBrAgency').textContent = (agencySel.value && opt) ? opt.text.trim() : 'Belum dipilih';
            }

            const stVal = form?.querySelector('[name="qc_status"]:checked')?.value || 'belum_qc';
            const badge = document.getElementById('pvBrStatusBadge');
            if (badge) {
                badge.className = 'badge ' + (stVal === 'complete' ? 'badge-success' : (stVal === 'in_progress' ? 'badge-warning' : 'badge-neutral'));
                badge.textContent = stVal === 'complete' ? 'Sudah QC' : (stVal === 'in_progress' ? 'In Progress' : 'Belum QC');
            }

            let pct = 0;
            if (nVal) pct += 20;
            if (pVal) pct += 15;
            if (sVal) pct += 15;
            if (dVal) pct += 15;
            if (pkVal) pct += 15;
            if (agencySel?.value) pct += 10;
            if (alVal) pct += 10;
            document.getElementById('pvBrCompletion').textContent = pct + '%';
        }

        form?.addEventListener('input', syncPreview);
        form?.addEventListener('change', syncPreview);
        syncPreview();

        form?.addEventListener('invalid', function (e) {
            const pane = e.target.closest('.br-wiz-step-pane');
            if (pane && pane.dataset.stepPane) {
                setStep(pane.dataset.stepPane);
            }
        }, true);
    });
</script>
@endpush
@endsection