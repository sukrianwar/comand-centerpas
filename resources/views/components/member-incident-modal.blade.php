@props([
    'areas' => [],
    'suggestedAreaId' => null,
])

@php
    $categoryIcons = [
        'kebakaran' => 'local_fire_department',
        'kebocoran' => 'plumbing',
        'orang_mencurigakan' => 'person_alert',
        'kerusakan' => 'build',
        'kecelakaan' => 'emergency',
        'lainnya' => 'help',
    ];
@endphp

<div x-data="memberIncidentForm(@js($areas), @js($suggestedAreaId))"
     x-on:open-incident-modal.window="openModal()"
     x-on:keydown.escape.window="closeModal()"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-[70] flex items-center justify-center p-md"
     role="dialog"
     aria-modal="true"
     aria-labelledby="incident-modal-title">
    <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="closeModal()"></div>

    <div class="relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-surface shadow-2xl">
        {{-- Header --}}
        <div class="flex items-start justify-between gap-sm border-b border-outline-variant bg-surface-container-low p-md">
            <div>
                <p class="text-label-md font-bold uppercase tracking-widest text-secondary">Member Area</p>
                <h3 id="incident-modal-title" class="text-headline-md font-bold text-on-surface">Laporkan Insiden / Temuan</h3>
            </div>
            <button type="button" @click="closeModal()"
                    class="p-xs text-on-surface-variant transition-colors hover:bg-surface-container rounded-full"
                    aria-label="Tutup modal">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        {{-- Success state --}}
        <div x-show="success" class="flex flex-1 flex-col items-center justify-center p-xl text-center">
            <div class="mb-lg flex h-20 w-20 items-center justify-center rounded-full"
                 :class="success?.offline ? 'bg-amber-100' : 'bg-emerald-100'">
                <span class="material-symbols-outlined text-[42px]"
                      :class="success?.offline ? 'text-amber-600' : 'text-emerald-600'"
                      x-text="success?.offline ? 'cloud_upload' : 'check_circle'"></span>
            </div>
            <h4 class="mb-2 text-headline-md font-bold"
                :class="success?.offline ? 'text-amber-800' : 'text-emerald-800'"
                x-text="success?.offline ? 'Laporan tersimpan di perangkat' : 'Laporan berhasil dikirim'"></h4>
            <p class="mb-sm text-body-md text-secondary" x-show="!success?.offline">
                Nomor laporan
                <span class="font-bold text-on-surface" x-text="success ? success.code : ''"></span>
            </p>
            <p class="mb-lg max-w-sm text-body-sm text-secondary"
               x-text="success?.offline
                   ? 'Belum terkirim ke server. Laporan akan dikirim otomatis saat perangkat kembali online.'
                   : 'Laporan Anda sudah masuk ke Command Center dan akan ditinjau oleh admin.'"></p>
            <div class="flex flex-wrap justify-center gap-sm">
                <button type="button" @click="resetForAnother()"
                        class="inline-flex items-center gap-xs rounded-xl bg-primary px-md py-sm text-body-sm font-bold text-on-primary transition-colors hover:bg-surface-tint">
                    <span class="material-symbols-outlined text-[18px]">add</span>
                    Lapor Lagi
                </button>
                <button type="button" @click="closeModal()"
                        class="rounded-xl border border-outline-variant px-md py-sm text-body-sm font-bold text-on-surface transition-colors hover:bg-surface-container">
                    Tutup
                </button>
            </div>
        </div>

        {{-- Form --}}
        <form x-ref="form" x-show="!success" @submit.prevent="submit()" class="flex min-h-0 flex-1 flex-col">
            <div x-ref="formBody" class="flex-1 space-y-md overflow-y-auto p-md">
                <input type="hidden" name="priority" value="medium">

                <div x-show="generalError"
                     class="flex items-start gap-sm rounded-xl border border-red-200 bg-red-50 px-sm py-xs text-body-sm text-red-800">
                    <span class="material-symbols-outlined flex-shrink-0 text-[18px] text-red-500">error</span>
                    <span x-text="generalError"></span>
                </div>

                {{-- Kategori --}}
                <div>
                    <label class="mb-xs block text-body-sm font-bold text-on-surface">
                        Kategori <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-xs sm:grid-cols-3">
                        @foreach(\App\Models\Incident::CATEGORIES as $value => $label)
                        <label class="relative cursor-pointer">
                            <input type="radio" name="category" value="{{ $value }}" x-model="form.category" class="peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0" required>
                            <div class="flex flex-col items-center gap-xs rounded-xl border border-outline-variant bg-surface-container-lowest px-xs py-sm text-center transition-all hover:border-primary/50 peer-checked:border-primary peer-checked:bg-primary/10 peer-checked:text-primary">
                                <span class="material-symbols-outlined text-[22px]">{{ $categoryIcons[$value] ?? 'report_problem' }}</span>
                                <span class="text-[11px] font-semibold leading-tight">{{ $label }}</span>
                            </div>
                        </label>
                        @endforeach
                    </div>
                    <p x-show="errors.category" x-text="errors.category?.[0]" class="mt-1 text-[11px] text-red-600"></p>
                </div>

                {{-- Judul --}}
                <div>
                    <label for="incident-title" class="mb-xs block text-body-sm font-bold text-on-surface">
                        Judul Laporan <span class="text-red-500">*</span>
                    </label>
                    <input id="incident-title" x-ref="titleInput" name="title" type="text" maxlength="200" required
                           x-model="form.title"
                           placeholder="Contoh: Kebocoran pipa di area parkir"
                           class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-sm py-xs text-body-sm text-on-surface outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10">
                    <p x-show="errors.title" x-text="errors.title?.[0]" class="mt-1 text-[11px] text-red-600"></p>
                </div>

                {{-- Area --}}
                <div>
                    <label for="incident-area" class="mb-xs block text-body-sm font-bold text-on-surface">
                        Area <span class="text-red-500">*</span>
                    </label>
                    <select id="incident-area" name="area_id" x-model="form.area_id" required
                            :disabled="areas.length === 0"
                            class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-sm py-xs text-body-sm text-on-surface outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10 disabled:opacity-50">
                        <option value="">Pilih area...</option>
                        @foreach($areas as $area)
                            <option value="{{ $area['id'] }}">{{ $area['name'] }}</option>
                        @endforeach
                    </select>
                    <p x-show="suggestedAreaId && form.area_id === suggestedAreaId"
                       class="mt-1 text-[11px] text-secondary">
                        Area disarankan dari jadwal patroli aktif.
                    </p>
                    <p x-show="areas.length === 0" class="mt-1 text-[11px] text-red-600">
                        Belum ada area. Hubungi admin terlebih dahulu.
                    </p>
                    <p x-show="errors.area_id" x-text="errors.area_id?.[0]" class="mt-1 text-[11px] text-red-600"></p>
                </div>

                {{-- Deskripsi --}}
                <div>
                    <label for="incident-description" class="mb-xs block text-body-sm font-bold text-on-surface">
                        Deskripsi <span class="text-red-500">*</span>
                    </label>
                    <textarea id="incident-description" name="description" rows="4" maxlength="2000" required
                              x-model="form.description"
                              placeholder="Jelaskan kondisi, lokasi detail, dan hal penting lainnya..."
                              class="w-full resize-none rounded-xl border border-outline-variant bg-surface-container-lowest px-sm py-xs text-body-sm text-on-surface outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10"></textarea>
                    <p x-show="errors.description" x-text="errors.description?.[0]" class="mt-1 text-[11px] text-red-600"></p>
                </div>

                {{-- Foto --}}
                <div>
                    <span class="mb-xs block text-body-sm font-bold text-on-surface">
                        Foto Bukti <span class="text-red-500">*</span>
                    </span>

                    <template x-if="photoPreviews.length > 0">
                        <div class="mb-sm grid grid-cols-3 gap-xs">
                            <template x-for="(preview, index) in photoPreviews" :key="preview.url">
                                <div class="relative">
                                    <img :src="preview.url" :alt="`Preview foto bukti ${index + 1}`"
                                         class="aspect-square w-full rounded-xl border border-outline-variant object-cover">
                                    <button type="button" @click="removePhoto(index)"
                                            :disabled="isSubmitting || isCompressing"
                                            class="absolute -right-2 -top-2 flex h-7 w-7 items-center justify-center rounded-full bg-red-600 text-white shadow-md disabled:opacity-50"
                                            aria-label="Hapus foto">
                                        <span class="material-symbols-outlined text-[16px]">close</span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </template>

                    <label class="inline-flex cursor-pointer items-center gap-sm rounded-xl border border-outline-variant bg-surface-container-lowest px-sm py-xs text-body-sm font-semibold text-on-surface transition-colors hover:bg-surface-container"
                           :class="(photos.length >= MAX_PHOTOS || isCompressing) ? 'opacity-50 pointer-events-none' : ''">
                        <span class="material-symbols-outlined text-[20px] text-primary">photo_camera</span>
                        <span x-text="isCompressing ? 'Mengompres...' : (photos.length === 0 ? 'Ambil Foto' : 'Tambah Foto')"></span>
                        <input x-ref="photoInput" type="file" name="photos[]"
                               accept="image/jpeg,image/png,image/webp" capture="environment" multiple
                               class="hidden" @change="onPhotosSelected($event)">
                    </label>
                    <p class="mt-1 text-[11px] text-secondary">
                        Wajib 2–5 foto. Foto otomatis dikompres, maksimal 5 MB per foto.
                        <span class="font-semibold text-on-surface" x-text="`(${photos.length}/${MAX_PHOTOS})`"></span>
                    </p>
                    <p x-show="photos.length > 0 && photos.length < MIN_PHOTOS"
                       class="mt-1 text-[11px] font-semibold text-amber-700">
                        Kurang <span x-text="MIN_PHOTOS - photos.length"></span> foto lagi (minimal 2).
                    </p>
                    <p x-show="errors.photos" x-text="errors.photos?.[0]" class="mt-1 text-[11px] text-red-600"></p>
                </div>

            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-end gap-sm border-t border-outline-variant bg-surface-container-low p-md">
                <button type="button" @click="closeModal()" :disabled="isSubmitting"
                        class="rounded-xl px-md py-sm text-body-sm font-bold text-secondary transition-colors hover:bg-surface-container disabled:opacity-50">
                    Batal
                </button>
                <button type="submit" :disabled="isSubmitting || areas.length === 0"
                        class="inline-flex items-center gap-xs rounded-xl bg-primary px-md py-sm text-body-sm font-bold text-on-primary shadow-sm transition-all hover:bg-surface-tint active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50">
                    <span class="material-symbols-outlined text-[18px]" :class="isSubmitting ? 'animate-spin' : ''"
                          x-text="isSubmitting ? 'progress_activity' : 'send'"></span>
                    <span x-text="isSubmitting ? 'Mengirim...' : 'Kirim Laporan'"></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
window.memberIncidentForm = function (areas, suggestedAreaId) {
    const emptyForm = () => ({
        title: '',
        category: '',
        priority: 'medium',
        area_id: suggestedAreaId ? String(suggestedAreaId) : '',
        description: '',
    });

    return {
        open: false,
        isSubmitting: false,
        areas: areas || [],
        suggestedAreaId: suggestedAreaId ? String(suggestedAreaId) : null,
        form: emptyForm(),
        errors: {},
        generalError: '',
        success: null,
        photos: [],
        photoPreviews: [],
        isCompressing: false,
        MIN_PHOTOS: 2,
        MAX_PHOTOS: 5,
        lastFocused: null,
        mainOverflow: '',

        openModal() {
            if (this.open) {
                return;
            }

            this.lastFocused = document.activeElement;
            this.open = true;
            this.lockScroll();
            this.$nextTick(() => this.$refs.titleInput?.focus());
        },

        closeModal() {
            if (!this.open || this.isSubmitting) {
                return;
            }

            this.open = false;
            this.unlockScroll();
            this.resetForm();

            this.$nextTick(() => this.lastFocused?.focus?.());
        },

        resetForm() {
            this.form = emptyForm();
            this.errors = {};
            this.generalError = '';
            this.success = null;
            this.resetPhotos();
        },

        resetForAnother() {
            this.resetForm();
            this.$nextTick(() => this.$refs.titleInput?.focus());
        },

        removePhoto(index) {
            if (this.isSubmitting || this.isCompressing) {
                return;
            }

            const preview = this.photoPreviews[index];

            if (preview) {
                URL.revokeObjectURL(preview.url);
            }

            this.photos.splice(index, 1);
            this.photoPreviews.splice(index, 1);
            this.errors = Object.fromEntries(
                Object.entries(this.errors).filter(([key]) => key !== 'photos')
            );
        },

        resetPhotos() {
            this.photoPreviews.forEach((preview) => URL.revokeObjectURL(preview.url));
            this.photos = [];
            this.photoPreviews = [];

            if (this.$refs.photoInput) {
                this.$refs.photoInput.value = '';
            }
        },

        async onPhotosSelected(event) {
            const files = Array.from(event.target.files || []);

            // Reset input agar file yang sama bisa dipilih lagi.
            event.target.value = '';

            if (!files.length) {
                return;
            }

            const remaining = Math.max(this.MAX_PHOTOS - this.photos.length, 0);

            if (remaining === 0) {
                this.errors = { ...this.errors, photos: [`Maksimal ${this.MAX_PHOTOS} foto bukti.`] };
                return;
            }

            if (files.length > remaining) {
                this.errors = { ...this.errors, photos: [`Maksimal ${this.MAX_PHOTOS} foto bukti.`] };
            } else {
                this.errors = Object.fromEntries(
                    Object.entries(this.errors).filter(([key]) => key !== 'photos')
                );
            }

            const accepted = files.slice(0, remaining);

            this.isCompressing = true;

            try {
                for (const file of accepted) {
                    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                        this.errors = { ...this.errors, photos: ['Format foto harus JPEG, PNG, atau WebP.'] };
                        continue;
                    }

                    // Kompres seluruh foto sebelum upload/antrean offline.
                    const compressed = window.OfflineQueue?.compressImage
                        ? await window.OfflineQueue.compressImage(file)
                        : file;

                    if (compressed.size > 5 * 1024 * 1024) {
                        this.errors = { ...this.errors, photos: ['Ukuran foto maksimal 5 MB.'] };
                        continue;
                    }

                    this.photos.push(compressed);
                    this.photoPreviews.push({
                        url: URL.createObjectURL(compressed),
                        name: compressed.name,
                    });
                }
            } finally {
                this.isCompressing = false;
            }
        },

        async submit() {
            if (this.isSubmitting || this.isCompressing) {
                return;
            }

            this.generalError = '';
            this.errors = {};

            if (this.photos.length < this.MIN_PHOTOS) {
                this.errors = {
                    ...this.errors,
                    photos: [`Foto bukti minimal ${this.MIN_PHOTOS} foto.`],
                };
                this.generalError = 'Periksa kembali isian laporan.';
                this.scrollToTop();
                return;
            }

            if (this.photos.length > this.MAX_PHOTOS) {
                this.errors = {
                    ...this.errors,
                    photos: [`Foto bukti maksimal ${this.MAX_PHOTOS} foto.`],
                };
                this.generalError = 'Periksa kembali isian laporan.';
                this.scrollToTop();
                return;
            }

            const capturedAt = window.OfflineQueue?.formatDateTime?.() ?? null;
            const clientUuid = window.OfflineQueue?.newUuid?.() ?? null;

            if (!navigator.onLine) {
                this.isSubmitting = true;
                await this.queueOffline(capturedAt, clientUuid);
                this.isSubmitting = false;
                return;
            }

            this.isSubmitting = true;

            const formData = new FormData(this.$refs.form);

            this.photos.forEach((photo, index) => {
                formData.append('photos[]', photo, photo.name || `foto-insiden-${index + 1}.jpg`);
            });

            if (capturedAt) {
                formData.append('captured_at', capturedAt);
            }

            if (clientUuid) {
                formData.append('client_uuid', clientUuid);
            }

            let response;

            try {
                response = await fetch('{{ route('member.incidents.store') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: formData,
                });
            } catch (error) {
                // Koneksi putus: simpan laporan ke antrean offline.
                this.isSubmitting = false;
                await this.queueOffline(capturedAt, clientUuid);
                return;
            }

            try {
                if (response.status === 419) {
                    this.generalError = 'Sesi Anda berakhir. Muat ulang halaman lalu coba lagi.';
                    this.scrollToTop();
                    return;
                }

                const data = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    this.errors = data.errors || {};
                    this.generalError = 'Periksa kembali isian laporan.';
                    this.scrollToTop();
                    return;
                }

                if (!response.ok || !data.success) {
                    this.generalError = data.message || 'Laporan gagal dikirim. Silakan coba lagi.';
                    this.scrollToTop();
                    return;
                }

                this.success = data.incident;
                this.resetPhotos();
            } finally {
                this.isSubmitting = false;
            }
        },

        async queueOffline(capturedAt, clientUuid) {
            const queue = window.OfflineQueue;

            if (!queue) {
                this.generalError = 'Penyimpanan offline tidak tersedia di perangkat ini.';
                this.scrollToTop();
                return;
            }

            try {
                await queue.enqueueIncident({
                    clientUuid,
                    title: this.form.title,
                    category: this.form.category,
                    priority: this.form.priority,
                    areaId: this.form.area_id,
                    description: this.form.description,
                    photos: this.photos,
                    capturedAt,
                });

                this.success = { code: null, offline: true };
                this.resetPhotos();
            } catch (error) {
                this.generalError = 'Gagal menyimpan laporan ke perangkat. Coba lagi.';
                this.scrollToTop();
            }
        },

        scrollToTop() {
            this.$nextTick(() => this.$refs.formBody?.scrollTo({ top: 0, behavior: 'smooth' }));
        },

        lockScroll() {
            const main = document.querySelector('main');

            if (main) {
                this.mainOverflow = main.style.overflow;
                main.style.overflow = 'hidden';
            }
        },

        unlockScroll() {
            const main = document.querySelector('main');

            if (main) {
                main.style.overflow = this.mainOverflow || '';
            }
        },
    };
};
</script>
