<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Support\CheckpointQrPayload;
use App\Support\MemberPatrolSnapshot;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberOfflineController extends Controller
{
    /**
     * Snapshot jadwal & area untuk cache offline PWA member.
     */
    public function bootstrap(Request $request): JsonResponse
    {
        [$activeSchedules, $todaySchedules] = MemberPatrolSnapshot::forNow();

        return response()->json([
            'server_time' => now()->toDateTimeString(),
            'schedules' => MemberPatrolSnapshot::toJsonPayload($activeSchedules),
            'today_schedules' => $todaySchedules->map(fn ($schedule) => [
                'id' => $schedule->id,
                'name' => $schedule->schedule_name,
                'area_name' => $schedule->area_names,
                'start_time' => Carbon::parse($schedule->start_time)->format('H:i'),
                'end_time' => Carbon::parse($schedule->end_time)->format('H:i'),
            ])->values()->all(),
            'areas' => Area::orderBy('area_name')->get(['id', 'area_name']),
            'qr_secret' => CheckpointQrPayload::secretForClient(),
        ]);
    }
}
