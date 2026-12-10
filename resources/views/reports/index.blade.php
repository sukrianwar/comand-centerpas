<x-app-layout>

@php
    $exportFilters = array_filter($filters, fn ($value) => $value !== null && $value !== '');
    $maxDaily = max(1, collect($report['daily'])->max('expected') ?? 1);
    $recentScans = array_slice($report['scans'], 0, 10);
@endphp

<div class="mb-lg flex flex-col gap-md md:flex-row md:items-end md:justify-between">
    <div>
        <p class="mb-xs text-body-md font-body-md text-secondary">Command Center</p>
        <h2 class="text-headline-lg font-headline-lg text-on-surface">Laporan Patroli &amp; Temuan</h2>
        <p class="mt-xs text-body-sm text-secondary">
            {{ $report['range']['label'] }} &bull; {{ $labels['area'] }} &bull; {{ $labels['shift'] }}
        </p>
    </div>
    <a href="{{ route('reports.export', $exportFilters) }}"
       class="inline-flex items-center gap-xs rounded-xl bg-primary px-md py-sm text-body-sm font-bold text-on-primary shadow-sm transition-colors hover:bg-surface-tint">
        <span class="material-symbols-outlined text-[18px]">download</span>
        Export Excel
    </a>
</div>

@if($errors->any())
    <div class="mb-md rounded-xl border border-red-200 bg-red-50 p-md text-red-700" role="alert">
        <p class="text-body-sm font-bold">Filter tidak valid</p>
        <ul class="mt-xs list-disc pl-md text-body-sm">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="GET" action="{{ route('reports.index') }}" class="soft-card mb-md p-md">
    <div class="grid grid-cols-1 gap-sm md:grid-cols-2 xl:grid-cols-12">
        <div class="xl:col-span-3">
            <label class="mb-1 block text-label-md font-label-md text-secondary" for="report-date-from">Tanggal Awal</label>
            <input id="report-date-from" type="date" name="date_from" value="{{ old('date_from', $filters['date_from']) }}"
                   max="{{ now()->toDateString() }}"
                   class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-sm py-xs text-body-sm text-on-surface outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10">
        </div>

        <div class="xl:col-span-3">
            <label class="mb-1 block text-label-md font-label-md text-secondary" for="report-date-to">Tanggal Akhir</label>
            <input id="report-date-to" type="date" name="date_to" value="{{ old('date_to', $filters['date_to']) }}"
                   max="{{ now()->toDateString() }}"
                   class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-sm py-xs text-body-sm text-on-surface outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10">
        </div>

        <div class="xl:col-span-2">
            <label class="mb-1 block text-label-md font-label-md text-secondary" for="report-area">Area</label>
            <select id="report-area" name="area_id"
                    class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-sm py-xs text-body-sm text-on-surface outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10">
                <option value="">Semua Area</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}" @selected((string) old('area_id', $filters['area_id']) === (string) $area->id)>
                        {{ $area->area_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="xl:col-span-2">
            <label class="mb-1 block text-label-md font-label-md text-secondary" for="report-shift">Shift</label>
            <select id="report-shift" name="shift_id"
                    class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-sm py-xs text-body-sm text-on-surface outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10">
                <option value="">Semua Shift</option>
                @foreach($shifts as $shift)
                    <option value="{{ $shift->id }}" @selected((string) old('shift_id', $filters['shift_id']) === (string) $shift->id)>
                        {{ $shift->shift_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-sm xl:col-span-2">
            <button type="submit"
                    class="w-full rounded-xl bg-primary px-md py-xs text-body-sm font-bold text-on-primary transition-colors hover:bg-surface-tint">
                Tampilkan
            </button>
            @if(request()->hasAny(['date_from', 'date_to', 'area_id', 'shift_id']))
                <a href="{{ route('reports.index') }}"
                   class="rounded-xl border border-outline-variant px-md py-xs text-body-sm font-semibold text-secondary transition-colors hover:bg-surface-container">
                    Reset
                </a>
            @endif
        </div>
    </div>
</form>

<div class="mb-md grid grid-cols-2 gap-md lg:grid-cols-4">
    <div class="soft-card p-md">
        <div class="mb-sm flex items-center justify-between">
            <p class="text-body-sm text-secondary">Total Checkpoint</p>
            <span class="material-symbols-outlined text-[20px] text-primary">fact_check</span>
        </div>
        <p class="text-headline-lg font-bold text-on-surface">{{ number_format($report['summary']['expected'], 0, ',', '.') }}</p>
        <p class="mt-xs text-label-md text-secondary">{{ $report['summary']['routes'] }} rute dalam rentang</p>
    </div>
    <div class="soft-card border-l-4 border-l-emerald-400 p-md">
        <div class="mb-sm flex items-center justify-between">
            <p class="text-body-sm text-secondary">Sudah Scan</p>
            <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
        </div>
        <p class="text-headline-lg font-bold text-emerald-600">{{ number_format($report['summary']['scanned'], 0, ',', '.') }}</p>
        <p class="mt-xs text-label-md text-secondary">{{ $report['summary']['guards'] }} petugas</p>
    </div>
    <div class="soft-card border-l-4 border-l-sky-400 p-md">
        <div class="mb-sm flex items-center justify-between">
            <p class="text-body-sm text-secondary">Persentase Scan</p>
            <span class="material-symbols-outlined text-[20px] text-sky-600">percent</span>
        </div>
        <p class="text-headline-lg font-bold text-sky-600">{{ number_format($report['summary']['percentage'], 1, ',', '.') }}%</p>
        <div class="mt-sm h-2 overflow-hidden rounded-full bg-surface-container-highest">
            <div class="h-full rounded-full bg-sky-500" style="width: {{ min(100, $report['summary']['percentage']) }}%"></div>
        </div>
    </div>
    <div class="soft-card border-l-4 border-l-red-400 p-md">
        <div class="mb-sm flex items-center justify-between">
            <p class="text-body-sm text-secondary">Total Temuan</p>
            <span class="material-symbols-outlined text-[20px] text-red-600">report_problem</span>
        </div>
        <p class="text-headline-lg font-bold text-red-600">{{ number_format($report['summary']['incidents'], 0, ',', '.') }}</p>
        <p class="mt-xs text-label-md text-secondary">{{ count($report['incidents_by_category']) }} kategori temuan</p>
    </div>
</div>

<div class="mb-md grid grid-cols-1 gap-md xl:grid-cols-3">
    <div class="soft-card p-md xl:col-span-2">
        <div class="mb-md flex flex-wrap items-center justify-between gap-sm">
            <div>
                <h3 class="text-headline-md font-headline-md text-on-surface">Tren Harian</h3>
                <p class="text-body-sm text-secondary">Checkpoint yang dijadwalkan vs sudah discan per tanggal operasional.</p>
            </div>
            <div class="flex items-center gap-md text-label-md text-secondary">
                <span class="flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-sm bg-primary"></span> Sudah scan</span>
                <span class="flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-sm bg-primary/25"></span> Dijadwalkan</span>
            </div>
        </div>

        @if(count($report['daily']) > 0)
            <div class="flex items-end gap-1 overflow-x-auto pb-sm" style="height: 180px;">
                @foreach($report['daily'] as $day)
                    <div class="flex h-full min-w-[20px] flex-1 flex-col items-center justify-end gap-xs"
                         title="{{ $day['label'] }}: {{ $day['scanned'] }}/{{ $day['expected'] }} scan, {{ $day['incidents'] }} temuan">
                        <div class="relative w-full flex-1 overflow-hidden rounded-t-md bg-surface-container-high">
                            <div class="absolute bottom-0 w-full bg-primary/25"
                                 style="height: {{ $day['expected'] > 0 ? max(2, round($day['expected'] / $maxDaily * 100)) : 0 }}%"></div>
                            <div class="absolute bottom-0 w-full bg-primary"
                                 style="height: {{ $day['scanned'] > 0 ? max(2, round($day['scanned'] / $maxDaily * 100)) : 0 }}%"></div>
                        </div>
                        <span class="text-[9px] font-medium text-secondary">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="py-xl text-center text-body-sm text-secondary">Belum ada data pada rentang ini.</p>
        @endif
    </div>

    <div class="soft-card p-md">
        <h3 class="text-headline-md font-headline-md text-on-surface">Temuan per Kategori</h3>
        <p class="mb-md text-body-sm text-secondary">Insiden berdasarkan tanggal lapor.</p>

        <div class="space-y-sm">
            @forelse($report['incidents_by_category'] as $category)
                <div>
                    <div class="mb-1 flex items-center justify-between text-body-sm">
                        <span class="text-on-surface">{{ $category['category'] }}</span>
                        <span class="font-bold text-on-surface">{{ $category['count'] }}</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-surface-container-highest">
                        <div class="h-full rounded-full bg-error"
                             style="width: {{ $report['summary']['incidents'] > 0 ? round($category['count'] / $report['summary']['incidents'] * 100) : 0 }}%"></div>
                    </div>
                </div>
            @empty
                <div class="flex flex-col items-center justify-center py-lg text-center">
                    <span class="material-symbols-outlined mb-xs text-[32px] text-emerald-500">task_alt</span>
                    <p class="text-body-sm font-semibold text-on-surface">Tidak ada temuan</p>
                    <p class="text-body-sm text-secondary">Semua aman pada rentang ini.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

<div class="soft-card mb-md overflow-hidden">
    <div class="border-b border-outline-variant bg-surface-container-low p-md">
        <h3 class="text-headline-md font-headline-md text-on-surface">Rekap per Shift</h3>
        <p class="text-body-sm text-secondary">Persentase dihitung dari checkpoint yang dijadwalkan pada rentang terpilih.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="table-modern w-full min-w-[720px] border-collapse text-left">
            <thead>
                <tr class="border-b border-outline-variant/60 text-label-md font-label-md text-secondary">
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Shift</th>
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Total Checkpoint</th>
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Sudah Scan</th>
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Terlewat</th>
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Menunggu</th>
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Persentase</th>
                </tr>
            </thead>
            <tbody class="text-body-sm text-on-surface">
                @forelse($report['shifts'] as $shift)
                    <tr class="border-b border-outline-variant transition-colors hover:bg-surface-container-low">
                        <td class="px-md py-sm font-semibold">{{ $shift['name'] }}</td>
                        <td class="px-md py-sm">{{ number_format($shift['expected'], 0, ',', '.') }}</td>
                        <td class="px-md py-sm text-emerald-600 font-semibold">{{ number_format($shift['scanned'], 0, ',', '.') }}</td>
                        <td class="px-md py-sm text-red-600">{{ number_format($shift['missed'], 0, ',', '.') }}</td>
                        <td class="px-md py-sm text-amber-600">{{ number_format($shift['pending'], 0, ',', '.') }}</td>
                        <td class="px-md py-sm">
                            <div class="flex items-center gap-sm">
                                <div class="h-2 w-24 overflow-hidden rounded-full bg-surface-container-highest">
                                    <div class="h-full rounded-full bg-primary" style="width: {{ min(100, $shift['percentage']) }}%"></div>
                                </div>
                                <span class="text-label-md font-bold text-on-surface">{{ number_format($shift['percentage'], 1, ',', '.') }}%</span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-md py-xl text-center text-secondary">
                            Belum ada jadwal checkpoint pada rentang dan filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="soft-card overflow-hidden">
    <div class="border-b border-outline-variant bg-surface-container-low p-md">
        <h3 class="text-headline-md font-headline-md text-on-surface">Scan Terbaru</h3>
        <p class="text-body-sm text-secondary">10 scan terakhir pada rentang terpilih. Detail lengkap tersedia di file Excel.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="table-modern w-full min-w-[820px] border-collapse text-left">
            <thead>
                <tr class="border-b border-outline-variant/60 text-label-md font-label-md text-secondary">
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Tanggal</th>
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Waktu Scan</th>
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Shift</th>
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Rute / Area</th>
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Checkpoint</th>
                    <th class="px-md py-sm font-medium uppercase tracking-wider">Petugas</th>
                </tr>
            </thead>
            <tbody class="text-body-sm text-on-surface">
                @forelse($recentScans as $scan)
                    <tr class="border-b border-outline-variant transition-colors hover:bg-surface-container-low">
                        <td class="px-md py-sm text-secondary whitespace-nowrap">{{ $scan['operational_date'] }}</td>
                        <td class="px-md py-sm text-secondary whitespace-nowrap">{{ $scan['scanned_at'] }}</td>
                        <td class="px-md py-sm font-medium">{{ $scan['shift'] }}</td>
                        <td class="px-md py-sm">
                            <p class="font-medium">{{ $scan['route'] }}</p>
                            <p class="text-[11px] text-secondary">{{ $scan['area'] }}</p>
                        </td>
                        <td class="px-md py-sm">{{ $scan['checkpoint'] }}</td>
                        <td class="px-md py-sm">{{ $scan['guard'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-md py-xl text-center text-secondary">
                            Belum ada scan pada rentang ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

</x-app-layout>
