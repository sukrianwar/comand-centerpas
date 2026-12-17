<x-app-layout>

{{-- ══ Flash Message ══════════════════════════════════════════════════════ --}}
@if(session('success'))
<div class="mb-md flex items-center gap-sm px-md py-sm bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-body-sm font-medium shadow-sm">
    <span class="material-symbols-outlined text-emerald-600 text-[20px]">check_circle</span>
    {{ session('success') }}
</div>
@endif
@if(session('warning'))
<div class="mb-md flex items-center gap-sm px-md py-sm bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-body-sm font-medium shadow-sm">
    <span class="material-symbols-outlined text-amber-600 text-[20px]">warning</span>
    {{ session('warning') }}
</div>
@endif
@if(session('error'))
<div class="mb-md flex items-center gap-sm px-md py-sm bg-red-50 border border-red-200 rounded-xl text-red-800 text-body-sm font-medium shadow-sm">
    <span class="material-symbols-outlined text-red-600 text-[20px]">error</span>
    {{ session('error') }}
</div>
@endif

<div x-data="tankInspectionPage()" x-init="init()">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-lg gap-md">
        <div>
            <p class="text-body-md font-body-md text-secondary mb-xs">Tank Inspection Management</p>
            <h2 class="text-headline-lg font-headline-lg text-on-surface">Pengecekan Mobil Tangki</h2>
        </div>
        <div class="flex flex-wrap gap-sm">
            <a href="{{ route('checklist-items.index') }}"
               class="inline-flex items-center gap-xs rounded-xl border border-outline-variant bg-surface px-md py-sm text-body-sm font-semibold text-on-surface transition-colors hover:bg-surface-container">
                <span class="material-symbols-outlined text-[18px]">checklist</span>
                Master Checklist
            </a>
            <a href="{{ route('tank-inspections.export', request()->only(['search', 'status', 'date'])) }}"
               class="inline-flex items-center gap-xs rounded-xl bg-primary px-md py-sm text-body-sm font-semibold text-on-primary shadow-sm transition-colors hover:opacity-90">
                <span class="material-symbols-outlined text-[18px]">download</span>
                Export Excel
            </a>
        </div>
    </div>

    <!-- Pengaturan Notifikasi Approval -->
    <div class="soft-card p-md mb-md flex flex-col sm:flex-row sm:items-center justify-between gap-md">
        <div>
            <p class="text-label-md font-bold uppercase tracking-wider text-secondary">Notifikasi Approval</p>
            <p class="text-body-sm text-secondary">Nonaktifkan kanal jika sedang bermasalah; data pengecekan tetap tersimpan dan bisa dikirim ulang nanti.</p>
        </div>
        <div class="flex flex-wrap gap-sm">
            <form method="POST" action="{{ route('tank-inspections.settings.toggle', 'email') }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="inline-flex items-center gap-xs rounded-xl border px-md py-xs text-body-sm font-bold transition-colors {{ $settings->email_enabled ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-outline-variant bg-surface-container text-secondary hover:bg-surface-container-high' }}"
                        title="Klik untuk {{ $settings->email_enabled ? 'menonaktifkan' : 'mengaktifkan' }} notifikasi email">
                    <span class="material-symbols-outlined text-[18px]">mail</span>
                    <span>Email: {{ $settings->email_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                    <span class="material-symbols-outlined text-[22px]">{{ $settings->email_enabled ? 'toggle_on' : 'toggle_off' }}</span>
                </button>
            </form>
            <form method="POST" action="{{ route('tank-inspections.settings.toggle', 'whatsapp') }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="inline-flex items-center gap-xs rounded-xl border px-md py-xs text-body-sm font-bold transition-colors {{ $settings->wa_enabled ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-outline-variant bg-surface-container text-secondary hover:bg-surface-container-high' }}"
                        title="Klik untuk {{ $settings->wa_enabled ? 'menonaktifkan' : 'mengaktifkan' }} notifikasi WhatsApp">
                    <span class="material-symbols-outlined text-[18px]">chat</span>
                    <span>WhatsApp: {{ $settings->wa_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                    <span class="material-symbols-outlined text-[22px]">{{ $settings->wa_enabled ? 'toggle_on' : 'toggle_off' }}</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <form method="GET" action="{{ route('tank-inspections.index') }}"
          class="soft-card soft-card-hover p-md mb-md flex flex-col lg:flex-row gap-sm items-stretch lg:items-center">
        <div class="relative flex-1 max-w-md">
            <span class="material-symbols-outlined absolute left-sm top-1/2 -translate-y-1/2 text-secondary text-[20px]">search</span>
            <input name="search" value="{{ request('search') }}"
                   class="w-full bg-surface-container-low border border-outline-variant rounded-xl py-xs pl-[36px] pr-sm text-body-sm font-body-sm focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all outline-none text-on-surface"
                   placeholder="Cari plat nomor, sopir, perusahaan, petugas...">
        </div>
        <select name="status" class="bg-surface-container-low border border-outline-variant rounded-xl py-xs px-sm text-body-sm font-body-sm text-on-surface outline-none focus:border-primary-container">
            <option value="">Semua Status</option>
            @foreach(\App\Models\TankInspection::STATUSES as $val => $label)
                <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="date" name="date" value="{{ request('date') }}"
               class="bg-surface-container-low border border-outline-variant rounded-xl py-xs px-sm text-body-sm font-body-sm text-on-surface outline-none focus:border-primary-container">
        <button type="submit" class="bg-primary text-on-primary py-xs px-md rounded-xl text-body-sm font-semibold hover:opacity-90 transition-opacity whitespace-nowrap">
            Filter
        </button>
        @if(request()->hasAny(['search', 'status', 'date']))
        <a href="{{ route('tank-inspections.index') }}"
           class="py-xs px-md rounded-xl text-body-sm border border-outline-variant text-secondary hover:bg-surface-container transition-colors whitespace-nowrap text-center">
            Reset
        </a>
        @endif
    </form>

    <!-- Inspection Table -->
    <div class="soft-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-modern w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant/60 text-label-md font-label-md text-secondary">
                        <th class="py-sm px-md font-medium uppercase tracking-wider">Kode</th>
                        <th class="py-sm px-md font-medium uppercase tracking-wider">Kendaraan</th>
                        <th class="py-sm px-md font-medium uppercase tracking-wider">Sopir</th>
                        <th class="py-sm px-md font-medium uppercase tracking-wider">Petugas</th>
                        <th class="py-sm px-md font-medium uppercase tracking-wider">Waktu</th>
                        <th class="py-sm px-md font-medium uppercase tracking-wider">Status</th>
                        <th class="py-sm px-md font-medium uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-body-sm font-body-sm text-on-surface">
                    @forelse($inspections as $inspection)
                    @php
                        $statusClass = match ($inspection->status) {
                            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'rejected' => 'bg-red-50 text-red-700 border-red-200',
                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                        };
                    @endphp
                    <tr class="border-b border-outline-variant {{ $loop->even ? 'bg-surface-container-low' : '' }} hover:bg-surface-container-low transition-colors">
                        <td class="py-sm px-md text-secondary whitespace-nowrap font-mono">{{ $inspection->code() }}</td>
                        <td class="py-sm px-md">
                            <p class="font-semibold">{{ $inspection->plate_number }}</p>
                            <p class="text-label-md text-secondary">{{ $inspection->company ?: '-' }}</p>
                        </td>
                        <td class="py-sm px-md">{{ $inspection->driver_name }}</td>
                        <td class="py-sm px-md text-secondary">{{ $inspection->user?->name ?? '-' }}</td>
                        <td class="py-sm px-md text-secondary whitespace-nowrap">{{ $inspection->inspected_at?->format('d M Y, H:i') }}</td>
                        <td class="py-sm px-md">
                            <span class="inline-flex items-center gap-xs px-2 py-1 text-label-md font-label-md rounded border {{ $statusClass }}">
                                {{ \App\Models\TankInspection::STATUSES[$inspection->status] ?? $inspection->status }}
                            </span>
                        </td>
                        <td class="py-sm px-md text-right whitespace-nowrap">
                            <button type="button" @click="openDetail({{ $inspection->id }})"
                                    class="p-xs text-on-surface-variant hover:bg-surface-container rounded-full transition-colors" title="Lihat Detail">
                                <span class="material-symbols-outlined text-[20px]">visibility</span>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-xl px-md text-center text-secondary">
                            <div class="flex flex-col items-center gap-sm opacity-60">
                                <span class="material-symbols-outlined text-[48px]">local_shipping</span>
                                <p class="text-body-md font-medium">Belum ada data pengecekan mobil tangki</p>
                                @if(request()->hasAny(['search', 'status', 'date']))
                                    <p class="text-body-sm">Tidak ada hasil untuk filter yang dipilih. <a href="{{ route('tank-inspections.index') }}" class="text-primary underline">Reset filter</a></p>
                                @else
                                    <p class="text-body-sm">Data pengecekan dari petugas akan tampil di sini.</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($inspections->hasPages())
        <div class="flex items-center justify-between p-md border-t border-outline-variant bg-surface-container-low">
            <p class="text-body-sm font-body-sm text-secondary">
                Menampilkan {{ $inspections->firstItem() }}–{{ $inspections->lastItem() }}
                dari {{ $inspections->total() }} pengecekan
            </p>
            <div class="flex items-center gap-xs">
                @if($inspections->onFirstPage())
                    <span class="p-xs px-sm border border-outline-variant rounded-lg text-secondary opacity-40 text-body-sm cursor-not-allowed">
                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                    </span>
                @else
                    <a href="{{ $inspections->previousPageUrl() }}"
                       class="p-xs px-sm border border-outline-variant rounded-lg text-secondary hover:bg-surface-container transition-colors text-body-sm">
                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                    </a>
                @endif

                @foreach($inspections->getUrlRange(1, $inspections->lastPage()) as $page => $url)
                    @if($page == $inspections->currentPage())
                        <span class="p-xs px-sm border border-primary bg-primary text-on-primary rounded-lg text-body-sm font-semibold">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}"
                           class="p-xs px-sm border border-outline-variant rounded-lg text-secondary hover:bg-surface-container transition-colors text-body-sm">{{ $page }}</a>
                    @endif
                @endforeach

                @if($inspections->hasMorePages())
                    <a href="{{ $inspections->nextPageUrl() }}"
                       class="p-xs px-sm border border-outline-variant rounded-lg text-secondary hover:bg-surface-container transition-colors text-body-sm">
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </a>
                @else
                    <span class="p-xs px-sm border border-outline-variant rounded-lg text-secondary opacity-40 text-body-sm cursor-not-allowed">
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </span>
                @endif
            </div>
        </div>
        @endif
    </div>

    {{-- ══ Modal Detail Pengecekan ═════════════════════════════════════════ --}}
    <div x-show="detail !== null"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm p-gutter"
         style="display:none"
         @keydown.escape.window="detail = null">
        <div class="bg-surface-container-lowest rounded-xl shadow-xl max-w-3xl w-full max-h-[85vh] overflow-y-auto">
            <div class="flex items-center justify-between p-md border-b border-outline-variant bg-surface-container-low rounded-t-xl sticky top-0">
                <div>
                    <p class="text-label-md font-label-md text-secondary" x-text="detail ? detail.code : ''"></p>
                    <h3 class="text-headline-md font-headline-md text-on-surface" x-text="detail ? detail.plate_number : ''"></h3>
                </div>
                <button @click="detail = null" class="p-xs text-on-surface-variant hover:bg-surface-container rounded-full transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <div class="p-md space-y-md">
                <div class="flex flex-wrap gap-sm">
                    <template x-if="detail">
                        <span class="inline-flex items-center gap-xs px-2 py-1 text-label-md font-label-md rounded border"
                              :class="detail.status_class" x-text="detail.status_label"></span>
                    </template>
                </div>

                <div class="grid grid-cols-2 gap-md">
                    <div>
                        <p class="text-label-md font-label-md text-secondary mb-xs">Sopir</p>
                        <p class="text-body-sm font-body-sm text-on-surface" x-text="detail ? detail.driver_name : ''"></p>
                    </div>
                    <div>
                        <p class="text-label-md font-label-md text-secondary mb-xs">Perusahaan</p>
                        <p class="text-body-sm font-body-sm text-on-surface" x-text="detail ? detail.company : ''"></p>
                    </div>
                    <div>
                        <p class="text-label-md font-label-md text-secondary mb-xs">Petugas</p>
                        <p class="text-body-sm font-body-sm text-on-surface" x-text="detail ? detail.inspector : ''"></p>
                    </div>
                    <div>
                        <p class="text-label-md font-label-md text-secondary mb-xs">Waktu Pengecekan</p>
                        <p class="text-body-sm font-body-sm text-on-surface" x-text="detail ? detail.inspected_at : ''"></p>
                    </div>
                </div>

                <div x-show="detail && detail.notes">
                    <p class="text-label-md font-label-md text-secondary mb-xs">Catatan Petugas</p>
                    <p class="text-body-sm font-body-sm text-on-surface bg-surface-container-low p-sm rounded-lg border border-outline-variant"
                       x-text="detail ? detail.notes : ''"></p>
                </div>

                <div>
                    <p class="text-label-md font-label-md text-secondary mb-sm">Hasil Checklist</p>
                    <div class="space-y-xs">
                        <template x-if="detail">
                            <template x-for="(answer, index) in detail.answers" :key="index">
                                <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-sm">
                                    <div class="flex items-start justify-between gap-sm">
                                        <div>
                                            <p class="text-body-sm font-semibold text-on-surface" x-text="answer.item_name"></p>
                                            <p class="text-label-md text-secondary" x-show="answer.notes" x-text="answer.notes"></p>
                                        </div>
                                        <span class="inline-flex flex-shrink-0 items-center rounded border px-2 py-0.5 text-label-md font-bold"
                                              :class="answer.result_class" x-text="answer.result_label"></span>
                                    </div>
                                    <div class="mt-sm flex flex-wrap gap-sm" x-show="answer.photo_urls && answer.photo_urls.length > 0">
                                        <template x-for="(url, photoIndex) in (answer.photo_urls || [])" :key="url">
                                            <a :href="url" target="_blank" rel="noopener">
                                                <img :src="url" :alt="`Dokumentasi ${answer.item_name} ${photoIndex + 1}`"
                                                     class="h-20 w-20 rounded-lg border border-outline-variant object-cover">
                                            </a>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </template>
                    </div>
                </div>

                <div>
                    <p class="text-label-md font-label-md text-secondary mb-sm">Status Approval</p>
                    <template x-if="detail && detail.status === 'pending' && detail.can_resend">
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-sm space-y-sm">
                            <p class="text-body-sm text-amber-800">Menunggu keputusan approver melalui email. Anda dapat mengirim ulang email approval.</p>
                            <form method="POST" :action="detail.resend_url" @submit.prevent="if (confirm('Kirim ulang email & WhatsApp approval?')) $el.submit()">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-xs rounded-lg bg-amber-600 px-sm py-xs text-label-md font-bold text-white hover:opacity-90">
                                    <span class="material-symbols-outlined text-[16px]">forward_to_inbox</span>
                                    Kirim Ulang Email &amp; WA
                                </button>
                            </form>
                        </div>
                    </template>
                    <template x-if="detail && detail.status !== 'pending'">
                        <div class="space-y-xs rounded-xl border border-outline-variant bg-surface-container-low p-sm">
                            <p class="text-body-sm text-on-surface">
                                <span class="text-secondary">Status:</span>
                                <span class="font-bold" x-text="detail.status_label"></span>
                            </p>
                            <p class="text-body-sm text-on-surface">
                                <span class="text-secondary">Approver:</span>
                                <span x-text="detail.approval_email || '-'"></span>
                            </p>
                            <p class="text-body-sm text-on-surface">
                                <span class="text-secondary">Waktu:</span>
                                <span x-text="detail.approved_at || '-'"></span>
                            </p>
                            <p class="text-body-sm text-on-surface">
                                <span class="text-secondary">Catatan:</span>
                                <span x-text="detail.approval_notes || '-'"></span>
                            </p>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function tankInspectionPage() {
    return {
        inspections: @json($inspectionsJson),
        detail: null,

        init() {},

        openDetail(id) {
            const item = this.inspections.find(x => x.id === id);
            if (item) this.detail = item;
        },
    }
}
</script>

</x-app-layout>
