<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\PatrolLog;
use App\Models\TankInspectionAnswer;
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
    public function incidentPhoto(Request $request, Incident $incident, int $index = 0)
    {
        $user = $request->user();

        abort_unless(
            $user->canManageMasterData() || $user->id === $incident->user_id,
            403
        );

        $photos = $incident->photos()->get();
        $path = $photos->get($index)?->file_path;

        // Fallback ke kolom lama untuk insiden yang dibuat sebelum multi-foto.
        if (! $path && $index === 0) {
            $path = $incident->photo;
        }

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    /**
     * Sajikan foto dokumentasi item checklist untuk pemilik/Command Center.
     */
    public function tankInspectionAnswerPhoto(Request $request, TankInspectionAnswer $answer, int $index = 0)
    {
        $user = $request->user();
        $inspection = $answer->inspection;

        abort_unless(
            $user->canManageMasterData() || $user->id === $inspection?->user_id,
            403
        );

        return $this->serveTankInspectionAnswerPhoto($answer, $index);
    }

    /**
     * Sajikan foto dokumentasi item checklist untuk approver via signed URL.
     */
    public function tankInspectionAnswerPhotoSigned(TankInspectionAnswer $answer, int $index = 0)
    {
        return $this->serveTankInspectionAnswerPhoto($answer, $index);
    }

    private function serveTankInspectionAnswerPhoto(TankInspectionAnswer $answer, int $index = 0)
    {
        $path = $answer->photos()->get()->get($index)?->file_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
