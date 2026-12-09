<x-member-layout>
<div class="mb-lg flex flex-col gap-md md:flex-row md:items-end md:justify-between">
    <div>
        <h2 class="text-headline-md md:text-display font-bold text-on-surface mb-2">Riwayat Patroli</h2>
        <p class="text-body-lg text-secondary">Status seluruh checkpoint pada tanggal operasional terpilih.</p>
    </div>
</div>

@include('member.riwayat._tabs')

@if($errors->any())
    <div class="mb-lg rounded-xl border border-red-200 bg-red-50 p-md text-red-700" role="alert">
        <p class="text-body-sm font-bold">Filter tidak valid</p>
        <ul class="mt-xs list-disc pl-md text-body-sm">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="GET" action="{{ route('member.riwayat.checkpoints') }}"
      class="mb-lg rounded-2xl border border-outline-variant bg-surface p-md shadow-sm">
    <div class="grid grid-cols-1 gap-sm md:grid-cols-2 xl:grid-cols-12">
        <div class="xl:col-span-3">
            <label class="mb-1 block text-label-md font-label-md text-secondary" for="member-report-date">Tanggal Operasional</label>
            <input id="member-report-date" type="date" name="date" value="{{ old('date', $filters['date']) }}"
                   max="{{ now()->toDateString() }}"
                   class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-sm py-xs text-body-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
        </div>

        <div class="xl:col-span-3">
            <label class="mb-1 block text-label-md font-label-md text-secondary" for="member-report-area">Area</label>
            <select id="member-report-area" name="area_id"
                    class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-sm py-xs text-body-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
                <option value="">Semua Area</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}" @selected((string) old('area_id', $filters['area_id']) === (string) $area->id)>
                        {{ $area->area_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="xl:col-span-3">
            <label class="mb-1 block text-label-md font-label-md text-secondary" for="member-report-schedule">Rute</label>
            <select id="member-report-schedule" name="patrol_schedule_id"
                    class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-sm py-xs text-body-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
                <option value="">Semua Rute</option>
                @foreach($schedules as $schedule)
                    <option value="{{ $schedule->id }}" @selected((string) old('patrol_schedule_id', $filters['patrol_schedule_id']) === (string) $schedule->id)>
                        {{ $schedule->schedule_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="xl:col-span-3">
            <label class="mb-1 block text-label-md font-label-md text-secondary" for="member-report-status">Status</label>
            <select id="member-report-status" name="status"
                    class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-sm py-xs text-body-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
                <option value="">Semua Status</option>
                <option value="selesai" @selected(old('status', $filters['status']) === 'selesai')>Selesai</option>
                <option value="menunggu" @selected(old('status', $filters['status']) === 'menunggu')>Menunggu</option>
                <option value="terlewat" @selected(old('status', $filters['status']) === 'terlewat')>Terlewat</option>
            </select>
        </div>

        <div class="flex items-center gap-sm xl:col-span-12">
            <button type="submit" class="rounded-xl bg-primary px-md py-xs text-body-sm font-bold text-on-primary transition-colors hover:opacity-90">
                Filter
            </button>
            @if(request()->hasAny(['date', 'area_id', 'patrol_schedule_id', 'status']))
                <a href="{{ route('member.riwayat.checkpoints') }}"
                   class="rounded-xl border border-outline-variant px-md py-xs text-body-sm font-semibold text-secondary transition-colors hover:bg-surface-container">
                    Reset
                </a>
            @endif
        </div>
    </div>
</form>

<div class="mb-lg grid grid-cols-2 gap-md lg:grid-cols-4">
    <div class="rounded-2xl border border-outline-variant bg-surface p-md shadow-sm">
        <div class="mb-sm flex items-center justify-between">
            <p class="text-body-sm text-secondary">Total Checkpoint</p>
            <span class="material-symbols-outlined text-[20px] text-primary">fact_check</span>
        </div>
        <p class="text-headline-lg font-bold text-on-surface">{{ $report['summary']['total'] }}</p>
    </div>
    <div class="rounded-2xl border border-emerald-200 bg-surface p-md shadow-sm">
        <div class="mb-sm flex items-center justify-between">
            <p class="text-body-sm text-secondary">Selesai</p>
            <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
        </div>
        <p class="text-headline-lg font-bold text-emerald-600">{{ $report['summary']['selesai'] }}</p>
    </div>
    <div class="rounded-2xl border border-amber-200 bg-surface p-md shadow-sm">
        <div class="mb-sm flex items-center justify-between">
            <p class="text-body-sm text-secondary">Menunggu</p>
            <span class="material-symbols-outlined text-[20px] text-amber-600">pending_actions</span>
        </div>
        <p class="text-headline-lg font-bold text-amber-600">{{ $report['summary']['menunggu'] }}</p>
    </div>
    <div class="rounded-2xl border border-red-200 bg-surface p-md shadow-sm">
        <div class="mb-sm flex items-center justify-between">
            <p class="text-body-sm text-secondary">Terlewat</p>
            <span class="material-symbols-outlined text-[20px] text-red-600">warning</span>
        </div>
        <p class="text-headline-lg font-bold text-red-600">{{ $report['summary']['terlewat'] }}</p>
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-outline-variant bg-surface shadow-sm">
    <div class="border-b border-outline-variant bg-surface-container-low p-md">
        <div class="flex flex-col gap-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-headline-md font-bold text-on-surface">
                    Status {{ $date->copy()->locale('id')->translatedFormat('d M Y') }}
                </h3>
                <p class="text-body-sm text-secondary">{{ $report['route_count'] }} rute &bull; {{ $report['summary']['progress'] }}% checkpoint selesai</p>
            </div>
            <div class="w-full sm:w-52">
                <div class="h-2 overflow-hidden rounded-full bg-surface-container-highest">
                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ $report['summary']['progress'] }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[980px] border-collapse text-left">
            <thead>
                <tr class="border-b border-outline-variant bg-surface-container-lowest text-label-md font-bold uppercase tracking-wider text-secondary">
                    <th class="px-lg py-md">Rute &amp; Area</th>
                    <th class="px-lg py-md">Shift / Jam</th>
                    <th class="px-lg py-md">Checkpoint</th>
                    <th class="px-lg py-md">Status</th>
                    <th class="px-lg py-md">Petugas</th>
                    <th class="px-lg py-md">Waktu Scan</th>
                    <th class="px-lg py-md">Bukti</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant text-body-sm text-on-surface">
                @forelse($report['rows'] as $row)
                    <tr class="transition-colors hover:bg-surface-container-lowest">
                        <td class="px-lg py-md">
                            <p class="font-bold">{{ $row['schedule'] }}</p>
                            <p class="text-[11px] text-secondary">{{ $row['area'] }}</p>
                        </td>
                        <td class="px-lg py-md">
                            <p class="font-medium">{{ $row['shift'] }}</p>
                            <p class="text-[11px] text-secondary">{{ $row['time'] }} WIB</p>
                        </td>
                        <td class="px-lg py-md font-medium">{{ $row['checkpoint'] }}</td>
                        <td class="px-lg py-md">
                            <span class="inline-flex items-center rounded-full border px-2 py-1 text-[10px] font-bold {{ $row['status_class'] }}">
                                {{ $row['status_label'] }}
                            </span>
                        </td>
                        <td class="px-lg py-md">{{ $row['guard'] }}</td>
                        <td class="px-lg py-md text-secondary">{{ $row['scanned_at'] }}</td>
                        <td class="px-lg py-md text-secondary">
                            {{ $row['photo_count'] > 0 ? $row['photo_count'].' foto' : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-lg py-xl text-center text-secondary">
                            <span class="material-symbols-outlined mb-sm block text-[48px] opacity-50">assignment</span>
                            <p class="text-body-md font-medium">Belum ada checkpoint pada filter ini.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

</x-member-layout>
