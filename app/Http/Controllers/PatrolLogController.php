<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePatrolLogRequest;
use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use App\Support\PatrolCheckpointStatus;
use App\Support\PatrolOccurrence;
use App\Support\PhotoWatermark;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PatrolLogController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // patrol() — Halaman pencatatan checkpoint, kirim data jadwal aktif ke view
    // ─────────────────────────────────────────────────────────────────────────

    public function patrol(): View
    {
        // Jadwal patroli bersifat global (berlaku setiap hari, tanpa petugas
        // dan tanggal tertentu). Ambil semua jadwal yang sedang aktif.
        $activeSchedules = PatrolSchedule::with(['checkpoints' => function ($q) {
            $q->orderByPivot('sequence_number', 'asc');
        }, 'area', 'areas'])
            ->activeNow()
            ->orderBy('start_time')
            ->get();

        // Progress scan per jadwal bersifat GLOBAL dan mengikuti window
        // occurrence masing-masing jadwal (shift malam tetap satu window).
        $now = now();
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

        // Semua jadwal hari ini (aktif + mendatang) agar petugas selalu
        // melihat jadwal yang sudah diinput admin, meski belum masuk jamnya.
        $todaySchedules = PatrolSchedule::with(['area', 'areas'])
            ->whereIn('status', ['scheduled', 'ongoing'])
            ->runsOn(now())
            ->orderBy('start_time')
            ->get();

        $activeScheduleIds = $activeSchedules->pluck('id')->all();

        return view('member.patrol', compact('activeSchedules', 'todaySchedules', 'activeScheduleIds'));
    }

    /**
     * Validasi QR Code perimeter sebelum petugas mengambil foto.
     */
    public function resolveBarcode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'patrol_schedule_id' => [
                'required',
                'integer',
                Rule::exists('patrol_schedules', 'id')->whereNull('deleted_at'),
            ],
            'barcode' => ['required', 'string', 'max:100'],
        ]);

        $schedule = PatrolSchedule::with(['checkpoints', 'area', 'areas', 'days'])
            ->findOrFail($validated['patrol_schedule_id']);

        if (! $schedule->appliesOnDate(Carbon::now())) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal patroli ini tidak dijadwalkan pada hari ini.',
            ], 422);
        }

        if (! $schedule->isPerimeter()) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal ini bukan patroli area perimeter.',
            ], 422);
        }

        $now = Carbon::now();
        [$startTime, $endTime] = PatrolOccurrence::window($schedule, $now);

        if (! in_array($schedule->status, ['scheduled', 'ongoing']) || ($schedule->status === 'scheduled' && ! $now->betweenIncluded($startTime, $endTime))) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal patroli ini sedang tidak aktif (di luar jam atau sudah berakhir).',
            ], 422);
        }

        $barcode = strtoupper(trim($validated['barcode']));
        $checkpoint = $schedule->checkpoints->first(
            fn (Checkpoint $item) => $item->status === 'active' && $item->barcode === $barcode
        );

        if (! $checkpoint) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code tidak dikenal atau bukan bagian dari rute ini.',
            ], 422);
        }

        $alreadyScanned = PatrolLog::where('patrol_schedule_id', $schedule->id)
            ->where('checkpoint_id', $checkpoint->id)
            ->whereBetween('scanned_at', [$startTime, $endTime])
            ->exists();

        if ($alreadyScanned) {
            return response()->json([
                'success' => false,
                'message' => 'Checkpoint ini sudah dicatat sebelumnya dalam jadwal ini.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'checkpoint' => [
                'id' => $checkpoint->id,
                'name' => $checkpoint->checkpoint_name,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // store() — Simpan hasil pencatatan checkpoint (dipanggil via AJAX/fetch)
    // ─────────────────────────────────────────────────────────────────────────

    public function store(StorePatrolLogRequest $request): JsonResponse
    {
        $user = $request->user();

        // 1. Ambil jadwal dan tentukan checkpoint berdasarkan mode area.
        $schedule = PatrolSchedule::with(['checkpoints', 'area', 'areas', 'days'])
            ->findOrFail($request->patrol_schedule_id);
        $now = Carbon::now();

        if (! $schedule->appliesOnDate($now)) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal patroli ini tidak dijadwalkan pada hari ini.',
            ], 422);
        }

        $isPerimeter = $schedule->isPerimeter();

        if ($isPerimeter) {
            if (! $request->filled('barcode')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Scan QR Code checkpoint perimeter terlebih dahulu.',
                ], 422);
            }

            $barcode = strtoupper(trim((string) $request->input('barcode')));
            $checkpoint = $schedule->checkpoints->first(
                fn (Checkpoint $item) => $item->status === 'active' && $item->barcode === $barcode
            );

            if (! $checkpoint) {
                return response()->json([
                    'success' => false,
                    'message' => 'QR Code tidak dikenal atau bukan bagian dari rute ini.',
                ], 422);
            }
        } else {
            if ($request->filled('barcode')) {
                return response()->json([
                    'success' => false,
                    'message' => 'QR Code hanya digunakan untuk area perimeter.',
                ], 422);
            }

            $checkpoint = Checkpoint::findOrFail($request->checkpoint_id);
        }

        // 2. Pastikan jadwal masih dalam periode aktif.
        [$startTime, $endTime] = PatrolOccurrence::window($schedule, $now);

        // Status 'ongoing' selalu aktif; status 'scheduled' harus masih
        // berada di dalam window occurrence-nya.
        $inWindow = $now->betweenIncluded($startTime, $endTime);

        if (! in_array($schedule->status, ['scheduled', 'ongoing']) || ($schedule->status === 'scheduled' && ! $inWindow)) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal patroli ini sedang tidak aktif (di luar jam atau sudah berakhir).',
            ], 422);
        }

        // 3. Pastikan checkpoint ini memang bagian dari rute jadwal ini
        $checkpointIds = $schedule->checkpoints->pluck('id')->toArray();
        if (! in_array($checkpoint->id, $checkpointIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Checkpoint ini bukan bagian dari rute jadwal Anda.',
            ], 422);
        }

        // 4. Cek apakah checkpoint ini SUDAH pernah discan oleh petugas mana pun
        //    pada occurrence jadwal yang sama. Status checkpoint bersifat global
        //    (shared antar akun), jadi petugas lain tidak perlu scan ulang.
        $alreadyScanned = PatrolLog::where('patrol_schedule_id', $schedule->id)
            ->where('checkpoint_id', $checkpoint->id)
            ->whereBetween('scanned_at', [$startTime, $endTime])
            ->exists();
        if ($alreadyScanned) {
            return response()->json([
                'success' => false,
                'message' => 'Checkpoint ini sudah dicatat sebelumnya dalam jadwal ini.',
            ], 422);
        }

        // 5. Simpan seluruh foto bukti (3–5 foto) ke storage/app/public/patrol-photos/
        $storedPaths = [];

        try {
            $log = DB::transaction(function () use ($request, $schedule, $checkpoint, $user, $now, &$storedPaths) {
                $location = trim(($checkpoint->area?->area_name ?? $schedule->area_names).' • '.$checkpoint->checkpoint_name);

                foreach ($request->file('photos') as $photo) {
                    $path = $photo->store('patrol-photos', 'local');

                    PhotoWatermark::apply(
                        Storage::disk('local')->path($path),
                        $location,
                        $now
                    );

                    $storedPaths[] = $path;
                }

                // 6. Semua pencatatan yang lolos validasi window selalu selesai.
                $log = PatrolLog::create([
                    'patrol_schedule_id' => $schedule->id,
                    'checkpoint_id' => $checkpoint->id,
                    'user_id' => $user->id,
                    'scanned_at' => $now,
                    // Kolom legacy diisi foto pertama untuk kompatibilitas data lama.
                    'photo_path' => $storedPaths[0],
                    'status' => 'on_time',
                    'notes' => $request->notes,
                ]);

                // 7. Simpan semua foto ke tabel relasi patrol_log_photos
                $log->photos()->createMany(
                    array_map(fn (string $path) => ['photo_path' => $path], $storedPaths)
                );

                return $log;
            });
        } catch (\Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }

        $status = $log->status;

        // 8. Hitung progress terkini pada occurrence ini (global, petugas mana pun)
        $totalCheckpoints = count($checkpointIds);
        $scannedLogs = PatrolLog::where('patrol_schedule_id', $schedule->id)
            ->whereBetween('scanned_at', [$startTime, $endTime])
            ->pluck('checkpoint_id')
            ->unique()
            ->values();
        $scannedCount = $scannedLogs->count();
        $scannedIds = $scannedLogs->toArray();
        $isComplete = $scannedCount >= $totalCheckpoints;

        return response()->json([
            'success' => true,
            'message' => $isComplete
                ? 'Patroli selesai! Semua checkpoint sudah dicatat.'
                : "Checkpoint berhasil dicatat! ({$scannedCount}/{$totalCheckpoints})",
            'status' => $status,
            'scanned_count' => $scannedCount,
            'total_checkpoints' => $totalCheckpoints,
            'scanned_ids' => $scannedIds,
            'is_complete' => $isComplete,
            'photo_urls' => $log->photos()
                ->orderBy('id')
                ->get()
                ->values()
                ->map(fn ($photo, int $index) => route('media.patrol-log', [$log, $index]))
                ->all(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // index() — Halaman riwayat scan milik user yang login
    // ─────────────────────────────────────────────────────────────────────────

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $userId = auth()->id();

        $query = PatrolLog::with(['checkpoint', 'patrolSchedule.area', 'patrolSchedule.areas'])
            ->where('user_id', $userId)
            ->orderBy('scanned_at', 'desc');

        if ($dateFrom = $validated['date_from'] ?? null) {
            $query->where('operational_date', '>=', Carbon::parse($dateFrom)->startOfDay());
        }

        if ($dateTo = $validated['date_to'] ?? null) {
            $query->where('operational_date', '<=', Carbon::parse($dateTo)->endOfDay());
        }

        $logs = $query->paginate(15)->withQueryString();

        return view('member.riwayat.index', compact('logs'));
    }

    /**
     * Halaman status seluruh checkpoint pada satu tanggal operasional.
     */
    public function checkpoints(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'patrol_schedule_id' => ['nullable', 'integer', 'exists:patrol_schedules,id'],
            'status' => ['nullable', 'in:selesai,menunggu,terlewat'],
        ]);

        $filters = [
            'date' => $validated['date'] ?? now()->toDateString(),
            'area_id' => $validated['area_id'] ?? null,
            'patrol_schedule_id' => $validated['patrol_schedule_id'] ?? null,
            'status' => $validated['status'] ?? null,
        ];

        $date = Carbon::parse($filters['date'])->startOfDay();
        $report = PatrolCheckpointStatus::forDate(
            $date,
            $filters['area_id'],
            $filters['patrol_schedule_id'],
            $filters['status']
        );

        $areas = Area::orderBy('area_name')->get(['id', 'area_name']);
        $schedules = PatrolSchedule::orderBy('schedule_name')->get(['id', 'schedule_name']);

        return view('member.riwayat.checkpoints', compact(
            'filters',
            'date',
            'report',
            'areas',
            'schedules'
        ));
    }
}
