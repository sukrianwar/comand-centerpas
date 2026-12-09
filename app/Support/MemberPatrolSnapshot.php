<?php

namespace App\Support;

use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Snapshot data patroli member untuk halaman patroli dan cache offline.
 */
class MemberPatrolSnapshot
{
    /**
     * @return array{0: Collection<int, PatrolSchedule>, 1: Collection<int, PatrolSchedule>}
     */
    public static function forNow(?Carbon $now = null): array
    {
        $now ??= Carbon::now();

        $activeSchedules = PatrolSchedule::with([
            'checkpoints' => function ($query) {
                $query->orderByPivot('sequence_number', 'asc');
            },
            'area',
            'areas',
        ])
            ->activeNow($now)
            ->orderBy('start_time')
            ->get();

        $windows = $activeSchedules->mapWithKeys(fn (PatrolSchedule $schedule) => [
            $schedule->id => PatrolOccurrence::window($schedule, $now),
        ]);

        $scannedPerSchedule = $activeSchedules->isEmpty()
            ? collect()
            : PatrolLog::whereIn('patrol_schedule_id', $activeSchedules->pluck('id'))
                ->whereBetween('scanned_at', [
                    $windows->map(fn (array $window) => $window[0])->min(),
                    $windows->map(fn (array $window) => $window[1])->max(),
                ])
                ->get(['patrol_schedule_id', 'checkpoint_id', 'scanned_at'])
                ->groupBy('patrol_schedule_id');

        $activeSchedules->each(function (PatrolSchedule $schedule) use ($scannedPerSchedule, $windows) {
            [$start, $end] = $windows->get($schedule->id);

            $schedule->scannedCheckpointIds = $scannedPerSchedule
                ->get($schedule->id, collect())
                ->filter(fn (PatrolLog $log) => $log->scanned_at->betweenIncluded($start, $end))
                ->pluck('checkpoint_id')
                ->unique()
                ->values()
                ->all();
        });

        $todaySchedules = PatrolSchedule::with(['area', 'areas'])
            ->whereIn('status', ['scheduled', 'ongoing'])
            ->runsOn($now)
            ->orderBy('start_time')
            ->get();

        return [$activeSchedules, $todaySchedules];
    }

    /**
     * Bentuk payload JSON yang sama dengan data halaman patroli member.
     *
     * @param  Collection<int, PatrolSchedule>  $schedules
     * @return array<int, array<string, mixed>>
     */
    public static function toJsonPayload(Collection $schedules): array
    {
        return $schedules->map(function (PatrolSchedule $schedule) {
            return [
                'id' => $schedule->id,
                'name' => $schedule->schedule_name,
                'area_name' => $schedule->area_names,
                'patrol_type' => $schedule->isPerimeter() ? 'perimeter' : 'indoor',
                'start_time' => Carbon::parse($schedule->start_time)->format('H:i'),
                'end_time' => Carbon::parse($schedule->end_time)->format('H:i'),
                'checkpoints' => $schedule->checkpoints->map(fn ($checkpoint) => [
                    'id' => $checkpoint->id,
                    'name' => $checkpoint->checkpoint_name,
                ])->values()->all(),
                'scanned_ids' => $schedule->scannedCheckpointIds ?? [],
            ];
        })->values()->all();
    }
}
