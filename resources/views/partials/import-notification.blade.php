@php
    $importSummary = session('import_summary');
@endphp

@if(is_array($importSummary))
    @php
        $status = $importSummary['status'] ?? 'success';
        $errorsList = is_array($importSummary['errors'] ?? null) ? $importSummary['errors'] : [];
        $totalErrors = (int) ($importSummary['total_errors'] ?? count($errorsList));
        $newSales = (int) ($importSummary['new_sales'] ?? 0);
        $newAgencies = (int) ($importSummary['new_agencies'] ?? 0);
        $totalRows = (int) ($importSummary['total_rows'] ?? 0);
        $showCustomerLink = \Illuminate\Support\Facades\Route::has('branch.customers.index')
            && !request()->routeIs('branch.customers.index');
        $showReimportLink = \Illuminate\Support\Facades\Route::has('branch.customers.import')
            && !request()->routeIs('branch.customers.import');
    @endphp

    <style>
        .imp-notif-overlay {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(15, 23, 42, 0.56);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            animation: impFadeIn 0.2s ease-out;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }

        .imp-notif-overlay.is-closing {
            animation: impFadeOut 0.16s ease-in forwards;
        }

        .imp-notif-dialog {
            width: 100%;
            max-width: 680px;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 24px 60px -12px rgba(15, 23, 42, 0.35);
            overflow: hidden;
            animation: impScaleIn 0.24s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .imp-notif-header {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 22px 24px 18px;
            border-bottom: 1px solid #f1f5f9;
        }

        .imp-notif-header.is-success {
            background: linear-gradient(135deg, #ecfdf5 0%, #f8fafc 100%);
        }

        .imp-notif-header.is-warning {
            background: linear-gradient(135deg, #fffbeb 0%, #f8fafc 100%);
        }

        .imp-notif-header.is-error {
            background: linear-gradient(135deg, #fff1f2 0%, #f8fafc 100%);
        }

        .imp-notif-icon {
            flex: 0 0 46px;
            width: 46px;
            height: 46px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .imp-notif-icon svg {
            width: 24px;
            height: 24px;
        }

        .is-success .imp-notif-icon {
            background: #dcfce7;
            color: #15803d;
        }

        .is-warning .imp-notif-icon {
            background: #fef3c7;
            color: #b45309;
        }

        .is-error .imp-notif-icon {
            background: #ffe4e6;
            color: #be123c;
        }

        .imp-notif-head-text {
            flex: 1;
            min-width: 0;
        }

        .imp-notif-title {
            margin: 0 0 4px;
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.3;
        }

        .imp-notif-subtitle {
            margin: 0;
            font-size: 13px;
            color: #475569;
            line-height: 1.5;
        }

        .imp-notif-file-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
            font-size: 11.5px;
            color: #64748b;
        }

        .imp-notif-file-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            font-weight: 600;
            color: #334155;
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .imp-notif-close {
            flex: 0 0 auto;
            width: 34px;
            height: 34px;
            border: none;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.85);
            color: #64748b;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s, color 0.15s;
        }

        .imp-notif-close:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        .imp-notif-body {
            padding: 20px 24px;
            overflow-y: auto;
            flex: 1;
        }

        .imp-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .imp-stat-card {
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        .imp-stat-card.is-green {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }

        .imp-stat-card.is-blue {
            background: #eff6ff;
            border-color: #bfdbfe;
        }

        .imp-stat-card.is-amber {
            background: #fffbeb;
            border-color: #fde68a;
        }

        .imp-stat-card.is-red {
            background: #fff1f2;
            border-color: #fecdd3;
        }

        .imp-stat-label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 4px;
        }

        .imp-stat-card.is-green .imp-stat-label { color: #166534; }
        .imp-stat-card.is-blue .imp-stat-label { color: #1e40af; }
        .imp-stat-card.is-amber .imp-stat-label { color: #92400e; }
        .imp-stat-card.is-red .imp-stat-label { color: #9f1239; }

        .imp-stat-value {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
        }

        .imp-extra-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }

        .imp-extra-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            background: #f1f5f9;
            color: #334155;
        }

        .imp-error-section {
            margin-top: 18px;
            border: 1px solid #fecdd3;
            border-radius: 14px;
            overflow: hidden;
            background: #ffffff;
        }

        .imp-error-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 14px;
            background: #fff1f2;
            border-bottom: 1px solid #fecdd3;
        }

        .imp-error-heading {
            font-size: 12.5px;
            font-weight: 700;
            color: #9f1239;
        }

        .imp-error-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .imp-error-search {
            padding: 5px 10px;
            font-size: 12px;
            font-family: inherit;
            border: 1px solid #fda4af;
            border-radius: 8px;
            background: #ffffff;
            color: #0f172a;
            width: 170px;
            outline: none;
        }

        .imp-error-search:focus {
            border-color: #e11d48;
            box-shadow: 0 0 0 2px rgba(225, 29, 72, 0.14);
        }

        .imp-btn-csv {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border: 1px solid #fecdd3;
            border-radius: 8px;
            background: #ffffff;
            color: #be123c;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
        }

        .imp-btn-csv:hover {
            background: #ffe4e6;
        }

        .imp-error-table-wrap {
            max-height: 230px;
            overflow-y: auto;
        }

        .imp-error-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .imp-error-table thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            text-align: left;
            padding: 8px 12px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .imp-error-table tbody td {
            padding: 8px 12px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: top;
            line-height: 1.45;
        }

        .imp-error-table tbody tr:last-child td {
            border-bottom: none;
        }

        .imp-row-badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 6px;
            background: #ffe4e6;
            color: #be123c;
            font-weight: 700;
            font-size: 11px;
            white-space: nowrap;
        }

        .imp-id-cell {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            color: #475569;
            white-space: nowrap;
        }

        .imp-error-note {
            padding: 8px 14px;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            font-size: 11.5px;
            color: #64748b;
        }

        .imp-notif-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 14px 24px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }

        .imp-footer-meta {
            font-size: 12px;
            color: #64748b;
        }

        .imp-footer-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .imp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 16px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: transform 0.1s, background 0.15s, border-color 0.15s;
        }

        .imp-btn:active {
            transform: translateY(1px);
        }

        .imp-btn-secondary {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }

        .imp-btn-secondary:hover {
            background: #f1f5f9;
        }

        .imp-btn-primary {
            background: #e11d48;
            color: #ffffff;
        }

        .imp-btn-primary:hover {
            background: #be123c;
        }

        @keyframes impFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes impFadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }

        @keyframes impScaleIn {
            from { opacity: 0; transform: scale(0.95) translateY(8px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        @media (max-width: 600px) {
            .imp-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .imp-notif-header,
            .imp-notif-body,
            .imp-notif-footer {
                padding-left: 16px;
                padding-right: 16px;
            }
            .imp-error-search {
                width: 100%;
            }
        }
    </style>

    <div
        class="imp-notif-overlay"
        id="importNotifOverlay"
        role="dialog"
        aria-modal="true"
        aria-labelledby="importNotifTitle"
    >
        <div class="imp-notif-dialog">
            <div class="imp-notif-header is-{{ $status }}">
                <div class="imp-notif-icon" aria-hidden="true">
                    @if($status === 'success')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <polyline points="22 4 12 14.01 9 11.01" />
                        </svg>
                    @elseif($status === 'warning')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                            <line x1="12" y1="9" x2="12" y2="13" />
                            <line x1="12" y1="17" x2="12.01" y2="17" />
                        </svg>
                    @else
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="15" y1="9" x2="9" y2="15" />
                            <line x1="9" y1="9" x2="15" y2="15" />
                        </svg>
                    @endif
                </div>

                <div class="imp-notif-head-text">
                    <h2 class="imp-notif-title" id="importNotifTitle">{{ $importSummary['title'] ?? 'Proses Import Selesai' }}</h2>
                    <p class="imp-notif-subtitle">{{ $importSummary['message'] ?? '' }}</p>
                    <div class="imp-notif-file-meta">
                        @if(!empty($importSummary['file_name']))
                            <span class="imp-notif-file-chip" title="{{ $importSummary['file_name'] }}">
                                {{ $importSummary['file_name'] }}
                            </span>
                        @endif
                        @if(!empty($importSummary['finished_at']))
                            <span>{{ $importSummary['finished_at'] }}</span>
                        @endif
                    </div>
                </div>

                <button type="button" class="imp-notif-close" id="importNotifCloseX" aria-label="Tutup notifikasi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>

            <div class="imp-notif-body">
                <div class="imp-stats-grid">
                    <div class="imp-stat-card is-green">
                        <span class="imp-stat-label">Berhasil Baru</span>
                        <span class="imp-stat-value">{{ number_format((int) ($importSummary['imported'] ?? 0), 0, ',', '.') }}</span>
                    </div>
                    <div class="imp-stat-card is-blue">
                        <span class="imp-stat-label">Diperbarui</span>
                        <span class="imp-stat-value">{{ number_format((int) ($importSummary['updated'] ?? 0), 0, ',', '.') }}</span>
                    </div>
                    <div class="imp-stat-card is-amber">
                        <span class="imp-stat-label">Duplikat / Skip</span>
                        <span class="imp-stat-value">{{ number_format((int) ($importSummary['skipped'] ?? 0), 0, ',', '.') }}</span>
                    </div>
                    <div class="imp-stat-card is-red">
                        <span class="imp-stat-label">Gagal</span>
                        <span class="imp-stat-value">{{ number_format((int) ($importSummary['failed'] ?? 0), 0, ',', '.') }}</span>
                    </div>
                </div>

                @if($newSales > 0 || $newAgencies > 0)
                    <div class="imp-extra-pills">
                        @if($newSales > 0)
                            <span class="imp-extra-pill">+{{ $newSales }} Kode SF baru terdaftar otomatis</span>
                        @endif
                        @if($newAgencies > 0)
                            <span class="imp-extra-pill">+{{ $newAgencies }} Agency baru terdaftar otomatis</span>
                        @endif
                    </div>
                @endif

                @if(!empty($errorsList))
                    <div class="imp-error-section">
                        <div class="imp-error-toolbar">
                            <span class="imp-error-heading">
                                Detail Baris Bermasalah ({{ number_format($totalErrors, 0, ',', '.') }} baris)
                            </span>
                            <div class="imp-error-actions">
                                @if(count($errorsList) >= 5)
                                    <input
                                        type="text"
                                        class="imp-error-search"
                                        id="impErrorSearch"
                                        placeholder="Cari baris / ID / alasan..."
                                        aria-label="Filter daftar error"
                                    >
                                @endif
                                <button type="button" class="imp-btn-csv" id="impDownloadErrorsBtn">
                                    Unduh CSV
                                </button>
                            </div>
                        </div>

                        <div class="imp-error-table-wrap">
                            <table class="imp-error-table">
                                <thead>
                                    <tr>
                                        <th style="width: 82px;">Baris</th>
                                        <th style="width: 155px;">Service / Order ID</th>
                                        <th>Keterangan Error</th>
                                    </tr>
                                </thead>
                                <tbody id="impErrorTableBody">
                                    @foreach($errorsList as $err)
                                        <tr>
                                            <td><span class="imp-row-badge">Baris {{ $err['row'] ?? '-' }}</span></td>
                                            <td class="imp-id-cell">
                                                <div>{{ $err['service_id'] ?? '-' }}</div>
                                                @if(($err['order_id'] ?? '-') !== '-')
                                                    <div style="color:#94a3b8;">{{ $err['order_id'] }}</div>
                                                @endif
                                            </td>
                                            <td>{{ $err['reason'] ?? 'Gagal diproses.' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if(!empty($importSummary['errors_truncated']))
                            <div class="imp-error-note">
                                Menampilkan {{ (int) ($importSummary['error_limit'] ?? 100) }} dari {{ number_format($totalErrors, 0, ',', '.') }} baris error pertama agar tampilan tetap ringan.
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="imp-notif-footer">
                <span class="imp-footer-meta">
                    Total diproses: <strong>{{ number_format($totalRows, 0, ',', '.') }}</strong> baris
                </span>
                <div class="imp-footer-buttons">
                    @if($showReimportLink && $totalErrors > 0)
                        <a href="{{ route('branch.customers.import') }}" class="imp-btn imp-btn-secondary">
                            Import Ulang
                        </a>
                    @endif
                    @if($showCustomerLink && (($importSummary['imported'] ?? 0) > 0 || ($importSummary['updated'] ?? 0) > 0))
                        <a href="{{ route('branch.customers.index') }}" class="imp-btn imp-btn-secondary">
                            Lihat Data Pelanggan
                        </a>
                    @endif
                    <button type="button" class="imp-btn imp-btn-primary" id="importNotifCloseBtn">
                        Mengerti, Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const overlay = document.getElementById('importNotifOverlay');
            if (!overlay) return;

            const closeX = document.getElementById('importNotifCloseX');
            const closeBtn = document.getElementById('importNotifCloseBtn');
            const searchInput = document.getElementById('impErrorSearch');
            const tableBody = document.getElementById('impErrorTableBody');
            const downloadBtn = document.getElementById('impDownloadErrorsBtn');

            const prevOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';

            function closeModal() {
                overlay.classList.add('is-closing');
                document.body.style.overflow = prevOverflow;
                setTimeout(() => overlay.remove(), 160);
            }

            closeX?.addEventListener('click', closeModal);
            closeBtn?.addEventListener('click', closeModal);
            overlay.addEventListener('click', function (e) {
                if (e.target === overlay) closeModal();
            });
            document.addEventListener('keydown', function onKey(e) {
                if (e.key === 'Escape' && document.body.contains(overlay)) {
                    document.removeEventListener('keydown', onKey);
                    closeModal();
                }
            });

            closeBtn?.focus();

            // Filter baris error langsung di dalam modal
            if (searchInput && tableBody) {
                const rows = Array.from(tableBody.querySelectorAll('tr'));
                searchInput.addEventListener('input', function () {
                    const q = this.value.toLowerCase().trim();
                    rows.forEach((tr) => {
                        const match = tr.textContent.toLowerCase().includes(q);
                        tr.style.display = match ? '' : 'none';
                    });
                });
            }

            // Unduh detail error sebagai file CSV (client-side, dengan UTF-8 BOM & proteksi formula Excel)
            if (downloadBtn) {
                const errorData = @json($errorsList, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

                const safeCsvCell = (val) => {
                    let s = String(val ?? '');
                    if (/^[=+\-@\t\r]/.test(s)) {
                        s = "'" + s;
                    }
                    return '"' + s.replace(/"/g, '""') + '"';
                };

                downloadBtn.addEventListener('click', function () {
                    const lines = [
                        ['BARIS', 'SERVICE_ID', 'ORDER_ID', 'KETERANGAN_ERROR'].map(safeCsvCell).join(','),
                    ];
                    errorData.forEach((item) => {
                        lines.push([
                            item.row ?? '',
                            item.service_id ?? '',
                            item.order_id ?? '',
                            item.reason ?? '',
                        ].map(safeCsvCell).join(','));
                    });

                    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'log_error_import_' + new Date().toISOString().slice(0, 10) + '.csv';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    URL.revokeObjectURL(url);
                });
            }
        })();
    </script>
@endif