<x-member-layout>

<div class="mb-lg border-b border-outline-variant pb-md flex flex-col sm:flex-row sm:items-end justify-between gap-md">
    <div>
        <h2 class="text-headline-md font-bold text-on-surface mb-1">Pengecekan Mobil Tangki</h2>
        <p class="text-body-lg text-secondary">Riwayat pengecekan mobil tangki minyak yang Anda kirim.</p>
    </div>
    <a href="{{ route('member.tank-inspections.create') }}"
       class="inline-flex items-center justify-center gap-xs rounded-2xl bg-primary px-md py-sm text-body-md font-bold text-on-primary shadow-sm transition-all hover:opacity-90 active:scale-95">
        <span class="material-symbols-outlined text-[20px]">add</span>
        Buat Pengecekan
    </a>
</div>

@if(session('warning'))
<div class="mb-md flex items-start gap-sm rounded-xl border border-amber-200 bg-amber-50 px-md py-sm text-body-sm font-medium text-amber-800 shadow-sm">
    <span class="material-symbols-outlined text-[20px] text-amber-600 flex-shrink-0">warning</span>
    <span>{{ session('warning') }}</span>
</div>
@endif

<form method="GET" action="{{ route('member.tank-inspections.index') }}"
      class="mb-md flex flex-col sm:flex-row gap-sm rounded-2xl border border-outline-variant bg-surface p-md shadow-sm">
    <div class="relative flex-1">
        <span class="material-symbols-outlined absolute left-sm top-1/2 -translate-y-1/2 text-secondary text-[20px]">search</span>
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Cari plat nomor, sopir, perusahaan..."
               class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest py-xs pl-[36px] pr-sm text-body-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
    </div>
    <select name="status"
            class="rounded-xl border border-outline-variant bg-surface-container-lowest px-sm py-xs text-body-sm text-on-surface outline-none focus:border-primary">
        <option value="">Semua Status</option>
        @foreach(\App\Models\TankInspection::STATUSES as $value => $label)
            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button type="submit" class="rounded-xl bg-primary px-md py-xs text-body-sm font-bold text-on-primary hover:opacity-90">
        Filter
    </button>
    @if(request()->hasAny(['search', 'status']))
        <a href="{{ route('member.tank-inspections.index') }}"
           class="rounded-xl border border-outline-variant px-md py-xs text-center text-body-sm font-semibold text-secondary hover:bg-surface-container">
            Reset
        </a>
    @endif
</form>

@if($inspections->isEmpty())
    <div class="rounded-3xl border border-outline-variant bg-surface p-xl text-center text-secondary shadow-sm">
        <span class="material-symbols-outlined text-[56px] opacity-50">local_shipping</span>
        <p class="mt-sm text-title-md font-bold text-on-surface">Belum ada pengecekan</p>
        <p class="mt-xs text-body-sm">Mulai pengecekan mobil tangki dengan menekan tombol "Buat Pengecekan".</p>
    </div>
@else
    <div class="space-y-sm">
        @foreach($inspections as $inspection)
            @php
                $statusClass = match ($inspection->status) {
                    'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'rejected' => 'bg-red-50 text-red-700 border-red-200',
                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                };
            @endphp
            <a href="{{ route('member.tank-inspections.show', $inspection) }}"
               class="block rounded-2xl border border-outline-variant bg-surface p-md shadow-sm transition-all hover:border-primary/40 hover:shadow-md">
                <div class="flex items-start justify-between gap-sm">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-sm">
                            <span class="text-body-sm font-mono text-secondary">{{ $inspection->code() }}</span>
                            <span class="inline-flex items-center gap-xs rounded-full border px-2 py-0.5 text-label-sm font-bold {{ $statusClass }}">
                                {{ \App\Models\TankInspection::STATUSES[$inspection->status] ?? $inspection->status }}
                            </span>
                        </div>
                        <p class="mt-xs text-title-lg font-bold text-on-surface">{{ $inspection->plate_number }}</p>
                        <p class="text-body-sm text-secondary">
                            {{ $inspection->driver_name }}
                            @if($inspection->company) · {{ $inspection->company }} @endif
                        </p>
                    </div>
                    <span class="material-symbols-outlined text-secondary">chevron_right</span>
                </div>
                <div class="mt-sm flex flex-wrap items-center gap-md border-t border-outline-variant pt-sm text-label-md text-secondary">
                    <span class="inline-flex items-center gap-xs">
                        <span class="material-symbols-outlined text-[16px]">schedule</span>
                        {{ $inspection->inspected_at?->format('d M Y, H:i') }} WIB
                    </span>
                    <span class="inline-flex items-center gap-xs">
                        <span class="material-symbols-outlined text-[16px]">checklist</span>
                        {{ $inspection->answers_count }} item
                    </span>
                    @if($inspection->not_ok_count > 0)
                        <span class="inline-flex items-center gap-xs font-bold text-red-600">
                            <span class="material-symbols-outlined text-[16px]">error</span>
                            {{ $inspection->not_ok_count }} tidak sesuai
                        </span>
                    @endif
                </div>
            </a>
        @endforeach
    </div>

    <div class="mt-md">
        {{ $inspections->links() }}
    </div>
@endif

</x-member-layout>
