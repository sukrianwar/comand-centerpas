<?php

namespace App\Http\Controllers;

use App\Models\TankInspection;
use App\Support\TankInspectionApproval;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class TankInspectionApprovalController extends Controller
{
    public function confirm(Request $request, TankInspection $tankInspection, string $action): View
    {
        abort_unless(in_array($action, ['approve', 'reject'], true), 404);

        $email = (string) $request->query('email', '');
        abort_unless(
            TankInspectionApproval::isApproverEmail($email),
            403,
            'Email tidak terdaftar sebagai approver.'
        );

        $tankInspection->load(['user', 'answers.photos']);

        $expiresAt = $this->linkExpiry();
        $approveUrl = null;
        $rejectUrl = null;
        $answerPhotoUrls = [];

        foreach ($tankInspection->answers as $answer) {
            $answerPhotoUrls[$answer->id] = $answer->photos->values()
                ->map(fn ($photo, $index) => URL::temporarySignedRoute(
                    'media.tank-inspection-answer.signed',
                    $expiresAt,
                    [
                        'answer' => $answer->id,
                        'index' => $index,
                    ]
                ))
                ->all();
        }

        if ($tankInspection->isPending()) {
            $approveUrl = URL::temporarySignedRoute(
                'tank-inspections.approval.process',
                $expiresAt,
                [
                    'tankInspection' => $tankInspection->id,
                    'action' => 'approve',
                    'email' => $email,
                ]
            );

            $rejectUrl = URL::temporarySignedRoute(
                'tank-inspections.approval.process',
                $expiresAt,
                [
                    'tankInspection' => $tankInspection->id,
                    'action' => 'reject',
                    'email' => $email,
                ]
            );
        }

        return view('tank-inspections.approval', [
            'inspection' => $tankInspection,
            'approverEmail' => $email,
            'initialAction' => $action,
            'approveUrl' => $approveUrl,
            'rejectUrl' => $rejectUrl,
            'answerPhotoUrls' => $answerPhotoUrls,
        ]);
    }

    public function process(Request $request, TankInspection $tankInspection, string $action): RedirectResponse
    {
        abort_unless(in_array($action, ['approve', 'reject'], true), 404);

        $email = (string) $request->query('email', '');
        abort_unless(
            TankInspectionApproval::isApproverEmail($email),
            403,
            'Email tidak terdaftar sebagai approver.'
        );

        $validated = $request->validate(
            [
                'approval_notes' => $action === 'reject'
                    ? ['required', 'string', 'max:2000']
                    : ['nullable', 'string', 'max:2000'],
            ],
            [
                'approval_notes.required' => 'Alasan penolakan wajib diisi.',
                'approval_notes.max' => 'Catatan approval maksimal 2.000 karakter.',
            ]
        );

        $notes = $validated['approval_notes'] ?? null;

        $updated = DB::transaction(function () use ($tankInspection, $action, $email, $notes) {
            $fresh = TankInspection::query()
                ->whereKey($tankInspection->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $fresh->isPending()) {
                return false;
            }

            $fresh->update([
                'status' => $action === 'approve' ? 'approved' : 'rejected',
                'approval_email' => $email,
                'approval_notes' => $notes,
                'approved_at' => now(),
            ]);

            return true;
        });

        $confirmUrl = URL::temporarySignedRoute(
            'tank-inspections.approval.confirm',
            $this->linkExpiry(),
            [
                'tankInspection' => $tankInspection->id,
                'action' => $action,
                'email' => $email,
            ]
        );

        if (! $updated) {
            return redirect()
                ->to($confirmUrl)
                ->with('warning', 'Pengecekan ini sudah diproses sebelumnya.');
        }

        return redirect()
            ->to($confirmUrl)
            ->with('success', $action === 'approve'
                ? 'Pengecekan mobil tangki berhasil disetujui.'
                : 'Pengecekan mobil tangki ditolak.');
    }

    private function linkExpiry(): CarbonInterface
    {
        return now()->addHours(max((int) config('tank_inspection.approval_link_ttl_hours', 168), 1));
    }
}
