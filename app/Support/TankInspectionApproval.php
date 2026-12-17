<?php

namespace App\Support;

use App\Mail\TankInspectionApprovalMail;
use App\Models\TankInspection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TankInspectionApproval
{
    /**
     * Daftar email approver yang valid dari config.
     *
     * @return array<int, string>
     */
    public static function recipients(): array
    {
        return array_values(array_filter(
            (array) config('tank_inspection.approval_emails', []),
            fn ($email) => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)
        ));
    }

    public static function isApproverEmail(?string $email): bool
    {
        if (! is_string($email) || trim($email) === '') {
            return false;
        }

        $normalized = array_map(fn (string $item) => strtolower(trim($item)), self::recipients());

        return in_array(strtolower(trim($email)), $normalized, true);
    }

    /**
     * Kirim email approval ke seluruh approver terkonfigurasi.
     *
     * @return array{configured: int, queued: int, errors: array<int, string>}
     */
    public static function send(TankInspection $inspection): array
    {
        $recipients = self::recipients();
        $queued = 0;
        $errors = [];

        foreach ($recipients as $email) {
            try {
                Mail::to($email)->queue(new TankInspectionApprovalMail($inspection, $email));
                $queued++;
            } catch (Throwable $exception) {
                $errors[] = $email;

                Log::error('Gagal mengantrekan email approval pengecekan mobil tangki.', [
                    'tank_inspection_id' => $inspection->id,
                    'email' => $email,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return [
            'configured' => count($recipients),
            'queued' => $queued,
            'errors' => $errors,
        ];
    }
}
