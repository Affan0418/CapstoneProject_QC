@if ($paginator->hasPages())
    @once
        <style>
            .qc-pg-wrap {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 12px;
                padding: 14px 20px;
                border-top: 1px solid #f1f5f9;
            }
            .qc-pg-info {
                font-size: 13px;
                color: #64748b;
                margin: 0;
            }
            .qc-pg-info strong {
                color: #0f172a;
                font-weight: 600;
            }
            .qc-pg-nav {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 6px;
            }
            .qc-pg-btn,
            .qc-pg-dots {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 34px;
                height: 34px;
                padding: 0 10px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 500;
                line-height: 1;
                text-decoration: none;
                box-sizing: border-box;
                transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
            }
            .qc-pg-btn {
                border: 1px solid #e2e8f0;
                background: #ffffff;
                color: #334155;
            }
            a.qc-pg-btn:hover {
                background: #fef2f2;
                border-color: #fecaca;
                color: #b91c1c;
            }
            .qc-pg-btn.is-active {
                background: #dc2626;
                border-color: #dc2626;
                color: #ffffff;
                font-weight: 600;
                cursor: default;
                box-shadow: 0 1px 2px rgba(220, 38, 38, 0.25);
            }
            .qc-pg-btn.is-disabled {
                background: #f8fafc;
                border-color: #e2e8f0;
                color: #cbd5e1;
                cursor: not-allowed;
                user-select: none;
            }
            .qc-pg-btn--nav {
                gap: 6px;
                padding: 0 12px;
                font-weight: 600;
            }
            .qc-pg-btn svg {
                width: 15px;
                height: 15px;
                flex-shrink: 0;
            }
            .qc-pg-dots {
                color: #94a3b8;
                padding: 0 4px;
                min-width: 24px;
            }
            @media (max-width: 640px) {
                .qc-pg-wrap {
                    flex-direction: column;
                    align-items: center;
                    padding: 12px 14px;
                }
                .qc-pg-nav {
                    justify-content: center;
                }
            }
        </style>
    @endonce

    <div class="qc-pg-wrap">
        <p class="qc-pg-info">
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong>&ndash;<strong>{{ $paginator->lastItem() }}</strong>
            dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong> data
        </p>

        <nav class="qc-pg-nav" role="navigation" aria-label="Navigasi Halaman">
            {{-- Tombol Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <span class="qc-pg-btn qc-pg-btn--nav is-disabled" aria-disabled="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6" />
                    </svg>
                    <span>Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="qc-pg-btn qc-pg-btn--nav">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6" />
                    </svg>
                    <span>Sebelumnya</span>
                </a>
            @endif

            {{-- Nomor Halaman --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="qc-pg-dots">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="qc-pg-btn is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="qc-pg-btn">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Tombol Berikutnya --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="qc-pg-btn qc-pg-btn--nav">
                    <span>Berikutnya</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6" />
                    </svg>
                </a>
            @else
                <span class="qc-pg-btn qc-pg-btn--nav is-disabled" aria-disabled="true">
                    <span>Berikutnya</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6" />
                    </svg>
                </span>
            @endif
        </nav>
    </div>
@endif