<x-app-layout>

@if(session('success'))
<div class="mb-md flex items-center gap-sm px-md py-sm bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-body-sm font-medium shadow-sm">
    <span class="material-symbols-outlined text-emerald-600 text-[20px]">check_circle</span>
    {{ session('success') }}
</div>
@endif
@if(session('error'))
<div class="mb-md flex items-center gap-sm px-md py-sm bg-red-50 border border-red-200 rounded-xl text-red-800 text-body-sm font-medium shadow-sm">
    <span class="material-symbols-outlined text-red-600 text-[20px]">error</span>
    {{ session('error') }}
</div>
@endif

<div class="flex flex-col md:flex-row md:items-end justify-between mb-lg gap-md">
    <div>
        <p class="text-body-md font-body-md text-secondary mb-xs">
            <a href="{{ route('tank-inspections.index') }}" class="hover:text-primary transition-colors">Pengecekan Mobil Tangki</a>
            <span class="mx-1 opacity-40">/</span>
            <span>Master Checklist</span>
        </p>
        <h2 class="text-headline-lg font-headline-lg text-on-surface">Master Checklist Tangki</h2>
    </div>
    <a href="{{ route('checklist-items.create') }}"
       class="bg-primary text-on-primary py-sm px-md rounded-xl hover:bg-surface-tint transition-colors flex items-center gap-xs text-body-sm font-body-sm font-semibold shadow-sm">
        <span class="material-symbols-outlined text-[18px]">add</span> Tambah Item Checklist
    </a>
</div>

<form method="GET" action="{{ route('checklist-items.index') }}"
      class="soft-card soft-card-hover p-md mb-md flex flex-col md:flex-row gap-sm items-stretch md:items-center">
    <div class="relative flex-1 max-w-md">
        <span class="material-symbols-outlined absolute left-sm top-1/2 -translate-y-1/2 text-secondary text-[20px]">search</span>
        <input name="search" value="{{ request('search') }}"
               class="w-full bg-surface-container-low border border-outline-variant rounded-xl py-xs pl-[36px] pr-sm text-body-sm font-body-sm focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all outline-none text-on-surface"
               placeholder="Cari nama item checklist..."
               type="text">
    </div>
    <select name="status" class="bg-surface-container-low border border-outline-variant rounded-xl py-xs px-sm text-body-sm font-body-sm text-on-surface outline-none focus:border-primary-container">
        <option value="">Semua Status</option>
        <option value="active" @selected(request('status') === 'active')>Aktif</option>
        <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
    </select>
    <button type="submit" class="bg-primary text-on-primary py-xs px-md rounded-xl text-body-sm font-semibold hover:opacity-90 transition-opacity whitespace-nowrap">
        Cari
    </button>
    @if(request()->hasAny(['search', 'status']))
        <a href="{{ route('checklist-items.index') }}"
           class="py-xs px-md rounded-xl text-body-sm border border-outline-variant text-secondary hover:bg-surface-container transition-colors whitespace-nowrap text-center">
            Reset
        </a>
    @endif
</form>

<div class="soft-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table-modern w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-outline-variant/60 text-label-md font-label-md text-secondary">
                    <th class="py-sm px-md font-medium uppercase tracking-wider">Urutan</th>
                    <th class="py-sm px-md font-medium uppercase tracking-wider">Nama Item</th>
                    <th class="py-sm px-md font-medium uppercase tracking-wider">Deskripsi</th>
                    <th class="py-sm px-md font-medium uppercase tracking-wider text-center">Dipakai</th>
                    <th class="py-sm px-md font-medium uppercase tracking-wider text-center">Status</th>
                    <th class="py-sm px-md font-medium uppercase tracking-wider text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-body-sm font-body-sm text-on-surface">
                @forelse($items as $item)
                    <tr class="border-b border-outline-variant {{ $loop->even ? 'bg-surface-container-low' : '' }} hover:bg-surface-container-low transition-colors">
                        <td class="py-sm px-md text-secondary">{{ $item->sort_order }}</td>
                        <td class="py-sm px-md font-semibold text-on-surface">{{ $item->name }}</td>
                        <td class="py-sm px-md text-secondary">{{ $item->description ?: '-' }}</td>
                        <td class="py-sm px-md text-center">
                            <span class="inline-flex items-center justify-center px-2 py-1 bg-blue-50 text-blue-700 text-label-md rounded-full border border-blue-200 font-bold min-w-[30px]">
                                {{ $item->answers_count }}
                            </span>
                        </td>
                        <td class="py-sm px-md text-center">
                            <span class="inline-flex items-center rounded-full border px-2 py-1 text-label-md font-bold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-50 text-gray-600 border-gray-200' }}">
                                {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="py-sm px-md text-right whitespace-nowrap">
                            <a href="{{ route('checklist-items.edit', $item) }}"
                               class="inline-flex p-xs text-primary hover:bg-primary/10 rounded-full transition-colors" title="Edit">
                                <span class="material-symbols-outlined text-[20px]">edit</span>
                            </a>
                            <form method="POST" action="{{ route('checklist-items.toggle-status', $item) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="p-xs rounded-full transition-colors {{ $item->is_active ? 'text-amber-600 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50' }}"
                                        title="{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                    <span class="material-symbols-outlined text-[20px]">{{ $item->is_active ? 'toggle_on' : 'toggle_off' }}</span>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('checklist-items.destroy', $item) }}" class="inline"
                                  onsubmit="return confirm('Hapus item checklist \'{{ addslashes($item->name) }}\'? Data pengecekan lama tetap tersimpan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-xs text-red-500 hover:bg-red-50 rounded-full transition-colors" title="Hapus">
                                    <span class="material-symbols-outlined text-[20px]">delete</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-xl px-md text-center text-secondary">
                            <div class="flex flex-col items-center gap-sm opacity-60">
                                <span class="material-symbols-outlined text-[48px]">checklist</span>
                                <p class="text-body-md font-medium">Belum ada item checklist</p>
                                <p class="text-body-sm">Klik "Tambah Item Checklist" untuk menambahkan item pengecekan.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($items->hasPages())
        <div class="border-t border-outline-variant bg-surface-container-low p-md">
            {{ $items->links() }}
        </div>
    @endif
</div>

</x-app-layout>
