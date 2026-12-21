<x-app-layout>

{{-- ══ Header ════════════════════════════════════════════════════════════ --}}
<div class="flex flex-col md:flex-row md:items-end justify-between mb-lg gap-md">
    <div>
        <p class="text-body-md text-secondary mb-xs">
            <a href="{{ route('patrol-schedules.index') }}" class="hover:text-primary transition-colors">Rute &amp; Jadwal Patroli</a>
            <span class="mx-1 opacity-40">/</span>
            <span>Edit Jadwal</span>
        </p>
        <h2 class="text-headline-lg font-headline-lg text-on-surface">Edit Jadwal Patroli</h2>
        <p class="text-body-sm text-secondary mt-xs">Mengedit: <strong class="text-on-surface">{{ $patrolSchedule->schedule_name }}</strong></p>
    </div>
</div>

{{-- ══ Form ════════════════════════════════════════════════════════════════ --}}
@php
    $startTimeValue = old('start_time', \Carbon\Carbon::parse($patrolSchedule->start_time)->format('H:i'));
    $endTimeValue = old('end_time', \Carbon\Carbon::parse($patrolSchedule->end_time)->format('H:i'));
    $repeatTypeValue = old('repeat_type', $patrolSchedule->days->isEmpty() ? 'daily' : 'custom');
@endphp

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

<form method="POST" action="{{ route('patrol-schedules.update', $patrolSchedule) }}"
      x-data="patrolFormEdit()"
      autocomplete="off"
      @submit.prevent="handleSubmit">

    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-lg">

        {{-- ─── Kolom Kiri: Informasi Jadwal ─────────────────────────────── --}}
        <div class="lg:col-span-2 space-y-md">

            {{-- Card: Informasi Dasar --}}
            <div class="soft-card p-lg">
                <h3 class="text-headline-md font-headline-md text-on-surface mb-lg flex items-center gap-sm">
                    <span class="material-symbols-outlined text-[22px] text-primary">event_note</span>
                    Informasi Dasar
                </h3>

                <div class="space-y-md">

                    {{-- Nama Jadwal (manual) --}}
                    <div>
                        <label for="schedule_name" class="block text-body-sm font-semibold text-on-surface mb-xs">
                            Nama Jadwal / Rute <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="schedule_name" name="schedule_name"
                               value="{{ old('schedule_name', $patrolSchedule->schedule_name) }}"
                               maxlength="150" required
                               placeholder="Contoh: Patroli Malam Area Parkir"
                               autocomplete="off"
                               class="w-full bg-surface-container-low border rounded-xl py-xs px-sm text-body-sm text-on-surface outline-none transition-all
                                      @error('schedule_name') border-red-400 focus:border-red-500
                                      @else border-outline-variant focus:border-primary @enderror">
                        <x-input-error :messages="$errors->get('schedule_name')" class="mt-xs" />
                    </div>

                    {{-- Shift (dari master shift) --}}
                    <div>
                        <label for="shift_id" class="block text-body-sm font-semibold text-on-surface mb-xs">
                            Shift <span class="text-red-500">*</span>
                        </label>
                        <select id="shift_id" name="shift_id"
                                x-model="selectedShiftId"
                                @change="applyShiftTime(true)"
                                class="w-full bg-surface-container-low border rounded-xl py-xs px-sm text-body-sm text-on-surface outline-none transition-all
                                       @error('shift_id') border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-200
                                       @else border-outline-variant focus:border-primary focus:ring-2 focus:ring-primary/10 @enderror">
                            <option value="" disabled>-- Pilih Shift --</option>
                            @foreach($shifts as $shift)
                                <option value="{{ $shift->id }}" @selected((string) old('shift_id', $patrolSchedule->shift_id) === (string) $shift->id)>
                                    {{ $shift->shift_name }} ({{ \Carbon\Carbon::parse($shift->start_time)->format('H:i') }}–{{ \Carbon\Carbon::parse($shift->end_time)->format('H:i') }}){{ $shift->status === 'inactive' ? ' — Nonaktif' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-label-md text-secondary mt-xs">Mengubah shift akan mengisi jam mulai &amp; selesai otomatis (masih bisa diubah).</p>
                        <x-input-error :messages="$errors->get('shift_id')" class="mt-xs" />
                    </div>

                    {{-- Hari Patroli --}}
                    <div>
                        <label class="block text-body-sm font-semibold text-on-surface mb-xs">
                            Hari Patroli <span class="text-red-500">*</span>
                        </label>
                        <input type="hidden" name="repeat_type" :value="repeatType" value="{{ $repeatTypeValue }}">

                        <div class="grid grid-cols-2 gap-sm">
                            <label class="relative cursor-pointer">
                                <input type="radio" value="daily" x-model="repeatType" class="peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0">
                                <div class="rounded-xl border-2 px-md py-sm text-center transition-all peer-checked:border-primary peer-checked:bg-primary-container peer-checked:text-on-primary border-outline-variant text-secondary">
                                    <span class="block text-body-sm font-bold">Setiap Hari</span>
                                    <span class="text-label-md opacity-75">Termasuk Sabtu &amp; Minggu</span>
                                </div>
                            </label>
                            <label class="relative cursor-pointer">
                                <input type="radio" value="custom" x-model="repeatType" class="peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0">
                                <div class="rounded-xl border-2 px-md py-sm text-center transition-all peer-checked:border-primary peer-checked:bg-primary-container peer-checked:text-on-primary border-outline-variant text-secondary">
                                    <span class="block text-body-sm font-bold">Pilih Hari</span>
                                    <span class="text-label-md opacity-75">Hari tertentu saja</span>
                                </div>
                            </label>
                        </div>

                        <div x-show="repeatType === 'custom'" x-cloak class="mt-sm">
                            <div class="flex flex-wrap gap-xs">
                                @foreach(\App\Models\PatrolSchedule::DAYS as $dayValue => $dayLabel)
                                    <label class="relative cursor-pointer">
                                        <input type="checkbox" name="days[]" value="{{ $dayValue }}" x-model="selectedDays" class="peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0">
                                        <span class="inline-flex rounded-xl border-2 border-outline-variant px-sm py-1.5 text-label-md font-semibold text-secondary transition-all peer-checked:border-primary peer-checked:bg-primary peer-checked:text-on-primary">
                                            {{ $dayLabel }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-xs text-label-md text-secondary">Pilih minimal satu hari patroli.</p>
                        </div>

                        <p x-show="repeatType === 'daily'" class="mt-sm rounded-xl border border-sky-200 bg-sky-50 p-sm text-label-md text-sky-700">
                            Jadwal berlaku setiap hari, termasuk Sabtu dan Minggu.
                        </p>

                        <x-input-error :messages="$errors->get('repeat_type')" class="mt-xs" />
                        <x-input-error :messages="$errors->get('days')" class="mt-xs" />
                    </div>

                    {{-- Urutan Putaran --}}
                    <div>
                        <label class="block text-body-sm font-semibold text-on-surface mb-xs">
                            Urutan Putaran dalam Shift <span class="text-red-500">*</span>
                        </label>
                        <p class="text-label-md text-secondary mb-sm">Dalam 1 shift terdapat 3 kali putaran patroli.</p>
                        <div class="flex gap-sm">
                            @foreach([1, 2, 3] as $val)
                            <label class="relative cursor-pointer">
                                <input type="radio" name="round_number" value="{{ $val }}" class="peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0"
                                       x-model="selectedRound"
                                       @if(old('round_number', $patrolSchedule->round_number) == $val) checked @endif>
                                <div class="flex flex-col items-center gap-xs px-md py-sm rounded-xl border-2 transition-all select-none min-w-[80px]
                                            peer-checked:bg-primary-container peer-checked:border-primary peer-checked:text-on-primary
                                            border-outline-variant text-secondary hover:border-outline hover:bg-surface-container">
                                    <span class="text-headline-md font-bold">{{ $val }}</span>
                                    <span class="text-label-md whitespace-nowrap">Putaran ke-{{ $val }}</span>
                                </div>
                            </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('round_number')" class="mt-xs" />
                    </div>

                </div>
            </div>

            {{-- Card: Waktu Patroli --}}
            <div class="soft-card p-lg">
                <h3 class="text-headline-md font-headline-md text-on-surface mb-lg flex items-center gap-sm">
                    <span class="material-symbols-outlined text-[22px] text-primary">schedule</span>
                    Waktu Patroli
                </h3>

                <div class="space-y-md">
                    <div class="grid grid-cols-2 gap-md">
                        <div>
                            <label for="start_time" class="block text-body-sm font-semibold text-on-surface mb-xs">
                                Jam Mulai <span class="text-red-500">*</span>
                            </label>
                            <input type="time" id="start_time" name="start_time"
                                   value="{{ $startTimeValue }}"
                                   data-server-value="{{ $startTimeValue }}"
                                   class="w-full bg-surface-container-low border rounded-xl py-xs px-sm text-body-sm text-on-surface outline-none transition-all
                                          @error('start_time') border-red-400 focus:border-red-500
                                          @else border-outline-variant focus:border-primary @enderror">
                            <x-input-error :messages="$errors->get('start_time')" class="mt-xs" />
                        </div>
                        <div>
                            <label for="end_time" class="block text-body-sm font-semibold text-on-surface mb-xs">
                                Jam Selesai <span class="text-red-500">*</span>
                            </label>
                            <input type="time" id="end_time" name="end_time"
                                   value="{{ $endTimeValue }}"
                                   data-server-value="{{ $endTimeValue }}"
                                   class="w-full bg-surface-container-low border rounded-xl py-xs px-sm text-body-sm text-on-surface outline-none transition-all
                                          @error('end_time') border-red-400 focus:border-red-500
                                          @else border-outline-variant focus:border-primary @enderror">
                            <x-input-error :messages="$errors->get('end_time')" class="mt-xs" />
                        </div>
                    </div>

                    {{-- Status (editable di form edit) --}}
                    <div>
                        <label for="status" class="block text-body-sm font-semibold text-on-surface mb-xs">
                            Status Jadwal <span class="text-red-500">*</span>
                        </label>
                        <select id="status" name="status"
                                class="w-full bg-surface-container-low border rounded-xl py-xs px-sm text-body-sm text-on-surface outline-none transition-all
                                       @error('status') border-red-400 focus:border-red-500
                                       @else border-outline-variant focus:border-primary @enderror">
                            @foreach(['scheduled' => 'Scheduled (Terjadwal)', 'ongoing' => 'Ongoing (Berlangsung)', 'completed' => 'Completed (Selesai)', 'missed' => 'Missed (Terlewat)'] as $val => $label)
                                <option value="{{ $val }}" @selected(old('status', $patrolSchedule->status) === $val)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-xs" />
                    </div>
                </div>
            </div>

            {{-- Card: Urutan Rute --}}
            <div class="soft-card p-lg" x-show="selectedCheckpoints.length > 0" x-cloak>
                <h3 class="text-headline-md font-headline-md text-on-surface mb-sm flex items-center gap-sm">
                    <span class="material-symbols-outlined text-[22px] text-primary">route</span>
                    Urutan Rute
                </h3>
                <p class="text-label-md text-secondary mb-md">Atur urutan checkpoint dengan tombol panah. Urutan ini menjadi rute patroli petugas.</p>
                <div class="space-y-xs">
                    <template x-for="(cp, index) in selectedCheckpoints" :key="cp.id">
                        <div class="flex items-center gap-sm bg-surface-container-low border border-outline-variant rounded-xl px-sm py-xs group">
                            <input type="hidden" :name="`checkpoints[${index}]`" :value="cp.id">
                            <span class="w-5 h-5 rounded-full bg-primary text-on-primary text-[10px] font-bold flex items-center justify-center flex-shrink-0"
                                  x-text="index + 1"></span>
                            <span class="text-body-sm font-medium text-on-surface flex-1 truncate" x-text="cp.name"></span>
                            <div class="flex flex-col gap-[2px] opacity-0 group-hover:opacity-100 transition-opacity">
                                <button type="button" @click="moveUp(index)"
                                        :disabled="index === 0"
                                        class="p-[2px] rounded text-secondary hover:text-primary disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                                    <span class="material-symbols-outlined text-[14px]">arrow_drop_up</span>
                                </button>
                                <button type="button" @click="moveDown(index)"
                                        :disabled="index === selectedCheckpoints.length - 1"
                                        class="p-[2px] rounded text-secondary hover:text-primary disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                                    <span class="material-symbols-outlined text-[14px]">arrow_drop_down</span>
                                </button>
                            </div>
                            <button type="button" @click="removeCheckpoint(cp.id)"
                                    class="p-xs text-red-400 hover:text-red-600 hover:bg-red-50 rounded-full transition-colors flex-shrink-0">
                                <span class="material-symbols-outlined text-[14px]">close</span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

        </div>

        {{-- ─── Kolom Kanan: Pemilihan Area & Checkpoint ─────────────────── --}}
        <div class="lg:col-span-1">
            <div class="soft-card overflow-hidden sticky top-[80px]">

                <div class="p-md border-b border-outline-variant bg-surface-bright flex items-center justify-between">
                    <div>
                        <h3 class="text-headline-md font-headline-md text-on-surface">Pilih Area</h3>
                        <p class="text-label-md text-secondary mt-xs">
                            <span x-text="selectedCheckpoints.length">0</span> checkpoint dipilih
                        </p>
                    </div>
                    <span class="material-symbols-outlined text-[22px] text-primary">pin_drop</span>
                </div>

                {{-- Error global untuk area & checkpoints --}}
                @error('area_ids')
                <div class="mx-md mt-md p-sm bg-red-50 border border-red-200 rounded-xl text-red-700 text-body-sm flex items-center gap-xs">
                    <span class="material-symbols-outlined text-[16px]">error</span>
                    {{ $message }}
                </div>
                @enderror
                @error('checkpoints')
                <div class="mx-md mt-md p-sm bg-red-50 border border-red-200 rounded-xl text-red-700 text-body-sm flex items-center gap-xs">
                    <span class="material-symbols-outlined text-[16px]">error</span>
                    {{ $message }}
                </div>
                @enderror

                {{-- Pilih Area (bisa lebih dari satu) --}}
                <div class="p-md border-b border-outline-variant">
                    <p class="text-label-md font-semibold text-on-surface mb-sm uppercase tracking-wide">Area Patroli</p>

                    <label class="mb-sm flex cursor-pointer items-center gap-xs text-label-md font-semibold text-secondary">
                        <input type="checkbox"
                               class="h-4 w-4 rounded border-outline text-primary focus:ring-primary/20"
                               :checked="allAreasSelected"
                               @change="toggleAllAreas($event.target.checked)"
                               x-effect="$el.indeterminate = selectedAreaIds.length > 0 && !allAreasSelected">
                        Pilih semua area
                    </label>

                    <div class="space-y-xs max-h-[220px] overflow-y-auto pr-xs">
                        @forelse($areas as $area)
                        <label class="relative flex items-center gap-sm p-sm rounded-xl border transition-all cursor-pointer"
                               :class="selectedAreaIds.includes('{{ $area->id }}')
                                   ? 'bg-primary/8 border-primary/30'
                                   : 'border-outline-variant hover:bg-surface-container-low hover:border-outline'">
                            <input type="checkbox" name="area_ids[]" value="{{ $area->id }}"
                                   :checked="selectedAreaIds.includes('{{ $area->id }}')"
                                   @change="toggleArea('{{ $area->id }}', $event.target.checked)"
                                   class="peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0">
                            <div class="w-4 h-4 rounded border-2 flex-shrink-0 flex items-center justify-center transition-all"
                                 :class="selectedAreaIds.includes('{{ $area->id }}') ? 'bg-primary border-primary' : 'border-outline'">
                                <span class="material-symbols-outlined text-[12px] text-white" x-show="selectedAreaIds.includes('{{ $area->id }}')">check</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-body-sm font-medium text-on-surface truncate">{{ $area->area_name }}</p>
                                <p class="text-label-md text-secondary">{{ $checkpoints->where('area_id', $area->id)->count() }} checkpoint aktif</p>
                            </div>
                        </label>
                        @empty
                        <div class="text-center py-lg text-secondary text-body-sm opacity-60">
                            <span class="material-symbols-outlined text-[32px] block mb-xs">wrong_location</span>
                            Belum ada area
                        </div>
                        @endforelse
                    </div>
                    <p class="mt-sm text-label-md text-secondary">Boleh pilih lebih dari satu area (tipe patroli harus sama).</p>
                </div>

                {{-- Belum pilih area --}}
                <div class="p-md" x-show="selectedAreaIds.length === 0" x-cloak>
                    <div class="rounded-xl border border-dashed border-outline-variant bg-surface-container-low p-md text-center text-body-sm text-secondary">
                        <span class="material-symbols-outlined text-[28px] block mb-xs opacity-60">touch_app</span>
                        Pilih area terlebih dahulu untuk menampilkan checkpoint.
                    </div>
                </div>

                {{-- Daftar checkpoint pada area terpilih --}}
                <div class="p-md" x-show="selectedAreaIds.length > 0" x-cloak>
                    <p class="text-label-md font-semibold text-on-surface mb-sm uppercase tracking-wide">Checkpoint di Area Terpilih</p>

                    <label class="mb-sm flex cursor-pointer items-center gap-xs text-label-md font-semibold text-secondary">
                        <input type="checkbox"
                               class="h-4 w-4 rounded border-outline text-primary focus:ring-primary/20"
                               :checked="allCheckpointsSelected"
                               @change="toggleAllCheckpoints($event.target.checked)"
                               x-effect="$el.indeterminate = selectedCheckpoints.length > 0 && !allCheckpointsSelected">
                        Pilih semua checkpoint di area terpilih
                    </label>

                    <div class="relative mb-sm">
                        <span class="material-symbols-outlined absolute left-sm top-1/2 -translate-y-1/2 text-secondary text-[16px]">search</span>
                        <input type="text" x-model="checkpointSearch"
                               placeholder="Cari checkpoint..."
                               class="w-full bg-surface-container-low border border-outline-variant rounded-xl py-xs pl-[30px] pr-sm text-body-sm text-on-surface outline-none focus:border-primary transition-all">
                    </div>

                    <div x-show="availableCheckpointCount === 0" x-cloak class="text-center py-lg text-secondary text-body-sm opacity-60">
                        <span class="material-symbols-outlined text-[32px] block mb-xs">location_off</span>
                        Area ini belum memiliki checkpoint aktif.
                    </div>

                    <div class="space-y-xs max-h-[340px] overflow-y-auto pr-xs" x-show="availableCheckpointCount > 0">
                        @forelse($checkpoints as $checkpoint)
                        <div data-checkpoint-id="{{ $checkpoint->id }}"
                             data-checkpoint-name="{{ $checkpoint->checkpoint_name }}"
                             data-area-id="{{ $checkpoint->area_id }}"
                             x-show="selectedAreaIds.includes('{{ $checkpoint->area_id }}') && checkpointFilter('{{ addslashes($checkpoint->checkpoint_name) }}')"
                             class="flex items-center gap-sm p-sm rounded-xl border transition-all cursor-pointer"
                             :class="isSelected({{ $checkpoint->id }})
                                ? 'bg-primary/8 border-primary/30 opacity-60'
                                : 'border-outline-variant hover:bg-surface-container-low hover:border-outline'"
                             @click="!isSelected({{ $checkpoint->id }}) && addCheckpoint({{ $checkpoint->id }}, '{{ addslashes($checkpoint->checkpoint_name) }}')">
                            <div class="w-4 h-4 rounded border-2 flex-shrink-0 flex items-center justify-center transition-all"
                                 :class="isSelected({{ $checkpoint->id }}) ? 'bg-primary border-primary' : 'border-outline'">
                                <span class="material-symbols-outlined text-[12px] text-white" x-show="isSelected({{ $checkpoint->id }})">check</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-body-sm font-medium text-on-surface truncate">{{ $checkpoint->checkpoint_name }}</p>
                                @if($checkpoint->area)
                                <p class="text-label-md text-secondary truncate">{{ $checkpoint->area->area_name }}</p>
                                @endif
                            </div>
                            <template x-if="isSelected({{ $checkpoint->id }})">
                                <span class="text-label-md text-primary font-bold flex-shrink-0"
                                      x-text="'#' + (selectedCheckpoints.findIndex(c => c.id === {{ $checkpoint->id }}) + 1)"></span>
                            </template>
                        </div>
                        @empty
                        <div class="text-center py-lg text-secondary text-body-sm opacity-60">
                            <span class="material-symbols-outlined text-[32px] block mb-xs">location_off</span>
                            Belum ada checkpoint aktif
                        </div>
                        @endforelse
                    </div>
                </div>

                {{-- Tombol Submit & Batal --}}
                <div class="p-md border-t border-outline-variant bg-surface-bright flex flex-col gap-sm">
                    <button type="submit"
                            :disabled="selectedAreaIds.length === 0 || selectedCheckpoints.length === 0"
                            class="w-full flex items-center justify-center gap-sm py-sm px-md rounded-xl text-body-sm font-bold transition-all
                                   bg-primary text-on-primary hover:opacity-90 active:scale-95
                                   disabled:opacity-40 disabled:cursor-not-allowed disabled:active:scale-100">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        Update Jadwal
                    </button>
                    @if($patrolSchedule->checkpoints->contains(fn ($checkpoint) => $checkpoint->status === 'active' && filled($checkpoint->barcode)))
                    <a href="{{ route('patrol-schedules.labels', $patrolSchedule) }}"
                       class="w-full flex items-center justify-center gap-sm py-sm px-md rounded-xl text-body-sm font-semibold border border-outline-variant text-secondary hover:bg-surface-container transition-colors">
                        <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
                        Cetak Label QR
                    </a>
                    @endif
                    <a href="{{ route('patrol-schedules.index') }}"
                       class="w-full flex items-center justify-center gap-sm py-sm px-md rounded-xl text-body-sm font-medium border border-outline-variant text-secondary hover:bg-surface-container transition-colors text-center">
                        Batal
                    </a>
                    <p class="text-label-md text-secondary text-center" x-show="selectedAreaIds.length === 0" x-cloak>
                        Pilih area terlebih dahulu.
                    </p>
                    <p class="text-label-md text-secondary text-center" x-show="selectedAreaIds.length > 0 && selectedCheckpoints.length === 0" x-cloak>
                        ⚠️ Pilih minimal 1 checkpoint untuk melanjutkan.
                    </p>
                </div>
            </div>
        </div>

    </div>
</form>

{{-- ══ Alpine.js Logic (Edit — pre-populate dari $patrolSchedule->checkpoints) ══ --}}
@php
    $shiftOptions = $shifts->map(fn ($s) => [
        'id'         => $s->id,
        'name'       => $s->shift_name,
        'start_time' => \Carbon\Carbon::parse($s->start_time)->format('H:i'),
        'end_time'   => \Carbon\Carbon::parse($s->end_time)->format('H:i'),
    ])->values();

    $checkpointCounts = $checkpoints->groupBy('area_id')->map(fn ($group) => $group->count());

    $checkpointOptions = $checkpoints->map(fn ($checkpoint) => [
        'id'      => (int) $checkpoint->id,
        'name'    => $checkpoint->checkpoint_name,
        'area_id' => (string) $checkpoint->area_id,
    ])->values();

    $areaIds = $areas->pluck('id')->map(fn ($id) => (string) $id)->values();

    $savedCheckpoints = $patrolSchedule->checkpoints->map(fn ($cp) => [
        'id'   => $cp->id,
        'name' => $cp->checkpoint_name,
    ])->values();

    $oldCheckpoints = collect(array_values(old('checkpoints', [])));
    $selectedCheckpointsData = $oldCheckpoints->isNotEmpty()
        ? $oldCheckpoints->map(fn ($id) => ['id' => (int) $id, 'name' => ''])->values()
        : $savedCheckpoints;
@endphp
<script>
function patrolFormEdit() {
    return {
        selectedShiftId: '{{ old('shift_id', $patrolSchedule->shift_id) }}',
        selectedAreaIds: @json(array_map('strval', (array) old('area_ids', $selectedAreaIds))),
        selectedRound: '{{ old('round_number', $patrolSchedule->round_number) }}',
        repeatType: '{{ old('repeat_type', $patrolSchedule->days->isEmpty() ? 'daily' : 'custom') }}',
        selectedDays: @json(array_map('strval', old('days', $patrolSchedule->days->pluck('day_of_week')->all()))),
        shifts: @json($shiftOptions),
        checkpointCounts: @json($checkpointCounts),
        checkpointOptions: @json($checkpointOptions),
        areaIds: @json($areaIds),
        selectedCheckpoints: @json($selectedCheckpointsData),
        checkpointSearch: '',

        get allAreasSelected() {
            return this.areaIds.length > 0
                && this.areaIds.every(areaId => this.selectedAreaIds.includes(areaId));
        },

        get selectableCheckpoints() {
            return this.checkpointOptions.filter(cp => this.selectedAreaIds.includes(cp.area_id));
        },

        get allCheckpointsSelected() {
            const selectable = this.selectableCheckpoints;

            return selectable.length > 0
                && selectable.every(cp => this.isSelected(cp.id));
        },

        get availableCheckpointCount() {
            return Object.entries(this.checkpointCounts)
                .filter(([areaId]) => this.selectedAreaIds.includes(String(areaId)))
                .reduce((total, [, count]) => total + count, 0);
        },

        init() {
            // Jika ada old checkpoints, restore nama dari DOM
            this.selectedCheckpoints = this.selectedCheckpoints.map(cp => {
                if (cp.name) return cp;
                const el = document.querySelector(`[data-checkpoint-id="${cp.id}"]`);
                return { id: cp.id, name: el ? el.dataset.checkpointName : `Checkpoint ${cp.id}` };
            });

            this.$nextTick(() => {
                // Bersihkan autofill browser pada field waktu agar
                // tidak memakai nilai dari input jadwal sebelumnya.
                document.querySelectorAll('input[data-server-value]').forEach(el => {
                    if (el.value !== el.dataset.serverValue) {
                        el.value = el.dataset.serverValue;
                    }
                });

                // Isi jam dari shift terpilih bila field masih kosong.
                this.applyShiftTime(false);
            });
        },

        applyShiftTime(force = false) {
            const shift = this.shifts.find(s => String(s.id) === String(this.selectedShiftId));
            if (!shift) return;

            const startEl = document.getElementById('start_time');
            const endEl   = document.getElementById('end_time');
            if (!startEl || !endEl) return;

            if (force || !startEl.value) startEl.value = shift.start_time;
            if (force || !endEl.value)   endEl.value   = shift.end_time;

            // Sinkronkan agar pembersihan autofill tidak mengembalikan nilai.
            startEl.dataset.serverValue = startEl.value;
            endEl.dataset.serverValue   = endEl.value;
        },

        toggleAllAreas(checked) {
            this.selectedAreaIds = checked ? [...this.areaIds] : [];

            if (!checked) {
                this.pruneCheckpoints();
            }
        },

        toggleAllCheckpoints(checked) {
            if (checked) {
                this.selectableCheckpoints.forEach(cp => this.addCheckpoint(cp.id, cp.name));

                return;
            }

            const selectableIds = this.selectableCheckpoints.map(cp => cp.id);

            this.selectedCheckpoints = this.selectedCheckpoints.filter(cp => !selectableIds.includes(cp.id));
        },

        toggleArea(id, checked) {
            id = String(id ?? '');

            if (checked) {
                if (!this.selectedAreaIds.includes(id)) {
                    this.selectedAreaIds.push(id);
                }
            } else {
                this.selectedAreaIds = this.selectedAreaIds.filter(areaId => areaId !== id);
                this.pruneCheckpoints();
            }
        },

        pruneCheckpoints() {
            this.selectedCheckpoints = this.selectedCheckpoints.filter(cp => {
                const el = document.querySelector(`[data-checkpoint-id="${cp.id}"]`);

                return el ? this.selectedAreaIds.includes(el.dataset.areaId) : false;
            });
        },

        addCheckpoint(id, name) {
            if (!this.isSelected(id)) {
                this.selectedCheckpoints.push({ id, name });
            }
        },

        removeCheckpoint(id) {
            this.selectedCheckpoints = this.selectedCheckpoints.filter(cp => cp.id !== id);
        },

        isSelected(id) {
            return this.selectedCheckpoints.some(cp => cp.id === id);
        },

        moveUp(index) {
            if (index > 0) {
                [this.selectedCheckpoints[index - 1], this.selectedCheckpoints[index]] =
                [this.selectedCheckpoints[index], this.selectedCheckpoints[index - 1]];
                this.selectedCheckpoints = [...this.selectedCheckpoints];
            }
        },

        moveDown(index) {
            if (index < this.selectedCheckpoints.length - 1) {
                [this.selectedCheckpoints[index], this.selectedCheckpoints[index + 1]] =
                [this.selectedCheckpoints[index + 1], this.selectedCheckpoints[index]];
                this.selectedCheckpoints = [...this.selectedCheckpoints];
            }
        },

        checkpointFilter(name) {
            if (!this.checkpointSearch) return true;
            return name.toLowerCase().includes(this.checkpointSearch.toLowerCase());
        },

        handleSubmit(e) {
            if (this.selectedAreaIds.length === 0) {
                alert('Pilih minimal satu area patroli.');
                return;
            }

            if (this.repeatType === 'custom' && this.selectedDays.length === 0) {
                alert('Pilih minimal satu hari patroli.');
                return;
            }

            if (this.selectedCheckpoints.length === 0) {
                alert('Minimal 1 checkpoint harus dipilih.');
                return;
            }
            e.target.submit();
        }
    }
}
</script>

</x-app-layout>
