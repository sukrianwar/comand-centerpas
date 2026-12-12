<x-app-layout>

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
    @include('checkpoints.partials.label-sheet', ['checkpoints' => $checkpoints])
@endif

</x-app-layout>
