<x-app-layout>

<div class="no-print mb-lg flex flex-col gap-md md:flex-row md:items-end md:justify-between">
    <div class="min-w-0">
        <p class="mb-xs text-body-md text-secondary">
            <a href="{{ route('patrol-schedules.index') }}" class="hover:text-primary">Rute &amp; Jadwal Patroli</a>
            <span class="mx-1 opacity-40">/</span>
            <a href="{{ route('patrol-schedules.edit', $patrolSchedule) }}" class="hover:text-primary">{{ $patrolSchedule->schedule_name }}</a>
            <span class="mx-1 opacity-40">/</span>
            <span>Label QR Code</span>
        </p>
        <div class="flex flex-wrap items-center gap-sm">
            <h2 class="flex items-center gap-sm text-headline-lg font-bold text-on-surface">
                <span class="material-symbols-outlined text-[28px] text-primary">qr_code_2</span>
                Label QR Code Jadwal
            </h2>
            <span class="badge-pill bg-primary/5 text-primary">{{ $checkpoints->count() }} checkpoint siap cetak</span>
        </div>
        <p class="mt-xs flex flex-wrap items-center gap-x-md gap-y-xs text-label-md text-secondary">
            <span class="inline-flex items-center gap-xs">
                <span class="material-symbols-outlined text-[16px]">route</span>
                {{ $patrolSchedule->area_names }}
            </span>
            <span class="inline-flex items-center gap-xs">
                <span class="material-symbols-outlined text-[16px]">schedule</span>
                {{ $patrolSchedule->shiftMaster?->shift_name ?? '-' }}
                &middot; {{ \Carbon\Carbon::parse($patrolSchedule->start_time)->format('H:i') }}–{{ \Carbon\Carbon::parse($patrolSchedule->end_time)->format('H:i') }}
            </span>
            <span class="inline-flex items-center gap-xs">
                <span class="material-symbols-outlined text-[16px]">calendar_month</span>
                {{ $patrolSchedule->days_label }}
            </span>
            <span class="inline-flex items-center gap-xs">
                <span class="material-symbols-outlined text-[16px]">autorenew</span>
                Putaran ke-{{ $patrolSchedule->round_number ?? '-' }}
            </span>
        </p>
        <p class="mt-xs flex items-start gap-xs text-label-md text-amber-700">
            <span class="material-symbols-outlined text-[16px]">info</span>
            Label mengikuti urutan checkpoint pada jadwal ini. QR ditandatangani server (mendukung validasi offline).
        </p>
    </div>
    <div class="flex items-center gap-sm">
        <a href="{{ route('patrol-schedules.edit', $patrolSchedule) }}"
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
        <p class="mt-xs text-body-sm text-secondary">Jadwal ini belum memiliki checkpoint aktif dengan barcode perimeter.</p>
    </div>
@else
    @include('checkpoints.partials.label-sheet', ['checkpoints' => $checkpoints])
@endif

</x-app-layout>
