<x-member-layout>

<div class="mb-lg border-b border-outline-variant pb-md">
    <a href="{{ route('member.tank-inspections.index') }}" class="mb-xs inline-flex items-center gap-xs text-label-md font-semibold text-secondary hover:text-primary">
        <span class="material-symbols-outlined text-[16px]">arrow_back</span>
        Riwayat Pengecekan
    </a>
    <h2 class="text-headline-md font-bold text-on-surface mb-1">Pengecekan Mobil Tangki</h2>
    <p class="text-body-lg text-secondary">Isi data kendaraan, hasil checklist, dan foto pengecekan. Hasil akan dikirim ke approver via email.</p>
</div>

@if($items->isEmpty())
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-md text-body-sm text-amber-800">
        <p class="font-bold">Belum ada item checklist aktif.</p>
        <p class="mt-xs">Hubungi Admin/Supervisor untuk mengaktifkan item checklist pengecekan mobil tangki terlebih dahulu.</p>
    </div>
@else

<div x-data="tankInspectionForm({{ $items->count() }})">

    <div x-show="!isOnline" x-cloak
         class="mb-lg flex items-start gap-sm rounded-2xl border border-amber-200 bg-amber-50 px-md py-sm text-body-sm font-semibold text-amber-800">
        <span class="material-symbols-outlined text-[20px] flex-shrink-0">wifi_off</span>
        <span>Mode offline: data pengecekan dan foto disimpan di perangkat lalu dikirim otomatis saat kembali terhubung ke jaringan lokal.</span>
    </div>

    @if($errors->any())
        <div class="mb-md rounded-xl border border-red-200 bg-red-50 p-md text-red-700" role="alert">
            <p class="text-body-sm font-bold">Periksa kembali isian Anda:</p>
            <ul class="mt-xs list-disc pl-md text-body-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div x-show="formErrors.length > 0" x-cloak class="mb-md rounded-xl border border-red-200 bg-red-50 p-md text-red-700" role="alert">
        <p class="text-body-sm font-bold">Periksa kembali isian Anda:</p>
        <ul class="mt-xs list-disc pl-md text-body-sm">
            <template x-for="error in formErrors" :key="error">
                <li x-text="error"></li>
            </template>
        </ul>
    </div>

    <div x-show="offlineSuccess" x-cloak class="rounded-3xl border border-emerald-200 bg-emerald-50 p-lg text-center shadow-sm">
        <span class="material-symbols-outlined text-[56px] text-emerald-600">cloud_upload</span>
        <h3 class="mt-sm text-title-lg font-bold text-emerald-800">Tersimpan di perangkat</h3>
        <p class="mt-xs text-body-sm text-emerald-700" x-text="successMessage"></p>
        <div class="mt-md flex flex-col-reverse justify-center gap-sm sm:flex-row">
            <a href="{{ route('member.tank-inspections.index') }}"
               class="rounded-xl border border-emerald-300 px-md py-sm text-center text-body-sm font-bold text-emerald-800 hover:bg-emerald-100">
                Lihat Riwayat
            </a>
            <button type="button" @click="startNewInspection()"
                    class="rounded-xl bg-primary px-md py-sm text-body-sm font-bold text-on-primary hover:opacity-90">
                Buat Pengecekan Baru
            </button>
        </div>
    </div>

    <form method="POST" action="{{ route('member.tank-inspections.store') }}" enctype="multipart/form-data"
          x-ref="form"
          x-show="!offlineSuccess"
          @submit="handleSubmit($event)"
          class="space-y-lg pb-8">
        @csrf

        {{-- Data Kendaraan --}}
        <div class="rounded-3xl border border-outline-variant bg-surface p-lg shadow-sm">
            <h3 class="mb-md flex items-center gap-sm text-title-lg font-bold text-on-surface">
                <span class="material-symbols-outlined text-primary">local_shipping</span>
                Data Kendaraan
            </h3>

            <div class="grid grid-cols-1 gap-md sm:grid-cols-2">
                <div>
                    <label for="plate_number" class="mb-xs block text-body-sm font-bold text-on-surface">
                        Plat Nomor <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="plate_number" name="plate_number" value="{{ old('plate_number') }}" required maxlength="30"
                           placeholder="Contoh: B 1234 XYZ"
                           class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-sm py-xs text-body-sm uppercase text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
                    @error('plate_number') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="driver_name" class="mb-xs block text-body-sm font-bold text-on-surface">
                        Nama Sopir <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="driver_name" name="driver_name" value="{{ old('driver_name') }}" required maxlength="150"
                           placeholder="Nama lengkap sopir"
                           class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-sm py-xs text-body-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
                    @error('driver_name') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="company" class="mb-xs block text-body-sm font-bold text-on-surface">
                        Perusahaan / Ekspedisi <span class="text-secondary font-normal">(opsional)</span>
                    </label>
                    <input type="text" id="company" name="company" value="{{ old('company') }}" maxlength="150"
                           placeholder="Nama perusahaan"
                           class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-sm py-xs text-body-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
                    @error('company') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>

            </div>
        </div>

        {{-- Checklist --}}
        <div class="rounded-3xl border border-outline-variant bg-surface p-lg shadow-sm">
            <h3 class="mb-md flex items-center gap-sm text-title-lg font-bold text-on-surface">
                <span class="material-symbols-outlined text-primary">checklist</span>
                Hasil Checklist
            </h3>

            <div class="space-y-md">
                @foreach($items as $index => $item)
                    @php
                        $oldResult = old("answers.{$index}.result");
                        $oldNotes = old("answers.{$index}.notes");
                    @endphp
                    <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-md">
                        <input type="hidden" name="answers[{{ $index }}][checklist_item_id]" value="{{ $item->id }}">
                        <p class="text-body-md font-bold text-on-surface">{{ $loop->iteration }}. {{ $item->name }}</p>
                        @if($item->description)
                            <p class="mt-0.5 text-label-md text-secondary">{{ $item->description }}</p>
                        @endif

                        <div class="mt-sm grid grid-cols-2 gap-sm">
                            <label class="relative cursor-pointer">
                                <input type="radio" name="answers[{{ $index }}][result]" value="ok" class="peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0" required @checked($oldResult === 'ok')>
                                <div class="flex items-center justify-center gap-xs rounded-xl border border-outline-variant bg-surface px-sm py-sm text-body-sm font-bold text-secondary transition-all peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-700">
                                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                    Sesuai
                                </div>
                            </label>
                            <label class="relative cursor-pointer">
                                <input type="radio" name="answers[{{ $index }}][result]" value="not_ok" class="peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0" required @checked($oldResult === 'not_ok')>
                                <div class="flex items-center justify-center gap-xs rounded-xl border border-outline-variant bg-surface px-sm py-sm text-body-sm font-bold text-secondary transition-all peer-checked:border-red-500 peer-checked:bg-red-50 peer-checked:text-red-700">
                                    <span class="material-symbols-outlined text-[18px]">cancel</span>
                                    Tidak Sesuai
                                </div>
                            </label>
                        </div>
                        @error("answers.{$index}.result") <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror

                        <input type="text" name="answers[{{ $index }}][notes]" value="{{ $oldNotes }}" maxlength="500"
                               placeholder="Catatan item (opsional)"
                               class="mt-sm w-full rounded-xl border border-outline-variant bg-surface px-sm py-xs text-body-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
                        @error("answers.{$index}.notes") <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror

                        <div class="mt-sm" id="photo-field-{{ $index }}">
                            <span class="mb-xs block text-label-md font-bold text-on-surface">
                                Foto Dokumentasi <span class="text-red-500">*</span>
                            </span>
                            <div class="flex flex-wrap items-start gap-sm">
                                <template x-if="itemPhotos[{{ $index }}]?.previews?.length">
                                    <div class="flex flex-wrap gap-sm">
                                        <template x-for="(preview, photoIndex) in itemPhotos[{{ $index }}].previews" :key="preview">
                                            <div class="relative">
                                                <img :src="preview" alt="Dokumentasi {{ $loop->iteration }}"
                                                     class="h-20 w-20 rounded-xl border border-outline-variant object-cover">
                                                <button type="button" @click="removeItemPhoto({{ $index }}, photoIndex)"
                                                        class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white shadow-md"
                                                        aria-label="Hapus foto dokumentasi">
                                                    <span class="material-symbols-outlined text-[14px]">close</span>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                <label class="inline-flex cursor-pointer items-center gap-xs rounded-xl border bg-surface px-sm py-xs text-body-sm font-semibold text-on-surface transition-colors hover:bg-surface-container"
                                       :class="[
                                           itemPhotos[{{ $index }}]?.compressing ? 'opacity-60 pointer-events-none' : '',
                                           photoCount({{ $index }}) >= 6 ? 'opacity-50 pointer-events-none' : '',
                                           photoErrors[{{ $index }}] ? 'border-red-400' : 'border-outline-variant',
                                       ]">
                                    <span class="material-symbols-outlined text-[18px] text-primary"
                                          :class="itemPhotos[{{ $index }}]?.compressing ? 'animate-spin' : ''"
                                          x-text="itemPhotos[{{ $index }}]?.compressing ? 'progress_activity' : 'photo_camera'"></span>
                                    <span x-text="itemPhotos[{{ $index }}]?.compressing ? 'Mengompres...' : (photoCount({{ $index }}) > 0 ? 'Tambah Foto' : 'Ambil Foto')"></span>
                                    <input type="file" name="answers[{{ $index }}][photos][]"
                                           accept="image/jpeg,image/png,image/webp" capture="environment" multiple
                                           aria-required="true"
                                           :aria-invalid="photoErrors[{{ $index }}] ? 'true' : 'false'"
                                           class="hidden"
                                           @change="onItemPhotoSelected($event, {{ $index }})">
                                </label>
                            </div>
                            <p class="mt-1 text-[11px] text-secondary">
                                Wajib 1–6 foto dokumentasi. Foto otomatis dikompres sebelum upload (maks. 5 MB per foto).
                                <span class="font-semibold text-on-surface" x-text="`(${photoCount({{ $index }})}/6)`"></span>
                            </p>
                            <p class="mt-1 text-[11px] font-semibold text-red-600"
                               x-show="photoErrors[{{ $index }}]"
                               x-text="photoErrors[{{ $index }}]"></p>
                            @error("answers.{$index}.photos") <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endforeach
            </div>
            @error('answers') <p class="mt-sm text-[11px] text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- Catatan --}}
        <div class="rounded-3xl border border-outline-variant bg-surface p-lg shadow-sm">
            <h3 class="mb-md flex items-center gap-sm text-title-lg font-bold text-on-surface">
                <span class="material-symbols-outlined text-primary">notes</span>
                Catatan Tambahan
            </h3>

            <div>
                <label for="notes" class="mb-xs block text-body-sm font-bold text-on-surface">
                    Catatan Umum <span class="text-secondary font-normal">(opsional)</span>
                </label>
                <textarea id="notes" name="notes" rows="3" maxlength="2000"
                          placeholder="Catatan tambahan mengenai kondisi kendaraan..."
                          class="w-full resize-none rounded-xl border border-outline-variant bg-surface-container-lowest px-sm py-xs text-body-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">{{ old('notes') }}</textarea>
                @error('notes') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <p x-show="submitNotice" x-text="submitNotice"
           class="text-right text-[12px] font-semibold text-amber-700"></p>

        <div class="flex flex-col-reverse gap-sm sm:flex-row sm:justify-end">
            <a href="{{ route('member.tank-inspections.index') }}"
               class="rounded-xl border border-outline-variant px-md py-sm text-center text-body-sm font-bold text-secondary hover:bg-surface-container">
                Batal
            </a>
            <button type="submit" :disabled="submitting || isCompressing()"
                    class="inline-flex items-center justify-center gap-xs rounded-xl bg-primary px-md py-sm text-body-sm font-bold text-on-primary shadow-sm transition-all hover:bg-surface-tint active:scale-[0.98] disabled:opacity-60">
                <span class="material-symbols-outlined text-[18px]" :class="submitting ? 'animate-spin' : ''" x-text="submitting ? 'progress_activity' : 'send'"></span>
                <span x-text="submitting ? 'Mengirim...' : 'Kirim Pengecekan'"></span>
            </button>
        </div>
    </form>
</div>

<script>
window.tankInspectionForm = function (itemCount) {
    return {
        submitting: false,
        itemPhotos: {},
        photoErrors: {},
        formErrors: [],
        submitNotice: '',
        itemCount: itemCount || 0,
        isOnline: typeof navigator !== 'undefined' ? navigator.onLine : true,
        offlineSuccess: false,
        successMessage: '',
        pendingClientUuid: null,
        inspectedAt: null,

        init() {
            window.addEventListener('online', () => { this.isOnline = true; });
            window.addEventListener('offline', () => { this.isOnline = false; });
        },

        photoCount(index) {
            return (this.itemPhotos[index]?.files || []).length;
        },

        isCompressing() {
            return Object.values(this.itemPhotos).some((item) => item?.compressing);
        },

        syncInputFiles(index, files) {
            const input = document.querySelector(`input[name="answers[${index}][photos][]"]`);
            if (!input) {
                return;
            }

            const dt = new DataTransfer();
            files.forEach((file) => dt.items.add(file));
            input.files = dt.files;
        },

        clearPhotoError(index) {
            if (!this.photoErrors[index]) {
                return;
            }

            const next = { ...this.photoErrors };
            delete next[index];
            this.photoErrors = next;
        },

        validatePhotos() {
            const errors = {};
            let firstInvalidIndex = null;

            for (let i = 0; i < this.itemCount; i++) {
                const count = (this.itemPhotos[i]?.files || []).length;

                if (count < 1) {
                    errors[i] = 'Foto dokumentasi wajib diunggah.';
                    if (firstInvalidIndex === null) {
                        firstInvalidIndex = i;
                    }
                } else if (count > 6) {
                    errors[i] = 'Maksimal 6 foto dokumentasi per item.';
                    if (firstInvalidIndex === null) {
                        firstInvalidIndex = i;
                    }
                }
            }

            this.photoErrors = errors;

            if (firstInvalidIndex !== null) {
                const field = document.getElementById(`photo-field-${firstInvalidIndex}`);
                this.$nextTick(() => {
                    const main = field?.closest('main');
                    if (!field || !main) {
                        return;
                    }

                    const top = field.getBoundingClientRect().top
                        - main.getBoundingClientRect().top
                        + main.scrollTop
                        - 80;

                    main.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
                });
                return false;
            }

            return true;
        },

        buildAnswers(form) {
            const answers = [];

            for (let i = 0; i < this.itemCount; i++) {
                const checklistItemId = form.querySelector(`input[name="answers[${i}][checklist_item_id]"]`)?.value;
                const result = form.querySelector(`input[name="answers[${i}][result]"]:checked`)?.value;
                const notes = form.querySelector(`input[name="answers[${i}][notes]"]`)?.value;
                const itemName = document.querySelector(`#photo-field-${i}`)?.closest('.rounded-2xl')?.querySelector('p')?.textContent?.replace(/^\d+\.\s*/, '').trim() || null;

                answers.push({
                    checklistItemId: checklistItemId ? Number(checklistItemId) : null,
                    itemName,
                    result,
                    notes: notes ? notes.trim() : null,
                    photos: this.itemPhotos[i]?.files || [],
                });
            }

            return answers;
        },

        collectErrors(data) {
            const errors = [];

            if (data?.errors && typeof data.errors === 'object') {
                Object.values(data.errors).flat().forEach((message) => {
                    if (message) {
                        errors.push(message);
                    }
                });
            } else if (data?.message) {
                errors.push(data.message);
            }

            return errors.length ? errors : ['Terjadi kesalahan saat mengirim data.'];
        },

        scrollToTop() {
            this.$nextTick(() => {
                const main = document.querySelector('main');
                main?.scrollTo({ top: 0, behavior: 'smooth' });
            });
        },

        async handleSubmit(event) {
            event.preventDefault();

            if (this.submitting) {
                return;
            }

            if (this.isCompressing()) {
                this.submitNotice = 'Tunggu proses kompres foto selesai sebelum mengirim.';
                return;
            }

            this.submitNotice = '';
            this.formErrors = [];

            if (!this.validatePhotos()) {
                return;
            }

            const form = event.currentTarget;
            const answersPayload = this.buildAnswers(form);
            this.pendingClientUuid = this.pendingClientUuid || this.makeClientUuid();
            this.inspectedAt = this.inspectedAt || this.localDateTime() || '';

            if (!navigator.onLine) {
                this.submitting = true;

                try {
                    await this.queueOffline(form, answersPayload);
                } finally {
                    this.submitting = false;
                }

                return;
            }

            this.submitting = true;
            this.formErrors = [];

            const formData = new FormData(form);

            if (this.inspectedAt) {
                formData.append('inspected_at', this.inspectedAt);
            }

            if (this.pendingClientUuid) {
                formData.append('client_uuid', this.pendingClientUuid);
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            let response;

            try {
                response = await fetch('{{ route('member.tank-inspections.store') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: formData,
                });
            } catch (error) {
                try {
                    await this.queueOffline(form, answersPayload, true);
                } finally {
                    this.submitting = false;
                }

                return;
            }

            try {
                if (response.status === 419) {
                    this.formErrors = ['Sesi Anda telah berakhir. Silakan refresh halaman untuk melanjutkan.'];
                    this.scrollToTop();

                    return;
                }

                const data = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    this.formErrors = this.collectErrors(data);
                    this.scrollToTop();

                    return;
                }

                if (!response.ok || !data.success) {
                    this.formErrors = [data.message || 'Terjadi kesalahan saat mengirim data.'];
                    this.scrollToTop();

                    return;
                }

                window.location.assign(data.redirect || '{{ route('member.tank-inspections.index') }}');
            } finally {
                this.submitting = false;
            }
        },

        async queueOffline(form, answersPayload, fromNetworkError = false) {
            const queue = window.OfflineQueue;

            if (!queue) {
                this.formErrors = ['Penyimpanan offline tidak tersedia di perangkat ini.'];
                this.scrollToTop();

                return;
            }

            try {
                await queue.enqueueTankInspection({
                    clientUuid: this.pendingClientUuid,
                    plateNumber: form.querySelector('[name="plate_number"]')?.value?.trim(),
                    driverName: form.querySelector('[name="driver_name"]')?.value?.trim(),
                    company: form.querySelector('[name="company"]')?.value?.trim() || null,
                    notes: form.querySelector('[name="notes"]')?.value?.trim() || null,
                    answers: answersPayload,
                    inspectedAt: this.inspectedAt,
                });

                this.clearPreviews();
                form.reset();
                this.itemPhotos = {};
                this.photoErrors = {};
                this.formErrors = [];
                this.submitNotice = '';
                this.pendingClientUuid = null;
                this.inspectedAt = null;
                this.offlineSuccess = true;
                this.successMessage = fromNetworkError
                    ? 'Koneksi ke server terputus. Data tersimpan di perangkat dan akan dikirim otomatis saat kembali online.'
                    : 'Data tersimpan di perangkat dan akan dikirim otomatis saat kembali online.';
                this.scrollToTop();
            } catch (error) {
                this.formErrors = ['Gagal menyimpan data ke perangkat. Coba lagi.'];
                this.scrollToTop();
            }
        },

        startNewInspection() {
            this.offlineSuccess = false;
            this.successMessage = '';
            this.formErrors = [];
            this.photoErrors = {};
            this.submitNotice = '';
            this.pendingClientUuid = null;
            this.inspectedAt = null;
            this.clearPreviews();
            this.itemPhotos = {};
            this.$nextTick(() => {
                this.$refs.form?.reset();
            });
        },

        clearPreviews() {
            Object.values(this.itemPhotos).forEach((item) => {
                (item?.previews || []).forEach((preview) => URL.revokeObjectURL(preview));
            });
        },

        makeClientUuid() {
            return window.OfflineQueue?.newUuid?.() ?? null;
        },

        localDateTime() {
            return window.OfflineQueue?.formatDateTime?.() ?? null;
        },

        async onItemPhotoSelected(event, index) {
            const input = event.target;
            const selected = Array.from(input.files || []);
            input.value = '';

            if (!selected.length) {
                return;
            }

            const currentFiles = this.itemPhotos[index]?.files || [];
            const remaining = 6 - currentFiles.length;

            if (remaining <= 0) {
                alert('Maksimal 6 foto dokumentasi per item.');
                return;
            }

            if (selected.length > remaining) {
                alert(`Maksimal 6 foto dokumentasi per item. Sisa slot: ${remaining}.`);
            }

            const incoming = selected.slice(0, remaining);
            const previousPreviews = this.itemPhotos[index]?.previews || [];

            this.itemPhotos = {
                ...this.itemPhotos,
                [index]: { files: currentFiles, previews: previousPreviews, compressing: true },
            };

            const newFiles = [];
            const newPreviews = [];

            try {
                for (const file of incoming) {
                    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                        alert('Format foto harus JPEG, PNG, atau WebP.');
                        continue;
                    }

                    let compressed = file;

                    try {
                        compressed = window.OfflineQueue?.compressImage
                            ? await window.OfflineQueue.compressImage(file)
                            : file;
                    } catch (error) {
                        compressed = file;
                    }

                    if (compressed.size > 5 * 1024 * 1024) {
                        alert('Ukuran foto maksimal 5 MB.');
                        continue;
                    }

                    newFiles.push(compressed);
                    newPreviews.push(URL.createObjectURL(compressed));
                }

                const mergedFiles = [...currentFiles, ...newFiles].slice(0, 6);
                const mergedPreviews = [...previousPreviews, ...newPreviews].slice(0, 6);

                this.syncInputFiles(index, mergedFiles);
                this.itemPhotos = {
                    ...this.itemPhotos,
                    [index]: { files: mergedFiles, previews: mergedPreviews, compressing: false },
                };

                if (mergedFiles.length > 0) {
                    this.clearPhotoError(index);
                }

                this.submitNotice = '';
            } catch (error) {
                this.syncInputFiles(index, currentFiles);
                this.itemPhotos = {
                    ...this.itemPhotos,
                    [index]: { files: currentFiles, previews: previousPreviews, compressing: false },
                };
            }
        },

        removeItemPhoto(index, photoIndex) {
            const state = this.itemPhotos[index];
            if (!state) {
                return;
            }

            const files = [...(state.files || [])];
            const previews = [...(state.previews || [])];
            const removedPreview = previews.splice(photoIndex, 1)[0];
            files.splice(photoIndex, 1);

            if (removedPreview) {
                URL.revokeObjectURL(removedPreview);
            }

            this.syncInputFiles(index, files);
            this.itemPhotos = {
                ...this.itemPhotos,
                [index]: { files, previews, compressing: false },
            };
        },
    };
};
</script>

@endif

</x-member-layout>
