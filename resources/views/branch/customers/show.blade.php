@extends('layouts.workspace')

@section('title', 'Detail Pelanggan')
@section('breadcrumb', 'Detail Pelanggan')

@section('content')
    @php
        $qc = $customer->qcRecord;
        $qcStatusRaw = strtolower(trim((string) ($qc?->qc_status ?? '')));
        $callStatusRaw = strtolower(trim((string) ($qc?->final_call_status ?? '')));
        $isDone = in_array($qcStatusRaw, ['complete', 'selesai', 'done', 'sudah_qc', 'sudah qc'], true);

        if ($isDone) {
            $statusLabel = 'QC Complete';
            $statusClass = 'badge-success';
            $stepStage = 3;
        } elseif ($callStatusRaw !== '' && $callStatusRaw !== 'belum_dihubungi') {
            $statusLabel = 'In Progress';
            $statusClass = 'badge-warning';
            $stepStage = 2;
        } else {
            $statusLabel = 'Belum QC';
            $statusClass = 'badge-neutral';
            $stepStage = 1;
        }

        $callLabel = match ($callStatusRaw) {
            'terhubung', 'connected' => 'Tersambung',
            'in_progress' => 'In Progress',
            'gagal_dihubungi', 'not_connected' => 'Gagal Dihubungi',
            'belum_dihubungi', '' => 'Belum Dihubungi',
            default => ucwords(str_replace('_', ' ', $callStatusRaw)),
        };

        $ownerRole = strtolower(trim((string) ($qc?->qcByUser?->role ?? '')));
        $ownerRoleLabel = match ($ownerRole) {
            'region' => 'Region',
            'admin_branch' => 'Branch',
            'agency' => 'Agency',
            default => null,
        };
        $qcByName = $qc?->qcByUser?->name ?? '—';
        $isLockedByRegion = $ownerRole === 'region';
        $hasQcActivity = ! empty($qc?->qc_by)
            || $isDone
            || ($callStatusRaw !== '' && $callStatusRaw !== 'belum_dihubungi');

        if ($isLockedByRegion) {
            $qcBtnLabel = 'Lihat QC';
            $qcBtnClass = 'btn-outline';
        } elseif ($hasQcActivity) {
            $qcBtnLabel = 'Edit QC';
            $qcBtnClass = 'btn-primary';
        } else {
            $qcBtnLabel = 'Input QC';
            $qcBtnClass = 'btn-primary';
        }

        $qcUrl = \Illuminate\Support\Facades\Route::has('branch.customers.qc.edit')
            ? route('branch.customers.qc.edit', ['customer' => $customer->id, 'return_to' => request()->fullUrl()])
            : null;

        $qcCalls = collect($qc?->calls ?? [])->sortBy('attempt_no')->values();

        $callAttemptBadge = function (?string $status): array {
            $s = strtolower(trim((string) $status));
            return match ($s) {
                'connected', 'terhubung' => ['text' => 'Tersambung', 'class' => 'badge-success'],
                'no_answer' => ['text' => 'Tidak Diangkat (RNA)', 'class' => 'badge-warning'],
                'busy' => ['text' => 'Sibuk (Busy)', 'class' => 'badge-warning'],
                'rejected' => ['text' => 'Ditolak (Rejected)', 'class' => 'badge-danger'],
                'invalid_number' => ['text' => 'Nomor Tidak Aktif / Salah', 'class' => 'badge-danger'],
                'not_connected', 'gagal_dihubungi' => ['text' => 'Gagal Dihubungi', 'class' => 'badge-danger'],
                default => ['text' => $s !== '' ? ucwords(str_replace('_', ' ', $s)) : 'Belum Dicatat', 'class' => 'badge-neutral'],
            };
        };

        $formatWaUrl = function (?string $phone): ?string {
            if (!$phone)
                return null;
            $digits = preg_replace('/\D+/', '', $phone);
            if (!$digits)
                return null;
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            } elseif (str_starts_with($digits, '8')) {
                $digits = '62' . $digits;
            }
            return strlen($digits) >= 9 ? 'https://wa.me/' . $digits : null;
        };

        $waPrimaryUrl = $formatWaUrl($customer->no_hp_utama);
        $waAltUrl = $formatWaUrl($qc?->no_hp_alternatif);

        $formatCheck = function ($val, bool $isSkipped = false): array {
            if ($isSkipped) {
                return ['text' => 'Otomatis Dilewati', 'class' => 'badge-neutral', 'state' => 'skipped'];
            }
            if ($val === null || trim((string) $val) === '') {
                return ['text' => 'Belum Dinilai', 'class' => 'badge-neutral', 'state' => 'pending'];
            }
            if (is_bool($val) || in_array((string) $val, ['1', '0'], true)) {
                $ok = filter_var($val, FILTER_VALIDATE_BOOLEAN);
                return $ok
                    ? ['text' => 'Sesuai / Ya', 'class' => 'badge-success', 'state' => 'passed']
                    : ['text' => 'Tidak / Belum', 'class' => 'badge-warning', 'state' => 'attention'];
            }

            $normalized = strtolower(trim((string) $val));

            if ($normalized === 'tidak_relevan') {
                return ['text' => 'Tidak Relevan', 'class' => 'badge-neutral', 'state' => 'skipped'];
            }
            if (in_array($normalized, ['belum_diverifikasi', 'belum_dikonfirmasi', 'belum_dijelaskan', 'belum_dilakukan'], true)) {
                return [
                    'text' => ucwords(str_replace('_', ' ', $normalized)),
                    'class' => 'badge-neutral',
                    'state' => 'pending',
                ];
            }
            if (in_array($normalized, ['valid', 'valid_customer', 'sesuai', 'valid_order', 'ya', 'paham', 'sudah', 'sudah_dijelaskan', 'edukasi_tersampaikan', 'ok', 'complete', 'closed', 'berhasil'], true)) {
                return [
                    'text' => ucwords(str_replace('_', ' ', $normalized)),
                    'class' => 'badge-success',
                    'state' => 'passed',
                ];
            }
            if (in_array($normalized, ['perlu_dikoreksi', 'data_perlu_dikoreksi', 'tidak_sesuai'], true)) {
                return [
                    'text' => ucwords(str_replace('_', ' ', $normalized)),
                    'class' => 'badge-danger',
                    'state' => 'attention',
                ];
            }

            return [
                'text' => ucwords(str_replace('_', ' ', $normalized)),
                'class' => 'badge-warning',
                'state' => 'attention',
            ];
        };

        $hasNama = filled(trim((string) ($customer->nama_pelanggan ?? '')));
        $hasEmail = filled(trim((string) ($customer->email ?? '')));
        $hasNoHp = filled(trim((string) ($customer->no_hp_utama ?? '')));
        $hasAlamat = filled(trim((string) ($customer->alamat_pemasangan ?? '')));
        $hasPaket = filled(trim((string) ($customer->paket ?? '')));

        $qcPillars = [
            [
                'label' => 'Hasil Validasi Data',
                'sub' => 'Nama, Email, No. HP & Alamat',
                'parsed' => $formatCheck($qc?->hasil_validasi_data),
            ],
            [
                'label' => 'Validasi Experience',
                'sub' => 'Kesesuaian Paket & Kecepatan',
                'parsed' => $formatCheck($qc?->hasil_validasi_experience),
            ],
            [
                'label' => 'Pemahaman Billing',
                'sub' => 'Biaya Bulanan, Prorata & No. Internet',
                'parsed' => $formatCheck($qc?->pemahaman_billing),
            ],
            [
                'label' => 'Hasil Close Call',
                'sub' => 'Kesimpulan Akhir Panggilan QC',
                'parsed' => $formatCheck($qc?->hasil_close_call),
            ],
        ];

        $qcDetailGroups = [
            [
                'title' => 'Rincian Validasi Identitas & Alamat',
                'items' => [
                    ['label' => 'Validasi Nama', 'value' => $qc?->validasi_nama, 'skip' => !$hasNama],
                    ['label' => 'Validasi Email', 'value' => $qc?->validasi_email, 'skip' => !$hasEmail],
                    ['label' => 'Validasi No. HP', 'value' => $qc?->validasi_no_hp, 'skip' => !$hasNoHp],
                    ['label' => 'Validasi Alamat', 'value' => $qc?->validasi_alamat, 'skip' => !$hasAlamat],
                ],
            ],
            [
                'title' => 'Rincian Validasi Paket & Layanan',
                'items' => [
                    ['label' => 'Validasi Paket', 'value' => $qc?->validasi_paket, 'skip' => !$hasPaket],
                    ['label' => 'Validasi Kecepatan', 'value' => $qc?->validasi_kecepatan, 'skip' => false],
                ],
            ],
            [
                'title' => 'Rincian Informasi Billing',
                'items' => [
                    ['label' => 'Info Biaya Bulanan', 'value' => $qc?->info_biaya_bulanan, 'skip' => false],
                    ['label' => 'Info Siklus Prorata', 'value' => $qc?->info_siklus_prorata, 'skip' => false],
                    ['label' => 'Info No. Internet', 'value' => $qc?->info_no_internet, 'skip' => false],
                ],
            ],
            [
                'title' => 'Rincian Edukasi Pelanggan',
                'items' => [
                    ['label' => 'Edukasi 188 / 118', 'value' => $qc?->edukasi_118, 'skip' => false],
                    ['label' => 'Edukasi MyTelkomsel', 'value' => $qc?->edukasi_my_telkomsel, 'skip' => false],
                    ['label' => 'Edukasi Jadwal Billing', 'value' => $qc?->edukasi_jadwal_billing, 'skip' => false],
                    ['label' => 'Edukasi Larangan Reseller', 'value' => $qc?->edukasi_larangan_reseller, 'skip' => false],
                ],
            ],
        ];

        $totalQcItems = 0;
        $passedQcItems = 0;
        foreach ($qcDetailGroups as &$group) {
            $groupPassed = 0;
            $groupApplicable = 0;
            foreach ($group['items'] as &$item) {
                $parsed = $formatCheck($item['value'], (bool) $item['skip']);
                $item['parsed'] = $parsed;
                if ($parsed['state'] !== 'skipped') {
                    $totalQcItems++;
                    $groupApplicable++;
                    if ($parsed['state'] === 'passed') {
                        $passedQcItems++;
                        $groupPassed++;
                    }
                }
            }
            $group['passed_count'] = $groupPassed;
            $group['total_count'] = $groupApplicable;
        }
        unset($group, $item);

        $qcPercent = $totalQcItems > 0 ? (int) round(($passedQcItems / $totalQcItems) * 100) : 0;
    @endphp

    <style>
        .badge-danger {
            background: #fee2e2;
            color: #b91c1c;
        }

        .show-hero-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .qc-calls-section {
            margin-bottom: 18px;
            padding: 14px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #f8fafc;
        }

        .qc-calls-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }

        .qc-calls-head h3 {
            margin: 0;
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
        }

        .qc-calls-head p {
            margin: 2px 0 0;
            font-size: 12px;
            color: #64748b;
        }

        .qc-calls-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .qc-call-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 12px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            flex-wrap: wrap;
        }

        .qc-call-left strong {
            font-size: 13px;
            color: #0f172a;
        }

        .qc-call-left span {
            font-size: 12px;
            color: #64748b;
            margin-left: 8px;
        }

        .qc-call-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            color: #64748b;
        }
    </style>

    <div class="branch-page branch-show-v2 branch-show-v3">
        <section class="hero-banner branch-create-hero">
            <div class="hero-content">
                <span class="hero-badge-row">
                    <span class="live-dot" aria-hidden="true"></span>
                    Profil Pelanggan PS • {{ $customer->branch?->name ?? 'Branch' }}
                </span>
                <h1>{{ $customer->nama_pelanggan }}</h1>
                <div class="show-hero-chips">
                    <button type="button" class="copy-chip" data-copy-text="{{ $customer->service_id }}"
                        title="Salin Service ID">
                        <span>SID: <strong>{{ $customer->service_id }}</strong></span>
                        <span class="copy-chip-tag" data-copy-feedback>Salin</span>
                    </button>
                    <button type="button" class="copy-chip" data-copy-text="{{ $customer->order_id }}"
                        title="Salin Order ID">
                        <span>OID: <strong>{{ $customer->order_id }}</strong></span>
                        <span class="copy-chip-tag" data-copy-feedback>Salin</span>
                    </button>
                    <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                </div>
            </div>
            <div class="hero-actions-right show-hero-actions">
                @if ($qcUrl)
                    <a href="{{ $qcUrl }}" class="btn {{ $qcBtnClass }}">
                        {{ $qcBtnLabel }}
                    </a>
                @endif
                <a href="{{ route('branch.customers.index') }}" class="btn btn-outline">
                    ← Kembali ke Daftar
                </a>
            </div>
        </section>

        @if (session('success'))
            <div class="branch-alert branch-alert--success" role="status">
                <strong>Berhasil.</strong> {{ session('success') }}
            </div>
        @endif

        <section class="card show-stepper-card" aria-label="Progres tahapan Quality Control">
            <div class="show-stepper">
                <div class="stepper-node {{ $stepStage >= 1 ? 'is-done' : '' }}">
                    <span class="stepper-dot">1</span>
                    <div>
                        <strong>Terdaftar PS</strong>
                        <span>{{ $customer->tanggal_ps ? $customer->tanggal_ps->format('d M Y') : 'Tanggal PS belum diisi' }}</span>
                    </div>
                </div>
                <div class="stepper-line {{ $stepStage >= 2 ? 'is-done' : '' }}"></div>
                <div class="stepper-node {{ $stepStage >= 2 ? 'is-done' : '' }} {{ $stepStage === 2 ? 'is-current' : '' }}">
                    <span class="stepper-dot">2</span>
                    <div>
                        <strong>Proses Panggilan QC</strong>
                        <span>Status: {{ $callLabel }}</span>
                    </div>
                </div>
                <div class="stepper-line {{ $stepStage >= 3 ? 'is-done' : '' }}"></div>
                <div class="stepper-node {{ $stepStage >= 3 ? 'is-done is-current' : '' }}">
                    <span class="stepper-dot">3</span>
                    <div>
                        <strong>Verifikasi QC Selesai</strong>
                        <span>
                            @if ($stepStage >= 3)
                                {{ $qc?->tanggal_qc ? \Illuminate\Support\Carbon::parse($qc->tanggal_qc)->format('d M Y') : 'Selesai diverifikasi' }}
                            @else
                                Menunggu penyelesaian
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section class="show-glance-strip" aria-label="Ringkasan cepat pelanggan">
            <div class="show-glance-card">
                <span class="show-glance-label">Paket &amp; Biaya</span>
                <strong class="show-glance-val">{{ $customer->paket ?: 'Paket belum diisi' }}</strong>
                <span class="show-glance-sub">Rp {{ number_format((float) ($customer->harga_paket ?? 0), 0, ',', '.') }} /
                    bulan</span>
            </div>
            <div class="show-glance-card">
                <span class="show-glance-label">Kontak Utama</span>
                <strong class="show-glance-val">{{ $customer->no_hp_utama ?: 'Belum diisi' }}</strong>
                <span class="show-glance-sub">{{ $customer->email ?: 'Email belum diisi' }}</span>
            </div>
            <div class="show-glance-card">
                <span class="show-glance-label">Agency &amp; Area</span>
                <strong class="show-glance-val">{{ $customer->agency?->name ?? 'Belum ditentukan' }}</strong>
                <span
                    class="show-glance-sub">{{ collect([$customer->city, $customer->sto])->filter()->implode(' • ') ?: 'Area belum diisi' }}</span>
            </div>
            <div class="show-glance-card">
                <span class="show-glance-label">Sales Force (SF)</span>
                <strong class="show-glance-val">{{ $customer->nama_sf ?: ($customer->kode_sf ?: 'Belum diisi') }}</strong>
                <span
                    class="show-glance-sub">{{ $customer->nama_sf && $customer->kode_sf ? 'Kode: ' . $customer->kode_sf : 'Mitra sales cabang' }}</span>
            </div>
        </section>

        <div class="show-tabs-bar" role="tablist" aria-label="Kategori detail pelanggan">
            <button type="button" role="tab" class="show-tab-btn is-active" aria-selected="true"
                data-tab-target="tab-kontak">
                1. Kontak &amp; Alamat
            </button>
            <button type="button" role="tab" class="show-tab-btn" aria-selected="false" data-tab-target="tab-paket">
                2. Wilayah, Sales &amp; Paket
            </button>
            <button type="button" role="tab" class="show-tab-btn" aria-selected="false" data-tab-target="tab-qc">
                3. Hasil Quality Control
                <span class="show-tab-pill">{{ $passedQcItems }}/{{ $totalQcItems }}</span>
            </button>
        </div>

        <section class="show-tab-panel is-active" id="tab-kontak" role="tabpanel">
            <div class="show-spacious-grid">
                <div class="branch-card show-clean-card">
                    <div class="branch-card__header create-card-head">
                        <div>
                            <h2>Kontak Pelanggan</h2>
                            <p>Nomor telepon aktif dan email untuk kebutuhan komunikasi layanan.</p>
                        </div>
                        <span class="badge badge-neutral">Verifikasi Kontak</span>
                    </div>

                    <div class="show-contact-stack">
                        <div class="contact-action-card">
                            <div class="contact-action-main">
                                <span class="info-tile-label">No. HP Utama</span>
                                <strong>{{ $customer->no_hp_utama ?: 'Belum diisi' }}</strong>
                            </div>
                            @if ($customer->no_hp_utama)
                                <div class="contact-action-btns">
                                    <button type="button" class="mini-copy-btn" data-copy-text="{{ $customer->no_hp_utama }}">
                                        <span data-copy-feedback>Salin</span>
                                    </button>
                                    @if ($waPrimaryUrl)
                                        <a href="{{ $waPrimaryUrl }}" target="_blank" rel="noopener noreferrer" class="mini-wa-btn"
                                            title="Buka chat WhatsApp">
                                            WhatsApp
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="contact-action-card">
                            <div class="contact-action-main">
                                <span class="info-tile-label">No. HP Alternatif (Temuan QC)</span>
                                <strong>{{ $qc?->no_hp_alternatif ?: 'Tidak ada nomor alternatif' }}</strong>
                            </div>
                            @if ($qc?->no_hp_alternatif)
                                <div class="contact-action-btns">
                                    <button type="button" class="mini-copy-btn" data-copy-text="{{ $qc->no_hp_alternatif }}">
                                        <span data-copy-feedback>Salin</span>
                                    </button>
                                    @if ($waAltUrl)
                                        <a href="{{ $waAltUrl }}" target="_blank" rel="noopener noreferrer" class="mini-wa-btn"
                                            title="Buka chat WhatsApp">
                                            WhatsApp
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="contact-action-card">
                            <div class="contact-action-main">
                                <span class="info-tile-label">Alamat Email</span>
                                <strong>{{ $customer->email ?: 'Belum diisi' }}</strong>
                            </div>
                            @if ($customer->email)
                                <div class="contact-action-btns">
                                    <button type="button" class="mini-copy-btn" data-copy-text="{{ $customer->email }}">
                                        <span data-copy-feedback>Salin</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="branch-card show-clean-card">
                    <div class="branch-card__header create-card-head">
                        <div>
                            <h2>Lokasi Pemasangan &amp; Riwayat</h2>
                            <p>Alamat instalasi perangkat dan jejak pencatatan data di sistem.</p>
                        </div>
                        <span class="badge badge-neutral">Instalasi</span>
                    </div>

                    <div class="show-address-box">
                        <div class="show-address-head">
                            <span class="info-tile-label">Alamat Lengkap Pemasangan</span>
                            @if ($customer->alamat_pemasangan)
                                <button type="button" class="mini-copy-btn" data-copy-text="{{ $customer->alamat_pemasangan }}">
                                    <span data-copy-feedback>Salin Alamat</span>
                                </button>
                            @endif
                        </div>
                        <p>{{ $customer->alamat_pemasangan ?: 'Alamat pemasangan belum dilengkapi.' }}</p>
                    </div>

                    <div class="show-meta-inline">
                        <div>
                            <span>Diinput Oleh</span>
                            <strong>{{ $customer->created_by ?: 'Sistem' }}</strong>
                            <small>{{ $customer->created_at?->format('d M Y, H:i') ?? '—' }}</small>
                        </div>
                        <div>
                            <span>Pembaruan Terakhir</span>
                            <strong>{{ $customer->updated_by ?: 'Sistem' }}</strong>
                            <small>{{ $customer->updated_at?->format('d M Y, H:i') ?? '—' }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="show-tab-panel" id="tab-paket" role="tabpanel" hidden>
            <div class="show-spacious-grid">
                <div class="branch-card show-clean-card">
                    <div class="branch-card__header create-card-head">
                        <div>
                            <h2>Wilayah &amp; Tim Penugasan</h2>
                            <p>Agency pelaksana, area STO, dan Sales Force (SF).</p>
                        </div>
                        <span class="badge badge-neutral">Operasional</span>
                    </div>

                    <div class="show-info-tiles">
                        <div class="info-tile">
                            <span class="info-tile-label">Agency Pelaksana</span>
                            <strong>{{ $customer->agency?->name ?? 'Belum ditentukan' }}</strong>
                        </div>
                        <div class="info-tile">
                            <span class="info-tile-label">Team Leader</span>
                            <strong>{{ $customer->team_leader ?: '—' }}</strong>
                        </div>
                        <div class="info-tile">
                            <span class="info-tile-label">Kota / Cluster</span>
                            <strong>{{ collect([$customer->city, $customer->cluster])->filter()->implode(' • ') ?: '—' }}</strong>
                        </div>
                        <div class="info-tile">
                            <span class="info-tile-label">STO</span>
                            <strong>{{ $customer->sto ?: '—' }}</strong>
                        </div>
                        <div class="info-tile info-tile--full">
                            <span class="info-tile-label">Sales Force (SF)</span>
                            <strong>
                                @if ($customer->nama_sf)
                                    {{ $customer->nama_sf }} ({{ $customer->kode_sf }})
                                @else
                                    {{ $customer->kode_sf ?: 'Belum diisi' }}
                                @endif
                            </strong>
                        </div>
                    </div>
                </div>

                <div class="branch-card show-clean-card">
                    <div class="branch-card__header create-card-head">
                        <div>
                            <h2>Paket &amp; Jadwal Tagihan</h2>
                            <p>Rincian produk langganan serta tanggal mulai penagihan.</p>
                        </div>
                        <span class="badge badge-neutral">Billing</span>
                    </div>

                    <div class="show-package-highlight">
                        <span class="info-tile-label">Paket Berlangganan</span>
                        <h3>{{ $customer->paket ?: 'Paket belum diisi' }}</h3>
                        <div class="show-price-row">
                            <div>
                                <span>Harga Paket / Bulan</span>
                                <strong>Rp {{ number_format((float) ($customer->harga_paket ?? 0), 0, ',', '.') }}</strong>
                            </div>
                            <div>
                                <span>Biaya Pemasangan</span>
                                <strong>Rp {{ number_format((float) ($customer->biaya_pasang ?? 0), 0, ',', '.') }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="show-info-tiles">
                        <div class="info-tile">
                            <span class="info-tile-label">Tanggal PS</span>
                            <strong>{{ $customer->tanggal_ps ? $customer->tanggal_ps->format('d M Y') : '—' }}</strong>
                        </div>
                        <div class="info-tile">
                            <span class="info-tile-label">Mulai Bayar Tagihan</span>
                            <strong>{{ $customer->tanggal_mulai_bayar_tagihan ? $customer->tanggal_mulai_bayar_tagihan->format('d M Y') : '—' }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="show-tab-panel" id="tab-qc" role="tabpanel" hidden>
            <div class="branch-card show-clean-card">
                <div class="branch-card__header create-card-head">
                    <div>
                        <h2>Ringkasan Hasil Quality Control</h2>
                        <p>
                            @if ($isLockedByRegion)
                                Terkunci (read-only) — sudah diverifikasi oleh tim <strong>Region</strong>.
                            @elseif ($qc?->qc_by)
                                Terakhir diisi oleh <strong>{{ $qcByName }}</strong>{{ $ownerRoleLabel ? ' (' . $ownerRoleLabel . ')' : '' }}.
                            @else
                                Belum ada petugas QC yang mengisi data ini.
                            @endif
                        </p>
                    </div>
                    <div class="show-hero-actions">
                        <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        @if ($qcUrl)
                            <a href="{{ $qcUrl }}" class="btn btn-sm {{ $qcBtnClass }}">{{ $qcBtnLabel }}</a>
                        @endif
                    </div>
                </div>

                <div class="qc-overview-banner">
                    <div class="qc-progress-block">
                        <div class="qc-progress-head">
                            <span>Kelengkapan Rincian Verifikasi &amp; Edukasi</span>
                            <strong>{{ $passedQcItems }} dari {{ $totalQcItems }} item aktif ({{ $qcPercent }}%)</strong>
                        </div>
                        <div class="qc-progress-track">
                            <div class="qc-progress-fill" style="width: {{ $qcPercent }}%;"></div>
                        </div>
                    </div>

                    <div class="qc-officer-pills">
                        <div><span>PIC QC</span><strong>{{ $qc?->pic_qc ?: '—' }}</strong></div>
                        <div>
                            <span>QC By</span>
                            <strong>{{ $qcByName }}{{ $ownerRoleLabel ? ' (' . $ownerRoleLabel . ')' : '' }}</strong>
                        </div>
                        <div><span>Tanggal
                                QC</span><strong>{{ $qc?->tanggal_qc ? \Illuminate\Support\Carbon::parse($qc->tanggal_qc)->format('d M Y') : '—' }}</strong>
                        </div>
                    </div>
                </div>

                <div class="qc-pillars-grid" aria-label="4 Pilar Hasil Quality Control">
                    @foreach ($qcPillars as $pillar)
                        <div class="qc-pillar-card">
                            <div class="qc-pillar-top">
                                <span class="qc-pillar-label">{{ $pillar['label'] }}</span>
                                <span class="badge {{ $pillar['parsed']['class'] }}">{{ $pillar['parsed']['text'] }}</span>
                            </div>
                            <span class="qc-pillar-sub">{{ $pillar['sub'] }}</span>
                        </div>
                    @endforeach
                </div>

                {{-- Riwayat Percobaan Panggilan (RNA 1-3+) --}}
                <div class="qc-calls-section" aria-label="Riwayat percobaan panggilan QC">
                    <div class="qc-calls-head">
                        <div>
                            <h3>Riwayat Percobaan Panggilan (RNA)</h3>
                            <p>Rekam jejak upaya outbound call yang dicatat petugas Quality Control.</p>
                        </div>
                        <span class="badge badge-neutral">{{ $qcCalls->count() }} Percobaan</span>
                    </div>

                    @if ($qcCalls->isNotEmpty())
                        <div class="qc-calls-list">
                            @foreach ($qcCalls as $call)
                                @php
                                    $attemptMeta = $callAttemptBadge($call->status);
                                    $calledAtLabel = $call->called_at
                                        ? \Illuminate\Support\Carbon::parse($call->called_at)->format('d M Y, H:i')
                                        : 'Waktu belum dicatat';
                                @endphp
                                <div class="qc-call-row">
                                    <div class="qc-call-left">
                                        <strong>RNA {{ $call->attempt_no }}</strong>
                                        <span>{{ $calledAtLabel }}</span>
                                    </div>
                                    <div class="qc-call-meta">
                                        @if ($call->updated_by)
                                            <span>Oleh: {{ $call->updated_by }}</span>
                                        @endif
                                        <span class="badge {{ $attemptMeta['class'] }}">{{ $attemptMeta['text'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p style="margin: 0; font-size: 12.5px; color: #64748b;">Belum ada riwayat percobaan panggilan tercatat.
                        </p>
                    @endif
                </div>

                <div class="qc-accordion-section">
                    <div class="qc-accordion-toolbar">
                        <div>
                            <h3>Rincian Checklist Verifikasi &amp; Edukasi</h3>
                            <p>Field kosong pada data PS dan item tidak relevan otomatis dikecualikan dari hitungan.</p>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline" id="qc-toggle-all-btn" data-expanded="false">
                            Buka Semua Rincian
                        </button>
                    </div>

                    <div class="qc-accordion-list" id="qc-accordion-list">
                        @foreach ($qcDetailGroups as $group)
                            <details class="qc-accordion-item">
                                <summary class="qc-accordion-summary">
                                    <div class="qc-accordion-title-wrap">
                                        <svg class="qc-accordion-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m9 18 6-6-6-6" />
                                        </svg>
                                        <span>{{ $group['title'] }}</span>
                                    </div>
                                    <span
                                        class="qc-accordion-score {{ $group['total_count'] === 0 || $group['passed_count'] === $group['total_count'] ? 'is-complete' : '' }}">
                                        @if ($group['total_count'] === 0)
                                            Dilewati
                                        @else
                                            {{ $group['passed_count'] }}/{{ $group['total_count'] }} Sesuai
                                        @endif
                                    </span>
                                </summary>
                                <div class="qc-accordion-body">
                                    @foreach ($group['items'] as $item)
                                        <div class="qc-check-item">
                                            <span class="qc-check-label">{{ $item['label'] }}</span>
                                            <span class="badge {{ $item['parsed']['class'] }}">{{ $item['parsed']['text'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        @endforeach
                    </div>
                </div>

                <div class="show-qc-note">
                    <span class="show-qc-note-title">Catatan Petugas QC</span>
                    <p>{{ $qc?->catatan ?: 'Belum ada catatan tambahan dari petugas Quality Control.' }}</p>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tabButtons = Array.from(document.querySelectorAll('[data-tab-target]'));
            const tabPanels = Array.from(document.querySelectorAll('.show-tab-panel'));

            tabButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetId = btn.dataset.tabTarget;
                    tabButtons.forEach((b) => {
                        const active = b === btn;
                        b.classList.toggle('is-active', active);
                        b.setAttribute('aria-selected', String(active));
                    });
                    tabPanels.forEach((panel) => {
                        const show = panel.id === targetId;
                        panel.hidden = !show;
                        panel.classList.toggle('is-active', show);
                    });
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
                            const prev = feedback.textContent;
                            feedback.textContent = 'Tersalin!';
                            btn.classList.add('is-copied');
                            setTimeout(() => {
                                feedback.textContent = prev;
                                btn.classList.remove('is-copied');
                            }, 1500);
                        }
                    } catch (_) { }
                });
            });

            const toggleAllBtn = document.getElementById('qc-toggle-all-btn');
            const accordionItems = Array.from(document.querySelectorAll('#qc-accordion-list .qc-accordion-item'));

            if (toggleAllBtn && accordionItems.length > 0) {
                const syncToggleLabel = () => {
                    const allOpen = accordionItems.every((el) => el.open);
                    toggleAllBtn.dataset.expanded = String(allOpen);
                    toggleAllBtn.textContent = allOpen ? 'Tutup Semua Rincian' : 'Buka Semua Rincian';
                };

                toggleAllBtn.addEventListener('click', () => {
                    const willOpen = toggleAllBtn.dataset.expanded !== 'true';
                    accordionItems.forEach((el) => {
                        el.open = willOpen;
                    });
                    syncToggleLabel();
                });

                accordionItems.forEach((el) => {
                    el.addEventListener('toggle', syncToggleLabel);
                });
            }
        });
    </script>
@endpush