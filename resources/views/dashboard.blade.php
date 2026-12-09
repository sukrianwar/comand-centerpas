<x-app-layout>

<!-- Header Section -->
<div class="flex flex-col md:flex-row md:items-end justify-between mb-lg gap-md">
    <div>
        <p class="text-label-md font-label-md text-secondary uppercase tracking-widest mb-xs flex items-center gap-xs">
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
            </span>
            Live Monitoring
        </p>
        <h2 class="text-headline-lg font-headline-lg text-on-surface">
            Selamat Pagi, {{ Auth::user()?->name ?? 'SPV Security' }}
        </h2>
        <p class="text-body-md text-secondary mt-xs">{{ now()->translatedFormat('l, d F Y') }} &bull; {{ $shiftLabel }}</p>
    </div>

    <div class="flex items-center gap-sm">
        <div class="hidden sm:flex items-center gap-xs px-3 py-2 bg-surface-container-lowest border border-outline-variant rounded-full text-body-sm text-secondary">
            <span class="material-symbols-outlined text-[18px]">group</span>
            <span><span class="font-bold text-on-surface">{{ $activeGuards }}</span> Petugas Aktif</span>
        </div>
        <button onclick="location.reload()" class="flex items-center gap-xs px-4 py-2 bg-primary text-on-primary rounded-full text-body-sm font-bold hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined text-[18px]">refresh</span>
            Refresh Data
        </button>
    </div>
</div>

<!-- Stats Overview Bento Grid -->
<div x-data="{
        cardModal: null,
        cards: @js($cardModalData),
        missedDate: @js($today),
        missedLoading: false,
        missedError: null,
        missedInitialItems: @js($cardModalData['missed']['items']),
        missedUrl: @js(route('dashboard.missed-checkpoints')),
        openMissed() {
            this.cardModal = 'missed';
            this.missedDate = @js($today);
            this.missedError = null;
            this.cards.missed.items = this.missedInitialItems;
        },
        async loadMissed() {
            this.missedLoading = true;
            this.missedError = null;

            try {
                if (this.missedDate === @js($today)) {
                    this.cards.missed.items = this.missedInitialItems;
                    return;
                }

                const response = await fetch(`${this.missedUrl}?date=${encodeURIComponent(this.missedDate)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (!response.ok) {
                    throw new Error('Gagal memuat data.');
                }

                const data = await response.json();
                this.cards.missed.items = data.items;
            } catch (error) {
                this.missedError = 'Gagal memuat checkpoint terlewat. Coba lagi.';
            } finally {
                this.missedLoading = false;
            }
        }
     }"
     @keydown.escape.window="cardModal = null">
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-md mb-lg">

    <!-- Stat 1: Total Rute -->
    <button type="button"
            @click="cardModal = 'routes'"
            title="Lihat daftar rute"
            aria-haspopup="dialog"
            class="soft-card soft-card-hover p-md flex flex-col justify-between text-left w-full cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
        <div class="flex justify-between items-start mb-md">
            <p class="text-body-sm font-body-sm text-secondary">Total Rute</p>
            <div class="bg-surface-container p-xs rounded-full">
                <span class="material-symbols-outlined text-secondary text-[20px]">route</span>
            </div>
        </div>
        <div class="flex items-end justify-between">
            <p class="text-headline-lg font-headline-lg text-on-surface">{{ $totalRoutes }}</p>
            <p class="text-label-md font-label-md text-secondary mb-1">rute hari ini</p>
        </div>
    </button>

    <!-- Stat 2: Selesai -->
    <button type="button"
            @click="cardModal = 'completed'"
            title="Lihat daftar patroli selesai"
            aria-haspopup="dialog"
            class="soft-card soft-card-hover p-md flex flex-col justify-between text-left w-full cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
        <div class="flex justify-between items-start mb-md">
            <p class="text-body-sm font-body-sm text-secondary">Selesai</p>
            <div class="bg-emerald-50 p-xs rounded-full">
                <span class="material-symbols-outlined text-emerald-600 text-[20px]">check_circle</span>
            </div>
        </div>
        <div class="flex items-end justify-between">
            <p class="text-headline-lg font-headline-lg text-on-surface">{{ $completedOnTime }}</p>
            <p class="text-label-md font-label-md text-emerald-600 font-bold mb-1">{{ $completionPercentage }}% dari total</p>
        </div>
    </button>

    <!-- Stat 3: Menunggu -->
    <button type="button"
            @click="cardModal = 'waiting'"
            title="Lihat daftar checkpoint menunggu"
            aria-haspopup="dialog"
            class="soft-card soft-card-hover border-l-4 border-l-amber-400 p-md flex flex-col justify-between text-left w-full cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
        <div class="flex justify-between items-start mb-md">
            <p class="text-body-sm font-body-sm text-secondary">Menunggu</p>
            <div class="bg-amber-50 p-xs rounded-full">
                <span class="material-symbols-outlined text-amber-600 text-[20px]">pending_actions</span>
            </div>
        </div>
        <div class="flex items-end justify-between">
            <p class="text-headline-lg font-headline-lg text-amber-600">{{ $waitingCheckpoints }}</p>
            <p class="text-label-md font-label-md text-secondary mb-1">belum discan</p>
        </div>
    </button>

    <!-- Stat 4: Titik Terlewat -->
    <button type="button"
            @click="openMissed()"
            title="Lihat daftar titik terlewat"
            aria-haspopup="dialog"
            class="soft-card soft-card-hover border-l-4 border-l-red-400 p-md flex flex-col justify-between text-left w-full cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
        <div class="flex justify-between items-start mb-md">
            <p class="text-body-sm font-body-sm text-secondary">Titik Terlewat</p>
            <div class="bg-red-50 p-xs rounded-full">
                <span class="material-symbols-outlined text-red-600 text-[20px]">warning</span>
            </div>
        </div>
        <div class="flex items-end justify-between">
            <p class="text-headline-lg font-headline-lg text-red-600">{{ $missedCheckpoints }}</p>
            <p class="text-label-md font-label-md text-secondary mb-1">perlu ditinjau</p>
        </div>
    </button>

    <!-- Stat 5: Insiden Hari Ini (accent card) -->
    <div class="bg-primary-container rounded-2xl p-md flex flex-col justify-between text-white shadow-sm relative overflow-hidden group">
        <div class="absolute -right-6 -bottom-6 opacity-10 group-hover:scale-110 transition-transform duration-500">
            <span class="material-symbols-outlined text-[110px]">local_police</span>
        </div>
        <div class="flex justify-between items-start mb-md relative z-10">
            <p class="text-body-sm font-body-sm opacity-90 text-white">Insiden Hari Ini</p>
            <div class="bg-white/20 p-xs rounded-full">
                <span class="material-symbols-outlined text-white text-[20px]">local_police</span>
            </div>
        </div>
        <div class="flex items-end justify-between relative z-10">
            <p class="text-headline-lg font-headline-lg font-bold">{{ $incidentsToday }}</p>
            <p class="text-label-md font-label-md opacity-80 mb-1">butuh tindak lanjut</p>
        </div>
    </div>
</div>

<!-- Modal daftar kartu statistik -->
<div x-show="cardModal !== null"
     x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-gutter backdrop-blur-sm"
     @click="cardModal = null">
    <div class="bg-surface-container-lowest rounded-xl shadow-xl w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden"
         role="dialog"
         aria-modal="true"
         @click.stop>
        <div class="flex items-start justify-between gap-sm p-md border-b border-outline-variant bg-surface-container-low flex-shrink-0">
            <div class="min-w-0">
                <h3 class="text-headline-md font-headline-md text-on-surface"
                    x-text="cardModal ? cards[cardModal].title : ''"></h3>
                <p class="text-body-sm font-body-sm text-secondary mt-1"
                   x-text="cardModal ? cards[cardModal].description : ''"></p>
            </div>
            <button type="button"
                    @click="cardModal = null"
                    aria-label="Tutup daftar"
                    class="p-xs text-on-surface-variant hover:bg-surface-container rounded-full transition-colors flex-shrink-0">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <template x-if="cardModal === 'missed'">
            <div class="px-md py-sm border-b border-outline-variant bg-surface-bright">
                <div class="flex flex-col sm:flex-row sm:items-end gap-sm">
                    <label class="flex-1">
                        <span class="block text-label-md font-label-md text-secondary mb-1">Tanggal operasional</span>
                        <input type="date" x-model="missedDate" max="{{ $today }}"
                            @keydown.enter.prevent="loadMissed()"
                            class="w-full sm:w-auto rounded-lg border border-outline-variant bg-surface-container-lowest px-sm py-xs text-body-sm text-on-surface focus:border-primary focus:ring-2 focus:ring-primary/10 transition-all outline-none">
                    </label>
                    <button type="button" @click="loadMissed()" :disabled="missedLoading"
                        class="btn-primary disabled:opacity-60 disabled:cursor-not-allowed">
                        <span x-show="!missedLoading">Terapkan</span>
                        <span x-show="missedLoading">Memuat...</span>
                    </button>
                    <span class="text-label-md font-label-md text-secondary sm:pb-2" x-show="!missedLoading"
                        x-text="cards.missed.items.length + ' titik'"></span>
                </div>
                <p class="text-label-md font-label-md text-red-600 mt-sm" x-show="missedError" x-text="missedError"></p>
            </div>
        </template>

        <div class="overflow-y-auto">
            <template x-if="cardModal && !missedLoading && cards[cardModal].items.length === 0">
                <div class="flex flex-col items-center justify-center p-xl text-center">
                    <div class="w-14 h-14 rounded-full bg-surface-container flex items-center justify-center mb-sm">
                        <span class="material-symbols-outlined text-secondary text-[28px]">inbox</span>
                    </div>
                    <p class="text-body-sm font-body-sm text-on-surface font-semibold mb-1"
                       x-text="cards[cardModal].empty"></p>
                    <p class="text-body-sm font-body-sm text-secondary">Data akan muncul di sini saat tersedia.</p>
                </div>
            </template>

            <template x-if="missedLoading">
                <div class="flex flex-col items-center justify-center p-xl text-center">
                    <span class="material-symbols-outlined text-secondary text-[28px] animate-spin">progress_activity</span>
                    <p class="text-body-sm font-body-sm text-secondary mt-sm">Memuat checkpoint terlewat...</p>
                </div>
            </template>

            <div x-show="!missedLoading">
            <template x-for="(item, index) in (cardModal ? cards[cardModal].items : [])" :key="index">
                <div class="flex items-start justify-between gap-sm px-md py-sm border-b border-outline-variant last:border-b-0 hover:bg-surface-container-low transition-colors">
                    <div class="min-w-0">
                        <p class="text-body-sm font-body-sm font-semibold text-on-surface break-words" x-text="item.title"></p>
                        <p class="text-body-sm font-body-sm text-secondary break-words" x-text="item.subtitle"></p>
                    </div>
                    <div class="flex flex-col items-end gap-1 flex-shrink-0">
                        <p class="text-label-md font-label-md text-secondary whitespace-nowrap" x-text="item.meta"></p>
                        <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-label-md font-label-md font-semibold"
                              :class="item.badge_class"
                              x-text="item.badge"></span>
                    </div>
                </div>
            </template>
            </div>
        </div>
    </div>
</div>
</div>

<!-- Main Content Modular Grid -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-md">

        <!-- Status Patroli Hari Ini -->
        @php
            $statusTotal = array_sum($patrolStatus);
            $circumference = 2 * M_PI * 54;
            $statusSegments = [
                ['key' => 'sudah', 'label' => 'Sudah', 'color' => '#10b981', 'value' => $patrolStatus['sudah']],
                ['key' => 'menunggu', 'label' => 'Menunggu', 'color' => '#f59e0b', 'value' => $patrolStatus['menunggu']],
                ['key' => 'terlewatkan', 'label' => 'Terlewatkan', 'color' => '#ef4444', 'value' => $patrolStatus['terlewatkan']],
            ];
            $statusOffset = 0;
        @endphp
        <div class="xl:col-span-1 order-1 soft-card overflow-hidden flex flex-col">
            <div class="p-md border-b border-outline-variant bg-surface-container-low">
                <h3 class="text-headline-md font-headline-md text-on-surface">Status Patroli Hari Ini</h3>
                <p class="text-body-sm font-body-sm text-secondary">Progres checkpoint dari seluruh jadwal hari ini</p>
            </div>
            <div class="p-md">
                @if($statusTotal > 0)
                <div class="flex flex-col sm:flex-row xl:flex-col items-center gap-lg">
                    <div class="relative flex-shrink-0">
                        <svg class="w-40 h-40 -rotate-90" viewBox="0 0 140 140" role="img" aria-label="Status checkpoint patroli hari ini: {{ $patrolStatus['sudah'] }} sudah, {{ $patrolStatus['menunggu'] }} menunggu, {{ $patrolStatus['terlewatkan'] }} terlewatkan">
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#e5e7eb" stroke-width="18" />
                            @foreach($statusSegments as $segment)
                                @php
                                    $length = ($segment['value'] / $statusTotal) * $circumference;
                                    $dash = max($length - 2, 0);
                                @endphp
                                @if($segment['value'] > 0)
                                <circle cx="70" cy="70" r="54" fill="none"
                                    stroke="{{ $segment['color'] }}"
                                    stroke-width="18"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ $dash }} {{ $circumference - $dash }}"
                                    stroke-dashoffset="{{ -$statusOffset }}" />
                                @endif
                                @php $statusOffset += $length; @endphp
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span class="text-headline-lg font-headline-lg text-on-surface leading-none">{{ $statusTotal }}</span>
                            <span class="text-label-md font-label-md text-secondary mt-1">Checkpoint</span>
                        </div>
                    </div>
                    <div class="flex-1 w-full flex flex-col gap-sm">
                        @foreach($statusSegments as $segment)
                        @php $percent = round($segment['value'] / $statusTotal * 100); @endphp
                        <div class="flex items-center justify-between gap-md rounded-lg bg-surface-container-low px-md py-sm">
                            <div class="flex items-center gap-sm">
                                <span class="w-3 h-3 rounded-full" style="background-color: {{ $segment['color'] }}"></span>
                                <span class="text-body-sm font-body-sm text-on-surface">{{ $segment['label'] }}</span>
                            </div>
                            <div class="flex items-center gap-sm">
                                <span class="text-body-md font-bold text-on-surface">{{ $segment['value'] }}</span>
                                <span class="text-label-md font-label-md text-secondary w-10 text-right">{{ $percent }}%</span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @else
                <div class="flex flex-col items-center justify-center py-lg text-center">
                    <div class="w-14 h-14 rounded-full bg-surface-container flex items-center justify-center mb-sm">
                        <span class="material-symbols-outlined text-secondary text-[28px]">query_stats</span>
                    </div>
                    <p class="text-body-sm font-body-sm text-on-surface font-semibold mb-1">Belum ada checkpoint pada jadwal hari ini</p>
                    <p class="text-body-sm font-body-sm text-secondary">Data akan muncul setelah jadwal patroli dibuat.</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Monitoring Status Patroli Mingguan -->
        @php
            $weeklyDays = collect($weeklyPatrol['days']);
            $weeklyTotal = $weeklyPatrol['summary']['selesai']
                + $weeklyPatrol['summary']['menunggu']
                + $weeklyPatrol['summary']['terlewat'];
            $weeklyIncidents = $weeklyPatrol['summary']['insiden'];

            $chartLeft = 34;
            $chartRight = 16;
            $chartTop = 16;
            $chartHeight = 184;
            $dayCount = max($weeklyDays->count(), 1);
            $groupWidth = max((720 - $chartLeft - $chartRight) / $dayCount, 56);
            $chartWidth = $groupWidth * $dayCount;
            $viewWidth = $chartLeft + $chartWidth + $chartRight;
            $chartBottom = $chartTop + $chartHeight;
            $barWidth = min(36, max(12, $groupWidth * 0.5));
            $labelStep = max(1, (int) ceil($dayCount / 10));

            $incidentTop = 224;
            $incidentHeight = 28;
            $incidentBottom = $incidentTop + $incidentHeight;

            $maxPatrol = max(1, $weeklyPatrol['max_patrol']);
            $maxIncident = max(1, $weeklyPatrol['max_incident']);

            $centers = $weeklyDays->map(
                fn (array $day, int $index) => $chartLeft + $groupWidth * ($index + 0.5)
            );

            $incidentPoints = $weeklyDays
                ->map(function (array $day, int $index) use ($centers, $incidentBottom, $incidentHeight, $maxIncident) {
                    $y = $incidentBottom - ($day['insiden'] / $maxIncident) * $incidentHeight;

                    return round($centers[$index]).','.round($y);
                })
                ->implode(' ');
        @endphp
        <div id="monitoring-patroli" class="xl:col-span-2 order-2 soft-card overflow-hidden flex flex-col">
            <div class="p-md border-b border-outline-variant bg-surface-container-low">
                <div class="flex flex-col gap-sm lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h3 class="text-headline-md font-headline-md text-on-surface">Monitoring Status Patroli</h3>
                        <p class="text-body-sm font-body-sm text-secondary">{{ $weeklyPatrol['day_count'] }} hari &bull; {{ $weeklyPatrol['range_label'] }}</p>
                    </div>

                    <form method="GET" action="{{ route('dashboard') }}#monitoring-patroli"
                          class="flex flex-col gap-xs"
                          x-data="{ range: '{{ $weeklyPatrol['range_key'] }}' }">
                        <div class="flex items-center gap-xs">
                            <select name="chart_range" x-model="range"
                                    @change="if ($event.target.value !== 'custom') $el.form.submit()"
                                    class="rounded-xl border border-outline-variant bg-surface-bright py-1.5 pl-sm pr-8 text-body-sm font-body-sm text-on-surface outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10">
                                <option value="7">7 Hari</option>
                                <option value="14">14 Hari</option>
                                <option value="30">30 Hari</option>
                                <option value="custom">Kustom</option>
                            </select>
                            <button type="submit" x-show="range === 'custom'" x-cloak
                                    class="inline-flex items-center gap-xs rounded-xl bg-primary px-md py-1.5 text-body-sm font-bold text-on-primary transition-opacity hover:opacity-90">
                                <span class="material-symbols-outlined text-[16px]">filter_alt</span>
                                Terapkan
                            </button>
                        </div>

                        <div x-show="range === 'custom'" x-cloak class="flex flex-wrap items-center gap-xs">
                            <input type="date" name="chart_from" value="{{ request('chart_from') }}" max="{{ $today }}"
                                   class="rounded-xl border border-outline-variant bg-surface-bright px-sm py-1.5 text-body-sm text-on-surface outline-none focus:border-primary">
                            <span class="text-label-md text-secondary">s/d</span>
                            <input type="date" name="chart_to" value="{{ request('chart_to') }}" max="{{ $today }}"
                                   class="rounded-xl border border-outline-variant bg-surface-bright px-sm py-1.5 text-body-sm text-on-surface outline-none focus:border-primary">
                        </div>

                        @if($errors->has('chart_range') || $errors->has('chart_from') || $errors->has('chart_to'))
                            <p class="text-[11px] font-semibold text-red-600">
                                {{ $errors->first('chart_range') ?: $errors->first('chart_from') ?: $errors->first('chart_to') }}
                            </p>
                        @endif
                    </form>
                </div>
            </div>
            <div class="p-md">
                <div class="mb-md flex flex-wrap items-center gap-x-md gap-y-sm">
                    <span class="inline-flex items-center gap-xs text-label-md font-label-md text-secondary">
                        <span class="h-3 w-3 rounded-sm" style="background-color: #10b981"></span>
                        Selesai
                    </span>
                    <span class="inline-flex items-center gap-xs text-label-md font-label-md text-secondary">
                        <span class="h-3 w-3 rounded-sm" style="background-color: #f59e0b"></span>
                        Menunggu
                    </span>
                    <span class="inline-flex items-center gap-xs text-label-md font-label-md text-secondary">
                        <span class="h-3 w-3 rounded-sm" style="background-color: #ef4444"></span>
                        Terlewat
                    </span>
                    <span class="inline-flex items-center gap-xs text-label-md font-label-md text-secondary">
                        <span class="relative flex h-3 w-4 items-center">
                            <span class="h-0.5 w-full" style="background-color: #be123c"></span>
                            <span class="absolute left-1/2 h-2 w-2 -translate-x-1/2 rounded-full border-2 border-white" style="background-color: #be123c"></span>
                        </span>
                        Insiden
                    </span>
                </div>

                @if($weeklyTotal > 0 || $weeklyIncidents > 0)
                <div class="overflow-x-auto">
                    <svg class="h-auto w-full" style="min-width: {{ $viewWidth }}px" viewBox="0 0 {{ $viewWidth }} 296" role="img"
                        aria-label="Monitoring status patroli {{ $weeklyPatrol['day_count'] }} hari: {{ $weeklyPatrol['summary']['selesai'] }} selesai, {{ $weeklyPatrol['summary']['menunggu'] }} menunggu, {{ $weeklyPatrol['summary']['terlewat'] }} terlewat, {{ $weeklyIncidents }} insiden">
                        <title>Monitoring status patroli</title>

                        @for($tick = 0; $tick <= 4; $tick++)
                            @php $gridY = $chartBottom - ($tick / 4) * $chartHeight; @endphp
                            <line x1="{{ $chartLeft }}" x2="{{ $chartLeft + $chartWidth }}" y1="{{ $gridY }}" y2="{{ $gridY }}"
                                stroke="#e2e8f0" stroke-width="1" @if($tick > 0) stroke-dasharray="3 4" @endif />
                        @endfor

                        @foreach($weeklyDays as $index => $day)
                            @php
                                $center = $centers[$index];
                                $barX = $center - $barWidth / 2;
                                $stackY = $chartBottom;
                                $segments = [
                                    ['label' => 'Selesai', 'value' => $day['selesai'], 'color' => '#10b981'],
                                    ['label' => 'Menunggu', 'value' => $day['menunggu'], 'color' => '#f59e0b'],
                                    ['label' => 'Terlewat', 'value' => $day['terlewat'], 'color' => '#ef4444'],
                                ];
                            @endphp

                            @foreach($segments as $segment)
                                @php
                                    $segmentHeight = ($segment['value'] / $maxPatrol) * $chartHeight;
                                    $stackY -= $segmentHeight;
                                @endphp
                                @if($segment['value'] > 0)
                                <rect x="{{ $barX }}" y="{{ $stackY }}" width="{{ $barWidth }}" height="{{ $segmentHeight }}" rx="2"
                                    fill="{{ $segment['color'] }}">
                                    <title>{{ $day['date_label'] }} &bull; {{ $segment['label'] }}: {{ $segment['value'] }}</title>
                                </rect>
                                @endif
                            @endforeach

                            <rect x="{{ $center - $groupWidth / 2 }}" y="{{ $chartTop }}" width="{{ $groupWidth }}" height="{{ $chartHeight }}"
                                fill="transparent">
                                <title>{{ $day['date_label'] }} &bull; Selesai: {{ $day['selesai'] }}, Menunggu: {{ $day['menunggu'] }}, Terlewat: {{ $day['terlewat'] }}, Insiden: {{ $day['insiden'] }}</title>
                            </rect>

                            @if($index % $labelStep === 0 || $index === $dayCount - 1)
                            <text x="{{ $center }}" y="{{ $incidentTop - 8 }}" text-anchor="middle" font-size="10" font-weight="700"
                                fill="#be123c">{{ $day['insiden'] > 0 ? $day['insiden'] : '' }}</text>
                            @endif

                            <rect x="{{ $chartLeft + $groupWidth * $index }}" y="{{ $incidentTop - 4 }}" width="{{ $groupWidth }}" height="{{ $incidentHeight + 8 }}"
                                fill="#fff1f2" rx="4" />

                            @if($index % $labelStep === 0 || $index === $dayCount - 1)
                            <text x="{{ $center }}" y="270" text-anchor="middle" font-size="11" font-weight="700"
                                fill="{{ $day['is_today'] ? '#0f172a' : '#64748b' }}">{{ $day['label'] }}</text>
                            <text x="{{ $center }}" y="285" text-anchor="middle" font-size="9"
                                fill="{{ $day['is_today'] ? '#334155' : '#94a3b8' }}">{{ $day['date_label'] }}</text>
                            @endif
                        @endforeach

                        @if($weeklyIncidents > 0)
                            <polyline points="{{ $incidentPoints }}" fill="none" stroke="#be123c" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" />

                            @foreach($weeklyDays as $index => $day)
                                @php
                                    $center = $centers[$index];
                                    $pointY = $incidentBottom - ($day['insiden'] / $maxIncident) * $incidentHeight;
                                @endphp
                                <circle cx="{{ $center }}" cy="{{ $pointY }}" r="4" fill="#be123c" stroke="#ffffff" stroke-width="2">
                                    <title>{{ $day['date_label'] }} &bull; Insiden: {{ $day['insiden'] }}</title>
                                </circle>
                            @endforeach
                        @endif

                        <line x1="{{ $chartLeft }}" x2="{{ $chartLeft + $chartWidth }}" y1="{{ $chartBottom }}" y2="{{ $chartBottom }}"
                            stroke="#cbd5e1" stroke-width="1" />
                        <line x1="{{ $chartLeft }}" x2="{{ $chartLeft + $chartWidth }}" y1="{{ $incidentBottom }}" y2="{{ $incidentBottom }}"
                            stroke="#fecdd3" stroke-width="1" />
                    </svg>
                </div>
                <p class="mt-sm text-label-md font-label-md text-secondary">
                    Menunggu dihitung dari jadwal yang belum berakhir, sedangkan terlewat setelah window patroli berakhir. Insiden memakai seluruh laporan berdasarkan tanggal dilaporkan dan skala terpisah.
                </p>
                @else
                <div class="flex flex-col items-center justify-center py-lg text-center">
                    <div class="w-14 h-14 rounded-full bg-surface-container flex items-center justify-center mb-sm">
                        <span class="material-symbols-outlined text-secondary text-[28px]">query_stats</span>
                    </div>
                    <p class="text-body-sm font-body-sm text-on-surface font-semibold mb-1">Belum ada data patroli pada rentang ini</p>
                    <p class="text-body-sm font-body-sm text-secondary">Data akan muncul setelah checkpoint atau insiden tercatat.</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Log Patroli Real-time -->
        <div class="xl:col-span-2 order-3 soft-card overflow-hidden flex flex-col">
            <div class="p-md border-b border-outline-variant flex justify-between items-center bg-surface-container-low">
                <div>
                    <h3 class="text-headline-md font-headline-md text-on-surface flex items-center gap-sm">
                        Log Patroli Real-time
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                    </h3>
                    <p class="text-body-sm text-secondary mt-1">Aktivitas checkpoint terbaru dari seluruh petugas</p>
                </div>
                <button class="text-primary text-body-sm font-bold hover:underline flex items-center gap-xs whitespace-nowrap">
                    Lihat Semua <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-outline-variant text-label-md font-label-md text-secondary bg-surface-bright">
                            <th class="py-sm px-md font-medium uppercase tracking-wider">Petugas</th>
                            <th class="py-sm px-md font-medium uppercase tracking-wider">Checkpoint</th>
                            <th class="py-sm px-md font-medium uppercase tracking-wider">Waktu</th>
                            <th class="py-sm px-md font-medium uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="text-body-sm font-body-sm text-on-surface">
                        @forelse($recentLogs as $log)
                        <tr class="border-b border-outline-variant {{ $loop->even ? 'bg-surface-container-low' : '' }} hover:bg-surface-container-lowest transition-colors">
                            <td class="py-sm px-md flex items-center gap-sm">
                                <div class="w-8 h-8 bg-primary-container text-white rounded-full flex items-center justify-center font-bold text-xs">
                                    {{ strtoupper(substr($log->user->name, 0, 2)) }}
                                </div>
                                <span>{{ $log->user->name }}</span>
                            </td>
                            <td class="py-sm px-md">{{ $log->checkpoint->checkpoint_name }}</td>
                            <td class="py-sm px-md text-secondary">{{ \Carbon\Carbon::parse($log->scanned_at)->format('H:i') }} WIB</td>
                            <td class="py-sm px-md">
                                <span class="inline-flex items-center gap-1 px-2 py-1 bg-emerald-50 text-emerald-700 text-label-md font-label-md rounded-full border border-emerald-200">
                                    <span class="material-symbols-outlined text-[14px]">check</span> SELESAI
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="py-xl px-md text-center text-secondary text-body-md">Belum ada log patroli hari ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Denah Area Patroli -->
        <div class="xl:col-span-3 order-5 soft-card overflow-hidden flex flex-col">
            <div class="p-md border-b border-outline-variant bg-surface-container-low">
                <h3 class="text-headline-md font-headline-md text-on-surface">Denah Area Patroli</h3>
                <p class="text-body-sm font-body-sm text-secondary">Visualisasi posisi petugas dan titik checkpoint secara real-time</p>
            </div>
            <div class="p-md grid grid-cols-1 lg:grid-cols-4 gap-md items-stretch">
                <div class="lg:col-span-3 relative h-56 lg:h-72 rounded-lg overflow-hidden border border-outline-variant bg-surface-container-low">
                    <img alt="Denah Area Patroli" class="h-full w-full object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuAIH31aQjbYglmEbrKXCPvmIlBDi-RucNohgJ6ubBpQWIjZ5c5n95Zjg7l9IGxq2u6jiVuFS7i0rwbLS1a0VLh9cXc4WjpBiSDNp1JnfbgtDSkNfzpfRlwW1uYZKWzIwaB50hm1rZVm3MdCNeSj80oPLeucKEHKjh03yJ6gN2o9n3sbG06WFG_bvw2fG1jUhna0P36xIu4tRDRnThk1orInGdiGt6EHEdaMeMKmoDvWVzoEHzt0KNQs">

                    <div class="absolute top-[45%] left-[25%] group cursor-pointer">
                        <div class="relative">
                            <span class="absolute inline-flex h-full w-full rounded-full bg-primary opacity-75 animate-ping"></span>
                            <div class="relative h-3 w-3 bg-primary rounded-full border-2 border-white"></div>
                        </div>
                        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover:block bg-on-surface text-white text-[10px] py-1 px-2 rounded whitespace-nowrap z-10">
                            Petugas: Ahmad Riyadi &ndash; Gedung Utama
                        </div>
                    </div>
                    <div class="absolute top-[65%] left-[60%] group cursor-pointer">
                        <div class="relative">
                            <span class="absolute inline-flex h-full w-full rounded-full bg-secondary opacity-75 animate-ping"></span>
                            <div class="relative h-3 w-3 bg-secondary rounded-full border-2 border-white"></div>
                        </div>
                        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover:block bg-on-surface text-white text-[10px] py-1 px-2 rounded whitespace-nowrap z-10">
                            Petugas: Budi Santoso &ndash; Area Parkir
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-1 flex flex-col justify-center gap-sm rounded-lg border border-outline-variant bg-surface-container-low p-md">
                    <p class="text-label-md font-label-md text-secondary uppercase tracking-wider mb-xs">Legenda</p>
                    <div class="flex items-center gap-xs">
                        <span class="material-symbols-outlined text-secondary text-[18px]">check_circle</span>
                        <span class="text-label-md font-label-md text-secondary">Checkpoint Selesai</span>
                    </div>
                    <div class="flex items-center gap-xs">
                        <span class="material-symbols-outlined text-secondary text-[18px]">radio_button_unchecked</span>
                        <span class="text-label-md font-label-md text-secondary">Checkpoint Berikutnya</span>
                    </div>
                    <div class="flex items-center gap-xs">
                        <div class="w-3 h-3 bg-primary rounded-full"></div>
                        <span class="text-label-md font-label-md text-secondary">Posisi Petugas</span>
                    </div>
                </div>
            </div>
        </div>

    <!-- Peringatan Insiden Terbaru -->
    <div class="xl:col-span-1 order-4 self-start h-fit bg-surface-container-lowest border border-outline-variant rounded-2xl flex flex-col">
        <div class="p-md border-b border-outline-variant bg-surface-container-low flex items-start justify-between gap-sm">
            <div>
                <h3 class="text-headline-md font-headline-md text-on-surface flex items-center gap-xs">
                    <span class="material-symbols-outlined text-error">error</span>
                    Peringatan Insiden Terbaru
                </h3>
                <p class="text-body-sm text-secondary mt-1">Insiden yang dilaporkan hari ini</p>
            </div>
            <a href="{{ route('incidents.index', ['date' => $today]) }}"
                class="text-primary text-body-sm font-bold hover:underline flex items-center gap-xs whitespace-nowrap">
                Lihat Semua <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
        </div>
        <div class="flex-1 flex flex-col">

            @forelse($recentIncidents as $incident)
            <!-- Incident Item -->
            <div class="px-md py-sm border-b border-outline-variant hover:bg-surface-bright cursor-pointer transition-colors flex gap-sm items-start relative">
                <div class="absolute left-0 top-0 bottom-0 w-1 bg-error"></div>
                <div class="w-7 h-7 rounded-full bg-error-container flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="material-symbols-outlined text-error text-[16px]">door_front</span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-body-sm font-body-sm text-on-surface font-semibold mb-0.5 line-clamp-1">{{ $incident->title }}</p>
                    <p class="text-body-sm font-body-sm text-secondary mb-1 line-clamp-2">{{ $incident->description }}</p>
                    <div class="flex items-center gap-xs min-w-0">
                        <span class="material-symbols-outlined text-secondary text-[14px] flex-shrink-0">schedule</span>
                        <p class="text-label-md font-label-md text-secondary truncate">{{ \Carbon\Carbon::parse($incident->reported_at)->translatedFormat('d M, H:i') }} WIB &bull; Dilaporkan oleh {{ $incident->reportedBy->name }}</p>
                    </div>
                </div>
            </div>
            @empty
            <!-- Empty state -->
            <div class="flex-1 flex flex-col items-center justify-center p-lg text-center">
                <div class="w-14 h-14 rounded-full bg-emerald-50 flex items-center justify-center mb-sm">
                    <span class="material-symbols-outlined text-[28px] text-emerald-500">task_alt</span>
                </div>
                <p class="text-body-sm font-body-sm text-on-surface font-semibold mb-1">Tidak ada insiden hari ini</p>
                <p class="text-body-sm font-body-sm text-secondary max-w-[200px]">Semua aman terkendali.</p>
            </div>
            @endforelse

        </div>
    </div>
</div>

</x-app-layout>