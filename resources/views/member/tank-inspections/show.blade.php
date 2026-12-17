<x-member-layout>

@php
    $statusClass = match ($tankInspection->status) {
        'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'rejected' => 'bg-red-50 text-red-700 border-red-200',
        default => 'bg-amber-50 text-amber-700 border-amber-200',
    };
@endphp

<div class="mb-lg border-b border-outline-variant pb-md">
    <a href="{{ route('member.tank-inspections.index') }}" class="mb-xs inline-flex items-center gap-xs text-label-md font-semibold text-secondary hover:text-primary">
        <span class="material-symbols-outlined text-[16px]">arrow_back</span>
        Riwayat Pengecekan
    </a>
    <div class="flex flex-wrap items-center gap-sm">
        <h2 class="text-headline-md font-bold text-on-surface">{{ $tankInspection->code() }} — {{ $tankInspection->plate_number }}</h2>
        <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-label-sm font-bold {{ $statusClass }}">
            {{ \App\Models\TankInspection::STATUSES[$tankInspection->status] ?? $tankInspection->status }}
        </span>
    </div>
</div>

<div class="space-y-md">
    <div class="rounded-3xl border border-outline-variant bg-surface p-lg shadow-sm">
        <h3 class="mb-md text-title-lg font-bold text-on-surface">Data Kendaraan</h3>
        <dl class="grid grid-cols-1 gap-md text-body-sm sm:grid-cols-2">
            <div>
                <dt class="text-label-md text-secondary">Plat Nomor</dt>
                <dd class="font-bold text-on-surface">{{ $tankInspection->plate_number }}</dd>
            </div>
            <div>
                <dt class="text-label-md text-secondary">Nama Sopir</dt>
                <dd class="font-semibold text-on-surface">{{ $tankInspection->driver_name }}</dd>
            </div>
            <div>
                <dt class="text-label-md text-secondary">Perusahaan</dt>
                <dd class="text-on-surface">{{ $tankInspection->company ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-label-md text-secondary">Waktu Pengecekan</dt>
                <dd class="text-on-surface">{{ $tankInspection->inspected_at?->format('d M Y, H:i') }} WIB</dd>
            </div>
            <div>
                <dt class="text-label-md text-secondary">Petugas</dt>
                <dd class="text-on-surface">{{ $tankInspection->user?->name ?? '-' }}</dd>
            </div>
        </dl>
        @if($tankInspection->notes)
            <div class="mt-md rounded-xl border border-outline-variant bg-surface-container-lowest p-sm">
                <p class="text-label-md text-secondary">Catatan Petugas</p>
                <p class="mt-xs text-body-sm text-on-surface">{{ $tankInspection->notes }}</p>
            </div>
        @endif
    </div>

    <div class="rounded-3xl border border-outline-variant bg-surface p-lg shadow-sm">
        <h3 class="mb-md text-title-lg font-bold text-on-surface">Hasil Checklist</h3>
        <div class="space-y-sm">
            @foreach($tankInspection->answers as $answer)
                <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-sm">
                    <div class="flex items-start justify-between gap-sm">
                        <p class="text-body-sm font-bold text-on-surface">{{ $answer->item_name }}</p>
                        <span class="inline-flex flex-shrink-0 items-center rounded-full border px-2 py-0.5 text-label-sm font-bold {{ $answer->result === 'ok' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' }}">
                            {{ \App\Models\TankInspection::RESULTS[$answer->result] ?? $answer->result }}
                        </span>
                    </div>
                    @if($answer->notes)
                        <p class="mt-xs text-label-md text-secondary">{{ $answer->notes }}</p>
                    @endif
                    @if($answer->photos->isNotEmpty())
                        <div class="mt-sm flex flex-wrap gap-sm">
                            @foreach($answer->photos as $index => $photo)
                                <a href="{{ route('media.tank-inspection-answer', [$answer, $index]) }}" target="_blank" rel="noopener">
                                    <img src="{{ route('media.tank-inspection-answer', [$answer, $index]) }}"
                                         alt="Dokumentasi {{ $answer->item_name }} {{ $index + 1 }}"
                                         class="h-24 w-24 rounded-xl border border-outline-variant object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-3xl border border-outline-variant bg-surface p-lg shadow-sm">
        <h3 class="mb-md text-title-lg font-bold text-on-surface">Status Approval</h3>
        @if($tankInspection->isPending())
            <p class="text-body-sm text-secondary">Menunggu persetujuan dari approver melalui email.</p>
        @else
            <dl class="grid grid-cols-1 gap-md text-body-sm sm:grid-cols-2">
                <div>
                    <dt class="text-label-md text-secondary">Keputusan</dt>
                    <dd class="font-bold text-on-surface">{{ \App\Models\TankInspection::STATUSES[$tankInspection->status] ?? $tankInspection->status }}</dd>
                </div>
                <div>
                    <dt class="text-label-md text-secondary">Waktu Approval</dt>
                    <dd class="text-on-surface">{{ $tankInspection->approved_at?->format('d M Y, H:i') }} WIB</dd>
                </div>
                <div>
                    <dt class="text-label-md text-secondary">Email Approver</dt>
                    <dd class="text-on-surface">{{ $tankInspection->approval_email ?: '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-label-md text-secondary">Catatan Approval</dt>
                    <dd class="mt-xs rounded-xl border border-outline-variant bg-surface-container-lowest p-sm text-on-surface">{{ $tankInspection->approval_notes ?: '-' }}</dd>
                </div>
            </dl>
        @endif
    </div>
</div>

</x-member-layout>
