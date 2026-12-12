<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCheckpointRequest;
use App\Http\Requests\UpdateCheckpointRequest;
use App\Models\Area;
use App\Models\Checkpoint;
use App\Support\CheckpointBarcode;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CheckpointController extends Controller
{
    public function create(Area $area): View
    {
        $this->authorize('create', Checkpoint::class);

        return view('checkpoints.create', compact('area'));
    }

    public function store(StoreCheckpointRequest $request, Area $area): RedirectResponse
    {
        $this->authorize('create', Checkpoint::class);

        $data = $request->validated();
        $data['area_id'] = $area->id;

        if ($area->isPerimeter()) {
            $data['barcode'] = CheckpointBarcode::generate();
        }

        $checkpoint = Checkpoint::create($data);

        return redirect()
            ->route('areas.show', $area)
            ->with('success', "Checkpoint \"{$checkpoint->checkpoint_name}\" berhasil ditambahkan.");
    }

    public function edit(Area $area, Checkpoint $checkpoint): View
    {
        $this->authorize('update', $checkpoint);

        return view('checkpoints.edit', compact('area', 'checkpoint'));
    }

    public function update(UpdateCheckpointRequest $request, Area $area, Checkpoint $checkpoint): RedirectResponse
    {
        $this->authorize('update', $checkpoint);

        $data = $request->validated();

        if ($area->isPerimeter() && ! $checkpoint->barcode) {
            $data['barcode'] = CheckpointBarcode::generate();
        }

        $checkpoint->update($data);

        return redirect()
            ->route('areas.show', $area)
            ->with('success', "Checkpoint \"{$checkpoint->checkpoint_name}\" berhasil diperbarui.");
    }

    public function destroy(Area $area, Checkpoint $checkpoint): RedirectResponse
    {
        $this->authorize('delete', $checkpoint);

        // Cek secara efisien dengan exists(), bukan count()
        $isUsedInSchedules = $checkpoint->patrolSchedules()->exists();

        $name = $checkpoint->checkpoint_name;
        $checkpoint->delete();

        $message = "Checkpoint \"{$name}\" berhasil dihapus.";
        if ($isUsedInSchedules) {
            $message .= ' (Catatan: Checkpoint ini disembunyikan tapi riwayat jadwal terkait tetap aman).';
        }

        return redirect()
            ->route('areas.show', $area)
            ->with('success', $message);
    }

    /**
     * Buat ulang barcode checkpoint perimeter.
     */
    public function regenerateBarcode(Area $area, Checkpoint $checkpoint): RedirectResponse
    {
        $this->authorize('update', $checkpoint);

        if (! $area->isPerimeter()) {
            return redirect()
                ->route('areas.show', $area)
                ->with('error', 'Barcode hanya berlaku untuk area perimeter.');
        }

        CheckpointBarcode::assign($checkpoint);

        return redirect()
            ->route('areas.show', $area)
            ->with('success', "Barcode checkpoint \"{$checkpoint->checkpoint_name}\" berhasil dibuat ulang.");
    }

    /**
     * Halaman cetak label barcode area perimeter.
     */
    public function labels(Area $area): View
    {
        $this->authorize('viewAny', Checkpoint::class);

        $checkpoints = $area->checkpoints()
            ->where('status', 'active')
            ->whereNotNull('barcode')
            ->with('area:id,area_name')
            ->orderBy('checkpoint_name')
            ->get();

        return view('checkpoints.labels', compact('area', 'checkpoints'));
    }
}
