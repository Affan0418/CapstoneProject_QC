@extends('layouts.workspace')

@section('title', 'Import Data Pelanggan')
@section('breadcrumb', 'Import Excel')

@push('styles')
<style>
    .import-dropzone {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 2.25rem 1.5rem;
        border: 2px dashed #cbd5e1;
        border-radius: 14px;
        background: #f8fafc;
        cursor: pointer;
        transition: border-color 0.2s ease, background-color 0.2s ease;
    }

    .import-dropzone:hover,
    .import-dropzone.is-dragover {
        border-color: #e11d48;
        background: #fff1f2;
    }

    .import-dropzone input[type="file"] {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
        z-index: 2;
    }

    .import-dropzone__icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        color: #e11d48;
        border: 1px solid #fecdd3;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
        margin-bottom: 0.85rem;
    }

    .import-dropzone__icon svg {
        width: 22px;
        height: 22px;
    }

    .import-dropzone__title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.25rem;
    }

    .import-dropzone__hint {
        font-size: 0.82rem;
        color: #64748b;
        pointer-events: none;
    }

    .import-file-pill {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-top: 1rem;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    .import-file-pill.is-visible {
        display: flex;
    }

    .import-file-pill__info {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        min-width: 0;
    }

    .import-file-pill__name {
        font-size: 0.88rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .import-file-pill__size {
        font-size: 0.78rem;
        color: #15803d;
        flex-shrink: 0;
    }

    .import-header-scroll {
        width: 100%;
        overflow-x: auto;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
    }

    .import-header-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8rem;
    }

    .import-header-table th {
        background: #f8fafc;
        color: #334155;
        font-weight: 700;
        text-align: left;
        padding: 0.65rem 0.85rem;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .import-header-table td {
        padding: 0.65rem 0.85rem;
        color: #475569;
        white-space: nowrap;
    }

    .import-col-req {
        display: inline-block;
        margin-left: 0.3rem;
        padding: 0.1rem 0.4rem;
        border-radius: 999px;
        font-size: 0.66rem;
        font-weight: 700;
        background: #ffe4e6;
        color: #be123c;
    }

    .import-card-stack {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }
</style>
@endpush

@section('content')
<div class="branch-page branch-create-v2">
    <section class="hero-banner branch-create-hero">
        <div class="hero-content">
            <span class="hero-badge-row">
                <span class="live-dot" aria-hidden="true"></span>
                Import Massal PS • {{ auth()->user()->branch?->name ?? 'Branch' }}
            </span>
            <h1>Import Data Pelanggan</h1>
            <p>Unggah file Excel (.xlsx, .xls, atau .csv) berisi 18 kolom standar untuk langsung masuk ke antrean Quality Control.</p>
        </div>
        <div class="hero-actions-right">
            <a href="{{ route('branch.customers.index') }}" class="btn btn-outline">
                ← Kembali ke Daftar
            </a>
        </div>
    </section>

    @if (session('import_errors'))
    <div class="branch-alert branch-alert--error" role="alert">
        <strong>Beberapa baris dilewati karena tidak valid:</strong>
        <ul style="margin: 0.45rem 0 0 1.2rem; font-size: 0.86rem;">
            @foreach (session('import_errors') as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="create-wizard-layout">
        <div class="create-wizard-main import-card-stack">
            <section class="branch-card show-clean-card">
                <div class="branch-card__header create-card-head">
                    <div>
                        <h2>1. Template &amp; Struktur 18 Kolom</h2>
                        <p>Unduh template resmi agar urutan header pada baris pertama Excel sesuai sistem.</p>
                    </div>
                    <a href="{{ route('branch.customers.template') }}" class="btn btn-outline">
                        Download Template (.xlsx)
                    </a>
                </div>

                <div class="import-header-scroll">
                    <table class="import-header-table">
                        <thead>
                            <tr>
                                @foreach ($headers as $header)
                                <th scope="col">
                                    {{ $header }}
                                    @if (in_array($header, ['SERVICE_ID', 'ORDER_ID', 'NAMA_PELANGGAN'], true))
                                    <span class="import-col-req">Wajib</span>
                                    @endif
                                </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>122345678901</td>
                                <td>MYIR-2026XXXX</td>
                                <td>{{ auth()->user()->branch?->name ?? 'Branch' }}</td>
                                <td>Cluster A</td>
                                <td>Palembang</td>
                                <td>PLG</td>
                                <td>Nama Agency</td>
                                <td>Nama TL</td>
                                <td>SF001</td>
                                <td>Nama Sales</td>
                                <td>Budi Santoso</td>
                                <td>081234567890</td>
                                <td>Jl. Sudirman No. 10</td>
                                <td>IndiHome 50 Mbps</td>
                                <td>299000</td>
                                <td>150000</td>
                                <td>{{ now()->format('Y-m-d') }}</td>
                                <td>{{ now()->addMonth()->startOfMonth()->format('Y-m-d') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <form action="{{ route('branch.customers.import.store') }}" method="POST" enctype="multipart/form-data" class="branch-form" id="branch-import-form">
                @csrf

                <section class="branch-card show-clean-card">
                    <div class="branch-card__header create-card-head">
                        <div>
                            <h2>2. Unggah Berkas Excel</h2>
                            <p>Pilih atau seret file spreadsheet pelanggan yang sudah diisi sesuai template.</p>
                        </div>
                        <span class="badge badge-neutral">Maks. 10 MB</span>
                    </div>

                    <label class="import-dropzone" id="import-dropzone" for="excel_file">
                        <input
                            type="file"
                            id="excel_file"
                            name="file"
                            accept=".xlsx,.xls,.csv"
                            required>
                        <span class="import-dropzone__icon" aria-hidden="true">
                            <svg>
                                <use href="#icon-file"></use>
                            </svg>
                        </span>
                        <span class="import-dropzone__title">Klik untuk memilih file atau seret file Excel ke sini</span>
                        <span class="import-dropzone__hint">Format yang didukung: <strong>.xlsx</strong>, <strong>.xls</strong>, atau <strong>.csv</strong></span>
                    </label>

                    <div class="import-file-pill" id="import-file-pill" aria-live="polite">
                        <div class="import-file-pill__info">
                            <svg width="18" height="18" aria-hidden="true">
                                <use href="#icon-check"></use>
                            </svg>
                            <span class="import-file-pill__name" id="import-file-name"></span>
                            <span class="import-file-pill__size" id="import-file-size"></span>
                        </div>
                        <button type="button" class="mini-copy-btn" id="btn-reset-excel">Ganti File</button>
                    </div>

                    <div class="wizard-footer-nav">
                        <span class="create-actions-note">Kolom <span class="required">*</span> wajib terisi di setiap baris.</span>
                        <div class="branch-form__actions">
                            <a href="{{ route('branch.customers.index') }}" class="btn btn-outline">
                                Batal
                            </a>
                            <button type="submit" class="btn btn-primary" id="btn-submit-import">
                                Mulai Import Data
                            </button>
                        </div>
                    </div>
                </section>
            </form>
        </div>

        <aside class="create-preview-aside" aria-label="Ringkasan aturan import">
            <div class="branch-card show-clean-card create-preview-card">
                <div class="branch-card__header create-card-head">
                    <div>
                        <h2>Ringkasan Import</h2>
                        <p>Aturan validasi &amp; pemetaan otomatis.</p>
                    </div>
                    <span class="badge badge-warning">Antrean QC</span>
                </div>

                <div class="preview-customer-banner">
                    <span class="info-tile-label">Berkas Terpilih</span>
                    <strong id="aside-file-name">Belum ada file</strong>
                    <span class="preview-sub-ids" id="aside-file-meta">
                        Format: .xlsx / .xls / .csv
                    </span>
                </div>

                <div class="preview-kv-stack">
                    <div class="preview-kv-item">
                        <span>Cabang Tujuan</span>
                        <strong>{{ auth()->user()->branch?->name ?? 'Branch' }}</strong>
                    </div>
                    <div class="preview-kv-item">
                        <span>Kolom Wajib</span>
                        <strong>SERVICE_ID, ORDER_ID, NAMA</strong>
                    </div>
                    <div class="preview-kv-item">
                        <span>Relasi Master</span>
                        <strong>AGENCY &amp; KODE_SF Aktif</strong>
                    </div>
                    <div class="preview-kv-item">
                        <span>Status Awal QC</span>
                        <strong>Belum Dihubungi</strong>
                    </div>
                    <div class="preview-kv-item">
                        <span>Format Tanggal</span>
                        <strong>YYYY-MM-DD / DD/MM/YYYY</strong>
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
        const dropzone = document.getElementById('import-dropzone');
        const fileInput = document.getElementById('excel_file');
        const filePill = document.getElementById('import-file-pill');
        const fileNameEl = document.getElementById('import-file-name');
        const fileSizeEl = document.getElementById('import-file-size');
        const resetBtn = document.getElementById('btn-reset-excel');
        const asideName = document.getElementById('aside-file-name');
        const asideMeta = document.getElementById('aside-file-meta');
        const form = document.getElementById('branch-import-form');
        const submitBtn = document.getElementById('btn-submit-import');

        const ALLOWED_EXTENSIONS = ['xlsx', 'xls', 'csv'];
        const MAX_SIZE_BYTES = 10 * 1024 * 1024; // 10 MB

        const formatBytes = (bytes) => {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(2) + ' MB';
        };

        const syncFileState = () => {
            const file = fileInput.files && fileInput.files[0];
            if (!file) {
                filePill.classList.remove('is-visible');
                fileNameEl.textContent = '';
                fileSizeEl.textContent = '';
                if (asideName) asideName.textContent = 'Belum ada file';
                if (asideMeta) asideMeta.textContent = 'Format: .xlsx / .xls / .csv';
                return;
            }

            const sizeText = formatBytes(file.size);
            fileNameEl.textContent = file.name;
            fileSizeEl.textContent = `(${sizeText})`;
            filePill.classList.add('is-visible');

            if (asideName) asideName.textContent = file.name;
            if (asideMeta) asideMeta.textContent = `Ukuran: ${sizeText} • Siap diunggah`;
        };

        const handleSelectedFile = (file) => {
            if (!file) return;

            const ext = file.name.split('.').pop().toLowerCase();
            if (!ALLOWED_EXTENSIONS.includes(ext)) {
                alert('Format file tidak didukung. Harap gunakan file .xlsx, .xls, atau .csv.');
                fileInput.value = '';
                syncFileState();
                return;
            }

            if (file.size > MAX_SIZE_BYTES) {
                alert('Ukuran file melebihi batas maksimal 10 MB.');
                fileInput.value = '';
                syncFileState();
                return;
            }

            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            fileInput.files = dataTransfer.files;
            syncFileState();
        };

        fileInput.addEventListener('change', () => {
            if (fileInput.files && fileInput.files[0]) {
                handleSelectedFile(fileInput.files[0]);
            } else {
                syncFileState();
            }
        });

        resetBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            fileInput.value = '';
            syncFileState();
        });

        // Cegah browser membuka/mengunduh file jika user tidak sengaja drop di luar kotak
        ['dragover', 'drop'].forEach((evt) => {
            window.addEventListener(evt, (e) => {
                e.preventDefault();
            });
        });

        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'dragend'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('is-dragover');

            const droppedFiles = e.dataTransfer && e.dataTransfer.files;
            if (droppedFiles && droppedFiles.length > 0) {
                handleSelectedFile(droppedFiles[0]);
            }
        });

        form.addEventListener('submit', () => {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses Import...';
        });
    })();
</script>
@endpush