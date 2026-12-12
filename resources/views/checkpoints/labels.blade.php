<x-print-layout>

<style>
    .qr-code {
        display: block;
        width: 180px;
        height: 180px;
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

        .no-print {
            display: none !important;
        }

        .print-page {
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .label-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 5mm !important;
        }

        .label-card {
            min-height: 74mm !important;
            padding: 4mm !important;
            break-inside: avoid;
            page-break-inside: avoid;
            border: 1px solid #94a3b8 !important;
            border-radius: 0 !important;
            background: #ffffff !important;
            box-shadow: none !important;
        }

        .label-card .qr-code {
            width: 40mm !important;
            height: 40mm !important;
        }

        .label-barcode {
            word-break: break-all;
        }
    }
</style>

<div class="print-page mx-auto w-full max-w-5xl p-md lg:p-xl">
    <div class="no-print mb-lg flex flex-col gap-md md:flex-row md:items-end md:justify-between">
        <div>
            <p class="text-body-md text-secondary mb-xs">
                <a href="{{ route('areas.index') }}" class="hover:text-primary">Area &amp; Checkpoint</a>
                <span class="mx-1 opacity-40">/</span>
                <a href="{{ route('areas.show', $area) }}" class="hover:text-primary">{{ $area->area_name }}</a>
                <span class="mx-1 opacity-40">/</span>
                <span>Label QR Code</span>
            </p>
            <h2 class="text-headline-lg font-bold text-on-surface">Label QR Code Perimeter</h2>
            <p class="text-body-sm text-secondary">{{ $area->area_name }} &bull; {{ $checkpoints->count() }} checkpoint</p>
            <p class="mt-xs text-label-md text-amber-700">QR ditandatangani server (mendukung validasi offline). Cetak ulang label lama setelah pembaruan.</p>
        </div>
        <div class="flex items-center gap-sm">
            <a href="{{ route('areas.show', $area) }}"
               class="rounded-xl border border-outline-variant px-md py-sm text-body-sm font-semibold text-secondary transition-colors hover:bg-surface-container">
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
        <div class="rounded-2xl border border-outline-variant bg-surface p-xl text-center text-secondary">
            Belum ada checkpoint dengan QR Code pada area ini.
        </div>
    @else
        <div class="label-grid grid grid-cols-1 gap-md sm:grid-cols-2 xl:grid-cols-3">
            @foreach($checkpoints as $checkpoint)
                <div class="label-card rounded-2xl border border-outline-variant bg-white p-md shadow-sm">
                    <div class="mb-sm border-b border-outline-variant pb-sm">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-secondary">Perimeter Patrol</p>
                        <p class="break-words text-body-sm font-bold text-on-surface">{{ $area->area_name }}</p>
                    </div>
                    <p class="mb-md break-words text-title-md font-bold text-on-surface">{{ $checkpoint->checkpoint_name }}</p>
                    <div class="flex justify-center">
                        <canvas class="qr-code" width="512" height="512" data-value="{{ \App\Support\CheckpointQrPayload::make($checkpoint) }}"></canvas>
                    </div>
                    <p class="label-barcode mt-sm text-center font-mono text-xs text-secondary">{{ $checkpoint->barcode }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const renderQrCodes = () => {
            if (typeof QRCode === 'undefined') {
                return;
            }

            document.querySelectorAll('.qr-code').forEach((canvas) => {
                QRCode.toCanvas(canvas, canvas.dataset.value, {
                    width: 512,
                    margin: 1,
                    errorCorrectionLevel: 'M',
                    color: {
                        dark: '#000000',
                        light: '#ffffff',
                    },
                });
            });
        };

        renderQrCodes();
        window.addEventListener('beforeprint', renderQrCodes);
    });
</script>

</x-print-layout>
