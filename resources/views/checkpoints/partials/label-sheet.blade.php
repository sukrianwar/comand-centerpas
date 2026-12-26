<style>
    .label-sheet {
        max-width: 210mm;
    }

    .label-card {
        display: flex;
        flex-direction: column;
    }

    .label-card .qr-code {
        display: block;
        width: 180px;
        height: 180px;
        object-fit: contain;
    }

    .qr-box {
        min-height: 180px;
    }

    .label-name {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .page-break {
        display: none;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm;
        }

        html,
        body {
            height: auto !important;
            overflow: visible !important;
            background: #ffffff !important;
        }

        body {
            display: block !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body > div {
            display: block !important;
            height: auto !important;
            margin: 0 !important;
        }

        aside.cc-sidebar,
        .cc-overlay,
        header,
        main > .border-amber-300,
        .no-print {
            display: none !important;
        }

        main {
            height: auto !important;
            overflow: visible !important;
            padding: 0 !important;
        }

        .print-preview,
        .label-sheet {
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
        }

        .label-sheet + .label-sheet {
            margin-top: 0 !important;
        }

        .label-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 4mm !important;
        }

        .page-break {
            display: block !important;
            height: 0 !important;
            break-after: page;
            page-break-after: always;
        }

        .label-card {
            height: 88mm !important;
            min-height: 88mm !important;
            padding: 4mm !important;
            border: 1px dashed #94a3b8 !important;
            border-radius: 0 !important;
            background: #ffffff !important;
            box-shadow: none !important;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .label-card .qr-code {
            width: 40mm !important;
            height: 40mm !important;
        }

        .qr-box {
            min-height: 40mm !important;
        }

        .label-brand p:first-child,
        .label-barcode {
            font-size: 8pt !important;
        }

        .label-brand p:last-child {
            font-size: 9pt !important;
            line-height: 1.3 !important;
        }

        .label-name {
            font-size: 11pt !important;
            line-height: 1.25 !important;
        }
    }
</style>

<div class="print-preview mx-auto w-full max-w-5xl rounded-2xl border border-outline-variant bg-surface-container-low p-md sm:p-lg">
    <div class="no-print mb-md flex items-center justify-between gap-sm px-xs">
        <p class="text-label-md text-secondary">Pratinjau cetak &middot; 9 label per halaman A4</p>
        <p class="text-label-md text-secondary">{{ (int) ceil($checkpoints->count() / 9) }} halaman</p>
    </div>

    @foreach($checkpoints->chunk(9) as $sheet)
        <div class="label-sheet mx-auto rounded-xl border border-outline-variant bg-white p-md shadow-soft sm:p-lg {{ $loop->last ? '' : 'mb-lg' }}">
            <div class="label-grid grid grid-cols-1 gap-md sm:grid-cols-2 xl:grid-cols-3">
                @foreach($sheet as $checkpoint)
                    <div class="label-card justify-between gap-sm rounded-xl border border-outline-variant bg-white p-md transition-all duration-200 hover:border-primary/30 hover:shadow-card">
                        <div class="label-brand mb-sm border-b border-outline-variant pb-sm">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-secondary">Perimeter Patrol</p>
                            <p class="break-words text-body-sm font-bold text-on-surface">{{ $checkpoint->area?->area_name ?? '-' }}</p>
                        </div>
                        <p class="label-name break-words text-title-md font-bold text-on-surface">{{ $checkpoint->checkpoint_name }}</p>
                        <div class="qr-box flex flex-1 items-center justify-center py-xs">
                            <img class="qr-code"
                                 src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                                 alt="QR {{ $checkpoint->checkpoint_name }}"
                                 data-value="{{ \App\Support\CheckpointQrPayload::make($checkpoint) }}">
                        </div>
                        <p class="label-barcode whitespace-nowrap text-center font-mono text-[11px] tracking-wide text-secondary">{{ $checkpoint->barcode }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        @unless($loop->last)
            <div class="page-break"></div>
        @endunless
    @endforeach
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof QRCode === 'undefined') {
            return;
        }

        document.querySelectorAll('.qr-code[data-value]').forEach((image) => {
            QRCode.toDataURL(image.dataset.value, {
                width: 512,
                margin: 2,
                errorCorrectionLevel: 'M',
                color: {
                    dark: '#000000',
                    light: '#ffffff',
                },
            }).then((url) => {
                image.src = url;
            });
        });
    });
</script>
