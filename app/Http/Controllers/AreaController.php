<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAreaRequest;
use App\Http\Requests\UpdateAreaRequest;
use App\Models\Area;
use App\Support\CheckpointBarcode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Area::class);

        $query = Area::withCount(['checkpoints', 'patrolSchedules'])
            ->orderBy('area_name', 'asc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('area_name', 'like', "%{$search}%")
                    ->orWhere('area_code', 'like', "%{$search}%");
            });
        }

        $areas = $query->paginate(10)->withQueryString();

        return view('areas.index', compact('areas'));
    }

    public function create(): View
    {
        $this->authorize('create', Area::class);

        return view('areas.create');
    }

    public function store(StoreAreaRequest $request): RedirectResponse
    {
        $this->authorize('create', Area::class);

        $area = Area::create($request->validated());
        CheckpointBarcode::ensureForArea($area);

        return redirect()
            ->route('areas.index')
            ->with('success', "Area \"{$area->area_name}\" berhasil ditambahkan.");
    }

    public function show(Area $area): View
    {
        $this->authorize('view', $area);

        $area->loadCount(['checkpoints', 'patrolSchedules']);

        $checkpoints = $area->checkpoints()
            ->withCount('patrolSchedules')
            ->orderBy('checkpoint_name')
            ->get();

        return view('areas.show', compact('area', 'checkpoints'));
    }

    public function edit(Area $area): RedirectResponse
    {
        $this->authorize('update', $area);

        return redirect()->route('areas.show', $area);
    }

    public function update(UpdateAreaRequest $request, Area $area): RedirectResponse
    {
        $this->authorize('update', $area);

        $area->update($request->validated());
        CheckpointBarcode::ensureForArea($area);

        return redirect()
            ->route('areas.show', $area)
            ->with('success', "Area \"{$area->area_name}\" berhasil diperbarui.");
    }

    public function destroy(Area $area): RedirectResponse
    {
        $this->authorize('delete', $area);

        $area->delete();

        return redirect()
            ->route('areas.index')
            ->with('success', 'Area berhasil dihapus. Data checkpoint/jadwal yang terkait tetap tersimpan.');
    }
}
