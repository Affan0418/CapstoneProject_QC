@extends('layouts.workspace')

@php
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $rawBranchName = $branchName ?? data_get($user, 'branch.name') ?? session('branch_name') ?? 'Palembang';
    $cleanBranch = trim((string) $rawBranchName);
    $branchLabel = str_starts_with(strtolower($cleanBranch), 'branch ') ? $cleanBranch : 'Branch ' . $cleanBranch;

    $cust = $customer ?? $record ?? $data ?? null;
    $isEdit = filled(data_get($cust, 'id'));

    $pageTitle = $isEdit ? 'Edit Data Pelanggan' : 'Tambah Pelanggan Baru';
    $backUrl = Route::has('branch.customers.index') ? route('branch.customers.index') : url('/branch/customers');

    if ($isEdit) {
        $updateRoute = collect(['branch.customers.update', 'branch.customer.update'])->first(fn($r) => Route::has($r));
        $formAction = $updateRoute ? route($updateRoute, data_get($cust, 'id')) : url()->current();
    } else {
        $storeRoute = collect(['branch.customers.store', 'branch.customer.store'])->first(fn($r) => Route::has($r));
        $formAction = $storeRoute ? route($storeRoute) : url()->current();
    }

    // Nilai Step 1: Identitas & Kontak
    $nameVal = old('nama_pelanggan', data_get($cust, 'nama_pelanggan', ''));
    $phoneVal = old('no_hp_utama', data_get($cust, 'no_hp_utama', ''));
    $emailVal = old('email', data_get($cust, 'email', ''));

    // Nilai Step 2: Layanan, Tagihan & Tanggal PS
    $sidVal = old('service_id', data_get($cust, 'service_id', ''));
    $orderVal = old('order_id', data_get($cust, 'order_id', ''));
    $paketVal = old('paket', data_get($cust, 'paket', ''));
    $hargaVal = old('harga_paket', data_get($cust, 'harga_paket', ''));
    $biayaVal = old('biaya_pasang', data_get($cust, 'biaya_pasang', ''));

    $rawPsDate = old('tanggal_ps', data_get($cust, 'tanggal_ps') ?? now()->format('Y-m-d'));
    try {
        $psDateVal = $rawPsDate ? \Carbon\Carbon::parse($rawPsDate)->format('Y-m-d') : '';
    } catch (\Throwable $e) {
        $psDateVal = '';
    }

    $rawBillDate = old('tanggal_mulai_bayar_tagihan', data_get($cust, 'tanggal_mulai_bayar_tagihan', ''));
    try {
        $billDateVal = $rawBillDate ? \Carbon\Carbon::parse($rawBillDate)->format('Y-m-d') : '';
    } catch (\Throwable $e) {
        $billDateVal = '';
    }

    // Nilai Step 3: Wilayah, Sales, Agency & Alamat
    $agencyVal = (string) old('agency_id', data_get($cust, 'agency_id', ''));
    $clusterVal = old('cluster', data_get($cust, 'cluster', ''));
    $cityVal = old('city', data_get($cust, 'city', ''));
    $stoVal = old('sto', data_get($cust, 'sto', ''));
    $tlVal = old('team_leader', data_get($cust, 'team_leader', ''));
    $kodeSfVal = (string) old('kode_sf', data_get($cust, 'kode_sf', ''));
    $alamatVal = old('alamat_pemasangan', data_get($cust, 'alamat_pemasangan', ''));

    $agencyList = collect($agencies ?? []);
    $salesList = collect($sales ?? []);

    // Tentukan step awal jika ada error validasi dari server
    $initialStep = 1;
    if ($errors->any()) {
        $step1Fields = ['nama_pelanggan', 'no_hp_utama', 'email'];
        $step2Fields = ['service_id', 'order_id', 'paket', 'harga_paket', 'biaya_pasang', 'tanggal_ps', 'tanggal_mulai_bayar_tagihan'];
        $step3Fields = ['agency_id', 'cluster', 'city', 'sto', 'team_leader', 'kode_sf', 'alamat_pemasangan'];

        if (collect($step1Fields)->contains(fn($f) => $errors->has($f))) {
            $initialStep = 1;
        } elseif (collect($step2Fields)->contains(fn($f) => $errors->has($f))) {
            $initialStep = 2;
        } elseif (collect($step3Fields)->contains(fn($f) => $errors->has($f))) {
            $initialStep = 3;
        }
    }
@endphp

@section('title', $pageTitle . ' — QC Monitoring')
@section('breadcrumb', $pageTitle)

@section('content')
    {{-- 1. HERO BANNER --}}
    <section class="hero-banner dash-hero-refined">
        <div class="hero-content">
            <div class="hero-badge-row">
                <span class="live-dot"></span>
                <span>Manajemen Pelanggan PS &bull; {{ $branchLabel }}</span>
            </div>
            <h1>{{ $pageTitle }}</h1>
            <p>Lengkapi informasi pelanggan Put In Service (PS) dalam 3 langkah sesuai struktur data sistem untuk
                didistribusikan ke tim QC Agency.</p>
        </div>

        <div class="hero-actions-right">
            <a href="{{ $backUrl }}" class="br-wiz-back-btn">
                <svg class="br-wiz-btn-icon br-wiz-icon-prev" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5" />
                    <polyline points="12 19 5 12 12 5" />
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
    <form method="POST" action="{{ $formAction }}" class="br-wiz-layout" id="brCustomerWizardForm"
        data-initial-step="{{ $initialStep }}">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        {{-- KOLOM KIRI --}}
        <div class="br-wiz-left">
            <div class="br-wiz-stepper" role="tablist" aria-label="Langkah Input Pelanggan">
                <button type="button"
                    class="br-wiz-step-btn {{ $initialStep === 1 ? 'is-active' : ($initialStep > 1 ? 'is-done' : '') }}"
                    data-step-target="1">
                    <span class="br-wiz-step-num">1</span>
                    <span>Identitas &amp; Kontak</span>
                </button>
                <button type="button"
                    class="br-wiz-step-btn {{ $initialStep === 2 ? 'is-active' : ($initialStep > 2 ? 'is-done' : '') }}"
                    data-step-target="2">
                    <span class="br-wiz-step-num">2</span>
                    <span>Layanan &amp; Tagihan PS</span>
                </button>
                <button type="button" class="br-wiz-step-btn {{ $initialStep === 3 ? 'is-active' : '' }}"
                    data-step-target="3">
                    <span class="br-wiz-step-num">3</span>
                    <span>Wilayah, Sales &amp; Agency</span>
                </button>
            </div>

            <section class="card section-card">
                <div class="card-header">
                    <div class="card-title-wrap">
                        <span class="title-accent"></span>
                        <div>
                            <h2 id="brWizCardTitle">Identitas &amp; Kontak Pelanggan</h2>
                            <p id="brWizCardSub">Masukkan nama lengkap pelanggan dan kontak aktif yang dapat dihubungi tim
                                QC.</p>
                        </div>
                    </div>
                    <span class="badge badge-neutral" id="brWizStepPill">Langkah {{ $initialStep }} dari 3</span>
                </div>

                <div class="br-wiz-card-body">
                    {{-- LANGKAH 1: IDENTITAS & KONTAK --}}
                    <div class="br-wiz-step-pane" data-step-pane="1" {{ $initialStep !== 1 ? 'hidden' : '' }}>
                        <div class="br-wiz-grid-2">
                            <div class="br-wiz-field br-wiz-field--full">
                                <label class="br-wiz-label" for="brNameInput">Nama Lengkap Pelanggan <span
                                        class="br-wiz-req">*</span></label>
                                <input type="text" id="brNameInput" name="nama_pelanggan" class="br-wiz-input"
                                    value="{{ $nameVal }}" maxlength="150" placeholder="Contoh: Budi Santoso" required>
                                @error('nama_pelanggan')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brPhoneInput">Nomor HP Utama (WhatsApp)</label>
                                <input type="tel" inputmode="tel" id="brPhoneInput" name="no_hp_utama" class="br-wiz-input"
                                    value="{{ $phoneVal }}" maxlength="20" placeholder="Contoh: 081234567890">
                                @error('no_hp_utama')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brEmailInput">Email Pelanggan</label>
                                <input type="email" id="brEmailInput" name="email" class="br-wiz-input"
                                    value="{{ $emailVal }}" maxlength="150" placeholder="Opsional: nama@email.com">
                                @error('email')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div class="br-wiz-footer">
                            <span class="br-wiz-required-note">Kolom bertanda <span>*</span> wajib diisi.</span>
                            <div class="br-wiz-footer-btns">
                                <button type="button" class="btn btn-primary br-wiz-btn-nav" data-go-step="2">
                                    <span>Lanjut ke Layanan &amp; Tagihan</span>
                                    <svg class="br-wiz-btn-icon br-wiz-icon-next" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M5 12h14" />
                                        <polyline points="12 5 19 12 12 19" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- LANGKAH 2: LAYANAN, TAGIHAN & TANGGAL PS --}}
                    <div class="br-wiz-step-pane" data-step-pane="2" {{ $initialStep !== 2 ? 'hidden' : '' }}>
                        <div class="br-wiz-grid-2">
                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brSidInput">Service ID / Nomor Internet <span
                                        class="br-wiz-req">*</span></label>
                                <input type="text" inputmode="numeric" pattern="[0-9]+" id="brSidInput" name="service_id"
                                    class="br-wiz-input" value="{{ $sidVal }}" placeholder="Contoh: 122345678901" required>
                                @error('service_id')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brOrderInput">Order ID <span
                                        class="br-wiz-req">*</span></label>
                                <input type="text" id="brOrderInput" name="order_id" class="br-wiz-input"
                                    value="{{ $orderVal }}" maxlength="50" placeholder="Contoh: AOi426110501012794134ae10"
                                    required>
                                @error('order_id')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field br-wiz-field--full">
                                <label class="br-wiz-label" for="brPaketInput">Nama Paket Layanan</label>
                                <input type="text" id="brPaketInput" name="paket" class="br-wiz-input"
                                    value="{{ $paketVal }}" maxlength="150" placeholder="Contoh: One Dynamic 20Mbps + 30GB">
                                @error('paket')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brHargaInput">Harga Paket Bulanan (Rp)</label>
                                <input type="number" id="brHargaInput" name="harga_paket" class="br-wiz-input"
                                    value="{{ $hargaVal }}" min="0" step="1" placeholder="Contoh: 250000">
                                @error('harga_paket')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brBiayaPasangInput">Biaya Pasang (Rp)</label>
                                <input type="number" id="brBiayaPasangInput" name="biaya_pasang" class="br-wiz-input"
                                    value="{{ $biayaVal }}" min="0" step="1" placeholder="Contoh: 150000 (default 0)">
                                @error('biaya_pasang')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brPsDateInput">Tanggal PS (Put In Service)</label>
                                <input type="date" id="brPsDateInput" name="tanggal_ps" class="br-wiz-input"
                                    value="{{ $psDateVal }}">
                                @error('tanggal_ps')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brBillDateInput">Tanggal Mulai Bayar Tagihan</label>
                                <input type="date" id="brBillDateInput" name="tanggal_mulai_bayar_tagihan"
                                    class="br-wiz-input" value="{{ $billDateVal }}">
                                @error('tanggal_mulai_bayar_tagihan')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div class="br-wiz-footer">
                            <span class="br-wiz-required-note">Langkah 2 dari 3 &bull; Service ID &amp; Order ID wajib
                                unik.</span>
                            <div class="br-wiz-footer-btns">
                                <button type="button" class="btn btn-outline br-wiz-btn-nav" data-go-step="1">
                                    <svg class="br-wiz-btn-icon br-wiz-icon-prev" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M19 12H5" />
                                        <polyline points="12 19 5 12 12 5" />
                                    </svg>
                                    <span>Sebelumnya</span>
                                </button>
                                <button type="button" class="btn btn-primary br-wiz-btn-nav" data-go-step="3">
                                    <span>Lanjut ke Wilayah &amp; Agency</span>
                                    <svg class="br-wiz-btn-icon br-wiz-icon-next" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M5 12h14" />
                                        <polyline points="12 5 19 12 12 19" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- LANGKAH 3: WILAYAH, SALES FORCE, AGENCY & ALAMAT --}}
                    <div class="br-wiz-step-pane" data-step-pane="3" {{ $initialStep !== 3 ? 'hidden' : '' }}>
                        <div class="br-wiz-grid-2">
                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brAgencySelect">Agency Pelaksana QC</label>
                                <select id="brAgencySelect" name="agency_id" class="rg-select">
                                    <option value="">-- Pilih Agency (Opsional) --</option>
                                    @foreach($agencyList as $ag)
                                        @php
                                            $agId = (string) data_get($ag, 'id');
                                            $agName = data_get($ag, 'name') ?? data_get($ag, 'nama_agency', 'Agency');
                                        @endphp
                                        <option value="{{ $agId }}" {{ $agencyVal === $agId ? 'selected' : '' }}>{{ $agName }}
                                        </option>
                                    @endforeach
                                </select>
                                <small style="color:#64748b; font-size:12px;">
                                    @if($agencyList->isNotEmpty())
                                        Menampilkan agency aktif yang terhubung dengan {{ $branchLabel }}.
                                    @else
                                        Belum ada agency aktif yang terhubung dengan {{ $branchLabel }}.
                                    @endif
                                </small>
                                @error('agency_id')
                                    <small style="color:#dc2626; font-size:12px; display:block;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label">Branch Asal</label>
                                <div class="br-wiz-input-box">
                                    <input type="text" class="br-wiz-input" value="{{ $branchLabel }}" readonly>
                                    <span class="br-wiz-auto-tag">Otomatis</span>
                                </div>
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brClusterInput">Cluster</label>
                                <input type="text" id="brClusterInput" name="cluster" class="br-wiz-input"
                                    value="{{ $clusterVal }}" maxlength="100" placeholder="Contoh: Bengkulu Utara">
                                @error('cluster')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brCityInput">Kota / Kabupaten (City)</label>
                                <input type="text" id="brCityInput" name="city" class="br-wiz-input" value="{{ $cityVal }}"
                                    maxlength="100" placeholder="Contoh: Kota Bengkulu">
                                @error('city')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brStoInput">STO</label>
                                <input type="text" id="brStoInput" name="sto" class="br-wiz-input" value="{{ $stoVal }}"
                                    maxlength="50" placeholder="Contoh: BKL">
                                @error('sto')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field">
                                <label class="br-wiz-label" for="brTeamLeaderInput">Team Leader</label>
                                <input type="text" id="brTeamLeaderInput" name="team_leader" class="br-wiz-input"
                                    value="{{ $tlVal }}" maxlength="100" placeholder="Contoh: Nama Team Leader">
                                @error('team_leader')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field br-wiz-field--full">
                                <label class="br-wiz-label" for="brSalesSelect">Sales Force (Kode SF &amp; Nama SF)</label>
                                <select id="brSalesSelect" name="kode_sf" class="rg-select">
                                    <option value="">-- Pilih Sales Force (Opsional) --</option>
                                    @foreach($salesList as $sf)
                                        @php
                                            $sfCode = (string) data_get($sf, 'kode_sf');
                                            $sfName = (string) data_get($sf, 'nama_sf');
                                        @endphp
                                        <option value="{{ $sfCode }}" data-nama="{{ $sfName }}" {{ $kodeSfVal === $sfCode ? 'selected' : '' }}>
                                            {{ $sfCode }} — {{ $sfName }}
                                        </option>
                                    @endforeach
                                </select>
                                <small style="color:#64748b; font-size:12px;">
                                    @if($salesList->isNotEmpty())
                                        Nama SF otomatis tersimpan dari master Sales {{ $branchLabel }}.
                                    @else
                                        Belum ada master Sales terdaftar untuk {{ $branchLabel }} (bisa dikosongkan dulu).
                                    @endif
                                </small>
                                @error('kode_sf')
                                    <small style="color:#dc2626; font-size:12px; display:block;">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="br-wiz-field br-wiz-field--full">
                                <label class="br-wiz-label" for="brAlamatArea">Alamat Pemasangan</label>
                                <textarea id="brAlamatArea" name="alamat_pemasangan" class="br-wiz-textarea"
                                    placeholder="Masukkan alamat lengkap pemasangan pelanggan...">{{ $alamatVal }}</textarea>
                                @error('alamat_pemasangan')
                                    <small style="color:#dc2626; font-size:12px;">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div class="br-wiz-footer">
                            <span class="br-wiz-required-note">Status awal QC otomatis diset <strong>Belum
                                    Dihubungi</strong>.</span>
                            <div class="br-wiz-footer-btns">
                                <button type="button" class="btn btn-outline br-wiz-btn-nav" data-go-step="2">
                                    <svg class="br-wiz-btn-icon br-wiz-icon-prev" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M19 12H5" />
                                        <polyline points="12 19 5 12 12 5" />
                                    </svg>
                                    <span>Sebelumnya</span>
                                </button>
                                <button type="submit" class="btn btn-primary br-wiz-btn-nav">
                                    <svg class="br-wiz-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12" />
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
                <span class="badge badge-neutral">Belum Dihubungi</span>
            </div>

            <div class="br-wiz-preview-body">
                <div class="br-wiz-highlight-box">
                    <div class="br-wiz-hl-top">
                        <span>{{ $branchLabel }} &bull; <span
                                id="pvBrPhone">{{ $phoneVal ?: 'No. HP belum diisi' }}</span></span>
                        <strong id="pvBrCompletion">0%</strong>
                    </div>
                    <div class="br-wiz-hl-name" id="pvBrName">{{ $nameVal ?: 'Nama Pelanggan' }}</div>
                    <div class="br-wiz-hl-sub">
                        SID: <span id="pvBrSid">{{ $sidVal ?: '-' }}</span> &bull; OID: <span
                            id="pvBrOrder">{{ $orderVal ?: '-' }}</span>
                    </div>
                </div>

                <div class="br-wiz-kv-row">
                    <span>Email</span>
                    <strong id="pvBrEmail">{{ $emailVal ?: '-' }}</strong>
                </div>

                <div class="br-wiz-kv-row">
                    <span>Paket Layanan</span>
                    <strong id="pvBrPaket">{{ $paketVal ?: '-' }}</strong>
                </div>

                <div class="br-wiz-kv-row">
                    <span>Harga / Biaya Pasang</span>
                    <strong id="pvBrHarga">-</strong>
                </div>

                <div class="br-wiz-kv-row">
                    <span>Tgl PS / Mulai Bayar</span>
                    <strong id="pvBrDates">-</strong>
                </div>

                <div class="br-wiz-kv-row">
                    <span>Cluster / City / STO</span>
                    <strong id="pvBrWilayah">-</strong>
                </div>

                <div class="br-wiz-kv-row">
                    <span>Agency Pelaksana</span>
                    <strong id="pvBrAgency">Belum dipilih</strong>
                </div>

                <div class="br-wiz-kv-row">
                    <span>Sales Force / TL</span>
                    <strong id="pvBrSales">-</strong>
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
                        sub: 'Masukkan nama lengkap pelanggan dan kontak aktif yang dapat dihubungi tim QC.'
                    },
                    2: {
                        title: 'Layanan, Tagihan & Tanggal PS',
                        sub: 'Isi Service ID, Order ID, paket, harga paket, biaya pasang, tanggal PS, dan tanggal mulai bayar.'
                    },
                    3: {
                        title: 'Wilayah, Sales Force & Agency',
                        sub: 'Pilih agency pelaksana QC, lengkapi detail wilayah/STO, sales force, dan alamat pemasangan.'
                    }
                };

                const form = document.getElementById('brCustomerWizardForm');
                const stepBtns = document.querySelectorAll('.br-wiz-step-btn');
                const stepPanes = document.querySelectorAll('.br-wiz-step-pane');
                const cardTitle = document.getElementById('brWizCardTitle');
                const cardSub = document.getElementById('brWizCardSub');
                const stepPill = document.getElementById('brWizStepPill');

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

                setStep(form?.dataset.initialStep || 1);

                stepBtns.forEach(btn => btn.addEventListener('click', () => setStep(btn.dataset.stepTarget)));
                document.querySelectorAll('[data-go-step]').forEach(btn => {
                    btn.addEventListener('click', () => setStep(btn.dataset.goStep));
                });

                const nameInput = document.getElementById('brNameInput');
                const phoneInput = document.getElementById('brPhoneInput');
                const emailInput = document.getElementById('brEmailInput');
                const sidInput = document.getElementById('brSidInput');
                const orderInput = document.getElementById('brOrderInput');
                const paketInput = document.getElementById('brPaketInput');
                const hargaInput = document.getElementById('brHargaInput');
                const biayaInput = document.getElementById('brBiayaPasangInput');
                const psDateInput = document.getElementById('brPsDateInput');
                const billDateInp = document.getElementById('brBillDateInput');
                const agencySel = document.getElementById('brAgencySelect');
                const clusterInput = document.getElementById('brClusterInput');
                const cityInput = document.getElementById('brCityInput');
                const stoInput = document.getElementById('brStoInput');
                const tlInput = document.getElementById('brTeamLeaderInput');
                const salesSel = document.getElementById('brSalesSelect');
                const alamatArea = document.getElementById('brAlamatArea');

                const MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

                function formatDateId(val) {
                    if (!val) return '-';
                    const parts = val.split('-');
                    if (parts.length !== 3) return val;
                    const day = parseInt(parts[2] || '1', 10);
                    const mIdx = Math.max(0, Math.min(11, parseInt(parts[1] || '1', 10) - 1));
                    return day + ' ' + MONTHS_ID[mIdx] + ' ' + parts[0];
                }

                function formatRupiah(val) {
                    if (val === '' || val === null || isNaN(Number(val))) return 'Rp 0';
                    return 'Rp ' + Number(val).toLocaleString('id-ID');
                }

                function syncPreview() {
                    const nVal = nameInput?.value.trim() || '';
                    const pVal = phoneInput?.value.trim() || '';
                    const eVal = emailInput?.value.trim() || '';
                    const sVal = sidInput?.value.trim() || '';
                    const oVal = orderInput?.value.trim() || '';
                    const pkVal = paketInput?.value.trim() || '';
                    const hrVal = hargaInput?.value.trim() || '';
                    const byVal = biayaInput?.value.trim() || '';
                    const psVal = psDateInput?.value || '';
                    const blVal = billDateInp?.value || '';
                    const clVal = clusterInput?.value.trim() || '';
                    const ctVal = cityInput?.value.trim() || '';
                    const stVal = stoInput?.value.trim() || '';
                    const tlVal = tlInput?.value.trim() || '';
                    const alVal = alamatArea?.value.trim() || '';

                    document.getElementById('pvBrName').textContent = nVal || 'Nama Pelanggan';
                    document.getElementById('pvBrPhone').textContent = pVal || 'No. HP belum diisi';
                    document.getElementById('pvBrEmail').textContent = eVal || '-';
                    document.getElementById('pvBrSid').textContent = sVal || '-';
                    document.getElementById('pvBrOrder').textContent = oVal || '-';
                    document.getElementById('pvBrPaket').textContent = pkVal || '-';
                    document.getElementById('pvBrAlamat').textContent = alVal ? (alVal.length > 45 ? alVal.slice(0, 45) + '...' : alVal) : '-';

                    document.getElementById('pvBrHarga').textContent = (hrVal !== '' || byVal !== '')
                        ? (formatRupiah(hrVal) + ' / ' + formatRupiah(byVal))
                        : '-';

                    document.getElementById('pvBrDates').textContent = (psVal || blVal)
                        ? (formatDateId(psVal) + ' / ' + formatDateId(blVal))
                        : '-';

                    const wilayahParts = [clVal, ctVal, stVal].filter(Boolean);
                    document.getElementById('pvBrWilayah').textContent = wilayahParts.length ? wilayahParts.join(' • ') : '-';

                    if (agencySel) {
                        const agOpt = agencySel.options[agencySel.selectedIndex];
                        document.getElementById('pvBrAgency').textContent = (agencySel.value && agOpt) ? agOpt.text.trim() : 'Belum dipilih';
                    }

                    const sfLabelParts = [];
                    if (salesSel && salesSel.value) {
                        const sfOpt = salesSel.options[salesSel.selectedIndex];
                        sfLabelParts.push(sfOpt ? sfOpt.text.trim() : salesSel.value);
                    }
                    if (tlVal) sfLabelParts.push('TL: ' + tlVal);
                    document.getElementById('pvBrSales').textContent = sfLabelParts.length ? sfLabelParts.join(' • ') : '-';

                    let pct = 0;
                    if (nVal) pct += 15;
                    if (sVal) pct += 15;
                    if (oVal) pct += 15;
                    if (pVal) pct += 10;
                    if (pkVal) pct += 10;
                    if (hrVal !== '') pct += 5;
                    if (psVal) pct += 10;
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