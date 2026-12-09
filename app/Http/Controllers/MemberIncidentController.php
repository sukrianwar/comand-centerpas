<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIncidentRequest;
use App\Models\Area;
use App\Models\Incident;
use App\Models\IncidentStatusHistory;
use App\Support\PhotoWatermark;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MemberIncidentController extends Controller
{
    /**
     * Simpan laporan insiden/temuan dari portal member.
     */
    public function store(StoreIncidentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $capturedAt = $request->filled('captured_at')
            ? Carbon::createFromFormat('Y-m-d H:i:s', $request->input('captured_at'), config('app.timezone'))
            : now();
        $clientUuid = $request->input('client_uuid');

        // Idempotensi retry offline: UUID yang sama tidak membuat laporan ganda.
        if ($clientUuid && ($existing = Incident::where('client_uuid', $clientUuid)->first())) {
            return response()->json([
                'success' => true,
                'message' => 'Laporan insiden sudah tersinkron sebelumnya.',
                'incident' => $this->incidentPayload($existing),
            ], 201);
        }

        $photoPath = $request->file('photo')->store('incident-photos', 'local');

        $areaName = Area::whereKey($validated['area_id'])->value('area_name') ?? 'Laporan Insiden';

        PhotoWatermark::apply(
            Storage::disk('local')->path($photoPath),
            $areaName,
            $capturedAt
        );

        try {
            $incident = DB::transaction(function () use ($request, $validated, $photoPath, $capturedAt, $clientUuid) {
                $incident = Incident::create([
                    'client_uuid' => $clientUuid,
                    'user_id' => $request->user()->id,
                    'area_id' => $validated['area_id'],
                    'title' => $validated['title'],
                    'category' => $validated['category'],
                    'description' => $validated['description'],
                    'photo' => $photoPath,
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                    'priority' => $validated['priority'],
                    'status' => 'new',
                    'sync_status' => 'synced',
                    'reported_at' => $capturedAt,
                    'synced_at' => now(),
                ]);

                IncidentStatusHistory::create([
                    'incident_id' => $incident->id,
                    'status' => 'new',
                    'changed_by' => $request->user()->id,
                    'notes' => 'Laporan dibuat melalui portal member.',
                    'changed_at' => now(),
                ]);

                return $incident;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($photoPath);

            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Laporan insiden berhasil dikirim.',
            'incident' => $this->incidentPayload($incident),
        ], 201);
    }

    /**
     * Bentuk data insiden untuk respons API.
     */
    private function incidentPayload(Incident $incident): array
    {
        return [
            'id' => $incident->id,
            'code' => '#INC-'.str_pad((string) $incident->id, 3, '0', STR_PAD_LEFT),
            'title' => $incident->title,
        ];
    }
}
