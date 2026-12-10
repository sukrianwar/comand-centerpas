<?php

namespace App\Http\Controllers;

use App\Exports\PatrolReportExport;
use App\Models\Area;
use App\Models\PatrolLog;
use App\Models\Shift;
use App\Support\PatrolReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PatrolLog::class);

        $filters = $this->filters($request);

        return view('reports.index', [
            'filters' => $filters,
            'report' => $this->buildReport($filters),
            'areas' => Area::orderBy('area_name')->get(['id', 'area_name']),
            'shifts' => Shift::orderBy('start_time')->get(['id', 'shift_name', 'start_time']),
            'labels' => $this->labels($filters),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', PatrolLog::class);

        $filters = $this->filters($request);

        return Excel::download(
            new PatrolReportExport($this->buildReport($filters), $this->labels($filters)),
            'laporan-patroli_'.$filters['date_from'].'_'.$filters['date_to'].'.xlsx'
        );
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
        ]);

        $start = Carbon::parse($validated['date_from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $end = Carbon::parse($validated['date_to'] ?? now()->toDateString())->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'date_to' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
            ]);
        }

        if ($start->diffInDays($end) + 1 > 90) {
            throw ValidationException::withMessages([
                'date_to' => 'Rentang tanggal maksimal 90 hari.',
            ]);
        }

        return [
            'date_from' => $start->toDateString(),
            'date_to' => $end->toDateString(),
            'area_id' => isset($validated['area_id']) ? (int) $validated['area_id'] : null,
            'shift_id' => isset($validated['shift_id']) ? (int) $validated['shift_id'] : null,
        ];
    }

    private function buildReport(array $filters): array
    {
        return PatrolReport::forRange(
            Carbon::parse($filters['date_from']),
            Carbon::parse($filters['date_to']),
            $filters['area_id'],
            $filters['shift_id']
        );
    }

    private function labels(array $filters): array
    {
        return [
            'area' => $filters['area_id']
                ? (Area::find($filters['area_id'])?->area_name ?? 'Semua Area')
                : 'Semua Area',
            'shift' => $filters['shift_id']
                ? (Shift::find($filters['shift_id'])?->shift_name ?? 'Semua Shift')
                : 'Semua Shift',
        ];
    }
}
