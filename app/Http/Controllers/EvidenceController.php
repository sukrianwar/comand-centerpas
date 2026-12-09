<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\PatrolLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EvidenceController extends Controller
{
    /**
     * Sajikan foto bukti patroli dari private storage.
     */
    public function patrolLogPhoto(Request $request, PatrolLog $patrolLog, int $index = 0)
    {
        $user = $request->user();

        abort_unless(
            $user->canManageMasterData() || $user->id === $patrolLog->user_id,
            403
        );

        $photos = $patrolLog->photos()->get();
        $path = $photos->get($index)?->photo_path;

        if (! $path && $index === 0) {
            $path = $patrolLog->photo_path;
        }

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    /**
     * Sajikan foto bukti insiden dari private storage.
     */
    public function incidentPhoto(Request $request, Incident $incident)
    {
        $user = $request->user();

        abort_unless(
            $user->canManageMasterData() || $user->id === $incident->user_id,
            403
        );

        abort_unless(
            $incident->photo && Storage::disk('local')->exists($incident->photo),
            404
        );

        return Storage::disk('local')->response($incident->photo);
    }
}
