@extends('layouts.branch')

@section('title', 'Tambah Pelanggan')
@section('breadcrumb', 'Tambah Pelanggan')

@section('content')
@php
$step1HasError = $errors->hasAny(['service_id', 'order_id', 'nama_pelanggan', 'no_hp_utama', 'email', 'alamat_pemasangan']);
$step2HasError = $errors->hasAny(['agency_id', 'team_leader', 'cluster', 'city', 'sto', 'kode_sf']);
$step3HasError = $errors->hasAny(['paket', 'harga_paket', 'biaya_pasang', 'tanggal_ps', 'tanggal_mulai_bayar_tagihan']);

$initialStep = 1;
if ($step1HasError) {
$initialStep = 1;
} elseif ($step2HasError) {
$initialStep = 2;
} elseif ($step3HasError) {
$initialStep = 3;
}
@endphp

<div class="branch-page branch-create-v2">
    <section class="hero-banner branch-create-hero">
        <div class="hero-content">
            <span class="hero-badge-row">
                <span class="live-dot" aria-hidden="true"></span>
                Input Pelanggan PS • {{ auth()->user()->branch?->name ?? 'Branch' }}
            </span>
            <h1>Tambah Pelanggan Baru</h1>
            <p>Lengkapi data pelanggan dalam 3 langkah ringkas untuk langsung masuk ke antrean Quality Control.</p>
        </div>
        <div class="hero-actions-right">
            <a href="{{ route('branch.customers.index') }}" class="btn btn-outline">
                ← Kembali ke Daftar
            </a>
        </div>
    </section>

    @if ($errors->any())
    <div class="branch-alert branch-alert--error" role="alert">
        <strong>Data belum dapat disimpan.</strong>
        Periksa kembali kolom yang ditandai merah pada formulir di bawah ini.
    </div>
    @endif

    <div class="create-wizard-layout">
        <div class="create-wizard-main">
            <div class="create-wizard-tabs" role="tablist" aria-label="Tahapan pengisian data pelanggan">
                <button type="button" role="tab" class="wizard-tab-btn {{ $initialStep === 1 ? 'is-active' : '' }}" aria-selected="{{ $initialStep === 1 ? 'true' : 'false' }}" data-wizard-tab="1">
                    <span class="wizard-tab-num">1</span>
                    <span>Layanan &amp; Kontak</span>
                    @if ($step1HasError)<span class="wizard-err-dot" title="Terdapat kesalahan input"></span>@endif
                </button>
                <button type="button" role="tab" class="wizard-tab-btn {{ $initialStep === 2 ? 'is-active' : '' }}" aria-selected="{{ $initialStep === 2 ? 'true' : 'false' }}" data-wizard-tab="2">
                    <span class="wizard-tab-num">2</span>
                    <span>Wilayah &amp; Sales</span>
                    @if ($step2HasError)<span class="wizard-err-dot" title="Terdapat kesalahan input"></span>@endif
                </button>
                <button type="button" role="tab" class="wizard-tab-btn {{ $initialStep === 3 ? 'is-active' : '' }}" aria-selected="{{ $initialStep === 3 ? 'true' : 'false' }}" data-wizard-tab="3">
                    <span class="wizard-tab-num">3</span>
                    <span>Paket &amp; Jadwal</span>
                    @if ($step3HasError)<span class="wizard-err-dot" title="Terdapat kesalahan input"></span>@endif
                </button>
            </div>

            <form action="{{ route('branch.customers.store') }}" method="POST" class="branch-form" id="branch-create-form" novalidate>
                @csrf

                <div class="wizard-pane {{ $initialStep === 1 ? 'is-active' : '' }}" data-wizard-pane="1" {{ $initialStep !== 1 ? 'hidden' : '' }}>
                    <section class="branch-card show-clean-card">
                        <div class="branch-card__header create-card-head">
                            <div>
                                <h2>Identitas Layanan &amp; Pelanggan</h2>
                                <p>Nomor identitas unik layanan serta kontak utama pelanggan.</p>
                            </div>
                            <span class="badge badge-neutral">Langkah 1 dari 3</span>
                        </div>

                        <div class="branch-form__grid create-fixed-grid">
                            <div class="branch-field">
                                <label for="service_id">Service ID <span class="required">*</span></label>
                                <input
                                    type="text"
                                    id="service_id"
                                    name="service_id"
                                    value="{{ old('service_id') }}"
                                    placeholder="Contoh: 122345678901"
                                    class="branch-input @error('service_id') branch-input--error @enderror"
                                    required>
                                @error('service_id')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="order_id">Order ID <span class="required">*</span></label>
                                <input
                                    type="text"
                                    id="order_id"
                                    name="order_id"
                                    value="{{ old('order_id') }}"
                                    placeholder="Contoh: MYIR-2026XXXX"
                                    class="branch-input @error('order_id') branch-input--error @enderror"
                                    required>
                                @error('order_id')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="nama_pelanggan">Nama Pelanggan <span class="required">*</span></label>
                                <input
                                    type="text"
                                    id="nama_pelanggan"
                                    name="nama_pelanggan"
                                    value="{{ old('nama_pelanggan') }}"
                                    placeholder="Masukkan nama lengkap pelanggan"
                                    class="branch-input @error('nama_pelanggan') branch-input--error @enderror"
                                    required>
                                @error('nama_pelanggan')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="no_hp_utama">No. HP Utama</label>
                                <input
                                    type="text"
                                    id="no_hp_utama"
                                    name="no_hp_utama"
                                    value="{{ old('no_hp_utama') }}"
                                    placeholder="Contoh: 0812xxxxxxxx"
                                    class="branch-input @error('no_hp_utama') branch-input--error @enderror">
                                @error('no_hp_utama')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field branch-field--full">
                                <label for="email">Email</label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    placeholder="nama@email.com"
                                    class="branch-input @error('email') branch-input--error @enderror">
                                @error('email')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field branch-field--full">
                                <div class="create-label-row">
                                    <label for="alamat_pemasangan">Alamat Pemasangan</label>
                                    <span class="create-char-count" id="alamat-char-count">0 karakter</span>
                                </div>
                                <textarea
                                    id="alamat_pemasangan"
                                    name="alamat_pemasangan"
                                    rows="3"
                                    placeholder="Masukkan alamat lengkap lokasi pemasangan"
                                    class="branch-input branch-textarea create-fixed-textarea @error('alamat_pemasangan') branch-input--error @enderror">{{ old('alamat_pemasangan') }}</textarea>
                                @error('alamat_pemasangan')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="wizard-footer-nav">
                            <span class="create-actions-note">Kolom bertanda <span class="required">*</span> wajib diisi.</span>
                            <button type="button" class="btn btn-primary" data-wizard-next="2">
                                Lanjut ke Wilayah &amp; Sales →
                            </button>
                        </div>
                    </section>
                </div>

                <div class="wizard-pane {{ $initialStep === 2 ? 'is-active' : '' }}" data-wizard-pane="2" {{ $initialStep !== 2 ? 'hidden' : '' }}>
                    <section class="branch-card show-clean-card">
                        <div class="branch-card__header create-card-head">
                            <div>
                                <h2>Wilayah, Penugasan &amp; Sales</h2>
                                <p>Penentuan Agency pelaksana, area STO, dan Sales Force (SF).</p>
                            </div>
                            <span class="badge badge-neutral">Langkah 2 dari 3</span>
                        </div>

                        <div class="branch-form__grid create-fixed-grid">
                            <div class="branch-field">
                                <label for="agency_id_trigger">Agency</label>
                                @php
                                $selectedAgencyId = (string) old('agency_id', '');
                                $selectedAgencyObj = $agencies->first(fn($item) => (string) $item->id === $selectedAgencyId);
                                @endphp
                                <div class="branch-dropdown" data-custom-select>
                                    <input type="hidden" id="agency_id" name="agency_id" value="{{ $selectedAgencyId }}" data-select-value>
                                    <button
                                        type="button"
                                        id="agency_id_trigger"
                                        class="branch-input branch-dropdown-trigger @error('agency_id') branch-input--error @enderror"
                                        aria-haspopup="listbox"
                                        aria-expanded="false"
                                        data-select-trigger>
                                        <span class="branch-dropdown-text {{ $selectedAgencyObj ? '' : 'is-placeholder' }}" data-select-label>
                                            {{ $selectedAgencyObj ? $selectedAgencyObj->name : 'Pilih Agency' }}
                                        </span>
                                        <svg class="branch-dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m6 9 6 6 6-6" />
                                        </svg>
                                    </button>

                                    <div class="branch-dropdown-menu" role="listbox" aria-label="Pilih Agency" data-select-menu hidden>
                                        @if($agencies->count() > 5)
                                        <div class="branch-dropdown-search">
                                            <input type="search" placeholder="Cari nama agency..." data-select-search>
                                        </div>
                                        @endif
                                        <div class="branch-dropdown-list" data-select-list>
                                            <button
                                                type="button"
                                                role="option"
                                                class="branch-dropdown-option {{ $selectedAgencyId === '' ? 'is-selected' : '' }}"
                                                aria-selected="{{ $selectedAgencyId === '' ? 'true' : 'false' }}"
                                                data-option-value=""
                                                data-option-label="Pilih Agency">
                                                <span class="branch-dropdown-option-label">Pilih Agency</span>
                                                <span class="branch-dropdown-check" aria-hidden="true">✓</span>
                                            </button>
                                            @foreach ($agencies as $agency)
                                            @php $isPicked = $selectedAgencyId === (string) $agency->id; @endphp
                                            <button
                                                type="button"
                                                role="option"
                                                class="branch-dropdown-option {{ $isPicked ? 'is-selected' : '' }}"
                                                aria-selected="{{ $isPicked ? 'true' : 'false' }}"
                                                data-option-value="{{ $agency->id }}"
                                                data-option-label="{{ $agency->name }}">
                                                <span class="branch-dropdown-option-label">{{ $agency->name }}</span>
                                                <span class="branch-dropdown-check" aria-hidden="true">✓</span>
                                            </button>
                                            @endforeach
                                            <div class="branch-dropdown-empty" data-select-empty hidden>Agency tidak ditemukan.</div>
                                        </div>
                                    </div>
                                </div>
                                @error('agency_id')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="team_leader">Team Leader</label>
                                <input
                                    type="text"
                                    id="team_leader"
                                    name="team_leader"
                                    value="{{ old('team_leader') }}"
                                    placeholder="Nama Team Leader"
                                    class="branch-input @error('team_leader') branch-input--error @enderror">
                                @error('team_leader')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="cluster">Cluster</label>
                                <input
                                    type="text"
                                    id="cluster"
                                    name="cluster"
                                    value="{{ old('cluster') }}"
                                    placeholder="Nama Cluster"
                                    class="branch-input @error('cluster') branch-input--error @enderror">
                                @error('cluster')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="city">Kota</label>
                                <input
                                    type="text"
                                    id="city"
                                    name="city"
                                    value="{{ old('city') }}"
                                    placeholder="Nama Kota / Kabupaten"
                                    class="branch-input @error('city') branch-input--error @enderror">
                                @error('city')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="sto">STO</label>
                                <input
                                    type="text"
                                    id="sto"
                                    name="sto"
                                    value="{{ old('sto') }}"
                                    placeholder="Kode / Nama STO"
                                    class="branch-input @error('sto') branch-input--error @enderror">
                                @error('sto')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="kode_sf">Kode Sales (SF)</label>
                                <input
                                    type="text"
                                    id="kode_sf"
                                    name="kode_sf"
                                    value="{{ old('kode_sf') }}"
                                    placeholder="Masukkan Kode SF"
                                    class="branch-input @error('kode_sf') branch-input--error @enderror">
                                @error('kode_sf')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field branch-field--full">
                                <label for="nama_sf">Nama Sales (Otomatis)</label>
                                <input
                                    type="text"
                                    id="nama_sf"
                                    class="branch-input"
                                    value="Otomatis mengikuti Kode Sales"
                                    disabled
                                    readonly>
                                <p class="branch-field__hint" id="kode-sf-status">
                                    Nama Sales diisi otomatis oleh sistem berdasarkan Kode Sales saat disimpan.
                                </p>
                            </div>
                        </div>

                        <div class="wizard-footer-nav">
                            <button type="button" class="btn btn-outline" data-wizard-prev="1">
                                ← Sebelumnya
                            </button>
                            <button type="button" class="btn btn-primary" data-wizard-next="3">
                                Lanjut ke Paket &amp; Jadwal →
                            </button>
                        </div>
                    </section>
                </div>

                <div class="wizard-pane {{ $initialStep === 3 ? 'is-active' : '' }}" data-wizard-pane="3" {{ $initialStep !== 3 ? 'hidden' : '' }}>
                    <section class="branch-card show-clean-card">
                        <div class="branch-card__header create-card-head">
                            <div>
                                <h2>Paket, Biaya &amp; Jadwal Layanan</h2>
                                <p>Rincian produk langganan, biaya pasang, serta tanggal aktivasi.</p>
                            </div>
                            <span class="badge badge-neutral">Langkah 3 dari 3</span>
                        </div>

                        <div class="branch-form__grid create-fixed-grid">
                            <div class="branch-field branch-field--full">
                                <label for="paket">Paket Layanan</label>
                                <input
                                    type="text"
                                    id="paket"
                                    name="paket"
                                    value="{{ old('paket') }}"
                                    placeholder="Contoh: IndiHome 50 Mbps"
                                    class="branch-input @error('paket') branch-input--error @enderror">
                                @error('paket')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="harga_paket">Harga Paket / Bulan</label>
                                <input
                                    type="number"
                                    id="harga_paket"
                                    name="harga_paket"
                                    min="0"
                                    step="1"
                                    value="{{ old('harga_paket') }}"
                                    placeholder="0"
                                    data-currency-preview="preview-harga-paket"
                                    class="branch-input create-fixed-number @error('harga_paket') branch-input--error @enderror">
                                <p class="branch-field__hint" id="preview-harga-paket">Nominal: Rp 0</p>
                                @error('harga_paket')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="biaya_pasang">Biaya Pemasangan</label>
                                <input
                                    type="number"
                                    id="biaya_pasang"
                                    name="biaya_pasang"
                                    min="0"
                                    step="1"
                                    value="{{ old('biaya_pasang') }}"
                                    placeholder="0"
                                    data-currency-preview="preview-biaya-pasang"
                                    class="branch-input create-fixed-number @error('biaya_pasang') branch-input--error @enderror">
                                <p class="branch-field__hint" id="preview-biaya-pasang">Nominal: Rp 0</p>
                                @error('biaya_pasang')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <label for="tanggal_ps_display">Tanggal PS</label>
                                <div class="branch-date-picker" data-date-picker id="picker-tanggal-ps">
                                    <input type="hidden" id="tanggal_ps" name="tanggal_ps" value="{{ old('tanggal_ps') }}" data-date-value>
                                    <button
                                        type="button"
                                        id="tanggal_ps_display"
                                        class="branch-input branch-date-trigger @error('tanggal_ps') branch-input--error @enderror"
                                        aria-haspopup="dialog"
                                        aria-expanded="false"
                                        data-date-trigger>
                                        <span class="branch-date-text is-placeholder" data-date-label>Pilih tanggal PS</span>
                                        <svg class="branch-date-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="3" y="4" width="18" height="18" rx="3" />
                                            <path d="M16 2v4M8 2v4M3 10h18" />
                                        </svg>
                                    </button>
                                    <div class="branch-date-popover" role="dialog" aria-label="Pilih Tanggal PS" data-date-popover hidden></div>
                                </div>
                                @error('tanggal_ps')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="branch-field">
                                <div class="create-label-row">
                                    <label for="tanggal_mulai_bayar_tagihan_display">Mulai Bayar Tagihan</label>
                                    <button type="button" class="mini-copy-btn" id="btn-sync-billing-date" title="Samakan dengan Tanggal PS">
                                        Samakan Tgl PS
                                    </button>
                                </div>
                                <div class="branch-date-picker" data-date-picker id="picker-tanggal-tagihan">
                                    <input type="hidden" id="tanggal_mulai_bayar_tagihan" name="tanggal_mulai_bayar_tagihan" value="{{ old('tanggal_mulai_bayar_tagihan') }}" data-date-value>
                                    <button
                                        type="button"
                                        id="tanggal_mulai_bayar_tagihan_display"
                                        class="branch-input branch-date-trigger @error('tanggal_mulai_bayar_tagihan') branch-input--error @enderror"
                                        aria-haspopup="dialog"
                                        aria-expanded="false"
                                        data-date-trigger>
                                        <span class="branch-date-text is-placeholder" data-date-label>Pilih tanggal mulai tagihan</span>
                                        <svg class="branch-date-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="3" y="4" width="18" height="18" rx="3" />
                                            <path d="M16 2v4M8 2v4M3 10h18" />
                                        </svg>
                                    </button>
                                    <div class="branch-date-popover" role="dialog" aria-label="Pilih Tanggal Mulai Bayar Tagihan" data-date-popover hidden></div>
                                </div>
                                @error('tanggal_mulai_bayar_tagihan')
                                <p class="branch-field__error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="wizard-footer-nav">
                            <button type="button" class="btn btn-outline" data-wizard-prev="2">
                                ← Sebelumnya
                            </button>
                            <div class="branch-form__actions">
                                <a href="{{ route('branch.customers.index') }}" class="btn btn-outline">
                                    Batal
                                </a>
                                <button type="submit" class="btn btn-primary" id="btn-submit-customer">
                                    Simpan Pelanggan
                                </button>
                            </div>
                        </div>
                    </section>
                </div>
            </form>
        </div>

        <aside class="create-preview-aside" aria-label="Pratinjau ringkasan pelanggan">
            <div class="branch-card show-clean-card create-preview-card">
                <div class="branch-card__header create-card-head">
                    <div>
                        <h2>Pratinjau Data</h2>
                        <p>Ringkasan otomatis sebelum disimpan.</p>
                    </div>
                    <span class="badge badge-warning">Antrean QC</span>
                </div>

                <div class="preview-customer-banner">
                    <span class="info-tile-label">Nama Pelanggan</span>
                    <strong id="live-prev-nama">{{ old('nama_pelanggan') ?: 'Nama Pelanggan' }}</strong>
                    <span class="preview-sub-ids" id="live-prev-ids">
                        SID: {{ old('service_id') ?: '—' }} • OID: {{ old('order_id') ?: '—' }}
                    </span>
                </div>

                <div class="preview-kv-stack">
                    <div class="preview-kv-item">
                        <span>No. HP Utama</span>
                        <strong id="live-prev-hp">{{ old('no_hp_utama') ?: '—' }}</strong>
                    </div>
                    <div class="preview-kv-item">
                        <span>Agency</span>
                        <strong id="live-prev-agency">{{ $selectedAgencyObj ? $selectedAgencyObj->name : 'Belum dipilih' }}</strong>
                    </div>
                    <div class="preview-kv-item">
                        <span>Area / STO</span>
                        <strong id="live-prev-area">{{ collect([old('city'), old('sto')])->filter()->implode(' • ') ?: '—' }}</strong>
                    </div>
                    <div class="preview-kv-item">
                        <span>Kode Sales (SF)</span>
                        <strong id="live-prev-sf">{{ old('kode_sf') ?: '—' }}</strong>
                    </div>
                    <div class="preview-kv-item">
                        <span>Paket &amp; Harga</span>
                        <strong id="live-prev-paket">{{ old('paket') ?: 'Belum diisi' }}</strong>
                    </div>
                    <div class="preview-kv-item">
                        <span>Tanggal PS</span>
                        <strong id="live-prev-tgl">{{ old('tanggal_ps') ?: 'Belum dipilih' }}</strong>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const formatter = new Intl.NumberFormat('id-ID');

        const tabBtns = Array.from(document.querySelectorAll('[data-wizard-tab]'));
        const panes = Array.from(document.querySelectorAll('[data-wizard-pane]'));

        const activateStep = (stepNum) => {
            const target = String(stepNum);
            tabBtns.forEach((btn) => {
                const active = btn.dataset.wizardTab === target;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', String(active));
            });
            panes.forEach((pane) => {
                const show = pane.dataset.wizardPane === target;
                pane.hidden = !show;
                pane.classList.toggle('is-active', show);
            });
        };

        const showClientError = (input, message) => {
            const fieldWrap = input.closest('.branch-field');
            input.classList.add('branch-input--error');
            if (!fieldWrap) return;

            let errEl = fieldWrap.querySelector('[data-client-error]');
            if (!errEl) {
                errEl = document.createElement('p');
                errEl.className = 'branch-field__error';
                errEl.setAttribute('data-client-error', 'true');
                fieldWrap.appendChild(errEl);
            }
            errEl.textContent = message;
        };

        const clearClientError = (input) => {
            const fieldWrap = input.closest('.branch-field');
            input.classList.remove('branch-input--error');
            const errEl = fieldWrap?.querySelector('[data-client-error]');
            if (errEl) errEl.remove();
        };

        const validateContainerFields = (container) => {
            const requiredInputs = Array.from(container.querySelectorAll('[required]'));
            let firstInvalid = null;

            requiredInputs.forEach((input) => {
                const labelText = container.querySelector(`label[for="${input.id}"]`)?.textContent?.replace('*', '').trim() || 'Kolom ini';
                if (!input.value.trim()) {
                    showClientError(input, `${labelText} wajib diisi.`);
                    if (!firstInvalid) firstInvalid = input;
                } else {
                    clearClientError(input);
                }
            });

            if (firstInvalid) {
                firstInvalid.focus();
                return false;
            }
            return true;
        };

        document.querySelectorAll('[required]').forEach((input) => {
            input.addEventListener('input', () => {
                if (input.value.trim()) clearClientError(input);
            });
        });

        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => activateStep(btn.dataset.wizardTab));
        });

        document.querySelectorAll('[data-wizard-next]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const currentPane = btn.closest('[data-wizard-pane]');
                if (currentPane && !validateContainerFields(currentPane)) {
                    return;
                }
                activateStep(btn.dataset.wizardNext);
            });
        });

        document.querySelectorAll('[data-wizard-prev]').forEach((btn) => {
            btn.addEventListener('click', () => activateStep(btn.dataset.wizardPrev));
        });

        const namaInput = document.getElementById('nama_pelanggan');
        const sidInput = document.getElementById('service_id');
        const oidInput = document.getElementById('order_id');
        const hpInput = document.getElementById('no_hp_utama');
        const cityInput = document.getElementById('city');
        const stoInput = document.getElementById('sto');
        const kodeSfInput = document.getElementById('kode_sf');
        const paketInput = document.getElementById('paket');
        const hargaInput = document.getElementById('harga_paket');
        const alamatInput = document.getElementById('alamat_pemasangan');

        const prevNama = document.getElementById('live-prev-nama');
        const prevIds = document.getElementById('live-prev-ids');
        const prevHp = document.getElementById('live-prev-hp');
        const prevAgency = document.getElementById('live-prev-agency');
        const prevArea = document.getElementById('live-prev-area');
        const prevSf = document.getElementById('live-prev-sf');
        const prevPaket = document.getElementById('live-prev-paket');
        const prevTgl = document.getElementById('live-prev-tgl');

        const syncLivePreview = () => {
            if (prevNama && namaInput) prevNama.textContent = namaInput.value.trim() || 'Nama Pelanggan';
            if (prevIds && sidInput && oidInput) {
                const s = sidInput.value.trim() || '—';
                const o = oidInput.value.trim() || '—';
                prevIds.textContent = `SID: ${s} • OID: ${o}`;
            }
            if (prevHp && hpInput) prevHp.textContent = hpInput.value.trim() || '—';
            if (prevArea && cityInput && stoInput) {
                const parts = [cityInput.value.trim(), stoInput.value.trim()].filter(Boolean);
                prevArea.textContent = parts.length ? parts.join(' • ') : '—';
            }
            if (prevSf && kodeSfInput) prevSf.textContent = kodeSfInput.value.trim() || '—';
            if (prevPaket && paketInput) {
                const pName = paketInput.value.trim();
                const rawPrice = parseInt(hargaInput?.value || '0', 10);
                const priceText = Number.isFinite(rawPrice) && rawPrice > 0 ? ` (Rp ${formatter.format(rawPrice)})` : '';
                prevPaket.textContent = pName ? `${pName}${priceText}` : 'Belum diisi';
            }
        };

        [namaInput, sidInput, oidInput, hpInput, cityInput, stoInput, kodeSfInput, paketInput, hargaInput].forEach((el) => {
            if (el) el.addEventListener('input', syncLivePreview);
        });

        const alamatCharCount = document.getElementById('alamat-char-count');
        if (alamatInput && alamatCharCount) {
            const updateChar = () => {
                alamatCharCount.textContent = `${alamatInput.value.length} karakter`;
            };
            alamatInput.addEventListener('input', updateChar);
            updateChar();
        }

        document.querySelectorAll('[data-currency-preview]').forEach((input) => {
            const target = document.getElementById(input.dataset.currencyPreview);
            if (!target) return;

            const updatePreview = () => {
                const raw = parseInt(input.value || '0', 10);
                const safeVal = Number.isFinite(raw) && raw > 0 ? raw : 0;
                target.textContent = 'Nominal: Rp ' + formatter.format(safeVal);
                syncLivePreview();
            };

            input.addEventListener('input', updatePreview);
            updatePreview();
        });

        const kodeSfStatus = document.getElementById('kode-sf-status');
        if (kodeSfInput && kodeSfStatus) {
            const updateSfHint = () => {
                const code = kodeSfInput.value.trim();
                kodeSfStatus.textContent = code ?
                    'Kode "' + code + '" akan dicocokkan otomatis dengan data Sales cabang saat disimpan.' :
                    'Nama Sales diisi otomatis oleh sistem berdasarkan Kode Sales saat disimpan.';
            };
            kodeSfInput.addEventListener('input', updateSfHint);
            updateSfHint();
        }

        const form = document.getElementById('branch-create-form');
        const submitBtn = document.getElementById('btn-submit-customer');
        if (form && submitBtn) {
            form.addEventListener('submit', (e) => {
                const allRequired = Array.from(form.querySelectorAll('[required]'));
                let firstInvalidPane = null;
                let firstInvalidInput = null;

                allRequired.forEach((input) => {
                    const labelText = form.querySelector(`label[for="${input.id}"]`)?.textContent?.replace('*', '').trim() || 'Kolom ini';
                    if (!input.value.trim()) {
                        showClientError(input, `${labelText} wajib diisi.`);
                        if (!firstInvalidInput) {
                            firstInvalidInput = input;
                            firstInvalidPane = input.closest('[data-wizard-pane]')?.dataset.wizardPane;
                        }
                    } else {
                        clearClientError(input);
                    }
                });

                if (firstInvalidInput) {
                    e.preventDefault();
                    if (firstInvalidPane) activateStep(firstInvalidPane);
                    firstInvalidInput.focus();
                    return;
                }

                submitBtn.disabled = true;
                submitBtn.textContent = 'Menyimpan Data...';
            });
        }

        const monthNames = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        const parseIsoDate = (iso) => {
            if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null;
            const [y, m, d] = iso.split('-').map(Number);
            const dt = new Date(y, m - 1, d);
            return dt.getFullYear() === y && dt.getMonth() === m - 1 && dt.getDate() === d ? dt : null;
        };

        const toIsoDate = (dt) => {
            const y = dt.getFullYear();
            const m = String(dt.getMonth() + 1).padStart(2, '0');
            const d = String(dt.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        };

        const formatReadableDate = (dt) => `${dt.getDate()} ${monthNames[dt.getMonth()]} ${dt.getFullYear()}`;

        const allPickers = Array.from(document.querySelectorAll('[data-date-picker]'));
        const pickerControllers = {};

        const closeAllPickers = (except = null) => {
            allPickers.forEach((picker) => {
                if (picker === except) return;
                const pop = picker.querySelector('[data-date-popover]');
                const trg = picker.querySelector('[data-date-trigger]');
                if (pop) pop.hidden = true;
                if (trg) trg.setAttribute('aria-expanded', 'false');
            });
        };

        allPickers.forEach((picker) => {
            const hiddenInput = picker.querySelector('[data-date-value]');
            const trigger = picker.querySelector('[data-date-trigger]');
            const label = picker.querySelector('[data-date-label]');
            const popover = picker.querySelector('[data-date-popover]');
            if (!hiddenInput || !trigger || !label || !popover) return;

            const placeholderText = label.textContent || 'Pilih tanggal';
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            let selectedDate = parseIsoDate(hiddenInput.value);
            let viewYear = (selectedDate || today).getFullYear();
            let viewMonth = (selectedDate || today).getMonth();

            const syncLabel = () => {
                if (selectedDate) {
                    label.textContent = formatReadableDate(selectedDate);
                    label.classList.remove('is-placeholder');
                    if (hiddenInput.id === 'tanggal_ps' && prevTgl) {
                        prevTgl.textContent = formatReadableDate(selectedDate);
                    }
                } else {
                    label.textContent = placeholderText;
                    label.classList.add('is-placeholder');
                    if (hiddenInput.id === 'tanggal_ps' && prevTgl) {
                        prevTgl.textContent = 'Belum dipilih';
                    }
                }
            };

            const setDateExternal = (dt) => {
                selectedDate = dt ? new Date(dt) : null;
                hiddenInput.value = selectedDate ? toIsoDate(selectedDate) : '';
                if (selectedDate) {
                    viewYear = selectedDate.getFullYear();
                    viewMonth = selectedDate.getMonth();
                }
                syncLabel();
            };

            if (picker.id) {
                pickerControllers[picker.id] = {
                    getDate: () => selectedDate,
                    setDate: setDateExternal,
                };
            }

            const renderCalendar = () => {
                const firstDay = new Date(viewYear, viewMonth, 1).getDay();
                const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

                let daysHtml = '';
                for (let i = 0; i < firstDay; i++) {
                    daysHtml += '<span class="cal-day cal-day--empty"></span>';
                }

                for (let day = 1; day <= daysInMonth; day++) {
                    const cellDate = new Date(viewYear, viewMonth, day);
                    const isToday = cellDate.getTime() === today.getTime();
                    const isSelected = selectedDate && cellDate.getTime() === selectedDate.getTime();
                    const classes = ['cal-day'];
                    if (isToday) classes.push('is-today');
                    if (isSelected) classes.push('is-selected');

                    daysHtml += `<button type="button" class="${classes.join(' ')}" data-cal-day="${day}">${day}</button>`;
                }

                popover.innerHTML = `
                <div class="cal-header">
                    <button type="button" class="cal-nav-btn" data-cal-prev aria-label="Bulan sebelumnya">‹</button>
                    <span class="cal-title">${monthNames[viewMonth]} ${viewYear}</span>
                    <button type="button" class="cal-nav-btn" data-cal-next aria-label="Bulan berikutnya">›</button>
                </div>
                <div class="cal-weekdays">${dayNames.map((d) => `<span>${d}</span>`).join('')}</div>
                <div class="cal-grid">${daysHtml}</div>
                <div class="cal-footer">
                    <button type="button" class="cal-foot-btn" data-cal-clear>Kosongkan</button>
                    <button type="button" class="cal-foot-btn cal-foot-btn--today" data-cal-today>Hari Ini</button>
                </div>
            `;
            };

            popover.addEventListener('click', (e) => {
                e.stopPropagation();
                const target = e.target;
                if (!(target instanceof HTMLElement)) return;

                if (target.closest('[data-cal-prev]')) {
                    viewMonth--;
                    if (viewMonth < 0) {
                        viewMonth = 11;
                        viewYear--;
                    }
                    renderCalendar();
                    return;
                }
                if (target.closest('[data-cal-next]')) {
                    viewMonth++;
                    if (viewMonth > 11) {
                        viewMonth = 0;
                        viewYear++;
                    }
                    renderCalendar();
                    return;
                }
                if (target.closest('[data-cal-today]')) {
                    setDateExternal(today);
                    popover.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                    return;
                }
                if (target.closest('[data-cal-clear]')) {
                    setDateExternal(null);
                    popover.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                    return;
                }
                const dayBtn = target.closest('[data-cal-day]');
                if (dayBtn) {
                    const pickedDay = parseInt(dayBtn.getAttribute('data-cal-day') || '1', 10);
                    setDateExternal(new Date(viewYear, viewMonth, pickedDay));
                    popover.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });

            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                const willOpen = popover.hidden;
                closeAllPickers(picker);
                if (willOpen) {
                    const base = selectedDate || today;
                    viewYear = base.getFullYear();
                    viewMonth = base.getMonth();
                    renderCalendar();
                    popover.hidden = false;
                    trigger.setAttribute('aria-expanded', 'true');
                } else {
                    popover.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });

            syncLabel();
        });

        const syncBillingBtn = document.getElementById('btn-sync-billing-date');
        if (syncBillingBtn) {
            syncBillingBtn.addEventListener('click', () => {
                const psCtrl = pickerControllers['picker-tanggal-ps'];
                const billCtrl = pickerControllers['picker-tanggal-tagihan'];
                if (!psCtrl || !billCtrl) return;
                const psDate = psCtrl.getDate();
                if (psDate) {
                    billCtrl.setDate(psDate);
                    const prevText = syncBillingBtn.textContent;
                    syncBillingBtn.textContent = 'Disamakan!';
                    setTimeout(() => {
                        syncBillingBtn.textContent = prevText;
                    }, 1300);
                }
            });
        }

        const customSelects = Array.from(document.querySelectorAll('[data-custom-select]'));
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
            const searchInput = selectEl.querySelector('[data-select-search]');
            const options = Array.from(selectEl.querySelectorAll('[data-option-value]'));
            const emptyMsg = selectEl.querySelector('[data-select-empty]');

            if (!hiddenInput || !trigger || !label || !menu) return;

            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const willOpen = menu.hidden;
                closeAllPickers();
                closeAllSelects(selectEl);
                menu.hidden = !willOpen;
                trigger.setAttribute('aria-expanded', String(willOpen));
                if (willOpen && searchInput) {
                    searchInput.value = '';
                    options.forEach((opt) => (opt.hidden = false));
                    if (emptyMsg) emptyMsg.hidden = true;
                    setTimeout(() => searchInput.focus(), 10);
                }
            });

            menu.addEventListener('click', (e) => e.stopPropagation());

            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    const q = searchInput.value.trim().toLowerCase();
                    let visibleCount = 0;
                    options.forEach((opt) => {
                        const text = (opt.dataset.optionLabel || '').toLowerCase();
                        const match = text.includes(q);
                        opt.hidden = !match;
                        if (match) visibleCount++;
                    });
                    if (emptyMsg) emptyMsg.hidden = visibleCount > 0;
                });
            }

            options.forEach((opt) => {
                opt.addEventListener('click', () => {
                    const val = opt.dataset.optionValue ?? '';
                    const text = opt.dataset.optionLabel || '';

                    hiddenInput.value = val;
                    label.textContent = text;
                    label.classList.toggle('is-placeholder', val === '');

                    if (hiddenInput.id === 'agency_id' && prevAgency) {
                        prevAgency.textContent = val ? text : 'Belum dipilih';
                    }

                    options.forEach((item) => {
                        const active = item === opt;
                        item.classList.toggle('is-selected', active);
                        item.setAttribute('aria-selected', String(active));
                    });

                    menu.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                });
            });
        });

        document.addEventListener('click', () => {
            closeAllPickers();
            closeAllSelects();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeAllPickers();
                closeAllSelects();
            }
        });

        syncLivePreview();
    })();
</script>
@endpush