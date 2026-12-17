<x-app-layout>

<div class="flex flex-col md:flex-row md:items-end justify-between mb-lg gap-md">
    <div>
        <p class="text-body-md text-secondary mb-xs">
            <a href="{{ route('checklist-items.index') }}" class="hover:text-primary transition-colors">Master Checklist Tangki</a>
            <span class="mx-1 opacity-40">/</span>
            <span>Tambah Item</span>
        </p>
        <h2 class="text-headline-lg font-headline-lg text-on-surface">Tambah Item Checklist</h2>
    </div>
</div>

<form method="POST" action="{{ route('checklist-items.store') }}">
    @csrf

    <div class="max-w-2xl soft-card p-lg">
        <div class="space-y-md">
            <div>
                <label for="name" class="block text-body-sm font-semibold text-on-surface mb-xs">
                    Nama Item <span class="text-red-500">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="150" required
                       placeholder="Contoh: Kondisi fisik tangki & kebocoran"
                       class="w-full bg-surface-container-low border rounded-xl py-xs px-sm text-body-sm text-on-surface outline-none transition-all
                              @error('name') border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200
                              @else border-outline-variant focus:border-primary focus:ring-2 focus:ring-primary/10 @enderror">
                <x-input-error :messages="$errors->get('name')" class="mt-xs" />
            </div>

            <div>
                <label for="description" class="block text-body-sm font-semibold text-on-surface mb-xs">
                    Deskripsi <span class="text-secondary font-normal">(opsional)</span>
                </label>
                <textarea id="description" name="description" rows="3" maxlength="1000"
                          placeholder="Penjelasan singkat item pengecekan..."
                          class="w-full bg-surface-container-low border border-outline-variant rounded-xl py-xs px-sm text-body-sm text-on-surface outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10">{{ old('description') }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-xs" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-md">
                <div>
                    <label for="sort_order" class="block text-body-sm font-semibold text-on-surface mb-xs">
                        Urutan <span class="text-secondary font-normal">(opsional)</span>
                    </label>
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" max="9999"
                           class="w-full bg-surface-container-low border border-outline-variant rounded-xl py-xs px-sm text-body-sm text-on-surface outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10">
                    <p class="text-label-md text-secondary mt-xs">Angka kecil tampil lebih dulu.</p>
                    <x-input-error :messages="$errors->get('sort_order')" class="mt-xs" />
                </div>

                <div>
                    <span class="block text-body-sm font-semibold text-on-surface mb-xs">Status</span>
                    <input type="hidden" name="is_active" value="0">
                    <label class="inline-flex items-center gap-sm rounded-xl border border-outline-variant bg-surface-container-low px-sm py-xs text-body-sm text-on-surface">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))
                               class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-primary/20">
                        Aktif (tampil di form pengecekan)
                    </label>
                    <x-input-error :messages="$errors->get('is_active')" class="mt-xs" />
                </div>
            </div>
        </div>

        <div class="mt-lg pt-md border-t border-outline-variant flex gap-sm justify-end">
            <a href="{{ route('checklist-items.index') }}"
               class="flex items-center gap-sm py-sm px-md rounded-xl text-body-sm font-medium border border-outline-variant text-secondary hover:bg-surface-container transition-colors">
                Batal
            </a>
            <button type="submit"
                    class="flex items-center gap-sm py-sm px-md rounded-xl text-body-sm font-bold bg-primary text-on-primary hover:opacity-90 active:scale-95 transition-all">
                <span class="material-symbols-outlined text-[18px]">save</span>
                Simpan Item
            </button>
        </div>
    </div>
</form>

</x-app-layout>
