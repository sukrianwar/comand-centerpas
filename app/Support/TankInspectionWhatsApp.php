<?php

namespace App\Support;

use App\Jobs\SendWhatsAppMessage;
use App\Models\TankInspection;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class TankInspectionWhatsApp
{
    public const APPROVER_ROLES = ['Super Admin', 'Admin', 'Supervisor'];

    /**
     * Nomor WA approver: gabungan nomor env + nomor HP user aktif berwenang.
     *
     * @return array<int, string>
     */
    public static function recipients(): array
    {
        $configured = array_map(
            fn ($number) => is_string($number) ? PhoneNumber::normalize($number) : null,
            (array) config('tank_inspection.approval_wa_numbers', [])
        );

        $userPhones = User::query()
            ->where('status', 'active')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->whereHas('role', fn ($query) => $query->whereIn('role_name', self::APPROVER_ROLES))
            ->pluck('phone')
            ->map(fn ($phone) => PhoneNumber::normalize(is_string($phone) ? $phone : null))
            ->all();

        return array_values(array_unique(array_filter(
            array_merge($configured, $userPhones),
            fn ($phone) => is_string($phone) && $phone !== ''
        )));
    }

    /**
     * Susun isi pesan notifikasi WhatsApp untuk approval via email.
     */
    public static function message(TankInspection $inspection): string
    {
        $inspection->loadMissing(['user', 'answers']);

        $okCount = $inspection->answers->where('result', 'ok')->count();
        $notOkCount = $inspection->answers->where('result', 'not_ok')->count();

        $lines = [
            '*Pengecekan Mobil Tangki — Menunggu Approval*',
            '',
            'Kode: '.$inspection->code(),
            'Plat Nomor: '.$inspection->plate_number,
            'Sopir: '.$inspection->driver_name,
        ];

        if ($inspection->company) {
            $lines[] = 'Perusahaan: '.$inspection->company;
        }

        $lines[] = 'Petugas: '.($inspection->user?->name ?? '-');
        $lines[] = 'Waktu: '.($inspection->inspected_at?->format('d M Y, H:i') ?? '-').' WIB';
        $lines[] = "Checklist: {$okCount} sesuai, {$notOkCount} tidak sesuai";

        if ($inspection->notes) {
            $lines[] = 'Catatan: '.$inspection->notes;
        }

        $lines[] = '';
        $lines[] = 'Silakan lakukan approval melalui email.';

        return implode("\n", $lines);
    }

    /**
     * Antrekan notifikasi WhatsApp ke seluruh approver.
     *
     * @return array{configured: int, queued: int, errors: array<int, string>}
     */
    public static function sendApproval(TankInspection $inspection): array
    {
        $recipients = self::recipients();
        $configured = count($recipients);
        $queued = 0;
        $errors = [];

        if ($configured === 0) {
            return compact('configured', 'queued', 'errors');
        }

        $token = trim((string) config('services.fonnte.token', ''));

        if ($token === '') {
            Log::warning('Token Fonnte belum dikonfigurasi; notifikasi WhatsApp dilewati.', [
                'tank_inspection_id' => $inspection->id,
            ]);

            return [
                'configured' => $configured,
                'queued' => 0,
                'errors' => ['Token Fonnte belum dikonfigurasi.'],
            ];
        }

        $message = self::message($inspection);

        foreach ($recipients as $phone) {
            try {
                SendWhatsAppMessage::dispatch($phone, $message);
                $queued++;
            } catch (Throwable $exception) {
                $errors[] = $phone;

                Log::error('Gagal mengantrekan notifikasi WhatsApp pengecekan mobil tangki.', [
                    'tank_inspection_id' => $inspection->id,
                    'target' => $phone,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return compact('configured', 'queued', 'errors');
    }
}
