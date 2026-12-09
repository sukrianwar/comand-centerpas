<?php

namespace App\Support;

use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PatrolCheckpointStatus
{
    /**
     * Ringkas seluruh checkpoint pada satu tanggal operasional.
     *
     * @return array{rows: Collection, summary: array, route_count: int}
     */
    public static function forDate(
        Carbon $date,
        ?int $areaId = null,
        ?int $scheduleId = null,
        ?string $status = null
    ): array {
        $now = now();
        $today = $now->copy()->startOfDay();

        $schedules = PatrolSchedule::with([
            'checkpoints:id,checkpoint_name',
            'area:id,area_name',
            'areas:id,area_name',
            'shiftMaster:id,shift_name',
        ])
            ->whereIn('status', ['scheduled', 'ongoing', 'completed', 'missed'])
            ->runsOn($date)
            ->when($areaId, fn (Builder $query, int $value) => $query->where(function (Builder $nested) use ($value) {
                $nested->where('area_id', $value)
                    ->orWhereHas('areas', fn (Builder $areaQuery) => $areaQuery->whereKey($value));
            }))
            ->when($scheduleId, fn (Builder $query, int $value) => $query->where('id', $value))
            ->get()
            ->filter(fn (PatrolSchedule $schedule) => ! $schedule->created_at
                || $schedule->created_at->lte($date->copy()->endOfDay()))
            ->sortBy(fn (PatrolSchedule $schedule) => implode('|', [
                $schedule->area_names,
                $schedule->start_time,
                $schedule->schedule_name,
            ]))
            ->values();

        $logsByKey = $schedules->isEmpty()
            ? collect()
            : PatrolLog::with(['user:id,name', 'photos:id,patrol_log_id,photo_path'])
                ->whereIn('patrol_schedule_id', $schedules->pluck('id'))
                ->whereDate('operational_date', $date->toDateString())
                ->orderBy('id')
                ->get()
                ->groupBy(fn (PatrolLog $log) => $log->patrol_schedule_id.'|'.$log->checkpoint_id)
                ->map(fn ($logs) => $logs->sortByDesc('id')->first());

        $rows = collect();

        foreach ($schedules as $schedule) {
            [$start, $end] = PatrolOccurrence::windowForDate($schedule, $date);

            $hasEnded = $date->lt($today)
                || ($date->isSameDay($today) && self::scheduleOccurrenceHasEnded($schedule, $start, $end, $now));

            foreach ($schedule->checkpoints as $checkpoint) {
                $log = $logsByKey->get($schedule->id.'|'.$checkpoint->id);

                if ($log) {
                    $statusKey = 'selesai';
                    $statusLabel = 'Selesai';
                    $statusClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    $guard = $log->user?->name ?? '-';
                    $scannedAt = $log->scanned_at?->format('H:i').' WIB';
                    $photoCount = $log->photos->count() ?: ($log->photo_path ? 1 : 0);
                } else {
                    $statusKey = $hasEnded ? 'terlewat' : 'menunggu';
                    $statusLabel = $hasEnded ? 'Terlewat' : 'Menunggu';
                    $statusClass = $hasEnded
                        ? 'bg-red-50 text-red-700 border-red-200'
                        : 'bg-amber-50 text-amber-700 border-amber-200';
                    $guard = '-';
                    $scannedAt = '-';
                    $photoCount = 0;
                }

                $rows->push([
                    'schedule' => $schedule->schedule_name,
                    'area' => $schedule->area_names,
                    'shift' => $schedule->shiftMaster?->shift_name ?? '-',
                    'time' => substr($schedule->start_time, 0, 5).' - '.substr($schedule->end_time, 0, 5),
                    'checkpoint' => $checkpoint->checkpoint_name,
                    'status_key' => $statusKey,
                    'status_label' => $statusLabel,
                    'status_class' => $statusClass,
                    'guard' => $guard,
                    'scanned_at' => $scannedAt,
                    'photo_count' => $photoCount,
                ]);
            }
        }

        $summary = [
            'total' => $rows->count(),
            'selesai' => $rows->where('status_key', 'selesai')->count(),
            'menunggu' => $rows->where('status_key', 'menunggu')->count(),
            'terlewat' => $rows->where('status_key', 'terlewat')->count(),
        ];
        $summary['progress'] = $summary['total'] > 0
            ? round($summary['selesai'] / $summary['total'] * 100)
            : 0;

        $visibleRows = $status
            ? $rows->where('status_key', $status)->values()
            : $rows;

        return [
            'rows' => $visibleRows,
            'summary' => $summary,
            'route_count' => $schedules->count(),
        ];
    }

    /**
     * Apakah occurrence jadwal sudah berakhir pada tanggal dan waktu tertentu.
     */
    private static function scheduleOccurrenceHasEnded(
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
}
