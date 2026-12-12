<x-app-layout>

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

<div class="no-print mb-lg flex flex-col gap-md md:flex-row md:items-end md:justify-between">
    <div class="min-w-0">
        <p class="mb-xs text-body-md text-secondary">
            <a href="{{ route('areas.index') }}" class="hover:text-primary">Area &amp; Checkpoint</a>
            <span class="mx-1 opacity-40">/</span>
            <a href="{{ route('areas.show', $area) }}" class="hover:text-primary">{{ $area->area_name }}</a>
            <span class="mx-1 opacity-40">/</span>
            <span>Label QR Code</span>
        </p>
        <div class="flex flex-wrap items-center gap-sm">
            <h2 class="flex items-center gap-sm text-headline-lg font-bold text-on-surface">
                <span class="material-symbols-outlined text-[28px] text-primary">qr_code_2</span>
                Label QR Code Perimeter
            </h2>
            <span class="badge-pill bg-primary/5 text-primary">{{ $checkpoints->count() }} checkpoint aktif</span>
        </div>
        <p class="mt-xs flex items-start gap-xs text-label-md text-amber-700">
            <span class="material-symbols-outlined text-[16px]">info</span>
            QR ditandatangani server (mendukung validasi offline). Cetak ulang label lama setelah pembaruan.
        </p>
    </div>
    <div class="flex items-center gap-sm">
        <a href="{{ route('areas.show', $area) }}"
           class="inline-flex items-center gap-xs rounded-xl border border-outline-variant px-md py-sm text-body-sm font-semibold text-secondary transition-colors hover:bg-surface-container">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Kembali
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-xs rounded-xl bg-primary px-md py-sm text-body-sm font-bold text-on-primary transition-colors hover:bg-surface-tint">
            <span class="material-symbols-outlined text-[18px]">print</span>
            Cetak
        </button>
    </div>
</div>

@if($checkpoints->isEmpty())
    <div class="soft-card p-xl text-center">
        <span class="material-symbols-outlined text-[40px] text-secondary/60">qr_code_2</span>
        <p class="mt-sm text-body-md font-semibold text-on-surface">Belum ada label untuk dicetak</p>
        <p class="mt-xs text-body-sm text-secondary">Tambahkan checkpoint aktif dengan QR Code pada area ini terlebih dahulu.</p>
    </div>
@else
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
                                <p class="break-words text-body-sm font-bold text-on-surface">{{ $area->area_name }}</p>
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
@endif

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

</x-app-layout>
