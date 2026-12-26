<?php

namespace App\Services;

use App\Models\Checkpoint;
use App\Models\Incident;
use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use App\Models\Shift;
use App\Models\User;
use App\Support\PatrolOccurrence;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DashboardSnapshotService
{
    public function pageData(Request $request): array
    {
        $resolved = $this->resolve($request);

        return array_merge($resolved['base'], [
            'weeklyPatrol' => $resolved['weekly'],
            'liveSnapshot' => $this->liveSnapshot(
                $resolved['base'],
                $resolved['weekly'],
                $resolved['version'],
                $resolved['generated_at']
            ),
        ]);
    }

    public function livePayload(Request $request): array
    {
        $resolved = $this->resolve($request);

        return $this->liveSnapshot(
            $resolved['base'],
            $resolved['weekly'],
            $resolved['version'],
            $resolved['generated_at']
        );
    }

    /**
     * @return array{base: array, weekly: array, version: string, generated_at: string}
     */
    private function resolve(Request $request): array
    {
        $range = $this->chartRange($request);
        $today = now()->toDateString();

        $baseWindow = $this->remember("dashboard:v1:base:{$today}", function () {
            return [
                'data' => $this->buildBaseData(),
                'generated_at' => now()->toIso8601String(),
            ];
        });

        $chartKey = sprintf(
            'dashboard:v1:chart:%s:%s:%s',
            $range['key'],
            $range['start']->toDateString(),
            $range['end']->toDateString()
        );

        $chartWindow = $this->remember($chartKey, function () use ($range) {
            $weekly = $this->weeklyPatrolStatus($range['start'], $range['end']);
            $weekly['range_key'] = $range['key'];
            $weekly['day_count'] = $range['day_count'];

            return [
                'data' => $weekly,
                'generated_at' => now()->toIso8601String(),
            ];
        });

        $weekly = $chartWindow['data'];
        $generatedAt = max($baseWindow['generated_at'], $chartWindow['generated_at']);

        return [
            'base' => $baseWindow['data'],
            'weekly' => $weekly,
            'version' => sha1($baseWindow['generated_at'].'|'.$chartWindow['generated_at']),
            'generated_at' => $generatedAt,
        ];
    }

    private function remember(string $key, Closure $callback): mixed
    {
        $ttl = (int) config('dashboard.cache_ttl', 25);

        if ($ttl <= 0) {
            return $callback();
        }

        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached;
        }

        try {
            return Cache::lock($key.':lock', 10)->block(5, function () use ($key, $ttl, $callback) {
                $cached = Cache::get($key);

                if ($cached !== null) {
                    return $cached;
                }

                $value = $callback();
                Cache::put($key, $value, $ttl);

                return $value;
            });
        } catch (LockTimeoutException) {
            return Cache::get($key) ?? $callback();
        }
    }

    private function buildBaseData(): array
    {
        $now = now();
        $today = $now->toDateString();

        $activeGuards = User::where('status', 'active')
            ->whereHas('role', fn ($q) => $q->where('role_name', 'Security Guard'))
            ->count();

        $totalRoutes = PatrolSchedule::whereIn('status', ['scheduled', 'ongoing'])->runsOn($now)->count();

        $statusDetails = $this->checkpointStatusDetails();
        $patrolStatus = $statusDetails['status'];
        $waitingCheckpoints = $patrolStatus['menunggu'];
        $missedCheckpoints = $patrolStatus['terlewatkan'];
        $occurrenceLogs = $statusDetails['logs'];

        $totalCheckpoints = array_sum($patrolStatus);
        $completedOnTime = $occurrenceLogs->count();
        $completionPercentage = $totalCheckpoints > 0
            ? round($completedOnTime / $totalCheckpoints * 100)
            : 0;

        $cardModalData = [
            'routes' => [
                'title' => 'Total Rute',
                'description' => 'Jadwal patroli berstatus terjadwal atau berlangsung.',
                'empty' => 'Belum ada rute terjadwal atau berlangsung.',
                'items' => $this->routeCardItems(),
            ],
            'completed' => [
                'title' => 'Patroli Selesai',
                'description' => 'Checkpoint yang selesai discan tepat waktu hari ini.',
                'empty' => 'Belum ada checkpoint selesai hari ini.',
                'items' => $this->completedCardItems($occurrenceLogs),
            ],
            'waiting' => [
                'title' => 'Checkpoint Menunggu',
                'description' => 'Checkpoint yang belum discan pada jadwal yang belum berakhir.',
                'empty' => 'Tidak ada checkpoint menunggu.',
                'items' => $statusDetails['waiting'],
            ],
            'missed' => [
                'title' => 'Titik Terlewat',
                'description' => 'Checkpoint yang belum discan setelah jadwal berakhir.',
                'empty' => 'Tidak ada checkpoint terlewat pada tanggal ini.',
                'items' => $statusDetails['missed'],
            ],
        ];

        $incidentsToday = Incident::whereDate('reported_at', $today)->count();

        $recentLogs = PatrolLog::with(['user', 'checkpoint'])
            ->orderByDesc('scanned_at')
            ->limit(5)
            ->get();

        $recentIncidents = Incident::with('reportedBy')
            ->whereDate('reported_at', $today)
            ->orderByDesc('reported_at')
            ->limit(3)
            ->get();

        return [
            'activeGuards' => $activeGuards,
            'totalRoutes' => $totalRoutes,
            'completedOnTime' => $completedOnTime,
            'completionPercentage' => $completionPercentage,
            'waitingCheckpoints' => $waitingCheckpoints,
            'missedCheckpoints' => $missedCheckpoints,
            'patrolStatus' => $patrolStatus,
            'cardModalData' => $cardModalData,
            'incidentsToday' => $incidentsToday,
            'recentLogs' => $recentLogs,
            'recentIncidents' => $recentIncidents,
            'shiftLabel' => $this->shiftLabel(),
            'today' => $today,
            'dateLabel' => $now->translatedFormat('l, d F Y'),
        ];
    }

    private function shiftLabel(): string
    {
        $time = now()->format('H:i:s');

        $currentShift = Shift::active()
            ->where(function ($q) use ($time) {
                $q->where(function ($q2) use ($time) {
                    $q2->whereRaw('start_time <= end_time')
                        ->whereTime('start_time', '<=', $time)
                        ->whereTime('end_time', '>=', $time);
                })->orWhere(function ($q2) use ($time) {
                    $q2->whereRaw('end_time < start_time')
                        ->where(function ($q3) use ($time) {
                            $q3->whereTime('start_time', '<=', $time)
                                ->orWhereTime('end_time', '>=', $time);
                        });
                });
            })
            ->orderBy('start_time')
            ->first();

        return $currentShift
            ? "Shift {$currentShift->shift_name} sedang berjalan"
            : 'Tidak ada shift aktif saat ini';
    }

    private function liveSnapshot(array $base, array $weekly, string $version, string $generatedAt): array
    {
        $days = $weekly['days'] ?? [];

        if ($days instanceof Collection) {
            $days = $days->values()->all();
        }

        return [
            'version' => $version,
            'generated_at' => $generatedAt,
            'today' => $base['today'],
            'date_label' => $base['dateLabel'],
            'shift_label' => $base['shiftLabel'],
            'stats' => [
                'active_guards' => $base['activeGuards'],
                'total_routes' => $base['totalRoutes'],
                'completed_on_time' => $base['completedOnTime'],
                'completion_percentage' => $base['completionPercentage'],
                'waiting_checkpoints' => $base['waitingCheckpoints'],
                'missed_checkpoints' => $base['missedCheckpoints'],
                'incidents_today' => $base['incidentsToday'],
            ],
            'patrol_status' => $base['patrolStatus'],
            'cards' => $base['cardModalData'],
            'recent_logs' => $base['recentLogs']->map(fn (PatrolLog $log) => [
                'initials' => mb_strtoupper(mb_substr($log->user?->name ?? '-', 0, 2)),
                'user_name' => $log->user?->name ?? '-',
                'checkpoint_name' => $log->checkpoint?->checkpoint_name ?? '-',
                'time' => $log->scanned_at->format('H:i'),
            ])->values()->all(),
            'recent_incidents' => $base['recentIncidents']->map(fn (Incident $incident) => [
                'title' => $incident->title,
                'description' => $incident->description,
                'reported_at_label' => $incident->reported_at->translatedFormat('d M, H:i'),
                'reporter_name' => $incident->reportedBy?->name ?? '-',
            ])->values()->all(),
            'weekly' => array_merge($weekly, [
                'days' => $days,
            ]),
            'poll_interval' => max(5, (int) config('dashboard.poll_interval', 30)),
        ];
    }

    private function checkpointStatusDetails(): array
    {
        $now = now();

        $status = [
            'sudah' => 0,
            'menunggu' => 0,
            'terlewatkan' => 0,
        ];
        $waiting = [];
        $missed = [];
        $matchedLogs = collect();

        $schedules = PatrolSchedule::with([
            'checkpoints:id,checkpoint_name',
            'area:id,area_name',
            'areas:id,area_name',
            'shiftMaster:id,shift_name',
        ])
            ->whereIn('status', ['scheduled', 'ongoing', 'completed', 'missed'])
            ->runsOn($now)
            ->orderBy('start_time')
            ->get();

        if ($schedules->isEmpty()) {
            return [
                'status' => $status,
                'waiting' => $waiting,
                'missed' => $missed,
                'logs' => $matchedLogs,
            ];
        }

        $windows = $schedules->mapWithKeys(fn (PatrolSchedule $schedule) => [
            $schedule->id => PatrolOccurrence::window($schedule, $now),
        ]);

        $logsBySchedule = PatrolLog::with([
            'user:id,name',
            'checkpoint:id,checkpoint_name',
            'patrolSchedule.area:id,area_name',
            'patrolSchedule.areas:id,area_name',
            'patrolSchedule.shiftMaster:id,shift_name',
        ])
            ->whereIn('patrol_schedule_id', $schedules->pluck('id'))
            ->whereBetween('scanned_at', [
                $windows->map(fn (array $window) => $window[0])->min(),
                $windows->map(fn (array $window) => $window[1])->max(),
            ])
            ->orderBy('scanned_at')
            ->get()
            ->groupBy('patrol_schedule_id');

        foreach ($schedules as $schedule) {
            $checkpointIds = $schedule->checkpoints->pluck('id')->all();
            $total = count($checkpointIds);

            if ($total === 0) {
                continue;
            }

            [$start, $end] = $windows->get($schedule->id);

            $scheduleLogs = $logsBySchedule->get($schedule->id, collect())
                ->filter(fn (PatrolLog $log) => $log->scanned_at->betweenIncluded($start, $end));

            $matchedLogs = $matchedLogs->merge($scheduleLogs);

            $scanned = array_intersect(
                $scheduleLogs->pluck('checkpoint_id')->unique()->all(),
                $checkpointIds
            );
            $scannedCount = count($scanned);
            $remaining = max($total - $scannedCount, 0);
            $hasEnded = $this->scheduleOccurrenceHasEnded($schedule, $start, $now);

            $status['sudah'] += $scannedCount;
            $status[$hasEnded ? 'terlewatkan' : 'menunggu'] += $remaining;

            foreach (array_diff($checkpointIds, $scanned) as $checkpointId) {
                $checkpoint = $schedule->checkpoints->firstWhere('id', $checkpointId);

                if (! $checkpoint) {
                    continue;
                }

                if ($hasEnded) {
                    $missed[] = $this->checkpointStatusItem(
                        $schedule,
                        $checkpoint,
                        'Terlewat',
                        'bg-red-50 text-red-700 border-red-200'
                    );
                } else {
                    $waiting[] = $this->checkpointStatusItem(
                        $schedule,
                        $checkpoint,
                        'Menunggu',
                        'bg-amber-50 text-amber-700 border-amber-200'
                    );
                }
            }
        }

        return [
            'status' => $status,
            'waiting' => $waiting,
            'missed' => $missed,
            'logs' => $matchedLogs->sortBy('scanned_at')->values(),
        ];
    }

    public function missedCheckpointItemsForDate(Carbon $date): array
    {
        $now = now();
        $today = $now->copy()->startOfDay();

        if ($date->gt($today)) {
            return [];
        }

        $schedules = PatrolSchedule::with([
            'checkpoints:id,checkpoint_name',
            'area:id,area_name',
            'areas:id,area_name',
            'shiftMaster:id,shift_name',
        ])
            ->whereIn('status', ['scheduled', 'ongoing', 'completed', 'missed'])
            ->runsOn($date)
            ->orderBy('start_time')
            ->get();

        if ($schedules->isEmpty()) {
            return [];
        }

        $logsBySchedule = PatrolLog::query()
            ->whereIn('patrol_schedule_id', $schedules->pluck('id'))
            ->whereDate('operational_date', $date->toDateString())
            ->get(['patrol_schedule_id', 'checkpoint_id'])
            ->groupBy('patrol_schedule_id');

        $items = [];

        foreach ($schedules as $schedule) {
            $checkpointIds = $schedule->checkpoints->pluck('id')->all();

            if ($checkpointIds === []) {
                continue;
            }

            if ($schedule->created_at && $schedule->created_at->gt($date->copy()->endOfDay())) {
                continue;
            }

            [$start] = PatrolOccurrence::windowForDate($schedule, $date);

            $hasEnded = $date->lt($today)
                || ($date->isSameDay($today) && $this->scheduleOccurrenceHasEnded($schedule, $start, $now));

            if (! $hasEnded) {
                continue;
            }

            $scannedIds = $logsBySchedule
                ->get($schedule->id, collect())
                ->pluck('checkpoint_id')
                ->unique()
                ->all();

            $scanned = array_intersect($checkpointIds, $scannedIds);

            foreach (array_diff($checkpointIds, $scanned) as $checkpointId) {
                $checkpoint = $schedule->checkpoints->firstWhere('id', $checkpointId);

                if (! $checkpoint) {
                    continue;
                }

                $items[] = $this->checkpointStatusItem(
                    $schedule,
                    $checkpoint,
                    'Terlewat',
                    'bg-red-50 text-red-700 border-red-200'
                );
            }
        }

        return $items;
    }

    /**
     * @return array{key: string, start: Carbon, end: Carbon, label: string, day_count: int}
     */
    private function chartRange(Request $request): array
    {
        $validator = Validator::make($request->query(), [
            'chart_range' => ['nullable', Rule::in(['7', '14', '30', 'custom'])],
            'chart_from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'chart_to' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'chart_range.in' => 'Rentang chart tidak valid.',
            'chart_from.date_format' => 'Tanggal awal tidak valid.',
            'chart_from.before_or_equal' => 'Tanggal awal tidak boleh melebihi hari ini.',
            'chart_to.date_format' => 'Tanggal akhir tidak valid.',
            'chart_to.before_or_equal' => 'Tanggal akhir tidak boleh melebihi hari ini.',
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->query('chart_range') !== 'custom') {
                return;
            }

            $from = $request->query('chart_from');
            $to = $request->query('chart_to');

            if (! $from || ! $to) {
                if (! $from) {
                    $validator->errors()->add('chart_from', 'Tanggal awal wajib diisi untuk rentang kustom.');
                }

                if (! $to) {
                    $validator->errors()->add('chart_to', 'Tanggal akhir wajib diisi untuk rentang kustom.');
                }

                return;
            }

            if ($validator->errors()->has('chart_from') || $validator->errors()->has('chart_to')) {
                return;
            }

            $start = Carbon::parse($from);
            $end = Carbon::parse($to);

            if ($end->lt($start)) {
                $validator->errors()->add('chart_to', 'Tanggal akhir harus sama atau setelah tanggal awal.');

                return;
            }

            if ($start->diffInDays($end) + 1 > 90) {
                $validator->errors()->add('chart_to', 'Rentang kustom maksimal 90 hari.');
            }
        });

        $validated = $validator->validate();

        $key = $validated['chart_range'] ?? '7';
        $today = now()->startOfDay();

        if ($key === 'custom') {
            $start = Carbon::parse($validated['chart_from'])->startOfDay();
            $end = Carbon::parse($validated['chart_to'])->startOfDay();
        } else {
            $end = $today->copy();
            $start = $today->copy()->subDays(((int) $key) - 1);
        }

        return [
            'key' => $key,
            'start' => $start,
            'end' => $end,
            'label' => $start->copy()->locale('id')->translatedFormat('d M')
                .' – '.$end->copy()->locale('id')->translatedFormat('d M Y'),
            'day_count' => (int) $start->diffInDays($end) + 1,
        ];
    }

    private function weeklyPatrolStatus(Carbon $startDate, Carbon $endDate): array
    {
        $now = now();
        $startDate = $startDate->copy()->startOfDay();
        $endDate = $endDate->copy()->startOfDay();
        $dayCount = (int) $startDate->diffInDays($endDate) + 1;

        $schedules = PatrolSchedule::with(['checkpoints:id,checkpoint_name', 'days'])
            ->whereIn('status', ['scheduled', 'ongoing', 'completed', 'missed'])
            ->get();

        $logsByDate = PatrolLog::query()
            ->whereBetween('operational_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('id')
            ->get(['id', 'patrol_schedule_id', 'checkpoint_id', 'operational_date', 'status'])
            ->filter(fn (PatrolLog $log) => $log->operational_date !== null)
            ->groupBy(fn (PatrolLog $log) => $log->operational_date->toDateString());

        $incidentCounts = Incident::query()
            ->whereBetween('reported_at', [$startDate, $endDate->copy()->endOfDay()])
            ->get(['reported_at'])
            ->groupBy(fn (Incident $incident) => $incident->reported_at->toDateString())
            ->map->count();

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        $days = collect(range(0, $dayCount - 1))->map(function (int $offset) use ($dayNames, $incidentCounts, $logsByDate, $now, $schedules, $startDate) {
            $date = $startDate->copy()->addDays($offset);
            $dateKey = $date->toDateString();
            $dayLogs = $logsByDate->get($dateKey, collect());

            $uniqueScans = $dayLogs
                ->sortByDesc('id')
                ->unique(fn (PatrolLog $log) => $log->patrol_schedule_id.'|'.$log->checkpoint_id);

            $selesai = $uniqueScans->count();
            $menunggu = 0;
            $terlewat = 0;

            foreach ($schedules as $schedule) {
                if (! $schedule->appliesOnDate($date)) {
                    continue;
                }

                $checkpointIds = $schedule->checkpoints->pluck('id')->all();

                if ($checkpointIds === []) {
                    continue;
                }

                if ($schedule->created_at && $schedule->created_at->gt($date->copy()->endOfDay())) {
                    continue;
                }

                [$start] = PatrolOccurrence::windowForDate($schedule, $date);

                $hasEnded = $date->lt($now->copy()->startOfDay())
                    || ($date->isSameDay($now) && $this->scheduleOccurrenceHasEnded($schedule, $start, $now));

                $scannedIds = $dayLogs
                    ->where('patrol_schedule_id', $schedule->id)
                    ->pluck('checkpoint_id')
                    ->unique()
                    ->all();

                $scannedCount = count(array_intersect($checkpointIds, $scannedIds));
                $remaining = max(count($checkpointIds) - $scannedCount, 0);

                if ($hasEnded) {
                    $terlewat += $remaining;
                } else {
                    $menunggu += $remaining;
                }
            }

            return [
                'date' => $dateKey,
                'label' => $dayNames[$date->dayOfWeek],
                'date_label' => $date->copy()->locale('id')->translatedFormat('d M'),
                'is_today' => $date->isSameDay($now),
                'selesai' => $selesai,
                'menunggu' => $menunggu,
                'terlewat' => $terlewat,
                'insiden' => (int) $incidentCounts->get($dateKey, 0),
                'total' => $selesai + $menunggu + $terlewat,
            ];
        });

        return [
            'days' => $days,
            'summary' => [
                'selesai' => $days->sum('selesai'),
                'menunggu' => $days->sum('menunggu'),
                'terlewat' => $days->sum('terlewat'),
                'insiden' => $days->sum('insiden'),
            ],
            'range_label' => $startDate->copy()->locale('id')->translatedFormat('d M')
                .' – '.$endDate->copy()->locale('id')->translatedFormat('d M Y'),
            'max_patrol' => max(1, (int) $days->max(fn (array $day) => $day['total'])),
            'max_incident' => max(1, (int) $days->max('insiden')),
        ];
    }

    private function scheduleOccurrenceHasEnded(PatrolSchedule $schedule, Carbon $start, Carbon $now): bool
    {
        if ($schedule->status === 'ongoing') {
            return false;
        }

        if ($schedule->status === 'completed' || $schedule->status === 'missed') {
            return $now->greaterThanOrEqualTo($start);
        }

        return PatrolOccurrence::hasEnded($schedule, $now);
    }

    private function routeCardItems(): array
    {
        return PatrolSchedule::with(['area:id,area_name', 'areas:id,area_name', 'shiftMaster:id,shift_name'])
            ->whereIn('status', ['scheduled', 'ongoing'])
            ->runsOn(now())
            ->orderBy('start_time')
            ->get()
            ->map(function (PatrolSchedule $schedule) {
                $shiftName = $schedule->shiftMaster?->shift_name;
                $isOngoing = $schedule->status === 'ongoing';

                return [
                    'title' => $schedule->schedule_name,
                    'subtitle' => $this->cardSubtitle([
                        $schedule->area_names,
                        $shiftName ? 'Shift '.$shiftName : null,
                    ]),
                    'meta' => substr($schedule->start_time, 0, 5).' - '.substr($schedule->end_time, 0, 5).' WIB',
                    'badge' => $isOngoing ? 'Berlangsung' : 'Terjadwal',
                    'badge_class' => $isOngoing
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : 'bg-sky-50 text-sky-700 border-sky-200',
                ];
            })
            ->all();
    }

    private function completedCardItems(Collection $logs): array
    {
        return $logs
            ->sortByDesc(fn (PatrolLog $log) => $log->scanned_at)
            ->map(fn (PatrolLog $log) => [
                'title' => $log->checkpoint?->checkpoint_name ?? 'Checkpoint',
                'subtitle' => $this->cardSubtitle([
                    $log->user?->name,
                    $log->patrolSchedule?->area_names,
                    $log->patrolSchedule?->shiftMaster?->shift_name
                        ? 'Shift '.$log->patrolSchedule->shiftMaster->shift_name
                        : null,
                    $log->patrolSchedule?->round_number
                        ? 'Putaran '.$log->patrolSchedule->round_number
                        : null,
                ]),
                'meta' => 'Scan '.$log->scanned_at->format('H:i').' WIB',
                'badge' => 'Selesai',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ])
            ->values()
            ->all();
    }

    private function checkpointStatusItem(
        PatrolSchedule $schedule,
        Checkpoint $checkpoint,
        string $badge,
        string $badgeClass
    ): array {
        $shiftName = $schedule->shiftMaster?->shift_name;

        return [
            'title' => $checkpoint->checkpoint_name,
            'subtitle' => $this->cardSubtitle([
                $schedule->area_names,
                $shiftName ? 'Shift '.$shiftName : null,
                $schedule->round_number ? 'Putaran '.$schedule->round_number : null,
            ]),
            'meta' => 'Batas '.substr($schedule->end_time, 0, 5).' WIB',
            'badge' => $badge,
            'badge_class' => $badgeClass,
        ];
    }

    private function cardSubtitle(array $parts): string
    {
        $subtitle = collect($parts)
            ->filter()
            ->map(fn ($part) => trim((string) $part))
            ->filter()
            ->unique()
            ->implode(' • ');

        return $subtitle !== '' ? $subtitle : '-';
    }
}
