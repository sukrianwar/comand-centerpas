<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTankInspectionRequest;
use App\Models\FileStorage;
use App\Models\InspectionChecklistItem;
use App\Models\TankInspection;
use App\Support\PhotoWatermark;
use App\Support\TankInspectionNotifier;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class MemberTankInspectionController extends Controller
{
    public function index(Request $request): View
    {
        $query = TankInspection::query()
            ->where('user_id', $request->user()->id)
            ->withCount([
                'answers',
                'answers as not_ok_count' => fn ($q) => $q->where('result', 'not_ok'),
            ])
            ->orderByDesc('inspected_at')
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                    ->orWhere('driver_name', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && array_key_exists($request->status, TankInspection::STATUSES)) {
            $query->where('status', $request->status);
        }

        $inspections = $query->paginate(10)->withQueryString();

        return view('member.tank-inspections.index', compact('inspections'));
    }

    public function create(): View
    {
        $items = InspectionChecklistItem::active()
            ->ordered()
            ->get(['id', 'name', 'description']);

        return view('member.tank-inspections.create', compact('items'));
    }

    public function store(StoreTankInspectionRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $storedPaths = [];
        $clientUuid = $validated['client_uuid'] ?? null;
        $inspectedAt = ! empty($validated['inspected_at'])
            ? Carbon::createFromFormat('Y-m-d H:i:s', $validated['inspected_at'], config('app.timezone'))
            : now();

        if ($clientUuid) {
            $existing = TankInspection::where('client_uuid', $clientUuid)->first();

            if ($existing) {
                if ($existing->user_id !== $request->user()->id) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'ID sinkronisasi sudah digunakan.',
                        ], 422);
                    }

                    return back()
                        ->withErrors(['client_uuid' => 'ID sinkronisasi sudah digunakan.'])
                        ->withInput();
                }

                return $this->successResponse(
                    $request,
                    $existing,
                    "Pengecekan mobil tangki {$existing->code()} sudah tersinkron sebelumnya."
                );
            }
        }

        try {
            $items = InspectionChecklistItem::active()->ordered()->get()->keyBy('id');
            $answersByItem = collect($validated['answers'])->keyBy('checklist_item_id');
            $photoPaths = [];

            foreach ($items as $item) {
                $answer = $answersByItem->get($item->id);

                if (! $answer || empty($answer['photos'])) {
                    continue;
                }

                foreach ($answer['photos'] as $photo) {
                    $path = $photo->store('tank-inspection-answer-photos', 'local');
                    $storedPaths[] = $path;
                    $photoPaths[$item->id][] = $path;

                    PhotoWatermark::apply(
                        Storage::disk('local')->path($path),
                        'Pengecekan Tangki - '.$validated['plate_number'].' - '.$item->name,
                        $inspectedAt
                    );
                }
            }

            $inspection = DB::transaction(function () use ($request, $validated, $items, $answersByItem, $photoPaths, $inspectedAt, $clientUuid) {
                $inspection = TankInspection::create([
                    'client_uuid' => $clientUuid,
                    'user_id' => $request->user()->id,
                    'plate_number' => $validated['plate_number'],
                    'driver_name' => $validated['driver_name'],
                    'company' => $validated['company'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'status' => 'pending',
                    'inspected_at' => $inspectedAt,
                    'synced_at' => now(),
                ]);

                foreach ($items as $item) {
                    $answer = $answersByItem->get($item->id);

                    if (! $answer) {
                        continue;
                    }

                    $answerModel = $inspection->answers()->create([
                        'checklist_item_id' => $item->id,
                        'item_name' => $item->name,
                        'result' => $answer['result'],
                        'notes' => $answer['notes'] ?? null,
                    ]);

                    foreach ($photoPaths[$item->id] ?? [] as $path) {
                        FileStorage::create([
                            'file_name' => basename($path),
                            'file_path' => $path,
                            'file_type' => 'photo',
                            'file_size' => (int) ceil(Storage::disk('local')->size($path) / 1024),
                            'uploaded_by' => $request->user()->id,
                            'reference_table' => 'tank_inspection_answers',
                            'reference_id' => $answerModel->id,
                            'taken_at' => $inspectedAt,
                        ]);
                    }
                }

                return $inspection;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }

        $result = TankInspectionNotifier::notify($inspection);
        $email = $result['email'];
        $whatsapp = $result['whatsapp'];
        $message = "Pengecekan mobil tangki {$inspection->code()} berhasil dikirim dan menunggu approval.";
        $warnings = [];

        if ($email['enabled']) {
            if ($email['configured'] === 0) {
                $warnings[] = 'Email approver belum dikonfigurasi. Hubungi admin agar email approval dapat dikirim.';
            } elseif ($email['queued'] < $email['configured']) {
                $warnings[] = 'Sebagian email approval gagal dikirim. Admin dapat mengirim ulang dari Command Center.';
            }
        }

        if ($whatsapp['enabled'] && $whatsapp['configured'] > 0 && $whatsapp['queued'] < $whatsapp['configured']) {
            if (in_array('Token Fonnte belum dikonfigurasi.', $whatsapp['errors'], true)) {
                $warnings[] = 'Token Fonnte belum dikonfigurasi; notifikasi WhatsApp tidak dikirim.';
            } else {
                $warnings[] = 'Sebagian notifikasi WhatsApp gagal dikirim. Periksa konfigurasi Fonnte.';
            }
        }

        $channels = [];

        if ($email['queued'] > 0) {
            $channels[] = 'email';
        }

        if ($whatsapp['queued'] > 0) {
            $channels[] = 'WhatsApp';
        }

        $success = $message;

        if ($channels !== []) {
            $success .= ' Notifikasi '.implode(' dan ', $channels).' telah dikirim.';
        } elseif (! $email['enabled'] && ! $whatsapp['enabled']) {
            $success .= ' Notifikasi approval sedang dinonaktifkan.';
        }

        return $this->successResponse($request, $inspection, $success, $warnings);
    }

    private function successResponse(
        Request $request,
        TankInspection $inspection,
        string $success,
        array $warnings = []
    ): RedirectResponse|JsonResponse {
        $warning = $warnings !== [] ? implode(' ', $warnings) : null;

        if ($request->expectsJson()) {
            if (! $request->routeIs('member.tank-inspections.sync')) {
                session()->flash('success', $success);

                if ($warning) {
                    session()->flash('warning', $warning);
                }
            }

            return response()->json([
                'success' => true,
                'message' => $success,
                'warning' => $warning,
                'inspection' => [
                    'id' => $inspection->id,
                    'code' => $inspection->code(),
                ],
                'redirect' => route('member.tank-inspections.index'),
            ]);
        }

        $redirect = redirect()
            ->route('member.tank-inspections.index')
            ->with('success', $success);

        if ($warning) {
            $redirect->with('warning', $warning);
        }

        return $redirect;
    }

    public function show(Request $request, TankInspection $tankInspection): View
    {
        $this->authorize('view', $tankInspection);

        $tankInspection->load(['user', 'answers.photos']);

        return view('member.tank-inspections.show', compact('tankInspection'));
    }
}
