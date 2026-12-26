<?php

namespace App\Http\Controllers;

use App\Services\DashboardSnapshotService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardSnapshotService $snapshots): View
    {
        return view('dashboard', $snapshots->pageData($request));
    }

    public function snapshot(Request $request, DashboardSnapshotService $snapshots): JsonResponse
    {
        return response()
            ->json($snapshots->livePayload($request))
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    public function missedCheckpoints(Request $request, DashboardSnapshotService $snapshots): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $date = Carbon::parse($validated['date'] ?? now()->toDateString())->startOfDay();
        $items = $snapshots->missedCheckpointItemsForDate($date);

        return response()->json([
            'date' => $date->toDateString(),
            'date_label' => $date->copy()->locale('id')->translatedFormat('d M Y'),
            'count' => count($items),
            'items' => $items,
        ]);
    }
}
