<x-app-layout>

<style>
@media print {
    aside, header, .no-print { display: none !important; }
    main { padding: 0 !important; overflow: visible !important; }
    body { background: #fff !important; }
    .label-card { break-inside: avoid; }
}
</style>

<div class="mb-lg flex flex-col gap-md md:flex-row md:items-end md:justify-between no-print">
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
           class="rounded-xl border border-outline-variant px-md py-sm text-body-sm font-semibold text-secondary hover:bg-surface-container">
            Kembali
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-xs rounded-xl bg-primary px-md py-sm text-body-sm font-bold text-on-primary hover:bg-surface-tint">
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
    <div class="grid grid-cols-1 gap-md sm:grid-cols-2 xl:grid-cols-3">
        @foreach($checkpoints as $checkpoint)
            <div class="label-card rounded-2xl border border-outline-variant bg-white p-md shadow-sm">
                <div class="mb-sm border-b border-outline-variant pb-sm">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-secondary">Perimeter Patrol</p>
                    <p class="text-body-sm font-bold text-on-surface">{{ $area->area_name }}</p>
                </div>
                <p class="mb-md text-title-md font-bold text-on-surface">{{ $checkpoint->checkpoint_name }}</p>
                <div class="flex justify-center">
                    <canvas class="qr-code" width="180" height="180" data-value="{{ \App\Support\CheckpointQrPayload::make($checkpoint) }}"></canvas>
                </div>
                <p class="mt-sm text-center font-mono text-xs text-secondary">{{ $checkpoint->barcode }}</p>
            </div>
        @endforeach
    </div>
@endif

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.qr-code').forEach((canvas) => {
        if (typeof QRCode === 'undefined') {
            return;
        }

        QRCode.toCanvas(canvas, canvas.dataset.value, {
            width: 180,
            margin: 1,
        });
    });
});
</script>

</x-app-layout>
