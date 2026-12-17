<?php

namespace App\Http\Controllers;

use App\Exports\TankInspectionExport;
use App\Models\TankInspection;
use App\Models\TankInspectionSetting;
use App\Support\TankInspectionNotifier;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TankInspectionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', TankInspection::class);

        $inspections = $this->filteredQuery($request)
            ->paginate(10)
            ->withQueryString();

        $inspectionsJson = $inspections->getCollection()->map(function (TankInspection $inspection) {
            return [
                'id' => $inspection->id,
                'code' => $inspection->code(),
                'plate_number' => $inspection->plate_number,
                'driver_name' => $inspection->driver_name,
                'company' => $inspection->company ?: '-',
                'notes' => $inspection->notes,
                'status' => $inspection->status,
                'status_label' => TankInspection::STATUSES[$inspection->status] ?? $inspection->status,
                'status_class' => $this->statusClass($inspection->status),
                'inspector' => $inspection->user?->name ?? '-',
                'inspected_at' => $inspection->inspected_at?->format('d M Y, H:i').' WIB',
                'approval_email' => $inspection->approval_email,
                'approval_notes' => $inspection->approval_notes,
                'approved_at' => $inspection->approved_at?->format('d M Y, H:i').' WIB',
                'answers' => $inspection->answers->map(fn ($answer) => [
                    'item_name' => $answer->item_name,
                    'result' => $answer->result,
                    'result_label' => TankInspection::RESULTS[$answer->result] ?? $answer->result,
                    'result_class' => $answer->result === 'ok'
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : 'bg-red-50 text-red-700 border-red-200',
                    'notes' => $answer->notes,
                    'photo_urls' => $answer->photos->values()
                        ->map(fn ($photo, $index) => route('media.tank-inspection-answer', [$answer, $index]))
                        ->all(),
                ])->values()->all(),
                'resend_url' => route('tank-inspections.resend-approval', $inspection),
                'can_resend' => $inspection->isPending(),
            ];
        })->values()->all();

        return view('tank-inspections.index', [
            'inspections' => $inspections,
            'inspectionsJson' => $inspectionsJson,
            'settings' => TankInspectionSetting::current(),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->authorize('export', TankInspection::class);

        $inspections = $this->filteredQuery($request)->get();

        return Excel::download(
            new TankInspectionExport($inspections),
            'laporan-pengecekan-tangki_'.now()->format('Ymd_His').'.xlsx'
        );
    }

    public function resendApproval(TankInspection $tankInspection): RedirectResponse
    {
        $this->authorize('resendApproval', TankInspection::class);

        if (! $tankInspection->isPending()) {
            return redirect()
                ->route('tank-inspections.index')
                ->with('error', 'Pengecekan ini sudah diproses, notifikasi approval tidak dapat dikirim ulang.');
        }

        $result = TankInspectionNotifier::notify($tankInspection);
        $email = $result['email'];
        $whatsapp = $result['whatsapp'];
        $emailEnabled = $email['enabled'];
        $whatsappEnabled = $whatsapp['enabled'];

        if (! $emailEnabled && ! $whatsappEnabled) {
            return redirect()
                ->route('tank-inspections.index')
                ->with('error', 'Notifikasi email dan WhatsApp sedang dinonaktifkan. Aktifkan salah satu terlebih dahulu.');
        }

        $emailConfigured = $emailEnabled ? $email['configured'] : 0;
        $whatsappConfigured = $whatsappEnabled ? $whatsapp['configured'] : 0;

        if ($emailConfigured === 0 && $whatsappConfigured === 0) {
            $message = match (true) {
                $emailEnabled && ! $whatsappEnabled => 'Email approver belum dikonfigurasi. Atur TANK_INSPECTION_APPROVAL_EMAILS terlebih dahulu.',
                ! $emailEnabled && $whatsappEnabled => 'Nomor WhatsApp approver belum dikonfigurasi. Atur TANK_INSPECTION_APPROVAL_WA_NUMBERS terlebih dahulu.',
                default => 'Email approver dan nomor WhatsApp approver belum dikonfigurasi. Atur TANK_INSPECTION_APPROVAL_EMAILS atau TANK_INSPECTION_APPROVAL_WA_NUMBERS terlebih dahulu.',
            };

            return redirect()
                ->route('tank-inspections.index')
                ->with('error', $message);
        }

        $warnings = [];

        if ($emailEnabled && $emailConfigured > 0 && $email['queued'] < $email['configured']) {
            $warnings[] = 'Sebagian email approval gagal dikirim. Periksa konfigurasi email.';
        }

        if ($whatsappEnabled && $whatsappConfigured > 0 && $whatsapp['queued'] < $whatsapp['configured']) {
            if (in_array('Token Fonnte belum dikonfigurasi.', $whatsapp['errors'], true)) {
                $warnings[] = 'Token Fonnte belum dikonfigurasi; notifikasi WhatsApp tidak dikirim.';
            } else {
                $warnings[] = 'Notifikasi WhatsApp gagal dikirim. Periksa konfigurasi Fonnte.';
            }
        }

        if ($warnings !== []) {
            return redirect()
                ->route('tank-inspections.index')
                ->with('warning', implode(' ', $warnings));
        }

        $channels = [];

        if ($email['queued'] > 0) {
            $channels[] = 'email';
        }

        if ($whatsapp['queued'] > 0) {
            $channels[] = 'WhatsApp';
        }

        return redirect()
            ->route('tank-inspections.index')
            ->with('success', "Approval untuk {$tankInspection->code()} berhasil dikirim ulang".($channels !== [] ? ' via '.implode(' & ', $channels) : '').'.');
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = TankInspection::query()
            ->with(['user', 'answers.photos'])
            ->orderByDesc('inspected_at')
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                    ->orWhere('driver_name', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status') && array_key_exists($request->status, TankInspection::STATUSES)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date)) {
            try {
                $date = Carbon::createFromFormat('Y-m-d', (string) $request->date)->toDateString();
                $query->whereDate('inspected_at', $date);
            } catch (\Throwable) {
                // Abaikan filter tanggal yang tidak valid.
            }
        }

        return $query;
    }

    private function statusClass(string $status): string
    {
        return match ($status) {
            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rejected' => 'bg-red-50 text-red-700 border-red-200',
            default => 'bg-amber-50 text-amber-700 border-amber-200',
        };
    }
}
