<x-member-layout>

{{-- ══ Header ══════════════════════════════════════════════════════════════ --}}
<div class="mb-lg border-b border-outline-variant pb-md">
    <h2 class="text-headline-md font-bold text-on-surface mb-1">Patroli</h2>
    <p class="text-body-lg text-secondary">Pilih jadwal aktif, lalu pilih checkpoint untuk mencatat kehadiran patroli Anda.</p>
</div>

@if($activeSchedules->isNotEmpty())
{{-- ══════════════════════════════════════════════════════════════════════════
     ADA JADWAL AKTIF — Petugas memilih jadwal, lalu alur scan berjalan
     ══════════════════════════════════════════════════════════════════════════ --}}

{{-- Alpine.js state management untuk seluruh alur patroli --}}
<div x-data="patrolScan()">

    {{-- Banner mode offline --}}
    <div x-show="!isOnline" x-cloak
         class="mb-lg flex items-center gap-sm rounded-2xl border border-amber-200 bg-amber-50 px-md py-sm text-body-sm font-semibold text-amber-800">
        <span class="material-symbols-outlined text-[20px]">wifi_off</span>
        Mode offline: jadwal memakai cache perangkat. Scan &amp; foto disimpan lokal lalu dikirim saat kembali online.
    </div>

    {{-- ── STEP 0: Pilih Jadwal (daftar semua jadwal aktif) ─────────────── --}}
    <template x-if="currentSchedule === null">
        <div>
            <div class="bg-surface border border-outline-variant rounded-3xl p-lg mb-lg shadow-sm">
                <h3 class="text-title-lg font-bold text-on-surface mb-md flex items-center gap-sm">
                    <span class="material-symbols-outlined text-primary">event_note</span>
                    Jadwal Patroli Aktif
                </h3>
                <p class="text-body-md text-secondary mb-md">Pilih salah satu jadwal yang sedang berjalan untuk mulai melakukan patroli.</p>

                <div class="space-y-sm">
                    <template x-for="s in schedules" :key="s.id">
                        <button @click="selectSchedule(s.id)"
                                class="w-full text-left flex items-center gap-md p-md rounded-2xl border border-outline-variant bg-surface-container-lowest hover:border-primary hover:bg-primary/5 transition-all">
                            <div class="w-11 h-11 rounded-xl bg-primary-container flex items-center justify-center flex-shrink-0">
                                <span class="material-symbols-outlined text-primary">route</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-body-md font-bold text-on-surface truncate" x-text="s.name"></p>
                                <p class="text-label-md text-secondary truncate flex items-center gap-xs">
                                    <span class="material-symbols-outlined text-[14px]">location_on</span>
                                    <span x-text="s.area_name"></span>
                                </p>
                                <p class="text-label-md text-secondary truncate flex items-center gap-xs">
                                    <span class="material-symbols-outlined text-[14px]">schedule</span>
                                    <span x-text="s.start_time + ' – ' + s.end_time"></span>
                                    <span class="ml-xs rounded-full px-2 py-0.5 text-[10px] font-bold"
                                          :class="s.patrol_type === 'perimeter' ? 'bg-amber-50 text-amber-700' : 'bg-sky-50 text-sky-700'"
                                          x-text="s.patrol_type === 'perimeter' ? 'Perimeter' : 'Indoor'"></span>
                                </p>
                            </div>
                            <div class="flex flex-col items-end gap-xs flex-shrink-0">
                                <span class="inline-flex items-center gap-xs px-2 py-1 bg-emerald-50 text-emerald-700 text-label-sm font-bold rounded-full border border-emerald-200 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span> Aktif
                                </span>
                                <span class="text-label-md text-secondary whitespace-nowrap" x-text="s.scanned_ids.length + ' / ' + s.checkpoints.length + ' discan'"></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            @include('member.partials.jadwal-hari-ini')
        </div>
    </template>

    {{-- ── Jadwal Terpilih — Info + Checkpoint ──────────────────────────── --}}
    <template x-if="currentSchedule !== null">
        <div>

            {{-- Info Jadwal Aktif --}}
            <div class="bg-gradient-to-r from-primary to-blue-700 text-on-primary rounded-3xl p-lg mb-lg shadow-xl shadow-primary/20 relative overflow-hidden">
                <div class="absolute -right-8 -top-8 opacity-10">
                    <span class="material-symbols-outlined text-[180px]">route</span>
                </div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between gap-sm mb-sm">
                        <div class="flex items-center gap-sm">
                            <span class="inline-flex items-center gap-xs px-3 py-1 bg-white/20 backdrop-blur rounded-full text-label-md font-bold border border-white/20">
                                <span class="w-2 h-2 bg-emerald-400 rounded-full animate-pulse"></span> Sedang Berjalan
                            </span>
                            <span class="text-label-md font-bold opacity-80" x-text="currentSchedule.start_time + ' – ' + currentSchedule.end_time"></span>
                        </div>
                        <button @click="changeSchedule()"
                                class="inline-flex items-center gap-xs px-3 py-1 bg-white/15 hover:bg-white/25 backdrop-blur rounded-full text-label-md font-bold border border-white/20 transition-colors">
                            <span class="material-symbols-outlined text-[16px]">swap_horiz</span>
                            Ganti Jadwal
                        </button>
                    </div>
                    <h3 class="text-headline-md font-bold mb-1" x-text="currentSchedule.name"></h3>
                    <p class="text-body-md opacity-90 flex flex-wrap items-center gap-xs">
                        <span class="material-symbols-outlined text-[18px]">location_on</span>
                        <span x-text="currentSchedule.area_name"></span>
                        <span class="inline-flex items-center gap-xs rounded-full border border-white/30 bg-white/15 px-2 py-0.5 text-label-sm font-bold">
                            <span class="material-symbols-outlined text-[14px]" x-text="isPerimeter ? 'qr_code_2' : 'checklist'"></span>
                            <span x-text="isPerimeter ? 'Perimeter • QR Code' : 'Indoor • Checklist'"></span>
                        </span>
                    </p>

                    {{-- Progress Bar --}}
                    <div class="mt-md bg-black/15 rounded-2xl p-sm border border-white/10">
                        <div class="flex justify-between text-body-sm mb-xs font-semibold">
                            <span class="flex items-center gap-xs">
                                <span class="material-symbols-outlined text-[16px]">flag</span> Progress
                            </span>
                            <span x-text="scannedCount + ' / ' + totalCheckpoints"></span>
                        </div>
                        <div class="w-full h-3 bg-black/20 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-400 rounded-full transition-all duration-700 ease-out"
                                 :style="'width:' + progressPercent + '%'"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ══ AREA CHECKPOINT — Alur pilih → foto ═════════════════════ --}}
            <div class="bg-surface border border-outline-variant rounded-3xl p-lg shadow-sm">

                {{-- ── STEP 0: Petunjuk pilih checkpoint (state awal) ──── --}}
                <template x-if="step === 'idle'">
                    <div class="py-lg text-center">
                        <div class="mx-auto mb-lg flex h-24 w-24 items-center justify-center rounded-3xl"
                             :class="isPerimeter ? 'bg-amber-50' : 'bg-primary-container'">
                            <span class="material-symbols-outlined text-[48px]"
                                  :class="isPerimeter ? 'text-amber-600' : 'text-primary'"
                                  x-text="isPerimeter ? 'qr_code_2' : 'checklist'"></span>
                        </div>
                        <template x-if="isComplete">
                            <div>
                                <h3 class="mb-2 text-headline-md font-bold text-emerald-800">Semua checkpoint sudah dicatat!</h3>
                                <div class="inline-flex items-center gap-sm rounded-2xl border border-emerald-200 bg-emerald-50 px-lg py-md text-title-md font-bold text-emerald-800">
                                    <span class="material-symbols-outlined text-[28px]">celebration</span>
                                    Patroli rute ini selesai
                                </div>
                            </div>
                        </template>
                        <template x-if="!isComplete && !isPerimeter">
                            <div>
                                <h3 class="mb-2 text-headline-md font-bold text-on-surface">Pilih Checkpoint</h3>
                                <p class="mx-auto max-w-md text-body-md text-secondary">Ketuk salah satu checkpoint yang belum dicatat pada daftar di bawah untuk mulai mencatat kehadiran.</p>
                            </div>
                        </template>
                        <template x-if="!isComplete && isPerimeter">
                            <div>
                                <h3 class="mb-2 text-headline-md font-bold text-on-surface">Scan QR Code Perimeter</h3>
                                <p class="mx-auto mb-md max-w-md text-body-md text-secondary">Arahkan kamera ke QR code checkpoint, atau gunakan scanner USB/Bluetooth pada kolom di bawah.</p>

                                <div class="mb-md flex flex-wrap items-center justify-center gap-sm">
                                    <button type="button" @click="startCameraScan()" x-show="!scannerOpen"
                                            class="inline-flex items-center gap-sm rounded-2xl bg-primary px-lg py-md font-bold text-on-primary hover:opacity-90">
                                        <span class="material-symbols-outlined text-[22px]">photo_camera</span>
                                        Buka Kamera
                                    </button>
                                    <button type="button" @click="stopCameraScan()" x-show="scannerOpen"
                                            class="inline-flex items-center gap-sm rounded-2xl border border-outline-variant bg-surface-container px-lg py-md font-bold text-on-surface hover:bg-surface-container-high">
                                        <span class="material-symbols-outlined text-[22px]">videocam_off</span>
                                        Tutup Kamera
                                    </button>
                                </div>

                                <div x-show="scannerOpen" class="mx-auto mb-md max-w-md overflow-hidden rounded-2xl border border-outline-variant bg-black">
                                    <div id="barcode-reader" class="w-full"></div>
                                </div>

                                <div class="mx-auto max-w-md text-left">
                                    <label for="barcode-input" class="mb-1 block text-label-md font-label-md text-secondary">Input QR Code / scanner USB</label>
                                    <div class="flex gap-sm">
                                        <input id="barcode-input" type="text" x-model="scannerInput"
                                               @keydown.enter.prevent="resolveBarcodeInput()"
                                               placeholder="Ketik atau scan QR Code..."
                                               class="min-w-0 flex-1 rounded-xl border border-outline-variant bg-surface-container-low px-sm py-xs font-mono text-body-sm uppercase text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
                                        <button type="button" @click="resolveBarcodeInput()" :disabled="scannerLoading"
                                                class="rounded-xl bg-primary px-md py-xs text-body-sm font-bold text-on-primary disabled:cursor-not-allowed disabled:opacity-60">
                                            <span x-show="!scannerLoading">Validasi</span>
                                            <span x-show="scannerLoading">Cek...</span>
                                        </button>
                                    </div>
                                    <p x-show="scannerError" class="mt-sm rounded-xl border border-red-200 bg-red-50 p-sm text-body-sm text-red-700" x-text="scannerError"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- ── STEP 1: Ambil Foto ──────────────────────────────── --}}
                <template x-if="step === 'photo'">
                    <div class="text-center py-lg">
                        <div class="w-16 h-16 mx-auto mb-md bg-amber-50 rounded-2xl flex items-center justify-center">
                            <span class="material-symbols-outlined text-amber-600 text-[32px]">add_a_photo</span>
                        </div>
                        <h3 class="text-title-lg font-bold text-on-surface mb-1">Ambil Foto Bukti</h3>
                        <p class="text-body-md text-secondary mb-1">Checkpoint: <span class="font-bold text-on-surface" x-text="matchedCheckpointName"></span></p>
                        <p class="text-body-sm text-secondary mb-md">
                            Wajib <span class="font-bold text-on-surface">3–5 foto</span> dokumentasi.
                            <span class="font-bold text-on-surface" x-text="`(${photos.length}/5)`"></span>
                        </p>

                        {{-- Preview foto --}}
                        <template x-if="photoPreviews.length > 0">
                            <div class="grid grid-cols-3 gap-sm max-w-md mx-auto mb-md">
                                <template x-for="(preview, index) in photoPreviews" :key="preview.url">
                                    <div class="relative">
                                        <img :src="preview.url" class="w-full aspect-square object-cover rounded-2xl border-2 border-outline-variant shadow-md" alt="Preview">
                                        <button type="button" @click="removePhoto(index)" :disabled="isSubmitting"
                                                class="absolute -right-2 -top-2 flex h-7 w-7 items-center justify-center rounded-full bg-red-600 text-white shadow-md disabled:opacity-50"
                                                aria-label="Hapus foto">
                                            <span class="material-symbols-outlined text-[16px]">close</span>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <div class="flex flex-wrap items-center justify-center gap-sm mb-md">
                            <label class="inline-flex items-center gap-sm bg-surface-container border border-outline-variant text-on-surface py-md px-lg rounded-2xl font-semibold cursor-pointer hover:bg-surface-container-high transition-colors"
                                   :class="photos.length >= MAX_PHOTOS ? 'opacity-50 pointer-events-none' : ''">
                                <span class="material-symbols-outlined text-[22px]">photo_camera</span>
                                <span x-text="photos.length === 0 ? 'Buka Kamera' : 'Tambah Foto'"></span>
                                <input type="file" accept="image/*" capture="environment" multiple class="hidden" @change="onPhotosSelected($event)">
                            </label>
                        </div>

                        <template x-if="photos.length > 0 && photos.length < MIN_PHOTOS">
                            <p class="mb-md text-body-sm font-semibold text-amber-700">
                                Kurang <span x-text="MIN_PHOTOS - photos.length"></span> foto lagi (minimal 3).
                            </p>
                        </template>

                        {{-- Tombol Kirim --}}
                        <template x-if="photos.length > 0">
                            <div class="mt-md">
                                <button @click="submitScan()"
                                        :disabled="isSubmitting || photos.length < MIN_PHOTOS || photos.length > MAX_PHOTOS"
                                        class="w-full max-w-md mx-auto bg-primary text-on-primary py-lg px-xl rounded-2xl font-bold text-title-lg flex items-center justify-center gap-md transition-all hover:shadow-lg active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed">
                                    <template x-if="isSubmitting">
                                        <span class="material-symbols-outlined animate-spin text-[24px]">progress_activity</span>
                                    </template>
                                    <template x-if="!isSubmitting">
                                        <span class="material-symbols-outlined text-[24px]">send</span>
                                    </template>
                                    <span x-text="isSubmitting ? 'Mengirim...' : 'Simpan'"></span>
                                </button>
                                <button @click="resetToIdle()"
                                        :disabled="isSubmitting"
                                        class="w-full max-w-md mx-auto mt-sm text-secondary py-sm px-xl rounded-2xl font-bold text-title-md flex items-center justify-center gap-sm transition-all hover:bg-surface-container active:scale-[0.98] disabled:opacity-50">
                                    Batal & Ulangi
                                </button>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- ── STEP 2: Sukses ──────────────────────────────────── --}}
                <template x-if="step === 'success'">
                    <div class="text-center py-xl">
                        <div class="w-24 h-24 mx-auto mb-lg bg-emerald-100 rounded-full flex items-center justify-center animate-bounce">
                            <span class="material-symbols-outlined text-emerald-600 text-[48px]">check_circle</span>
                        </div>
                        <h3 class="text-headline-md font-bold text-emerald-800 mb-2" x-text="resultMessage"></h3>
                        <div class="flex items-center justify-center gap-md text-body-md text-secondary mb-lg">
                            <span class="inline-flex items-center gap-xs px-3 py-1 rounded-full bg-emerald-100 text-label-md font-bold text-emerald-700">
                                <span class="material-symbols-outlined text-[16px]">schedule</span>
                                <span>Selesai</span>
                            </span>
                        </div>
                        <button @click="resetToIdle()"
                                class="bg-primary text-on-primary py-md px-xl rounded-2xl font-bold text-body-lg transition-all hover:shadow-lg active:scale-[0.98]">
                            <span class="material-symbols-outlined text-[20px] align-middle mr-1">checklist</span>
                            Pilih Checkpoint Berikutnya
                        </button>
                    </div>
                </template>

                {{-- ── Error state (ditampilkan overlay kalau ada) ──────── --}}
                <template x-if="errorMessage">
                    <div class="mt-md p-md bg-red-50 border border-red-200 rounded-2xl flex items-start gap-sm text-red-800 text-body-sm">
                        <span class="material-symbols-outlined text-red-500 text-[20px] flex-shrink-0 mt-0.5">error</span>
                        <div>
                            <p class="font-semibold mb-1" x-text="errorMessage"></p>
                            <template x-if="isSessionExpired">
                                <button @click="window.location.reload()"
                                        class="text-red-600 underline text-label-md font-bold mt-1 inline-flex items-center gap-xs">
                                    <span class="material-symbols-outlined text-[16px]">refresh</span> Refresh Halaman
                                </button>
                            </template>
                            <template x-if="!isSessionExpired">
                                <button @click="errorMessage = ''; if(step !== 'photo') resetToIdle();"
                                        class="text-red-600 underline text-label-md font-bold">Coba Lagi</button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Daftar Checkpoint (Checklist) — di bawah panel scan --}}
            <div class="bg-surface border border-outline-variant rounded-3xl p-lg mt-lg mb-lg shadow-sm">
                <h3 class="text-title-lg font-bold text-on-surface mb-md flex items-center gap-sm">
                    <span class="material-symbols-outlined text-primary">checklist</span>
                    Checkpoint Rute
                </h3>
                <div class="space-y-sm">
                    <template x-for="(cp, idx) in currentSchedule.checkpoints" :key="cp.id">
                        <button type="button"
                                @click="selectCheckpoint(cp)"
                                :disabled="scannedIds.includes(cp.id) || isPerimeter"
                                class="w-full text-left flex items-center gap-md p-sm rounded-xl border transition-all"
                                :class="scannedIds.includes(cp.id)
                                    ? 'bg-emerald-50 border-emerald-200 cursor-default opacity-90'
                                    : (isPerimeter
                                        ? 'bg-surface-container-lowest border-outline-variant cursor-not-allowed opacity-75'
                                        : 'bg-surface-container-lowest border-outline-variant hover:border-primary hover:bg-primary/5 active:scale-[0.99] cursor-pointer')">
                            {{-- Nomor Urut / Checkmark --}}
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 text-body-sm font-bold transition-all"
                                 :class="scannedIds.includes(cp.id)
                                     ? 'bg-emerald-500 text-white'
                                     : 'bg-surface-container-high text-secondary'">
                                <template x-if="scannedIds.includes(cp.id)">
                                    <span class="material-symbols-outlined text-[20px]">check</span>
                                </template>
                                <template x-if="!scannedIds.includes(cp.id)">
                                    <span x-text="idx + 1"></span>
                                </template>
                            </div>
                            {{-- Info Checkpoint --}}
                            <div class="flex-1 min-w-0">
                                <p class="text-body-md font-semibold text-on-surface truncate"
                                   :class="scannedIds.includes(cp.id) ? 'line-through opacity-60' : ''">
                                    <span x-text="cp.name"></span>
                                </p>
                                <p class="text-label-md truncate"
                                   :class="scannedIds.includes(cp.id) ? 'text-emerald-700' : 'text-secondary'"
                                   x-text="scannedIds.includes(cp.id)
                                       ? 'Sudah dicatat'
                                       : (isPerimeter ? 'Scan QR Code di panel atas' : 'Ketuk untuk mencatat kehadiran')"></p>
                            </div>
                            {{-- Status / Aksi --}}
                            <template x-if="scannedIds.includes(cp.id)">
                                <span class="text-label-sm font-bold text-emerald-700 bg-emerald-100 px-2 py-1 rounded-full flex-shrink-0">Selesai</span>
                            </template>
                            <template x-if="!scannedIds.includes(cp.id) && !isPerimeter">
                                <span class="material-symbols-outlined text-primary flex-shrink-0">chevron_right</span>
                            </template>
                            <template x-if="!scannedIds.includes(cp.id) && isPerimeter">
                                <span class="material-symbols-outlined text-amber-600 flex-shrink-0">qr_code_2</span>
                            </template>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>

@else
{{-- ══════════════════════════════════════════════════════════════════════════
     TIDAK ADA JADWAL AKTIF — Empty State (tetap tampilkan jadwal hari ini)
     ══════════════════════════════════════════════════════════════════════════ --}}
<div class="bg-surface border border-outline-variant rounded-3xl p-xl text-center shadow-sm mb-lg">
    <div class="w-24 h-24 mx-auto mb-lg bg-surface-container-high rounded-3xl flex items-center justify-center opacity-50">
        <span class="material-symbols-outlined text-[48px] text-secondary">event_busy</span>
    </div>
    <h3 class="text-headline-md font-bold text-on-surface mb-2">Tidak ada jadwal patroli aktif</h3>
    <p class="text-body-lg text-secondary max-w-md mx-auto mb-lg">
        @if($todaySchedules->isNotEmpty())
        Belum ada jadwal yang masuk jam aktifnya. Halaman scan akan aktif otomatis saat jadwal mulai.
        @else
        Saat ini belum ada jadwal yang diinput. Silakan hubungi admin untuk membuat jadwal patroli.
        @endif
    </p>
    <a href="{{ route('member.dashboard') }}"
       class="inline-flex items-center gap-sm bg-surface-container border border-outline-variant text-on-surface py-md px-lg rounded-2xl font-semibold hover:bg-surface-container-high transition-colors">
        <span class="material-symbols-outlined text-[20px]">arrow_back</span>
        Kembali ke Beranda
    </a>
</div>

@include('member.partials.jadwal-hari-ini')
@endif

{{-- ══ JavaScript — Pilih Jadwal & Pencatatan Checkpoint ══════════════════ --}}
@if($activeSchedules->isNotEmpty())
@php
    $schedulesData = \App\Support\MemberPatrolSnapshot::toJsonPayload($activeSchedules);
@endphp
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('patrolScan', () => ({
        // ── State ──────────────────────────────────────────────────────────
        schedules: @json($schedulesData),
        currentSchedule: null,  // jadwal yang dipilih petugas (objek dari schedules)
        step: 'idle',           // idle → photo → success
        errorMessage: '',
        isSubmitting: false,
        isSessionExpired: false,
        isOnline: navigator.onLine,

        // ── Scanner QR Code perimeter ─────────────────────────────────────
        scannerOpen: false,
        scannerInput: '',
        scannerError: '',
        scannerLoading: false,
        html5QrScanner: null,
        offlineQrSecret: null,

        // ── Data pencatatan saat ini ───────────────────────────────────────
        scannedIds: [],
        matchedCheckpointId: null,
        matchedCheckpointName: '',
        matchedBarcode: '',
        capturedAt: null,
        pendingClientUuid: null,
        MIN_PHOTOS: 3,
        MAX_PHOTOS: 5,
        photos: [],
        photoPreviews: [],

        // ── Hasil ──────────────────────────────────────────────────────────
        resultMessage: '',

        // ── Computed ───────────────────────────────────────────────────────
        get totalCheckpoints() { return this.currentSchedule ? this.currentSchedule.checkpoints.length : 0; },
        get scannedCount() { return this.scannedIds.length; },
        get progressPercent() { return this.totalCheckpoints > 0 ? Math.round((this.scannedIds.length / this.totalCheckpoints) * 100) : 0; },
        get isComplete() { return this.totalCheckpoints > 0 && this.scannedIds.length >= this.totalCheckpoints; },
        get isPerimeter() { return this.currentSchedule?.patrol_type === 'perimeter'; },

        async init() {
            window.addEventListener('online', () => { this.isOnline = true; });
            window.addEventListener('offline', () => { this.isOnline = false; });

            const queue = window.OfflineQueue;

            if (! queue) {
                return;
            }

            try {
                if (this.isOnline) {
                    await queue.refreshBootstrap();
                }

                const snapshot = await queue.loadBootstrap();

                if (! snapshot) {
                    return;
                }

                this.offlineQrSecret = snapshot.qr_secret ?? null;

                if (! this.isOnline && Array.isArray(snapshot.schedules)) {
                    this.schedules = snapshot.schedules;
                }
            } catch (error) {
                // Abaikan kegagalan cache; halaman tetap memakai data server.
            }
        },

        // ═══ STEP PICK: Petugas memilih jadwal aktif ══════════════════════
        selectSchedule(id) {
            const s = this.schedules.find(x => x.id === id);
            if (!s) return;
            this.stopCameraScan();
            this.currentSchedule = s;
            this.scannedIds = s.scanned_ids;
            this.step = 'idle';
            this.errorMessage = '';
            this.scannerError = '';
            this.scannerInput = '';
            this.matchedBarcode = '';
            this.capturedAt = null;
            this.pendingClientUuid = null;
        },

        changeSchedule() {
            this.stopCameraScan();
            this.currentSchedule = null;
            this.scannedIds = [];
            this.step = 'idle';
            this.errorMessage = '';
            this.scannerError = '';
            this.scannerInput = '';
            this.matchedBarcode = '';
            this.capturedAt = null;
            this.pendingClientUuid = null;
            this.resetPhotos();
        },

        // ═══ STEP 1: Petugas memilih checkpoint ═══════════════════════════
        selectCheckpoint(cp) {
            // Perimeter wajib lewat scan QR Code.
            if (this.isPerimeter || this.scannedIds.includes(cp.id)) {
                return;
            }

            this.errorMessage = '';
            this.matchedCheckpointId = cp.id;
            this.matchedCheckpointName = cp.name;
            this.matchedBarcode = '';
            this.markCaptureTime();

            // Langsung ke langkah foto
            this.resetPhotos();
            this.step = 'photo';
        },

        // ═══ STEP 2: Foto dipilih / ditambahkan ══════════════════════════
        onPhotosSelected(event) {
            const files = Array.from(event.target.files || []);
            if (!files.length) return;

            const remaining = Math.max(this.MAX_PHOTOS - this.photos.length, 0);
            const accepted = files.slice(0, remaining);

            accepted.forEach((file) => {
                if (!file.type.startsWith('image/')) return;

                this.photos.push(file);
                this.photoPreviews.push({
                    url: URL.createObjectURL(file),
                    name: file.name,
                });
            });

            if (files.length > remaining) {
                this.errorMessage = `Maksimal ${this.MAX_PHOTOS} foto bukti.`;
            } else {
                this.errorMessage = '';
            }

            // Reset input agar file yang sama bisa dipilih lagi.
            event.target.value = '';
        },

        removePhoto(index) {
            if (this.isSubmitting) return;

            const preview = this.photoPreviews[index];
            if (preview) {
                URL.revokeObjectURL(preview.url);
            }

            this.photos.splice(index, 1);
            this.photoPreviews.splice(index, 1);
            this.errorMessage = '';
        },

        resetPhotos() {
            this.photoPreviews.forEach((preview) => URL.revokeObjectURL(preview.url));
            this.photos = [];
            this.photoPreviews = [];
        },

        // ═══ PERIMETER: Resolve QR Code ═══════════════════════════════════
        resolveBarcodeInput() {
            this.resolveBarcode(this.scannerInput);
        },

        async resolveBarcode(code) {
            const barcode = String(code || '').trim();

            if (! barcode) {
                this.scannerError = 'Masukkan atau scan QR Code terlebih dahulu.';
                return;
            }

            if (! navigator.onLine) {
                this.scannerLoading = true;
                await this.resolveBarcodeOffline(barcode);
                this.scannerLoading = false;

                return;
            }

            this.scannerLoading = true;
            this.scannerError = '';
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const res = await fetch('{{ route("member.patrol.resolve-barcode") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        patrol_schedule_id: this.currentSchedule.id,
                        barcode,
                    }),
                });

                const data = await res.json();

                if (! res.ok || ! data.success) {
                    this.scannerError = data.message || 'QR Code tidak valid.';
                    return;
                }

                await this.stopCameraScan();
                this.matchedCheckpointId = data.checkpoint.id;
                this.matchedCheckpointName = data.checkpoint.name;
                this.matchedBarcode = barcode;
                this.markCaptureTime();
                this.scannerInput = '';
                this.scannerError = '';
                this.resetPhotos();
                this.step = 'photo';
            } catch (error) {
                // Koneksi putus: coba validasi tanda tangan QR secara offline.
                const handled = await this.resolveBarcodeOffline(barcode);

                if (! handled) {
                    this.scannerError = this.scannerError
                        || 'Gagal memvalidasi QR Code. Periksa koneksi internet Anda.';
                }
            } finally {
                this.scannerLoading = false;
            }
        },

        async resolveBarcodeOffline(value) {
            const fallbackError = 'QR Code tidak dapat divalidasi offline. '
                + 'Gunakan label QR bertanda tangan atau scan saat online.';

            if (! window.OfflineQueue || ! this.offlineQrSecret) {
                this.scannerError = fallbackError;

                return false;
            }

            const parts = String(value || '').trim().split('.');

            if (parts.length !== 4 || parts[0] !== 'PRM1' || ! /^\d+$/.test(parts[1])) {
                this.scannerError = fallbackError;

                return false;
            }

            const [prefix, checkpointId, barcodeValue, signature] = parts;

            try {
                const expected = await window.OfflineQueue.hmacSha256Base64Url(
                    `${prefix}.${checkpointId}.${barcodeValue}`,
                    this.offlineQrSecret
                );

                if (expected !== signature) {
                    this.scannerError = 'QR Code tidak valid (tanda tangan tidak cocok).';

                    return false;
                }
            } catch (error) {
                this.scannerError = fallbackError;

                return false;
            }

            const checkpoint = this.currentSchedule?.checkpoints?.find(
                (cp) => Number(cp.id) === Number(checkpointId)
            );

            if (! checkpoint) {
                this.scannerError = 'QR Code bukan bagian dari rute jadwal ini.';

                return false;
            }

            await this.stopCameraScan();
            this.matchedCheckpointId = checkpoint.id;
            this.matchedCheckpointName = checkpoint.name;
            this.matchedBarcode = String(value).trim();
            this.markCaptureTime();
            this.scannerInput = '';
            this.scannerError = '';
            this.resetPhotos();
            this.step = 'photo';

            return true;
        },

        async startCameraScan() {
            if (this.scannerOpen) return;

            this.scannerError = '';

            if (typeof window.Html5Qrcode === 'undefined') {
                this.scannerError = 'Fitur kamera tidak tersedia. Gunakan input QR Code manual.';
                return;
            }

            this.scannerOpen = true;
            await this.$nextTick();

            try {
                this.html5QrScanner = new window.Html5Qrcode('barcode-reader');

                await this.html5QrScanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 250, height: 140 } },
                    async (decodedText) => {
                        await this.stopCameraScan();
                        this.scannerInput = decodedText;
                        await this.resolveBarcode(decodedText);
                    },
                    () => {}
                );
            } catch (error) {
                this.scannerOpen = false;
                this.scannerError = 'Kamera tidak dapat dibuka. Periksa izin kamera atau gunakan input manual.';
            }
        },

        async stopCameraScan() {
            if (this.html5QrScanner) {
                try {
                    await this.html5QrScanner.stop();
                    await this.html5QrScanner.clear();
                } catch (error) {
                    // Kamera mungkin sudah berhenti.
                }

                this.html5QrScanner = null;
            }

            this.scannerOpen = false;
        },

        // ═══ STEP 3: Submit ke server ════════════════════════════════════
        async submitScan() {
            if (this.isSubmitting) return;

            if (this.photos.length < this.MIN_PHOTOS) {
                this.errorMessage = `Foto bukti minimal ${this.MIN_PHOTOS} foto.`;
                return;
            }

            if (this.photos.length > this.MAX_PHOTOS) {
                this.errorMessage = `Foto bukti maksimal ${this.MAX_PHOTOS} foto.`;
                return;
            }

            this.pendingClientUuid = this.pendingClientUuid || this.makeClientUuid();
            this.capturedAt = this.capturedAt || this.localDateTime();

            if (!navigator.onLine) {
                this.isSubmitting = true;
                await this.queueOfflineScan();
                this.isSubmitting = false;

                return;
            }

            this.isSubmitting = true;
            this.errorMessage = '';
            this.isSessionExpired = false;

            const formData = new FormData();
            formData.append('patrol_schedule_id', this.currentSchedule.id);

            if (this.isPerimeter) {
                formData.append('barcode', this.matchedBarcode);
            } else {
                formData.append('checkpoint_id', this.matchedCheckpointId);
            }

            if (this.capturedAt) {
                formData.append('captured_at', this.capturedAt);
            }

            if (this.pendingClientUuid) {
                formData.append('client_uuid', this.pendingClientUuid);
            }

            this.photos.forEach((photo) => formData.append('photos[]', photo));

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const res = await fetch('{{ route("member.patrol.scan") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                // 1. Cek Error 419 (CSRF/Session Expired)
                if (res.status === 419) {
                    this.errorMessage = 'Sesi Anda telah berakhir. Silakan refresh halaman untuk melanjutkan.';
                    this.isSessionExpired = true;
                    this.isSubmitting = false;
                    return;
                }

                const data = await res.json();

                // 2. Cek Error 422 Validasi Form Request (bukan validasi logic custom)
                if (res.status === 422 && data.errors) {
                    let errorList = [];
                    for (const field in data.errors) {
                        errorList.push(data.errors[field][0]); // Ambil pesan pertama dari tiap field
                    }
                    this.errorMessage = errorList.length > 1
                        ? errorList.join(' • ')
                        : errorList[0];
                    this.isSubmitting = false;
                    // JANGAN resetToIdle(), biarkan user tetap di step saat ini (misal: step 'photo') untuk ambil ulang foto.
                    return;
                }

                // 3. Cek Error/Ditolak oleh Custom Logic di Controller
                if (!res.ok || !data.success) {
                    this.errorMessage = data.message || 'Terjadi kesalahan saat mengirim data.';
                    this.isSubmitting = false;
                    // Jika ditolak karena duplikat, biarkan user tetap di step foto.
                    return;
                }

                // ── Sukses ──
                this.resultMessage = data.message;

                // Update UI progress tanpa reload
                this.scannedIds = data.scanned_ids;
                this.currentSchedule.scanned_ids = data.scanned_ids;
                this.step = 'success';

            } catch (err) {
                // Koneksi putus saat mengirim: simpan ke antrean offline dengan
                // UUID yang sama agar retry berikutnya tidak membuat data ganda.
                this.isSubmitting = false;
                await this.queueOfflineScan();
                return;
            } finally {
                this.isSubmitting = false;
            }
        },

        // ═══ OFFLINE: metadata & antrean sinkronisasi ════════════════════
        makeClientUuid() {
            return window.OfflineQueue?.newUuid?.() ?? null;
        },

        localDateTime() {
            return window.OfflineQueue?.formatDateTime?.() ?? null;
        },

        markCaptureTime() {
            this.capturedAt = this.localDateTime();
            this.pendingClientUuid = this.makeClientUuid();
        },

        async queueOfflineScan() {
            const queue = window.OfflineQueue;

            if (!queue) {
                this.errorMessage = 'Penyimpanan offline tidak tersedia di perangkat ini.';
                return;
            }

            try {
                await queue.enqueueScan({
                    clientUuid: this.pendingClientUuid,
                    scheduleId: this.currentSchedule.id,
                    checkpointId: this.isPerimeter ? null : this.matchedCheckpointId,
                    barcode: this.isPerimeter ? this.matchedBarcode : null,
                    checkpointName: this.matchedCheckpointName,
                    areaName: this.currentSchedule.area_name,
                    photos: this.photos,
                    capturedAt: this.capturedAt,
                });

                this.scannedIds = [...new Set([...this.scannedIds, this.matchedCheckpointId])];
                this.currentSchedule.scanned_ids = this.scannedIds;
                this.resultMessage = 'Tersimpan di perangkat. Data akan dikirim otomatis saat kembali online.';
                this.errorMessage = '';
                this.step = 'success';
            } catch (error) {
                this.errorMessage = 'Gagal menyimpan data ke perangkat. Coba lagi.';
            }
        },

        // ═══ Reset ke idle ═══════════════════════════════════════════════
        resetToIdle() {
            this.stopCameraScan();
            this.step = 'idle';
            this.errorMessage = '';
            this.scannerError = '';
            this.scannerInput = '';
            this.matchedCheckpointId = null;
            this.matchedCheckpointName = '';
            this.matchedBarcode = '';
            this.capturedAt = null;
            this.pendingClientUuid = null;
            this.resetPhotos();
            this.resultMessage = '';
        },
    }));
});
</script>
@endif

</x-member-layout>
