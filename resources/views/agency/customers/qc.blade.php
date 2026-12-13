@extends('layouts.agency')

@section('title', 'Form Checklist QC Pelanggan')
@section('breadcrumb', 'Input Checklist Quality Control')

@section('content')
@php
$val = function (string $field, $default = '') use ($qcRecord) {
return old($field, $qcRecord->$field ?? $default);
};
@endphp

<div class="page-header-row">
    <div>
        <h1 class="page-title">Checklist Quality Control Pelanggan</h1>
        <p class="page-subtitle">Lengkapi hasil validasi data, pengalaman layanan, dan edukasi billing sesuai percakapan telepon.</p>
    </div>

    <a href="{{ route('agency.customers.index') }}" class="btn-secondary">
        &larr; Kembali ke Daftar
    </a>
</div>

@if($errors->any())
<div class="alert-error-banner" role="alert">
    <strong>Periksa kembali isian form:</strong>
    <ul>
        @foreach($errors->all() as $err)
        <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="qc-form-layout">
    {{-- Panel Informasi Pelanggan PS --}}
    <aside class="customer-profile-card">
        <div class="profile-card-badge">Data Master PS</div>
        <h2 class="profile-cust-name">{{ $customer->nama_pelanggan }}</h2>
        <p class="profile-cust-phone">{{ $customer->no_hp_utama ?? '-' }}</p>

        <dl class="profile-meta-list">
            <div>
                <dt>Service ID / Order ID</dt>
                <dd>{{ $customer->service_id ?? '-' }} / {{ $customer->order_id ?? '-' }}</dd>
            </div>
            <div>
                <dt>Paket & Harga</dt>
                <dd>
                    {{ $customer->paket ?? '-' }}
                    @if($customer->harga_paket)
                    (Rp {{ number_format((float) $customer->harga_paket, 0, ',', '.') }}/bln)
                    @endif
                </dd>
            </div>
            <div>
                <dt>Biaya Pasang (PSB)</dt>
                <dd>
                    {{ $customer->biaya_pasang !== null ? 'Rp ' . number_format((float) $customer->biaya_pasang, 0, ',', '.') : '-' }}
                </dd>
            </div>
            <div>
                <dt>Tanggal PS & Mulai Bayar</dt>
                <dd>
                    {{ $customer->tanggal_ps ? \Carbon\Carbon::parse($customer->tanggal_ps)->format('d M Y') : '-' }}
                    &bull;
                    {{ $customer->tanggal_mulai_bayar_tagihan ? \Carbon\Carbon::parse($customer->tanggal_mulai_bayar_tagihan)->format('d M Y') : '-' }}
                </dd>
            </div>
            <div>
                <dt>Sales Force (SF)</dt>
                <dd>{{ $customer->nama_sf ?: '-' }} ({{ $customer->kode_sf ?? '-' }})</dd>
            </div>
            <div>
                <dt>Wilayah / STO</dt>
                <dd>{{ $customer->city ?? '-' }} / {{ $customer->sto ?? '-' }}</dd>
            </div>
            <div>
                <dt>Alamat Pemasangan</dt>
                <dd>{{ $customer->alamat_pemasangan ?? '-' }}</dd>
            </div>
        </dl>
    </aside>

    {{-- Form Checklist QC 30 Kolom --}}
    <form method="POST" action="{{ route('agency.customers.qc.store', $customer->id) }}" class="qc-checklist-form">
        @csrf

        {{-- Bagian 1: Informasi Panggilan --}}
        <section class="form-section-card">
            <h3 class="form-section-title">1. Status Panggilan & Pelaksanaan QC</h3>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="tanggal_qc" class="form-label">Tanggal QC</label>
                    <input
                        type="date"
                        id="tanggal_qc"
                        name="tanggal_qc"
                        value="{{ $val('tanggal_qc', now()->toDateString()) }}"
                        class="form-control"
                        required>
                </div>

                <div class="form-group">
                    <label for="final_call_status" class="form-label">Status Koneksi Panggilan</label>
                    <select id="final_call_status" name="final_call_status" class="form-control" required>
                        @foreach(['Tersambung', 'Tidak Diangkat', 'Nomor Tidak Aktif', 'Diangkat Orang Lain', 'Salah Sambung'] as $opt)
                        <option value="{{ $opt }}" {{ $val('final_call_status', 'Tersambung') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        {{-- Bagian 2: Validasi Data Pelanggan --}}
        <section class="form-section-card">
            <h3 class="form-section-title">2. Validasi Data Pelanggan</h3>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="validasi_nama" class="form-label">Validasi Nama Pelanggan</label>
                    <select id="validasi_nama" name="validasi_nama" class="form-control" required>
                        @foreach(['Sesuai', 'Tidak Sesuai', 'Belum Divalidasi'] as $opt)
                        <option value="{{ $opt }}" {{ $val('validasi_nama', 'Sesuai') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="validasi_email" class="form-label">Validasi Email</label>
                    <select id="validasi_email" name="validasi_email" class="form-control" required>
                        @foreach(['Sesuai', 'Tidak Sesuai', 'Belum Divalidasi'] as $opt)
                        <option value="{{ $opt }}" {{ $val('validasi_email', 'Sesuai') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="validasi_no_hp" class="form-label">Validasi No. HP Utama</label>
                    <select id="validasi_no_hp" name="validasi_no_hp" class="form-control" required>
                        @foreach(['Sesuai', 'Tidak Sesuai', 'Belum Divalidasi'] as $opt)
                        <option value="{{ $opt }}" {{ $val('validasi_no_hp', 'Sesuai') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="no_hp_alternatif" class="form-label">No. HP Alternatif (Opsional)</label>
                    <input
                        type="text"
                        id="no_hp_alternatif"
                        name="no_hp_alternatif"
                        value="{{ $val('no_hp_alternatif') }}"
                        placeholder="08xxxxxxxxxx"
                        class="form-control">
                </div>

                <div class="form-group">
                    <label for="validasi_alamat" class="form-label">Validasi Alamat Pemasangan</label>
                    <select id="validasi_alamat" name="validasi_alamat" class="form-control" required>
                        @foreach(['Sesuai', 'Tidak Sesuai', 'Belum Divalidasi'] as $opt)
                        <option value="{{ $opt }}" {{ $val('validasi_alamat', 'Sesuai') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="hasil_validasi_data" class="form-label">Kesimpulan Validasi Data</label>
                    <select id="hasil_validasi_data" name="hasil_validasi_data" class="form-control" required>
                        @foreach(['Valid', 'Tidak Valid', 'Belum Lengkap'] as $opt)
                        <option value="{{ $opt }}" {{ $val('hasil_validasi_data', 'Valid') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        {{-- Bagian 3: Validasi Layanan & Experience --}}
        <section class="form-section-card">
            <h3 class="form-section-title">3. Validasi Paket & Product Experience</h3>
            <div class="form-grid-3">
                <div class="form-group">
                    <label for="validasi_paket" class="form-label">Kesesuaian Paket</label>
                    <select id="validasi_paket" name="validasi_paket" class="form-control" required>
                        @foreach(['Sesuai', 'Tidak Sesuai', 'Belum Divalidasi'] as $opt)
                        <option value="{{ $opt }}" {{ $val('validasi_paket', 'Sesuai') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="validasi_kecepatan" class="form-label">Kesesuaian Kecepatan</label>
                    <select id="validasi_kecepatan" name="validasi_kecepatan" class="form-control" required>
                        @foreach(['Sesuai', 'Tidak Sesuai', 'Belum Divalidasi'] as $opt)
                        <option value="{{ $opt }}" {{ $val('validasi_kecepatan', 'Sesuai') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="hasil_validasi_experience" class="form-label">Hasil Validasi Experience</label>
                    <select id="hasil_validasi_experience" name="hasil_validasi_experience" class="form-control" required>
                        @foreach(['Sesuai Penawaran', 'Tidak Sesuai Penawaran', 'Kendala Jaringan'] as $opt)
                        <option value="{{ $opt }}" {{ $val('hasil_validasi_experience', 'Sesuai Penawaran') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        {{-- Bagian 4: Informasi & Pemahaman Billing --}}
        <section class="form-section-card">
            <h3 class="form-section-title">4. Verifikasi & Pemahaman Billing</h3>
            <div class="form-grid-3">
                <div class="form-group">
                    <label for="info_biaya_bulanan" class="form-label">Info Biaya Bulanan</label>
                    <select id="info_biaya_bulanan" name="info_biaya_bulanan" class="form-control" required>
                        @foreach(['Sudah Dijelaskan', 'Belum Dijelaskan'] as $opt)
                        <option value="{{ $opt }}" {{ $val('info_biaya_bulanan', 'Sudah Dijelaskan') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="info_siklus_prorata" class="form-label">Info Siklus Prorata</label>
                    <select id="info_siklus_prorata" name="info_siklus_prorata" class="form-control" required>
                        @foreach(['Sudah Dijelaskan', 'Belum Dijelaskan'] as $opt)
                        <option value="{{ $opt }}" {{ $val('info_siklus_prorata', 'Sudah Dijelaskan') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="info_no_internet" class="form-label">Info Nomor Internet</label>
                    <select id="info_no_internet" name="info_no_internet" class="form-control" required>
                        @foreach(['Sudah Dijelaskan', 'Belum Dijelaskan'] as $opt)
                        <option value="{{ $opt }}" {{ $val('info_no_internet', 'Sudah Dijelaskan') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-top: 14px;">
                <label class="form-label">Tingkat Pemahaman Billing Pelanggan</label>
                <div class="radio-card-group">
                    <label class="radio-card">
                        <input type="radio" name="pemahaman_billing" value="Paham" {{ $val('pemahaman_billing', 'Paham') === 'Paham' ? 'checked' : '' }} required>
                        <span>
                            <strong>Paham</strong>
                            <small>Pelanggan memahami besaran tagihan, prorata, dan jadwal bayar</small>
                        </span>
                    </label>
                    <label class="radio-card">
                        <input type="radio" name="pemahaman_billing" value="Perlu Diedukasi" {{ $val('pemahaman_billing') === 'Perlu Diedukasi' ? 'checked' : '' }} required>
                        <span>
                            <strong>Perlu Diedukasi</strong>
                            <small>Pelanggan sempat bingung terkait tagihan sehingga perlu tindak lanjut SF</small>
                        </span>
                    </label>
                </div>
            </div>
        </section>

        {{-- Bagian 5: Edukasi Standar & Penutupan --}}
        <section class="form-section-card">
            <h3 class="form-section-title">5. Edukasi Pelanggan & Hasil Akhir QC</h3>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="edukasi_118" class="form-label">Edukasi Call Center 118 / 188</label>
                    <select id="edukasi_118" name="edukasi_118" class="form-control" required>
                        @foreach(['Sudah Diedukasi', 'Belum Diedukasi'] as $opt)
                        <option value="{{ $opt }}" {{ $val('edukasi_118', 'Sudah Diedukasi') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="edukasi_my_telkomsel" class="form-label">Edukasi Aplikasi MyTelkomsel</label>
                    <select id="edukasi_my_telkomsel" name="edukasi_my_telkomsel" class="form-control" required>
                        @foreach(['Sudah Diedukasi', 'Belum Diedukasi'] as $opt)
                        <option value="{{ $opt }}" {{ $val('edukasi_my_telkomsel', 'Sudah Diedukasi') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="edukasi_jadwal_billing" class="form-label">Edukasi Jadwal Pembayaran Tagihan</label>
                    <select id="edukasi_jadwal_billing" name="edukasi_jadwal_billing" class="form-control" required>
                        @foreach(['Sudah Diedukasi', 'Belum Diedukasi'] as $opt)
                        <option value="{{ $opt }}" {{ $val('edukasi_jadwal_billing', 'Sudah Diedukasi') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="edukasi_larangan_reseller" class="form-label">Edukasi Larangan Reseller / RT-RW Net</label>
                    <select id="edukasi_larangan_reseller" name="edukasi_larangan_reseller" class="form-control" required>
                        @foreach(['Sudah Diedukasi', 'Belum Diedukasi'] as $opt)
                        <option value="{{ $opt }}" {{ $val('edukasi_larangan_reseller', 'Sudah Diedukasi') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="hasil_close_call" class="form-label">Hasil Close Call</label>
                    <select id="hasil_close_call" name="hasil_close_call" class="form-control" required>
                        @foreach(['Selesai & Paham', 'Follow Up Ulang', 'Komplain / Eskalasi', 'Tidak Terhubung'] as $opt)
                        <option value="{{ $opt }}" {{ $val('hasil_close_call', 'Selesai & Paham') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="qc_status" class="form-label">Status Final QC</label>
                    <select id="qc_status" name="qc_status" class="form-control" required>
                        <option value="Sudah QC" {{ $val('qc_status', 'Sudah QC') === 'Sudah QC' ? 'selected' : '' }}>Sudah QC</option>
                        <option value="Belum QC" {{ $val('qc_status') === 'Belum QC' ? 'selected' : '' }}>Belum QC (Masih Antrean Follow Up)</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-top: 14px;">
                <label for="catatan" class="form-label">Catatan Tambahan Panggilan (Opsional)</label>
                <textarea
                    id="catatan"
                    name="catatan"
                    rows="3"
                    class="form-control"
                    placeholder="Tuliskan catatan hasil verifikasi, kendala pelanggan, atau poin edukasi...">{{ $val('catatan') }}</textarea>
            </div>

            <div class="form-actions-bar">
                <a href="{{ route('agency.dashboard') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary-red">Simpan Hasil Checklist QC</button>
            </div>
        </section>
    </form>
</div>
@endsection