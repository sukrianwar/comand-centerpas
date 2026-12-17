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

<form method="POST" action="{{ route('member.tank-inspections.store') }}" enctype="multipart/form-data"
      x-data="tankInspectionForm({{ $items->count() }})"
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
                                       photoCount({{ $index }}) >= 3 ? 'opacity-50 pointer-events-none' : '',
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
                            Wajib 1–3 foto dokumentasi. Foto otomatis dikompres sebelum upload (maks. 5 MB per foto).
                            <span class="font-semibold text-on-surface" x-text="`(${photoCount({{ $index }})}/3)`"></span>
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

<script>
window.tankInspectionForm = function (itemCount) {
    return {
        submitting: false,
        itemPhotos: {},
        photoErrors: {},
        submitNotice: '',
        itemCount: itemCount || 0,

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
                } else if (count > 3) {
                    errors[i] = 'Maksimal 3 foto dokumentasi per item.';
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

        handleSubmit(event) {
            if (this.isCompressing()) {
                event.preventDefault();
                this.submitNotice = 'Tunggu proses kompres foto selesai sebelum mengirim.';
                return;
            }

            this.submitNotice = '';

            if (!this.validatePhotos()) {
                event.preventDefault();
                return;
            }

            this.submitting = true;
        },

        async onItemPhotoSelected(event, index) {
            const input = event.target;
            const selected = Array.from(input.files || []);
            input.value = '';

            if (!selected.length) {
                return;
            }

            const currentFiles = this.itemPhotos[index]?.files || [];
            const remaining = 3 - currentFiles.length;

            if (remaining <= 0) {
                alert('Maksimal 3 foto dokumentasi per item.');
                return;
            }

            if (selected.length > remaining) {
                alert(`Maksimal 3 foto dokumentasi per item. Sisa slot: ${remaining}.`);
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

                const mergedFiles = [...currentFiles, ...newFiles].slice(0, 3);
                const mergedPreviews = [...previousPreviews, ...newPreviews].slice(0, 3);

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
