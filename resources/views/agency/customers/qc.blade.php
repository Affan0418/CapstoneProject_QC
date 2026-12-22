@extends('layouts.workspace')

@php
    $readOnly = (bool) ($isReadOnly ?? false);
    $pageHeading = $readOnly ? 'Detail Hasil QC' : 'Input Checklist QC';
@endphp

@section('title', $pageHeading . ' — QC Monitoring')
@section('breadcrumb', $pageHeading)

@section('content')
    @php
        use Illuminate\Support\Facades\Route;

        $user = auth()->user();
        $userRole = strtolower(trim((string) data_get($user, 'role', '')));
        $activeRoleLabel = $roleLabel ?? match ($userRole) {
            'region' => 'Region',
            'admin_branch' => 'Branch',
            default => 'Agency',
        };

        $scopeBadge = match ($userRole) {
            'region' => 'Region',
            'admin_branch' => data_get($user, 'branch.name') ? 'Branch • ' . data_get($user, 'branch.name') : 'Branch',
            default => data_get($user, 'agency.name') ?? session('agency_name') ?? 'Agency Aktif',
        };

        $cust = $customer ?? (object) [];
        $log = $qcRecord ?? (object) [];
        $callsMap = collect($callsByAttempt ?? []);
        $extraCalls = collect($legacyExtraCalls ?? []);

        $ownerNameVal = $ownerName ?? (data_get($log, 'qc_by') ? data_get($log, 'pic_qc') : null);
        $ownerRoleVal = $ownerRoleLabel ?? null;

        $cId = data_get($cust, 'id');
        $cName = trim((string) data_get($cust, 'nama_pelanggan', ''));
        $cEmail = trim((string) data_get($cust, 'email', ''));
        $cPhone = trim((string) data_get($cust, 'no_hp_utama', ''));
        $cSid = data_get($cust, 'service_id', '-');
        $cOrderId = data_get($cust, 'order_id', '-');
        $cPaket = trim((string) data_get($cust, 'paket', ''));
        $cTarif = data_get($cust, 'harga_paket');
        $cPsDate = data_get($cust, 'tanggal_ps');
        $cAlamat = trim((string) data_get($cust, 'alamat_pemasangan', ''));
        $cWilayah = collect([data_get($cust, 'cluster'), data_get($cust, 'city'), data_get($cust, 'sto')])
            ->filter(fn($v) => filled($v))
            ->implode(' • ');

        // Penanda apakah kolom data PS terisi (kolom kosong otomatis dilewati)
        $hasNama = $cName !== '';
        $hasEmail = $cEmail !== '';
        $hasNoHp = $cPhone !== '';
        $hasAlamat = $cAlamat !== '';
        $hasPaket = $cPaket !== '';

        // Tanggal & Week QC
        $rawQcDate = old('tanggal_qc', data_get($log, 'tanggal_qc') ?? now()->format('Y-m-d'));
        try {
            $parsedQcDate = \Carbon\Carbon::parse($rawQcDate);
            $qcDateVal = $parsedQcDate->format('Y-m-d');
            $weekQcVal = 'Week ' . (int) max(1, ceil($parsedQcDate->day / 7));
        } catch (\Throwable $e) {
            $qcDateVal = now()->format('Y-m-d');
            $weekQcVal = 'Week ' . (int) max(1, ceil(now()->day / 7));
        }

        // Siapkan nilai awal RNA 1 - 3
        $rnaDefaults = [];
        for ($i = 1; $i <= 3; $i++) {
            $callRow = $callsMap->get($i);
            $rawStatus = (string) old("calls.$i.status", data_get($callRow, 'status', ''));
            $rawTime = old("calls.$i.called_at");
            if ($rawTime === null && data_get($callRow, 'called_at')) {
                try {
                    $rawTime = \Carbon\Carbon::parse(data_get($callRow, 'called_at'))->format('Y-m-d\TH:i');
                } catch (\Throwable $e) {
                    $rawTime = '';
                }
            }
            $rnaDefaults[$i] = [
                'status' => $rawStatus,
                'called_at' => (string) ($rawTime ?? ''),
            ];
        }

        $callStatusOptions = [
            'connected' => 'Tersambung (Connected)',
            'no_answer' => 'Tidak Diangkat (RNA)',
            'busy' => 'Sibuk (Busy)',
            'rejected' => 'Ditolak (Rejected)',
            'invalid_number' => 'Nomor Tidak Aktif / Salah',
            'not_connected' => 'Gagal Dihubungi (Lainnya)',
        ];

        $valNama = old('validasi_nama', data_get($log, 'validasi_nama') ?? 'belum_diverifikasi');
        $valEmail = old('validasi_email', data_get($log, 'validasi_email') ?? 'belum_diverifikasi');
        $valNoHp = old('validasi_no_hp', data_get($log, 'validasi_no_hp') ?? 'belum_diverifikasi');
        $altPhoneVal = old('no_hp_alternatif', data_get($log, 'no_hp_alternatif') ?? '');
        $valAlamat = old('validasi_alamat', data_get($log, 'validasi_alamat') ?? 'belum_diverifikasi');

        $valPaket = old('validasi_paket', data_get($log, 'validasi_paket') ?? 'belum_diverifikasi');
        $valKecepatan = old('validasi_kecepatan', data_get($log, 'validasi_kecepatan') ?? 'belum_diverifikasi');

        $infoBiaya = old('info_biaya_bulanan', data_get($log, 'info_biaya_bulanan') ?? 'belum_dijelaskan');
        $infoProrata = old('info_siklus_prorata', data_get($log, 'info_siklus_prorata') ?? 'belum_dijelaskan');
        $infoNoInet = old('info_no_internet', data_get($log, 'info_no_internet') ?? 'belum_dijelaskan');

        $edu118 = old('edukasi_118', data_get($log, 'edukasi_118') ?? 'belum_dijelaskan');
        $eduMyTsel = old('edukasi_my_telkomsel', data_get($log, 'edukasi_my_telkomsel') ?? 'belum_dijelaskan');
        $eduJadwal = old('edukasi_jadwal_billing', data_get($log, 'edukasi_jadwal_billing') ?? 'belum_dijelaskan');
        $eduReseller = old('edukasi_larangan_reseller', data_get($log, 'edukasi_larangan_reseller') ?? 'belum_dijelaskan');

        $notesVal = (string) old('catatan', data_get($log, 'catatan') ?? '');

        $waDigits = preg_replace('/\D+/', '', $cPhone);
        if (str_starts_with($waDigits, '0')) {
            $waDigits = '62' . substr($waDigits, 1);
        } elseif (str_starts_with($waDigits, '8')) {
            $waDigits = '62' . $waDigits;
        }
        $waUrl = strlen($waDigits) >= 9 ? 'https://wa.me/' . $waDigits : null;

        $returnToVal = (string) old('return_to', $returnTo ?? '');
        $resolvedBackUrl = $backUrl ?? (Route::has('agency.customers.index') ? route('agency.customers.index') : url('/agency/customers'));
        $resolvedBackLabel = $backLabel ?? 'Kembali ke Daftar';
        $resolvedFormAction = $formAction ?? (($cId && Route::has('agency.customers.qc.update'))
            ? route('agency.customers.qc.update', $cId)
            : url()->current());

        // Tentukan step awal jika ada error validasi dari server
        $initialStep = 1;
        if (!$readOnly && $errors->any()) {
            $errorKeys = collect($errors->keys());
            if ($errorKeys->contains(fn($k) => in_array($k, ['tanggal_qc'], true) || str_starts_with($k, 'calls'))) {
                $initialStep = 1;
            } elseif ($errorKeys->contains(fn($k) => str_starts_with($k, 'validasi_') || $k === 'no_hp_alternatif')) {
                $initialStep = 2;
            } elseif ($errorKeys->contains(fn($k) => str_starts_with($k, 'info_'))) {
                $initialStep = 3;
            } elseif ($errorKeys->contains(fn($k) => str_starts_with($k, 'edukasi_') || $k === 'catatan')) {
                $initialStep = 4;
            }
        }
    @endphp

    <style>
        .ag-wiz-stepper.ag-qc-stepper-4 {
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        }

        @media (max-width: 900px) {
            .ag-wiz-stepper.ag-qc-stepper-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }

        .ag-qc-rna-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .ag-qc-rna-row {
            display: grid;
            grid-template-columns: 118px minmax(0, 1.2fr) minmax(0, 1fr);
            gap: 12px;
            align-items: center;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #ffffff;
            transition: opacity 0.18s ease, background 0.18s ease, border-color 0.18s ease;
        }

        .ag-qc-rna-row.is-connected {
            border-color: #86efac;
            background: #f0fdf4;
        }

        .ag-qc-rna-row.is-failed {
            border-color: #fecaca;
            background: #fef2f2;
        }

        .ag-qc-rna-row.is-locked {
            opacity: 0.58;
            background: #f8fafc;
        }

        .ag-qc-rna-tag strong {
            display: block;
            font-size: 13px;
            color: #0f172a;
        }

        .ag-qc-rna-tag span {
            display: block;
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
        }

        .ag-qc-rna-hint {
            grid-column: 1 / -1;
            font-size: 11.5px;
            color: #64748b;
            margin-top: -4px;
        }

        @media (max-width: 768px) {
            .ag-qc-rna-row {
                grid-template-columns: 1fr;
            }
        }

        .ag-qc-section-divider {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding-bottom: 8px;
            margin-top: 6px;
            border-bottom: 1px solid #e2e8f0;
        }

        .ag-qc-section-divider h3 {
            margin: 0;
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
        }

        .ag-qc-ps-val {
            display: inline-block;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            padding: 2px 8px;
            border-radius: 6px;
            margin-left: 6px;
            max-width: 100%;
            word-break: break-word;
        }

        .ag-qc-skip-box {
            padding: 10px 14px;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            font-size: 12.5px;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .ag-qc-auto-strip {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 12.5px;
            color: #334155;
        }

        .ag-qc-info-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 11px 14px;
            margin-bottom: 16px;
            border-radius: 10px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            font-size: 12.5px;
            line-height: 1.45;
        }

        .ag-qc-info-banner[hidden],
        .ag-qc-rna-hint[hidden],
        .ag-wiz-step-pane[hidden] {
            display: none !important;
        }

        .ag-qc-ro-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 16px;
            margin-bottom: 16px;
            border-radius: 12px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-size: 13px;
            line-height: 1.5;
        }

        .ag-qc-is-readonly .ag-wiz-input:disabled,
        .ag-qc-is-readonly .ag-wiz-textarea:disabled,
        .ag-qc-is-readonly .rg-select:disabled {
            background: #f8fafc;
            color: #334155;
            cursor: not-allowed;
            opacity: 0.92;
        }

        .ag-qc-is-readonly .ag-wiz-radio-pill {
            cursor: not-allowed;
            opacity: 0.55;
        }

        .ag-qc-is-readonly .ag-wiz-radio-pill:has(input:checked) {
            opacity: 1;
        }

        .badge-danger {
            background: #fee2e2;
            color: #b91c1c;
        }

        .ag-qc-field-err {
            color: #dc2626;
            font-size: 12px;
            display: block;
            margin-top: 4px;
        }

        .ag-qc-compact-radio .ag-wiz-radio-pill {
            padding: 8px 12px;
            font-size: 12.5px;
        }
    </style>

    {{-- 1. HERO BANNER --}}
    <section class="hero-banner dash-hero-refined">
        <div class="hero-content">
            <div class="hero-badge-row">
                <span class="live-dot"></span>
                <span>Checklist Validasi QC &bull; {{ $scopeBadge }}</span>
            </div>
            <h1>{{ $pageHeading }}</h1>
            @if($readOnly)
                <p>Tinjau riwayat percobaan panggilan (RNA 1&ndash;3) dan seluruh hasil verifikasi pelanggan dalam mode hanya
                    baca.</p>
            @else
                <p>Lengkapi riwayat percobaan panggilan (RNA 1&ndash;3) dan validasi 6 tahapan Customer Journey dalam 4 langkah
                    terstruktur. Status rangkuman dihitung otomatis oleh sistem.</p>
            @endif
        </div>

        <div class="hero-actions-right">
            <a href="{{ $resolvedBackUrl }}" class="ag-wiz-back-btn">
                <svg class="ag-wiz-btn-icon ag-wiz-icon-prev" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5" />
                    <polyline points="12 19 5 12 12 5" />
                </svg>
                <span>{{ $resolvedBackLabel }}</span>
            </a>
        </div>
    </section>

    @if($readOnly)
        <div class="ag-qc-ro-banner" role="status">
            <span>&#128274;</span>
            <span>
                <strong>Mode Hanya Baca (Terkunci).</strong>
                Data QC ini sudah diverifikasi oleh
                <strong>{{ $ownerNameVal ?: 'petugas atasan' }}</strong>@if($ownerRoleVal) ({{ $ownerRoleVal }})@endif
                sehingga tidak dapat diubah oleh role <strong>{{ $activeRoleLabel }}</strong>.
            </span>
        </div>
    @endif

    @if(!$readOnly && $errors->any())
        <div class="ag-wiz-error-box">
            <strong>Periksa kembali isian formulir:</strong>
            <ul style="margin: 6px 0 0 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 2. LAYOUT 2 KOLOM: KIRI WIZARD 4 LANGKAH, KANAN PRATINJAU DATA --}}
    <form method="POST" action="{{ $readOnly ? '#' : $resolvedFormAction }}"
        class="ag-wiz-layout {{ $readOnly ? 'ag-qc-is-readonly' : '' }}" id="agQcWizardForm"
        data-initial-step="{{ $initialStep }}" data-read-only="{{ $readOnly ? '1' : '0' }}"
        data-has-nama="{{ $hasNama ? '1' : '0' }}" data-has-email="{{ $hasEmail ? '1' : '0' }}"
        data-has-hp="{{ $hasNoHp ? '1' : '0' }}" data-has-alamat="{{ $hasAlamat ? '1' : '0' }}"
        data-has-paket="{{ $hasPaket ? '1' : '0' }}" @if($readOnly) onsubmit="return false;" @endif>
        @if(!$readOnly)
            @csrf
            @method('PUT')
            @if($returnToVal !== '')
                <input type="hidden" name="return_to" value="{{ $returnToVal }}">
            @endif
        @endif

        {{-- KOLOM KIRI --}}
        <div class="ag-wiz-left">
            {{-- Stepper Bar 4 Langkah --}}
            <div class="ag-wiz-stepper ag-qc-stepper-4" role="tablist" aria-label="Langkah Validasi QC">
                <button type="button"
                    class="ag-wiz-step-btn {{ $initialStep === 1 ? 'is-active' : ($initialStep > 1 ? 'is-done' : '') }}"
                    data-step-target="1">
                    <span class="ag-wiz-step-num">1</span>
                    <span>Panggilan (RNA)</span>
                </button>
                <button type="button"
                    class="ag-wiz-step-btn {{ $initialStep === 2 ? 'is-active' : ($initialStep > 2 ? 'is-done' : '') }}"
                    data-step-target="2">
                    <span class="ag-wiz-step-num">2</span>
                    <span>Data &amp; Layanan</span>
                </button>
                <button type="button"
                    class="ag-wiz-step-btn {{ $initialStep === 3 ? 'is-active' : ($initialStep > 3 ? 'is-done' : '') }}"
                    data-step-target="3">
                    <span class="ag-wiz-step-num">3</span>
                    <span>Info Tagihan</span>
                </button>
                <button type="button" class="ag-wiz-step-btn {{ $initialStep === 4 ? 'is-active' : '' }}"
                    data-step-target="4">
                    <span class="ag-wiz-step-num">4</span>
                    <span>Edukasi &amp; Tutup</span>
                </button>
            </div>

            {{-- Kartu Form Langkah Aktif --}}
            <section class="card section-card">
                <div class="card-header">
                    <div class="card-title-wrap">
                        <span class="title-accent"></span>
                        <div>
                            <h2 id="agWizCardTitle">Percobaan Panggilan (RNA 1&ndash;3) &amp; Salam Perdana</h2>
                            <p id="agWizCardSub">Catat riwayat panggilan secara berurutan. Jika sudah Tersambung, percobaan
                                berikutnya otomatis dikunci.</p>
                        </div>
                    </div>
                    <span class="badge badge-neutral" id="agWizStepPill">Langkah {{ $initialStep }} dari 4</span>
                </div>

                <div class="ag-wiz-card-body">
                    {{-- LANGKAH 1: PANGGILAN (RNA 1-3) --}}
                    <div class="ag-wiz-step-pane" data-step-pane="1" {{ $initialStep !== 1 ? 'hidden' : '' }}>
                        <div class="ag-wiz-grid-2">
                            <div class="ag-wiz-field">
                                <label class="ag-wiz-label" for="qcDateInput">Tanggal Pelaksanaan QC @if(!$readOnly)<span
                                class="ag-wiz-req">*</span>@endif</label>
                                <input type="date" id="qcDateInput" name="tanggal_qc" class="ag-wiz-input"
                                    value="{{ $qcDateVal }}" @disabled($readOnly) @required(!$readOnly)>
                                @error('tanggal_qc')
                                    <span class="ag-qc-field-err">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="ag-wiz-field">
                                <label class="ag-wiz-label" for="weekQcInput">Week QC</label>
                                <div class="ag-wiz-input-box">
                                    <input type="text" id="weekQcInput" class="ag-wiz-input" value="{{ $weekQcVal }}"
                                        readonly>
                                    <span class="ag-wiz-auto-tag">Otomatis</span>
                                </div>
                            </div>

                            <div class="ag-wiz-field ag-wiz-field--full">
                                <span class="ag-wiz-label">Riwayat Percobaan Panggilan (RNA 1&ndash;3)</span>
                                <div class="ag-qc-rna-list">
                                    @for($i = 1; $i <= 3; $i++)
                                        @php
                                            $rnaSub = match ($i) {
                                                1 => 'Call Pertama',
                                                2 => 'Follow Up 1',
                                                default => 'Follow Up 2',
                                            };
                                        @endphp
                                        <div class="ag-qc-rna-row" data-rna-row="{{ $i }}">
                                            <div class="ag-qc-rna-tag">
                                                <strong>RNA {{ $i }}</strong>
                                                <span>{{ $rnaSub }}</span>
                                            </div>
                                            <div>
                                                <select name="calls[{{ $i }}][status]" class="rg-select ag-qc-rna-status"
                                                    data-rna-index="{{ $i }}" @disabled($readOnly)>
                                                    <option value="">-- Belum dilakukan --</option>
                                                    @foreach($callStatusOptions as $optVal => $optLabel)
                                                        <option value="{{ $optVal }}" {{ $rnaDefaults[$i]['status'] === $optVal ? 'selected' : '' }}>
                                                            {{ $optLabel }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <input type="datetime-local" name="calls[{{ $i }}][called_at]"
                                                    class="ag-wiz-input ag-qc-rna-time" data-rna-index="{{ $i }}"
                                                    value="{{ $rnaDefaults[$i]['called_at'] }}"
                                                    aria-label="Waktu panggilan RNA {{ $i }}" @disabled($readOnly)>
                                            </div>
                                            <div class="ag-qc-rna-hint" data-rna-hint="{{ $i }}" hidden></div>
                                        </div>
                                    @endfor
                                </div>

                                @if($extraCalls->isNotEmpty())
                                    <small style="display:block; margin-top:8px; color:#64748b; font-size:12px;">
                                        Tercatat juga {{ $extraCalls->count() }} riwayat lama (percobaan ke-4+) yang tidak
                                        diubah dari formulir ini.
                                    </small>
                                @endif
                            </div>

                            <div class="ag-qc-auto-strip">
                                <div>
                                    <strong>Status Akhir Panggilan (Otomatis):</strong>
                                    <span style="color:#64748b; margin-left:4px;" id="autoCallDesc">Belum ada percobaan
                                        panggilan.</span>
                                </div>
                                <span class="badge badge-neutral" id="autoCallBadge">Belum Dihubungi</span>
                            </div>
                        </div>

                        <div class="ag-wiz-footer">
                            <span class="ag-wiz-required-note">
                                @if($readOnly)
                                    Mode hanya baca &mdash; terkunci setelah diverifikasi {{ $ownerRoleVal ?: 'atasan' }}.
                                @else
                                    3&times; gagal tersambung tetap berstatus <strong>In Progress</strong>.
                                @endif
                            </span>
                            <div class="ag-wiz-footer-btns">
                                @if(!$readOnly)
                                    <button type="submit" class="btn btn-outline ag-wiz-btn-nav">
                                        <span>Simpan Progres</span>
                                    </button>
                                @endif
                                <button type="button" class="btn btn-primary ag-wiz-btn-nav" data-go-step="2">
                                    <span>Lanjut ke Data &amp; Layanan</span>
                                    <svg class="ag-wiz-btn-icon ag-wiz-icon-next" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M5 12h14" />
                                        <polyline points="12 5 19 12 12 19" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- LANGKAH 2: VALIDASI DATA PELANGGAN & LAYANAN (EXPERIENCE) --}}
                    <div class="ag-wiz-step-pane" data-step-pane="2" {{ $initialStep !== 2 ? 'hidden' : '' }}>
                        <div class="ag-qc-info-banner" data-not-connected-banner hidden>
                            <span>&#9888;</span>
                            <span>Panggilan belum berstatus <strong>Tersambung</strong>. Kamu tetap bisa langsung menekan
                                <strong>Simpan Progres</strong> untuk mencatat hasil RNA 1&ndash;3 saja.</span>
                        </div>

                        <div class="ag-wiz-grid-2 ag-qc-compact-radio">
                            <div class="ag-qc-section-divider">
                                <h3>Validasi Data Pelanggan</h3>
                                <span class="badge badge-neutral" id="autoDataBadge">Belum Diverifikasi</span>
                            </div>

                            {{-- Nama Pelanggan --}}
                            <div class="ag-wiz-field ag-wiz-field--full">
                                <span class="ag-wiz-label">
                                    Nama Pelanggan
                                    <span class="ag-qc-ps-val">{{ $hasNama ? $cName : 'Kosong' }}</span>
                                </span>
                                @if($hasNama)
                                    <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_nama" value="valid" {{ $valNama === 'valid' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Valid</span>
                                        </label>
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_nama" value="perlu_dikoreksi" {{ $valNama === 'perlu_dikoreksi' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Perlu Dikoreksi</span>
                                        </label>
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_nama" value="belum_diverifikasi" {{ $valNama === 'belum_diverifikasi' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Belum Diverifikasi</span>
                                        </label>
                                    </div>
                                @else
                                    <div class="ag-qc-skip-box">
                                        <span>Nama kosong pada data PS.</span>
                                        <span class="badge badge-neutral">Otomatis dilewati</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Email --}}
                            <div class="ag-wiz-field ag-wiz-field--full">
                                <span class="ag-wiz-label">
                                    Email Pelanggan
                                    <span class="ag-qc-ps-val">{{ $hasEmail ? $cEmail : 'Kosong' }}</span>
                                </span>
                                @if($hasEmail)
                                    <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_email" value="valid" {{ $valEmail === 'valid' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Valid</span>
                                        </label>
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_email" value="perlu_dikoreksi" {{ $valEmail === 'perlu_dikoreksi' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Perlu Dikoreksi</span>
                                        </label>
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_email" value="belum_diverifikasi" {{ $valEmail === 'belum_diverifikasi' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Belum Diverifikasi</span>
                                        </label>
                                    </div>
                                @else
                                    <div class="ag-qc-skip-box">
                                        <span>Email tidak tersedia pada data PS &mdash; tidak menghalangi status Valid Customer
                                            / Complete.</span>
                                        <span class="badge badge-neutral">Otomatis dilewati</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Nomor HP Utama --}}
                            <div class="ag-wiz-field ag-wiz-field--full">
                                <span class="ag-wiz-label">
                                    Nomor HP Utama
                                    <span class="ag-qc-ps-val">{{ $hasNoHp ? $cPhone : 'Kosong' }}</span>
                                </span>
                                @if($hasNoHp)
                                    <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_no_hp" value="valid" {{ $valNoHp === 'valid' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Valid</span>
                                        </label>
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_no_hp" value="perlu_dikoreksi" {{ $valNoHp === 'perlu_dikoreksi' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Perlu Dikoreksi</span>
                                        </label>
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_no_hp" value="belum_diverifikasi" {{ $valNoHp === 'belum_diverifikasi' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Belum Diverifikasi</span>
                                        </label>
                                    </div>
                                @else
                                    <div class="ag-qc-skip-box">
                                        <span>Nomor HP utama kosong pada data PS &mdash; tidak menghalangi status
                                            Complete.</span>
                                        <span class="badge badge-neutral">Otomatis dilewati</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Nomor HP Alternatif --}}
                            <div class="ag-wiz-field ag-wiz-field--full">
                                <label class="ag-wiz-label" for="altPhoneInput">Nomor HP Alternatif (Opsional)</label>
                                <input type="text" id="altPhoneInput" name="no_hp_alternatif" class="ag-wiz-input"
                                    maxlength="255" value="{{ $altPhoneVal }}" @disabled($readOnly)
                                    placeholder="{{ $readOnly ? 'Tidak ada nomor alternatif' : 'Contoh: 0812xxxxxxxx (atau keterangan pemilik nomor)' }}">
                                @error('no_hp_alternatif')
                                    <span class="ag-qc-field-err">{{ $message }}</span>
                                @enderror
                            </div>

                            {{-- Alamat Pemasangan --}}
                            <div class="ag-wiz-field ag-wiz-field--full">
                                <span class="ag-wiz-label">
                                    Alamat Pemasangan
                                    <span
                                        class="ag-qc-ps-val">{{ $hasAlamat ? \Illuminate\Support\Str::limit($cAlamat, 90) : 'Kosong' }}</span>
                                </span>
                                @if($hasAlamat)
                                    <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_alamat" value="valid" {{ $valAlamat === 'valid' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Valid</span>
                                        </label>
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_alamat" value="perlu_dikoreksi" {{ $valAlamat === 'perlu_dikoreksi' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Perlu Dikoreksi</span>
                                        </label>
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_alamat" value="belum_diverifikasi" {{ $valAlamat === 'belum_diverifikasi' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Belum Diverifikasi</span>
                                        </label>
                                    </div>
                                @else
                                    <div class="ag-qc-skip-box">
                                        <span>Alamat kosong pada data PS &mdash; tidak menghalangi status Complete.</span>
                                        <span class="badge badge-neutral">Otomatis dilewati</span>
                                    </div>
                                @endif
                            </div>

                            <div class="ag-qc-section-divider" style="margin-top: 14px;">
                                <h3>Validasi Layanan &amp; Experience</h3>
                                <span class="badge badge-neutral" id="autoExpBadge">Belum Diverifikasi</span>
                            </div>

                            {{-- Validasi Paket --}}
                            <div class="ag-wiz-field ag-wiz-field--full">
                                <span class="ag-wiz-label">
                                    Kesesuaian Paket &amp; Tarif
                                    <span class="ag-qc-ps-val">
                                        @if($hasPaket)
                                            {{ $cPaket }}
                                            @if($cTarif)
                                                ({{ is_numeric($cTarif) ? 'Rp ' . number_format((float) $cTarif, 0, ',', '.') : $cTarif }})
                                            @endif
                                        @else
                                            Kosong
                                        @endif
                                    </span>
                                </span>
                                @if($hasPaket)
                                    <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_paket" value="sesuai" {{ $valPaket === 'sesuai' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Sesuai</span>
                                        </label>
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_paket" value="tidak_sesuai" {{ $valPaket === 'tidak_sesuai' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Tidak Sesuai</span>
                                        </label>
                                        <label class="ag-wiz-radio-pill">
                                            <input type="radio" name="validasi_paket" value="belum_diverifikasi" {{ $valPaket === 'belum_diverifikasi' ? 'checked' : '' }} @disabled($readOnly)>
                                            <span>Belum Diverifikasi</span>
                                        </label>
                                    </div>
                                @else
                                    <div class="ag-qc-skip-box">
                                        <span>Paket kosong pada data PS &mdash; tidak menghalangi status Valid Order.</span>
                                        <span class="badge badge-neutral">Otomatis dilewati</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Validasi Kecepatan --}}
                            <div class="ag-wiz-field ag-wiz-field--full">
                                <span class="ag-wiz-label">Kesesuaian Kecepatan &amp; Pengalaman Layanan</span>
                                <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="validasi_kecepatan" value="sesuai" {{ $valKecepatan === 'sesuai' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Sesuai</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="validasi_kecepatan" value="tidak_sesuai" {{ $valKecepatan === 'tidak_sesuai' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Tidak Sesuai</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="validasi_kecepatan" value="belum_diverifikasi" {{ $valKecepatan === 'belum_diverifikasi' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Belum Diverifikasi</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="ag-wiz-footer">
                            <span class="ag-wiz-required-note">Hasil Validasi Data &amp; Experience dihitung
                                otomatis.</span>
                            <div class="ag-wiz-footer-btns">
                                <button type="button" class="btn btn-outline ag-wiz-btn-nav" data-go-step="1">
                                    <svg class="ag-wiz-btn-icon ag-wiz-icon-prev" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M19 12H5" />
                                        <polyline points="12 19 5 12 12 5" />
                                    </svg>
                                    <span>Sebelumnya</span>
                                </button>
                                <button type="button" class="btn btn-primary ag-wiz-btn-nav" data-go-step="3">
                                    <span>Lanjut ke Info Tagihan</span>
                                    <svg class="ag-wiz-btn-icon ag-wiz-icon-next" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M5 12h14" />
                                        <polyline points="12 5 19 12 12 19" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- LANGKAH 3: INFO TAGIHAN & PEMAHAMAN BILLING --}}
                    <div class="ag-wiz-step-pane" data-step-pane="3" {{ $initialStep !== 3 ? 'hidden' : '' }}>
                        <div class="ag-qc-info-banner" data-not-connected-banner hidden>
                            <span>&#9888;</span>
                            <span>Panggilan belum berstatus <strong>Tersambung</strong>. Tahap ini baru perlu diisi jika
                                pelanggan sudah berhasil dihubungi.</span>
                        </div>

                        <div class="ag-wiz-grid-2 ag-qc-compact-radio">
                            <div class="ag-wiz-field ag-wiz-field--full">
                                <span class="ag-wiz-label">Informasi Biaya Bulanan &amp; PPN</span>
                                <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="info_biaya_bulanan" value="sudah_dijelaskan" {{ $infoBiaya === 'sudah_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Sudah Dijelaskan</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="info_biaya_bulanan" value="belum_dijelaskan" {{ $infoBiaya === 'belum_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Belum Dijelaskan</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="info_biaya_bulanan" value="tidak_relevan" {{ $infoBiaya === 'tidak_relevan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Tidak Relevan</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ag-wiz-field ag-wiz-field--full">
                                <span class="ag-wiz-label">Informasi Siklus Prorata &amp; Tagihan Awal</span>
                                <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="info_siklus_prorata" value="sudah_dijelaskan" {{ $infoProrata === 'sudah_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Sudah Dijelaskan</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="info_siklus_prorata" value="belum_dijelaskan" {{ $infoProrata === 'belum_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Belum Dijelaskan</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="info_siklus_prorata" value="tidak_relevan" {{ $infoProrata === 'tidak_relevan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Tidak Relevan</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ag-wiz-field ag-wiz-field--full">
                                <span class="ag-wiz-label">
                                    Informasi Nomor Internet / Service ID
                                    <span class="ag-qc-ps-val">{{ $cSid }}</span>
                                </span>
                                <div class="ag-wiz-radio-row ag-wiz-radio-row--3">
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="info_no_internet" value="sudah_dijelaskan" {{ $infoNoInet === 'sudah_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Sudah Dijelaskan</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="info_no_internet" value="belum_dijelaskan" {{ $infoNoInet === 'belum_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Belum Dijelaskan</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="info_no_internet" value="tidak_relevan" {{ $infoNoInet === 'tidak_relevan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Tidak Relevan</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ag-qc-auto-strip">
                                <div>
                                    <strong>Pemahaman Billing (Otomatis):</strong>
                                    <span style="color:#64748b; margin-left:4px;">Terhitung <em>Paham</em> jika seluruh poin
                                        sudah dijelaskan atau tidak relevan.</span>
                                </div>
                                <span class="badge badge-neutral" id="autoBillingBadge">Belum Dikonfirmasi</span>
                            </div>
                        </div>

                        <div class="ag-wiz-footer">
                            <span class="ag-wiz-required-note">Langkah 3 dari 4 &bull; Konfirmasi tagihan</span>
                            <div class="ag-wiz-footer-btns">
                                <button type="button" class="btn btn-outline ag-wiz-btn-nav" data-go-step="2">
                                    <svg class="ag-wiz-btn-icon ag-wiz-icon-prev" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M19 12H5" />
                                        <polyline points="12 19 5 12 12 5" />
                                    </svg>
                                    <span>Sebelumnya</span>
                                </button>
                                <button type="button" class="btn btn-primary ag-wiz-btn-nav" data-go-step="4">
                                    <span>Lanjut ke Edukasi &amp; Tutup</span>
                                    <svg class="ag-wiz-btn-icon ag-wiz-icon-next" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M5 12h14" />
                                        <polyline points="12 5 19 12 12 19" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- LANGKAH 4: EDUKASI, CLOSE CALL & CATATAN --}}
                    <div class="ag-wiz-step-pane" data-step-pane="4" {{ $initialStep !== 4 ? 'hidden' : '' }}>
                        <div class="ag-qc-info-banner" data-not-connected-banner hidden>
                            <span>&#9888;</span>
                            <span>Panggilan belum berstatus <strong>Tersambung</strong>. Kamu tetap dapat menulis catatan
                                tambahan lalu simpan sebagai <strong>In Progress</strong>.</span>
                        </div>

                        <div class="ag-wiz-grid-2 ag-qc-compact-radio">
                            <div class="ag-wiz-field">
                                <span class="ag-wiz-label">Edukasi Call Center 188 / 118</span>
                                <div class="ag-wiz-radio-row">
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="edukasi_118" value="sudah_dijelaskan" {{ $edu118 === 'sudah_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Sudah Dijelaskan</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="edukasi_118" value="belum_dijelaskan" {{ $edu118 === 'belum_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Belum Dijelaskan</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ag-wiz-field">
                                <span class="ag-wiz-label">Edukasi Aplikasi MyTelkomsel</span>
                                <div class="ag-wiz-radio-row">
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="edukasi_my_telkomsel" value="sudah_dijelaskan" {{ $eduMyTsel === 'sudah_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Sudah Dijelaskan</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="edukasi_my_telkomsel" value="belum_dijelaskan" {{ $eduMyTsel === 'belum_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Belum Dijelaskan</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ag-wiz-field">
                                <span class="ag-wiz-label">Edukasi Jadwal Billing &amp; Jatuh Tempo</span>
                                <div class="ag-wiz-radio-row">
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="edukasi_jadwal_billing" value="sudah_dijelaskan" {{ $eduJadwal === 'sudah_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Sudah Dijelaskan</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="edukasi_jadwal_billing" value="belum_dijelaskan" {{ $eduJadwal === 'belum_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Belum Dijelaskan</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ag-wiz-field">
                                <span class="ag-wiz-label">Edukasi Larangan Reseller</span>
                                <div class="ag-wiz-radio-row">
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="edukasi_larangan_reseller" value="sudah_dijelaskan" {{ $eduReseller === 'sudah_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Sudah Dijelaskan</span>
                                    </label>
                                    <label class="ag-wiz-radio-pill">
                                        <input type="radio" name="edukasi_larangan_reseller" value="belum_dijelaskan" {{ $eduReseller === 'belum_dijelaskan' ? 'checked' : '' }} @disabled($readOnly)>
                                        <span>Belum Dijelaskan</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ag-qc-auto-strip">
                                <div>
                                    <strong>Hasil Close Call (Otomatis):</strong>
                                    <span style="color:#64748b; margin-left:4px;" id="autoCloseCallDesc">0 dari 4 edukasi
                                        tersampaikan.</span>
                                </div>
                                <span class="badge badge-neutral" id="autoCloseCallBadge">Belum Dilakukan</span>
                            </div>

                            <div class="ag-wiz-field ag-wiz-field--full">
                                <div class="ag-wiz-label-row">
                                    <label class="ag-wiz-label" for="catatanQcArea">Catatan Tambahan / Temuan QC
                                        (Opsional)</label>
                                    <span class="ag-wiz-meta-count" id="qcNotesCharCount">{{ mb_strlen($notesVal) }} / 2000
                                        karakter</span>
                                </div>
                                <textarea id="catatanQcArea" name="catatan" class="ag-wiz-textarea" rows="3"
                                    maxlength="2000" style="resize: vertical;" @disabled($readOnly)
                                    placeholder="{{ $readOnly ? 'Tidak ada catatan tambahan.' : 'Tuliskan temuan koreksi data, keluhan pelanggan, atau keterangan panggilan jika ada...' }}">{{ $notesVal }}</textarea>
                                @error('catatan')
                                    <span class="ag-qc-field-err">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="ag-wiz-footer">
                            <span class="ag-wiz-required-note">
                                @if($readOnly)
                                    Mode hanya baca &mdash; tidak ada perubahan yang dapat disimpan.
                                @else
                                    Status akhir QC otomatis diset dari seluruh tahapan.
                                @endif
                            </span>
                            <div class="ag-wiz-footer-btns">
                                <button type="button" class="btn btn-outline ag-wiz-btn-nav" data-go-step="3">
                                    <svg class="ag-wiz-btn-icon ag-wiz-icon-prev" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M19 12H5" />
                                        <polyline points="12 19 5 12 12 5" />
                                    </svg>
                                    <span>Sebelumnya</span>
                                </button>
                                @if(!$readOnly)
                                    <button type="submit" class="btn btn-primary ag-wiz-btn-nav">
                                        <svg class="ag-wiz-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12" />
                                        </svg>
                                        <span>Simpan Hasil QC</span>
                                    </button>
                                @else
                                    <a href="{{ $resolvedBackUrl }}" class="btn btn-primary ag-wiz-btn-nav">
                                        <span>{{ $resolvedBackLabel }}</span>
                                    </a>
                                @endif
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
                        <h2>Pratinjau Hasil QC</h2>
                        <p>{{ $readOnly ? 'Ringkasan hasil verifikasi tersimpan.' : 'Terhitung otomatis sebelum disimpan.' }}
                        </p>
                    </div>
                </div>
                <span class="badge badge-warning" id="pvStatusBadge">In Progress</span>
            </div>

            <div class="ag-wiz-preview-body">
                <div class="ag-wiz-highlight-box">
                    <div class="ag-wiz-hl-top">
                        <span>Pelanggan PS &bull; {{ $cPhone ?: 'Tanpa No. HP' }}</span>
                        <strong id="pvCompletionPct">0%</strong>
                    </div>
                    <div class="ag-wiz-hl-name">{{ $cName ?: '-' }}</div>
                    <div class="ag-wiz-hl-sub">
                        SID: {{ $cSid }} &bull; OID: {{ $cOrderId }}
                    </div>
                    <div class="ag-wiz-hl-sub" style="margin-top:2px;">
                        Tgl PS: {{ $cPsDate ? \Carbon\Carbon::parse($cPsDate)->format('d M Y') : '-' }}
                        @if($cWilayah) &bull; {{ $cWilayah }} @endif
                    </div>

                    @if($cPhone)
                        <div class="ag-wiz-hl-actions">
                            <button type="button" class="ag-wiz-mini-action" id="qcCopyPhoneBtn" data-copy="{{ $cPhone }}">
                                <span>Salin No. HP</span>
                            </button>
                            @if($waUrl)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                                    class="ag-wiz-mini-action ag-wiz-mini-action--wa">
                                    <span>WhatsApp</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                @if($ownerNameVal)
                    <div class="ag-wiz-kv-row">
                        <span>Petugas QC</span>
                        <strong>{{ $ownerNameVal }}{{ $ownerRoleVal ? ' (' . $ownerRoleVal . ')' : '' }}</strong>
                    </div>
                @endif

                <div class="ag-wiz-kv-row">
                    <span>Paket &amp; Tarif</span>
                    <strong>
                        {{ $cPaket ?: '-' }}
                        @if($cTarif)
                            ({{ is_numeric($cTarif) ? 'Rp ' . number_format((float) $cTarif, 0, ',', '.') : $cTarif }})
                        @endif
                    </strong>
                </div>

                <div class="ag-wiz-kv-row">
                    <span>Tanggal &amp; Week QC</span>
                    <strong id="pvDateWeek">{{ \Carbon\Carbon::parse($qcDateVal)->format('d M Y') }}
                        ({{ $weekQcVal }})</strong>
                </div>

                <div class="ag-wiz-kv-row">
                    <span>Status Panggilan</span>
                    <strong id="pvCallStatus">Belum Dihubungi</strong>
                </div>

                <div class="ag-wiz-kv-row">
                    <span>Validasi Data</span>
                    <strong id="pvValData">Belum Diverifikasi</strong>
                </div>

                <div class="ag-wiz-kv-row">
                    <span>Validasi Experience</span>
                    <strong id="pvValExp">Belum Diverifikasi</strong>
                </div>

                <div class="ag-wiz-kv-row">
                    <span>Pemahaman Billing</span>
                    <strong id="pvBilling">Belum Dikonfirmasi</strong>
                </div>

                <div class="ag-wiz-kv-row">
                    <span>Hasil Close Call</span>
                    <strong id="pvCloseCall">Belum Dilakukan</strong>
                </div>
            </div>
        </aside>
    </form>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const STEP_META = {
                    1: {
                        title: 'Percobaan Panggilan (RNA 1–3) & Salam Perdana',
                        sub: 'Catat riwayat panggilan secara berurutan. Jika sudah Tersambung, percobaan berikutnya otomatis dikunci.'
                    },
                    2: {
                        title: 'Validasi Data Pelanggan & Layanan',
                        sub: 'Cocokkan identitas, alamat, paket, dan kecepatan. Field kosong pada data PS otomatis dilewati.'
                    },
                    3: {
                        title: 'Informasi Tagihan & Pemahaman Billing',
                        sub: 'Catat penjelasan biaya bulanan, siklus prorata, dan nomor internet pelanggan.'
                    },
                    4: {
                        title: 'Edukasi, Close Call & Catatan',
                        sub: 'Centang poin edukasi yang telah disampaikan. Hasil Close Call dan Status QC dihitung otomatis.'
                    }
                };

                const form = document.getElementById('agQcWizardForm');
                const isReadOnly = form?.dataset.readOnly === '1';
                const stepBtns = document.querySelectorAll('.ag-wiz-step-btn');
                const stepPanes = document.querySelectorAll('.ag-wiz-step-pane');
                const cardTitle = document.getElementById('agWizCardTitle');
                const cardSub = document.getElementById('agWizCardSub');
                const stepPill = document.getElementById('agWizStepPill');

                const hasNama = form?.dataset.hasNama === '1';
                const hasEmail = form?.dataset.hasEmail === '1';
                const hasHp = form?.dataset.hasHp === '1';
                const hasAlamat = form?.dataset.hasAlamat === '1';
                const hasPaket = form?.dataset.hasPaket === '1';

                function setStep(stepNum) {
                    const num = Number(stepNum);
                    stepBtns.forEach(function (btn) {
                        const target = Number(btn.dataset.stepTarget);
                        btn.classList.toggle('is-active', target === num);
                        btn.classList.toggle('is-done', target < num);
                    });
                    stepPanes.forEach(function (pane) {
                        pane.hidden = Number(pane.dataset.stepPane) !== num;
                    });
                    if (STEP_META[num]) {
                        if (cardTitle) cardTitle.textContent = STEP_META[num].title;
                        if (cardSub) cardSub.textContent = STEP_META[num].sub;
                    }
                    if (stepPill) stepPill.textContent = 'Langkah ' + num + ' dari 4';
                }

                setStep(form?.dataset.initialStep || 1);

                stepBtns.forEach(btn => btn.addEventListener('click', () => setStep(btn.dataset.stepTarget)));
                document.querySelectorAll('[data-go-step]').forEach(btn => {
                    btn.addEventListener('click', () => setStep(btn.dataset.goStep));
                });

                const dateInput = document.getElementById('qcDateInput');
                const weekInput = document.getElementById('weekQcInput');
                const notesArea = document.getElementById('catatanQcArea');
                const charCount = document.getElementById('qcNotesCharCount');

                const pvStatusBadge = document.getElementById('pvStatusBadge');
                const pvCompletionPct = document.getElementById('pvCompletionPct');
                const pvDateWeek = document.getElementById('pvDateWeek');
                const pvCallStatus = document.getElementById('pvCallStatus');
                const pvValData = document.getElementById('pvValData');
                const pvValExp = document.getElementById('pvValExp');
                const pvBilling = document.getElementById('pvBilling');
                const pvCloseCall = document.getElementById('pvCloseCall');

                const autoCallBadge = document.getElementById('autoCallBadge');
                const autoCallDesc = document.getElementById('autoCallDesc');
                const autoDataBadge = document.getElementById('autoDataBadge');
                const autoExpBadge = document.getElementById('autoExpBadge');
                const autoBillingBadge = document.getElementById('autoBillingBadge');
                const autoCloseCallBadge = document.getElementById('autoCloseCallBadge');
                const autoCloseCallDesc = document.getElementById('autoCloseCallDesc');
                const notConnectedBanners = document.querySelectorAll('[data-not-connected-banner]');

                const MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

                function pad2(n) {
                    return String(n).padStart(2, '0');
                }

                function setBadge(el, text, cls) {
                    if (!el) return;
                    el.textContent = text;
                    el.className = 'badge ' + cls;
                }

                function radioVal(name, fallback) {
                    const checked = form?.querySelector('[name="' + name + '"]:checked');
                    return checked ? checked.value : fallback;
                }

                function updateRnaLocks(changedSelect) {
                    let prevEmpty = false;
                    let connectedAt = 0;

                    for (let i = 1; i <= 3; i++) {
                        const row = form?.querySelector('[data-rna-row="' + i + '"]');
                        const sel = form?.querySelector('.ag-qc-rna-status[data-rna-index="' + i + '"]');
                        const time = form?.querySelector('.ag-qc-rna-time[data-rna-index="' + i + '"]');
                        const hint = form?.querySelector('[data-rna-hint="' + i + '"]');
                        if (!row || !sel || !time) continue;

                        const seqLocked = connectedAt > 0 || prevEmpty;
                        const effectiveDisabled = isReadOnly || seqLocked;

                        sel.disabled = effectiveDisabled;
                        time.disabled = effectiveDisabled;
                        if (typeof sel._qcSyncDisabled === 'function') {
                            sel._qcSyncDisabled();
                        }
                        row.classList.toggle('is-locked', seqLocked);

                        if (seqLocked) {
                            row.classList.remove('is-connected', 'is-failed');
                            if (hint) {
                                if (connectedAt > 0) {
                                    hint.hidden = false;
                                    hint.textContent = 'Sudah tersambung pada RNA ' + connectedAt + ' — percobaan berikutnya tidak diperlukan.';
                                } else if (!isReadOnly) {
                                    hint.hidden = false;
                                    hint.textContent = 'Isi RNA ' + (i - 1) + ' terlebih dahulu.';
                                } else {
                                    hint.hidden = true;
                                    hint.textContent = '';
                                }
                            }
                            continue;
                        }

                        if (hint) {
                            hint.hidden = true;
                            hint.textContent = '';
                        }

                        const val = sel.value || '';
                        row.classList.toggle('is-connected', val === 'connected');
                        row.classList.toggle('is-failed', val !== '' && val !== 'connected');

                        // Auto-isi timestamp saat status baru dipilih (hanya mode edit)
                        if (!isReadOnly && changedSelect === sel && val !== '' && !time.value) {
                            const now = new Date();
                            const datePart = (dateInput && dateInput.value)
                                ? dateInput.value
                                : (now.getFullYear() + '-' + pad2(now.getMonth() + 1) + '-' + pad2(now.getDate()));
                            time.value = datePart + 'T' + pad2(now.getHours()) + ':' + pad2(now.getMinutes());
                        }

                        if (val === 'connected') {
                            connectedAt = i;
                        } else if (val === '') {
                            prevEmpty = true;
                        }
                    }
                }

                function computeAndSync(changedEl) {
                    updateRnaLocks(changedEl);

                    // Tanggal & Week QC
                    if (dateInput && dateInput.value && weekInput) {
                        const parts = dateInput.value.split('-');
                        const day = parseInt(parts[2] || '1', 10);
                        const mIdx = Math.max(0, Math.min(11, parseInt(parts[1] || '1', 10) - 1));
                        const weekStr = 'Week ' + Math.max(1, Math.ceil(day / 7));
                        weekInput.value = weekStr;
                        if (pvDateWeek) {
                            pvDateWeek.textContent = day + ' ' + MONTHS_ID[mIdx] + ' ' + parts[0] + ' (' + weekStr + ')';
                        }
                    }

                    // 1. Hitung final_call_status dari RNA 1-3 aktif
                    let attempts = 0;
                    let hasConnected = false;
                    for (let i = 1; i <= 3; i++) {
                        const sel = form?.querySelector('.ag-qc-rna-status[data-rna-index="' + i + '"]');
                        if (!sel || (!isReadOnly && sel.disabled) || !sel.value) break;
                        attempts++;
                        if (sel.value === 'connected') {
                            hasConnected = true;
                            break;
                        }
                    }

                    let finalCall = 'belum_dihubungi';
                    let callText = 'Belum Dihubungi';
                    let callBadgeCls = 'badge-neutral';
                    let callDesc = 'Belum ada percobaan panggilan.';

                    if (hasConnected) {
                        finalCall = 'terhubung';
                        callText = 'Tersambung';
                        callBadgeCls = 'badge-success';
                        callDesc = 'Berhasil tersambung pada percobaan ke-' + attempts + '.';
                    } else if (attempts >= 3) {
                        finalCall = 'gagal_dihubungi';
                        callText = 'Gagal Dihubungi (3/3)';
                        callBadgeCls = 'badge-danger';
                        callDesc = 'Sudah 3× percobaan dan belum tersambung (status QC tetap In Progress).';
                    } else if (attempts > 0) {
                        finalCall = 'in_progress';
                        callText = 'In Progress (' + attempts + '/3)';
                        callBadgeCls = 'badge-warning';
                        callDesc = attempts + ' dari 3 percobaan belum tersambung.';
                    }

                    setBadge(autoCallBadge, callText, callBadgeCls);
                    if (autoCallDesc) autoCallDesc.textContent = callDesc;
                    if (pvCallStatus) pvCallStatus.textContent = callText;

                    notConnectedBanners.forEach(function (b) {
                        b.hidden = isReadOnly || (finalCall === 'terhubung');
                    });

                    // 2. Hitung hasil_validasi_data
                    const dataChecks = [];
                    if (hasNama) dataChecks.push(radioVal('validasi_nama', 'belum_diverifikasi'));
                    if (hasEmail) dataChecks.push(radioVal('validasi_email', 'belum_diverifikasi'));
                    if (hasHp) dataChecks.push(radioVal('validasi_no_hp', 'belum_diverifikasi'));
                    if (hasAlamat) dataChecks.push(radioVal('validasi_alamat', 'belum_diverifikasi'));

                    let dataStatus = 'belum_diverifikasi';
                    let dataText = 'Belum Diverifikasi';
                    let dataCls = 'badge-neutral';

                    if (dataChecks.length === 0) {
                        dataStatus = 'valid_customer';
                        dataText = 'Valid (Dilewati)';
                        dataCls = 'badge-success';
                    } else if (dataChecks.includes('perlu_dikoreksi')) {
                        dataStatus = 'data_perlu_dikoreksi';
                        dataText = 'Perlu Dikoreksi';
                        dataCls = 'badge-danger';
                    } else if (dataChecks.every(v => v === 'valid')) {
                        dataStatus = 'valid_customer';
                        dataText = 'Valid Customer';
                        dataCls = 'badge-success';
                    }

                    setBadge(autoDataBadge, dataText, dataCls);
                    if (pvValData) pvValData.textContent = dataText;

                    // 3. Hitung hasil_validasi_experience
                    const expChecks = [];
                    if (hasPaket) expChecks.push(radioVal('validasi_paket', 'belum_diverifikasi'));
                    expChecks.push(radioVal('validasi_kecepatan', 'belum_diverifikasi'));

                    let expStatus = 'belum_diverifikasi';
                    let expText = 'Belum Diverifikasi';
                    let expCls = 'badge-neutral';

                    if (expChecks.includes('tidak_sesuai')) {
                        expStatus = 'tidak_sesuai';
                        expText = 'Tidak Sesuai';
                        expCls = 'badge-danger';
                    } else if (expChecks.every(v => v === 'sesuai')) {
                        expStatus = 'valid_order';
                        expText = 'Valid Order';
                        expCls = 'badge-success';
                    }

                    setBadge(autoExpBadge, expText, expCls);
                    if (pvValExp) pvValExp.textContent = expText;

                    // 4. Hitung pemahaman_billing
                    const billChecks = [
                        radioVal('info_biaya_bulanan', 'belum_dijelaskan'),
                        radioVal('info_siklus_prorata', 'belum_dijelaskan'),
                        radioVal('info_no_internet', 'belum_dijelaskan')
                    ];
                    const billAllDone = billChecks.every(v => v === 'sudah_dijelaskan' || v === 'tidak_relevan');
                    const billAnyDone = billChecks.some(v => v === 'sudah_dijelaskan' || v === 'tidak_relevan');

                    let billStatus = 'belum_dikonfirmasi';
                    let billText = 'Belum Dikonfirmasi';
                    let billCls = 'badge-neutral';

                    if (billAllDone) {
                        billStatus = 'paham';
                        billText = 'Sudah Paham';
                        billCls = 'badge-success';
                    } else if (billAnyDone) {
                        billStatus = 'perlu_diedukasi';
                        billText = 'Perlu Diedukasi';
                        billCls = 'badge-warning';
                    }

                    setBadge(autoBillingBadge, billText, billCls);
                    if (pvBilling) pvBilling.textContent = billText;

                    // 5. Hitung hasil_close_call dari 4 edukasi
                    const eduChecks = [
                        radioVal('edukasi_118', 'belum_dijelaskan'),
                        radioVal('edukasi_my_telkomsel', 'belum_dijelaskan'),
                        radioVal('edukasi_jadwal_billing', 'belum_dijelaskan'),
                        radioVal('edukasi_larangan_reseller', 'belum_dijelaskan')
                    ];
                    const eduDone = eduChecks.filter(v => v === 'sudah_dijelaskan').length;

                    let closeStatus = 'belum_dilakukan';
                    let closeText = 'Belum Dilakukan';
                    let closeCls = 'badge-neutral';

                    if (eduDone === 4) {
                        closeStatus = 'edukasi_tersampaikan';
                        closeText = 'Edukasi Tersampaikan';
                        closeCls = 'badge-success';
                    } else if (eduDone > 0) {
                        closeStatus = 'perlu_edukasi';
                        closeText = 'Perlu Edukasi (' + eduDone + '/4)';
                        closeCls = 'badge-warning';
                    }

                    setBadge(autoCloseCallBadge, closeText, closeCls);
                    if (autoCloseCallDesc) autoCloseCallDesc.textContent = eduDone + ' dari 4 edukasi tersampaikan.';
                    if (pvCloseCall) pvCloseCall.textContent = closeText;

                    // 6. Hitung qc_status & progres persentase (5 tahap x 20%)
                    let pct = 0;
                    if (finalCall === 'terhubung') pct += 20;
                    if (dataStatus === 'valid_customer') pct += 20;
                    if (expStatus === 'valid_order') pct += 20;
                    if (billStatus === 'paham') pct += 20;
                    if (closeStatus === 'edukasi_tersampaikan') pct += 20;

                    if (pvCompletionPct) pvCompletionPct.textContent = pct + '%';

                    const isComplete = pct === 100;
                    setBadge(pvStatusBadge, isComplete ? 'Complete' : 'In Progress', isComplete ? 'badge-success' : 'badge-warning');

                    if (charCount && notesArea) {
                        charCount.textContent = notesArea.value.length + ' / 2000 karakter';
                    }
                }

                if (!isReadOnly) {
                    form?.addEventListener('change', function (e) {
                        computeAndSync(e.target);
                    });
                    form?.addEventListener('input', function (e) {
                        computeAndSync(e.target);
                    });
                    form?.addEventListener('invalid', function (e) {
                        const pane = e.target.closest('.ag-wiz-step-pane');
                        if (pane && pane.dataset.stepPane) {
                            setStep(pane.dataset.stepPane);
                        }
                    }, true);
                } else {
                    form?.addEventListener('submit', function (e) {
                        e.preventDefault();
                    });
                }

                computeAndSync(null);

                // Salin No HP
                const copyBtn = document.getElementById('qcCopyPhoneBtn');
                if (copyBtn) {
                    copyBtn.addEventListener('click', function () {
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