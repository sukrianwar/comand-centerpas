<?php

namespace App\Mail;

use App\Models\TankInspection;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

class TankInspectionApprovalMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly TankInspection $inspection,
        public readonly string $recipientEmail,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Approval Pengecekan Mobil Tangki '.$this->inspection->code().' — '.$this->inspection->plate_number,
        );
    }

    public function content(): Content
    {
        $expiresAt = now()->addHours(max((int) config('tank_inspection.approval_link_ttl_hours', 168), 1));
        $inspection = $this->inspection->loadMissing(['user', 'answers.photos']);

        $answerPhotoUrls = [];

        foreach ($inspection->answers as $answer) {
            $firstPhoto = $answer->photos->first();

            if ($firstPhoto) {
                $answerPhotoUrls[$answer->id] = URL::temporarySignedRoute(
                    'media.tank-inspection-answer.signed',
                    $expiresAt,
                    [
                        'answer' => $answer->id,
                        'index' => 0,
                    ]
                );
            }
        }

        return new Content(
            view: 'emails.tank-inspection-approval',
            with: [
                'inspection' => $inspection,
                'answerPhotoUrls' => $answerPhotoUrls,
                'approverEmail' => $this->recipientEmail,
                'approveUrl' => URL::temporarySignedRoute(
                    'tank-inspections.approval.confirm',
                    $expiresAt,
                    [
                        'tankInspection' => $this->inspection->id,
                        'action' => 'approve',
                        'email' => $this->recipientEmail,
                    ]
                ),
                'rejectUrl' => URL::temporarySignedRoute(
                    'tank-inspections.approval.confirm',
                    $expiresAt,
                    [
                        'tankInspection' => $this->inspection->id,
                        'action' => 'reject',
                        'email' => $this->recipientEmail,
                    ]
                ),
                'expiresAt' => $expiresAt,
            ],
        );
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Gagal mengirim email approval pengecekan mobil tangki.', [
            'tank_inspection_id' => $this->inspection->id,
            'email' => $this->recipientEmail,
            'error' => $exception?->getMessage(),
        ]);
    }
}
