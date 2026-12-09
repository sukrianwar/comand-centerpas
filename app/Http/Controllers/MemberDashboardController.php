<?php

namespace App\Http\Controllers;

use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use App\Support\PatrolOccurrence;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberDashboardController extends Controller
{
    /**
     * Halaman beranda member (Security Guard) — data diambil dari backend:
     * jadwal aktif, statistik scan hari ini, dan jadwal mendatang.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $now = Carbon::now();

        // ── Sapaan dinamis berdasarkan jam ───────────────────────────────────
        $hour = (int) $now->format('H');
        $greeting = match (true) {
            $hour >= 5 && $hour < 11 => 'Selamat Pagi 👋',
            $hour >= 11 && $hour < 15 => 'Selamat Siang 👋',
            $hour >= 15 && $hour < 18 => 'Selamat Sore 👋',
            default => 'Selamat Malam 👋',
        };

        // ── Jadwal aktif sekarang (global, berlaku harian) ───────────────────
        $activeSchedules = PatrolSchedule::with(['checkpoints' => function ($q) {
            $q->orderByPivot('sequence_number', 'asc');
        }, 'area', 'areas', 'shiftMaster'])
            ->activeNow()
            ->orderBy('start_time')
            ->get();

        // Progress scan per jadwal bersifat GLOBAL dan mengikuti window
        // occurrence masing-masing jadwal (shift malam tetap satu window).
        // Satu query untuk semua jadwal aktif agar tidak terjadi N+1.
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

        $activeSchedules->each(function ($schedule) use ($scannedPerSchedule, $windows) {
            [$start, $end] = $windows->get($schedule->id);

            $schedule->scannedCheckpointIds = $scannedPerSchedule
                ->get($schedule->id, collect())
                ->filter(fn (PatrolLog $log) => $log->scanned_at->betweenIncluded($start, $end))
                ->pluck('checkpoint_id')
                ->unique()
                ->values()
                ->all();
        });

        // ── Statistik hari ini (berbasis jadwal aktif, global) ───────────────
        $totalCheckpointsActive = $activeSchedules->sum(fn ($s) => $s->checkpoints->count());
        $cpSelesai = $activeSchedules->sum(function ($schedule) {
            $checkpointIds = $schedule->checkpoints->pluck('id')->all();

            return count(array_intersect($schedule->scannedCheckpointIds, $checkpointIds));
        });

        $stats = [
            'jadwal_total' => $activeSchedules->count(),
            'cp_selesai' => $cpSelesai,
            'cp_terlewat' => max($totalCheckpointsActive - $cpSelesai, 0),
        ];

        // ── Jadwal mendatang (belum masuk jam, urut waktu mulai) ──────────────
        $upcomingSchedules = PatrolSchedule::with(['area', 'areas'])
            ->whereIn('status', ['scheduled', 'ongoing'])
            ->runsOn($now)
            ->where('start_time', '>', $now->format('H:i:s'))
            ->orderBy('start_time')
            ->limit(3)
            ->get();

        // ── Badge shift di header: ambil dari jadwal aktif pertama ───────────
        $currentBadge = null;
        if ($activeSchedules->isNotEmpty()) {
            $first = $activeSchedules->first();
            $currentBadge = sprintf(
                '%s • Shift %s (%s–%s)',
                $user->role?->role_name ?? 'Petugas',
                $first->shiftMaster?->shift_name ?? '-',
                Carbon::parse($first->start_time)->format('H:i'),
                Carbon::parse($first->end_time)->format('H:i')
            );
        }

        return view('member.dashboard', compact(
            'user',
            'greeting',
            'activeSchedules',
            'stats',
            'upcomingSchedules',
            'currentBadge'
        ));
    }
}
