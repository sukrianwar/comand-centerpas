<?php

namespace App\Support;

use App\Models\Incident;
use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class PatrolReport
{
    public static function forRange(
        Carbon $startDate,
        Carbon $endDate,
        ?int $areaId = null,
        ?int $shiftId = null,
        ?int $scheduleId = null
    ): array {
        $now = now();
        $startDate = $startDate->copy()->startOfDay();
        $endDate = $endDate->copy()->startOfDay();
        $dayCount = (int) $startDate->diffInDays($endDate) + 1;

        $schedules = PatrolSchedule::with([
            'checkpoints:id,checkpoint_name',
            'area:id,area_name',
            'areas:id,area_name',
            'shiftMaster:id,shift_name,start_time',
            'days',
        ])
            ->whereIn('status', ['scheduled', 'ongoing', 'completed', 'missed'])
            ->where('created_at', '<=', $endDate->copy()->endOfDay())
            ->when($scheduleId, fn (Builder $query, int $value) => $query->whereKey($value))
            ->when($shiftId, fn (Builder $query, int $value) => $query->where('shift_id', $value))
            ->when($areaId, fn (Builder $query, int $value) => $query->where(function (Builder $nested) use ($value) {
                $nested->where('area_id', $value)
                    ->orWhereHas('areas', fn (Builder $areaQuery) => $areaQuery->whereKey($value));
            }))
            ->get();

        $logs = $schedules->isEmpty()
            ? collect()
            : PatrolLog::with([
                'user:id,name',
                'checkpoint:id,checkpoint_name',
                'photos:id,patrol_log_id,photo_path',
            ])
                ->whereIn('patrol_schedule_id', $schedules->pluck('id'))
                ->where('operational_date', '>=', $startDate->toDateString())
                ->where('operational_date', '<', $endDate->copy()->addDay()->toDateString())
                ->orderBy('id')
                ->get([
                    'id',
                    'patrol_schedule_id',
                    'checkpoint_id',
                    'user_id',
                    'scanned_at',
                    'operational_date',
                    'photo_path',
                    'notes',
                ]);

        $scansByDate = [];
        $uniqueLogs = [];

        foreach ($logs as $log) {
            $dateKey = $log->operational_date?->toDateString();

            if (! $dateKey) {
                continue;
            }

            $uniqueKey = $dateKey.'|'.$log->patrol_schedule_id.'|'.$log->checkpoint_id;

            if (! isset($uniqueLogs[$uniqueKey]) || $uniqueLogs[$uniqueKey]->id < $log->id) {
                $uniqueLogs[$uniqueKey] = $log;
            }

            $scansByDate[$dateKey][$log->patrol_schedule_id][$log->checkpoint_id] = true;
        }

        $incidents = Incident::with(['user:id,name', 'area:id,area_name'])
            ->whereBetween('reported_at', [$startDate, $endDate->copy()->endOfDay()])
            ->orderByDesc('reported_at')
            ->get();

        $incidentCounts = $incidents
            ->groupBy(fn (Incident $incident) => $incident->reported_at->toDateString())
            ->map->count();

        $shiftBuckets = [];
        $daily = [];
        $summary = [
            'expected' => 0,
            'scanned' => 0,
            'missed' => 0,
            'pending' => 0,
        ];

        for ($offset = 0; $offset < $dayCount; $offset++) {
            $date = $startDate->copy()->addDays($offset);
            $dateKey = $date->toDateString();
            $day = ['expected' => 0, 'scanned' => 0, 'missed' => 0, 'pending' => 0];

            foreach ($schedules as $schedule) {
                if (! $schedule->appliesOnDate($date)) {
                    continue;
                }

                if ($schedule->created_at && $schedule->created_at->gt($date->copy()->endOfDay())) {
                    continue;
                }

                $checkpointIds = $schedule->checkpoints->pluck('id')->all();

                if ($checkpointIds === []) {
                    continue;
                }

                $scannedIds = array_keys($scansByDate[$dateKey][$schedule->id] ?? []);
                $scannedCount = count(array_intersect($checkpointIds, $scannedIds));
                $remaining = count($checkpointIds) - $scannedCount;

                [$start, $end] = PatrolOccurrence::windowForDate($schedule, $date);

                $hasEnded = $date->lt($now->copy()->startOfDay())
                    || ($date->isSameDay($now) && self::occurrenceHasEnded($schedule, $start, $end, $now));

                $missed = $hasEnded ? $remaining : 0;
                $pending = $hasEnded ? 0 : $remaining;

                $shiftKey = $schedule->shift_id ? (string) $schedule->shift_id : 'none';

                if (! isset($shiftBuckets[$shiftKey])) {
                    $shiftBuckets[$shiftKey] = [
                        'name' => $schedule->shiftMaster?->shift_name ?? 'Tanpa Shift',
                        'start_time' => $schedule->shiftMaster?->start_time ?? '99:99:99',
                        'expected' => 0,
                        'scanned' => 0,
                        'missed' => 0,
                        'pending' => 0,
                    ];
                }

                $shiftBuckets[$shiftKey]['expected'] += count($checkpointIds);
                $shiftBuckets[$shiftKey]['scanned'] += $scannedCount;
                $shiftBuckets[$shiftKey]['missed'] += $missed;
                $shiftBuckets[$shiftKey]['pending'] += $pending;

                $day['expected'] += count($checkpointIds);
                $day['scanned'] += $scannedCount;
                $day['missed'] += $missed;
                $day['pending'] += $pending;
            }

            $daily[] = [
                'date' => $dateKey,
                'label' => $date->copy()->locale('id')->translatedFormat('d M'),
                'expected' => $day['expected'],
                'scanned' => $day['scanned'],
                'missed' => $day['missed'],
                'pending' => $day['pending'],
                'percentage' => self::percentage($day['scanned'], $day['expected']),
                'incidents' => (int) $incidentCounts->get($dateKey, 0),
            ];

            foreach (array_keys($summary) as $key) {
                $summary[$key] += $day[$key];
            }
        }

        $shifts = collect($shiftBuckets)
            ->filter(fn (array $shift) => $shift['expected'] > 0)
            ->sortBy('start_time')
            ->map(fn (array $shift) => [
                'name' => $shift['name'],
                'expected' => $shift['expected'],
                'scanned' => $shift['scanned'],
                'missed' => $shift['missed'],
                'pending' => $shift['pending'],
                'percentage' => self::percentage($shift['scanned'], $shift['expected']),
            ])
            ->values()
            ->all();

        $summary['percentage'] = self::percentage($summary['scanned'], $summary['expected']);
        $summary['incidents'] = $incidents->count();
        $summary['routes'] = $schedules->filter(fn (PatrolSchedule $schedule) => $schedule->checkpoints->isNotEmpty())->count();
        $summary['guards'] = collect($uniqueLogs)->unique('user_id')->count();

        $incidentsByCategory = $incidents
            ->groupBy('category')
            ->map(fn ($items, string $category) => [
                'category' => Incident::CATEGORIES[$category] ?? $category,
                'count' => $items->count(),
            ])
            ->sortByDesc('count')
            ->values()
            ->all();

        $scheduleMap = $schedules->keyBy('id');

        $scans = collect($uniqueLogs)
            ->sortByDesc(fn (PatrolLog $log) => $log->scanned_at?->timestamp ?? 0)
            ->map(function (PatrolLog $log) use ($scheduleMap) {
                $schedule = $scheduleMap->get($log->patrol_schedule_id);

                return [
                    'operational_date' => $log->operational_date?->format('d M Y') ?? '-',
                    'scanned_at' => $log->scanned_at?->format('d M Y, H:i') ?? '-',
                    'shift' => $schedule?->shiftMaster?->shift_name ?? '-',
                    'area' => $schedule?->area_names ?? '-',
                    'route' => $schedule?->schedule_name ?? '-',
                    'checkpoint' => $log->checkpoint?->checkpoint_name ?? '-',
                    'guard' => $log->user?->name ?? '-',
                    'notes' => $log->notes,
                    'photo_count' => $log->photos->count() ?: ($log->photo_path ? 1 : 0),
                ];
            })
            ->values()
            ->all();

        $incidentRows = $incidents
            ->map(fn (Incident $incident) => [
                'reported_at' => $incident->reported_at?->format('d M Y, H:i') ?? '-',
                'code' => '#INC-'.str_pad((string) $incident->id, 3, '0', STR_PAD_LEFT),
                'title' => $incident->title,
                'category' => Incident::CATEGORIES[$incident->category] ?? $incident->category,
                'reporter' => $incident->user?->name ?? '-',
                'area' => $incident->area?->area_name ?? '-',
                'description' => $incident->description,
            ])
            ->values()
            ->all();

        return [
            'range' => [
                'start' => $startDate->toDateString(),
                'end' => $endDate->toDateString(),
                'label' => $startDate->copy()->locale('id')->translatedFormat('d M Y')
                    .' – '.$endDate->copy()->locale('id')->translatedFormat('d M Y'),
            ],
            'summary' => $summary,
            'shifts' => $shifts,
            'daily' => $daily,
            'incidents_by_category' => $incidentsByCategory,
            'scans' => $scans,
            'incidents' => $incidentRows,
        ];
    }

    private static function occurrenceHasEnded(
        PatrolSchedule $schedule,
        Carbon $start,
        Carbon $end,
        Carbon $now
    ): bool {
        if ($schedule->status === 'ongoing') {
            return false;
        }

        if ($schedule->status === 'completed' || $schedule->status === 'missed') {
            return $now->greaterThanOrEqualTo($start);
        }

        return $now->greaterThan($end);
    }

    private static function percentage(int $scanned, int $expected): float
    {
        return $expected > 0 ? round($scanned / $expected * 100, 1) : 0.0;
    }
}
