<x-member-layout>

<div x-data="tankInspectionIndex()">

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

<div x-show="!isOnline" x-cloak
     class="mb-md flex items-start gap-sm rounded-2xl border border-amber-200 bg-amber-50 px-md py-sm text-body-sm font-semibold text-amber-800">
    <span class="material-symbols-outlined text-[20px] flex-shrink-0">wifi_off</span>
    <span>Mode offline: riwayat yang tampil berasal dari cache perangkat. Pengecekan yang disimpan lokal muncul di bagian menunggu sinkronisasi.</span>
</div>

@if(session('warning'))
<div class="mb-md flex items-start gap-sm rounded-xl border border-amber-200 bg-amber-50 px-md py-sm text-body-sm font-medium text-amber-800 shadow-sm">
    <span class="material-symbols-outlined text-[20px] text-amber-600 flex-shrink-0">warning</span>
    <span>{{ session('warning') }}</span>
</div>
@endif

<div x-show="pendingItems.length > 0" x-cloak class="mb-md space-y-sm">
    <div class="flex items-center gap-xs text-body-sm font-bold text-amber-800">
        <span class="material-symbols-outlined text-[18px]">cloud_upload</span>
        <span>Menunggu sinkronisasi</span>
        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-label-sm" x-text="pendingItems.length"></span>
    </div>
    <template x-for="item in pendingItems" :key="item.clientUuid || item.id">
        <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-md shadow-sm">
            <div class="flex items-start justify-between gap-sm">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-sm">
                        <span class="inline-flex items-center gap-xs rounded-full border border-amber-200 bg-amber-100 px-2 py-0.5 text-label-sm font-bold text-amber-800"
                              x-text="item.status === 'failed' ? 'Gagal sinkron' : 'Menunggu sinkronisasi'"></span>
                        <span class="text-label-md text-secondary" x-text="item.inspectedAt"></span>
                    </div>
                    <p class="mt-xs text-title-lg font-bold text-on-surface" x-text="item.plateNumber"></p>
                    <p class="text-body-sm text-secondary">
                        <span x-text="item.driverName"></span>
                        <template x-if="item.company">
                            <span> · <span x-text="item.company"></span></span>
                        </template>
                    </p>
                </div>
                <span class="material-symbols-outlined text-amber-600">phone_iphone</span>
            </div>
            <div class="mt-sm flex flex-wrap items-center gap-md border-t border-amber-200/70 pt-sm text-label-md text-secondary">
                <span class="inline-flex items-center gap-xs">
                    <span class="material-symbols-outlined text-[16px]">checklist</span>
                    <span x-text="(item.answers || []).length + ' item'"></span>
                </span>
                <span class="inline-flex items-center gap-xs">
                    <span class="material-symbols-outlined text-[16px]">photo_camera</span>
                    <span x-text="item.photoCount + ' foto'"></span>
                </span>
                <template x-if="notOkCount(item) > 0">
                    <span class="inline-flex items-center gap-xs font-bold text-red-600">
                        <span class="material-symbols-outlined text-[16px]">error</span>
                        <span x-text="notOkCount(item) + ' tidak sesuai'"></span>
                    </span>
                </template>
            </div>
            <p class="mt-xs text-[11px] font-semibold text-red-700" x-show="item.lastError" x-text="item.lastError"></p>
        </div>
    </template>
</div>

<form method="GET" action="{{ route('member.tank-inspections.index') }}"
      @submit="checkOnlineFilter($event)"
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

<p x-show="filterNotice" x-cloak x-text="filterNotice"
   class="mb-md rounded-xl border border-amber-200 bg-amber-50 px-md py-sm text-body-sm font-semibold text-amber-800"></p>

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

</div>

<script>
window.tankInspectionIndex = function () {
    return {
        isOnline: typeof navigator !== 'undefined' ? navigator.onLine : true,
        pendingItems: [],
        filterNotice: '',

        async init() {
            window.addEventListener('online', () => {
                this.isOnline = true;
                this.refreshPending();
            });
            window.addEventListener('offline', () => {
                this.isOnline = false;
            });

            const queue = window.OfflineQueue;

            if (!queue) {
                return;
            }

            queue.onQueueChange(() => this.refreshPending());
            await this.refreshPending();
        },

        async refreshPending() {
            const queue = window.OfflineQueue;

            if (!queue?.pendingTankInspections) {
                this.pendingItems = [];

                return;
            }

            try {
                this.pendingItems = await queue.pendingTankInspections();
            } catch (error) {
                this.pendingItems = [];
            }
        },

        notOkCount(item) {
            return (item.answers || []).filter((answer) => answer.result === 'not_ok').length;
        },

        checkOnlineFilter(event) {
            if (this.isOnline) {
                return;
            }

            event.preventDefault();
            this.filterNotice = 'Filter membutuhkan koneksi ke server. Data yang tampil adalah cache perangkat.';
        },
    };
};
</script>

</x-member-layout>
