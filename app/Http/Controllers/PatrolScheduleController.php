<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePatrolScheduleRequest;
use App\Http\Requests\UpdatePatrolScheduleRequest;
use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\PatrolSchedule;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PatrolScheduleController extends Controller
{
    /**
     * Halaman daftar jadwal patroli dengan filter, search, dan pagination.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PatrolSchedule::class);

        $query = PatrolSchedule::with(['area', 'areas', 'shiftMaster', 'checkpoints', 'days'])
            ->orderBy('created_at', 'desc')
            ->orderBy('start_time', 'asc');

        // ── Filter berdasarkan area (area utama atau area tambahan) ─────────
        if ($request->filled('area_id')) {
            $areaId = $request->area_id;
            $query->where(function ($q) use ($areaId) {
                $q->where('area_id', $areaId)
                    ->orWhereHas('areas', fn ($areaQuery) => $areaQuery->whereKey($areaId));
            });
        }

        // ── Filter berdasarkan shift ─────────────────────────────────────────
        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

        // ── Filter berdasarkan status ────────────────────────────────────────
        if ($request->filled('status') && in_array($request->status, ['scheduled', 'ongoing', 'completed', 'missed'])) {
            $query->where('status', $request->status);
        }

        // ── Pencarian (schedule_name, area_name) ────────────────────────────
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('schedule_name', 'like', "%{$search}%")
                    ->orWhereHas('area', fn ($areaQuery) => $areaQuery->where('area_name', 'like', "%{$search}%"))
                    ->orWhereHas('areas', fn ($areaQuery) => $areaQuery->where('area_name', 'like', "%{$search}%"));
            });
        }

        // ── Pagination (pertahankan query string) ───────────────────────────
        $schedules = $query->paginate(10)->withQueryString();

        // ── Statistik card (query terpisah agar tidak terpengaruh filter) ───
        $stats = [
            'total' => PatrolSchedule::count(),
        ];
        $shiftStats = Shift::withCount('patrolSchedules')
            ->orderBy('start_time')
            ->get();

        // ── Data untuk dropdown filter area & shift ─────────────────────────
        $areas = Area::orderBy('area_name')->get(['id', 'area_name']);
        $shifts = Shift::orderBy('start_time')->get(['id', 'shift_name', 'start_time', 'end_time', 'status']);

        return view('patrol-schedules.index', compact('schedules', 'stats', 'shiftStats', 'areas', 'shifts'));
    }

    /**
     * Halaman form buat jadwal baru.
     */
    public function create(): View
    {
        Gate::authorize('create', PatrolSchedule::class);

        $areas = Area::orderBy('area_name')->get(['id', 'area_name', 'area_code']);
        $checkpoints = Checkpoint::where('status', 'active')
            ->with('area:id,area_name')
            ->orderBy('checkpoint_name')
            ->get(['id', 'checkpoint_name', 'area_id']);
        $shifts = Shift::active()
            ->orderBy('start_time')
            ->get(['id', 'shift_name', 'start_time', 'end_time']);

        return view('patrol-schedules.create', compact('areas', 'checkpoints', 'shifts'));
    }

    /**
     * Simpan jadwal baru ke database.
     */
    public function store(StorePatrolScheduleRequest $request): RedirectResponse
    {
        Gate::authorize('create', PatrolSchedule::class);

        $data = $request->safe()->except(['checkpoints', 'repeat_type', 'days', 'area_ids']);
        $data['area_id'] = (int) $request->input('area_ids')[0];

        $days = $request->input('repeat_type') === 'custom'
            ? (array) $request->input('days', [])
            : [];

        $schedule = DB::transaction(function () use ($data, $days, $request) {
            $schedule = PatrolSchedule::create($data);

            $schedule->areas()->sync($request->input('area_ids', []));

            $checkpointSync = [];
            foreach ($request->checkpoints as $sequence => $checkpointId) {
                $checkpointSync[$checkpointId] = ['sequence_number' => $sequence + 1];
            }
            $schedule->checkpoints()->sync($checkpointSync);
            $this->syncDays($schedule, $days);

            return $schedule;
        });

        return redirect()
            ->route('patrol-schedules.index')
            ->with('success', "Jadwal patroli \"{$schedule->schedule_name}\" berhasil dibuat.");
    }

    /**
     * Halaman detail jadwal (opsional — view belum dibuat, redirect ke edit).
     */
    public function show(PatrolSchedule $patrolSchedule): RedirectResponse
    {
        Gate::authorize('view', $patrolSchedule);

        return redirect()->route('patrol-schedules.edit', $patrolSchedule);
    }

    /**
     * Halaman cetak label QR checkpoint pada satu jadwal patroli.
     */
    public function labels(PatrolSchedule $patrolSchedule): View
    {
        Gate::authorize('view', $patrolSchedule);

        $patrolSchedule->load(['area', 'areas', 'shiftMaster', 'days']);

        $checkpoints = $patrolSchedule->checkpoints()
            ->where('checkpoints.status', 'active')
            ->whereNotNull('checkpoints.barcode')
            ->with('area:id,area_name')
            ->get();

        return view('patrol-schedules.labels', compact('patrolSchedule', 'checkpoints'));
    }

    /**
     * Halaman form edit jadwal yang sudah ada.
     */
    public function edit(PatrolSchedule $patrolSchedule): View
    {
        Gate::authorize('update', $patrolSchedule);

        // Load relasi yang dibutuhkan form edit (termasuk pivot sequence_number)
        $patrolSchedule->load(['area', 'areas', 'checkpoints', 'days']);

        $areas = Area::orderBy('area_name')->get(['id', 'area_name', 'area_code']);
        $checkpoints = Checkpoint::where('status', 'active')
            ->with('area:id,area_name')
            ->orderBy('checkpoint_name')
            ->get(['id', 'checkpoint_name', 'area_id']);

        // Tampilkan shift aktif + shift yang sedang dipakai jadwal ini
        // (agar jadwal lama yang shift-nya nonaktif tetap bisa disimpan).
        $shifts = Shift::where(function ($q) use ($patrolSchedule) {
            $q->where('status', 'active')
                ->orWhere('id', $patrolSchedule->shift_id);
        })
            ->orderBy('start_time')
            ->get(['id', 'shift_name', 'start_time', 'end_time', 'status']);

        // ID checkpoint yang sudah dipilih (untuk pre-select di form)
        $selectedCheckpoints = $patrolSchedule->checkpoints->pluck('id')->toArray();

        // ID area yang sudah dipilih (fallback ke area utama untuk data lama)
        $selectedAreaIds = $patrolSchedule->areas->pluck('id')->values()->all()
            ?: array_filter([$patrolSchedule->area_id]);

        return view('patrol-schedules.edit', compact(
            'patrolSchedule',
            'areas',
            'checkpoints',
            'shifts',
            'selectedCheckpoints',
            'selectedAreaIds'
        ));
    }

    /**
     * Update jadwal yang sudah ada.
     */
    public function update(UpdatePatrolScheduleRequest $request, PatrolSchedule $patrolSchedule): RedirectResponse
    {
        Gate::authorize('update', $patrolSchedule);

        $data = $request->safe()->except(['checkpoints', 'repeat_type', 'days', 'area_ids']);
        $data['area_id'] = (int) $request->input('area_ids')[0];

        $days = $request->input('repeat_type') === 'custom'
            ? (array) $request->input('days', [])
            : [];

        DB::transaction(function () use ($data, $days, $patrolSchedule, $request) {
            $patrolSchedule->update($data);

            $patrolSchedule->areas()->sync($request->input('area_ids', []));

            $checkpointSync = [];
            foreach ($request->checkpoints as $sequence => $checkpointId) {
                $checkpointSync[$checkpointId] = ['sequence_number' => $sequence + 1];
            }
            $patrolSchedule->checkpoints()->sync($checkpointSync);
            $this->syncDays($patrolSchedule, $days);
        });

        return redirect()
            ->route('patrol-schedules.index')
            ->with('success', "Jadwal patroli \"{$patrolSchedule->schedule_name}\" berhasil diperbarui.");
    }

    /**
     * Soft delete jadwal patroli.
     */
    public function destroy(PatrolSchedule $patrolSchedule): RedirectResponse
    {
        Gate::authorize('delete', $patrolSchedule);

        $name = $patrolSchedule->schedule_name;
        $patrolSchedule->delete(); // SoftDeletes: mengisi deleted_at, data tidak benar-benar dihapus

        return redirect()
            ->route('patrol-schedules.index')
            ->with('success', "Jadwal patroli \"{$name}\" berhasil dihapus.");
    }

    /**
     * Simpan hari khusus jadwal. Kosong berarti setiap hari.
     */
    private function syncDays(PatrolSchedule $schedule, array $days): void
    {
        $schedule->days()->delete();

        $days = collect($days)
            ->map(fn ($day) => (int) $day)
            ->filter(fn (int $day) => isset(PatrolSchedule::DAYS[$day]))
            ->unique()
            ->sort()
            ->values();

        if ($days->isNotEmpty()) {
            $schedule->days()->createMany(
                $days->map(fn (int $day) => ['day_of_week' => $day])->all()
            );
        }
    }
}
