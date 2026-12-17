<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FonnteClient
{
    /**
     * Kirim pesan WhatsApp teks melalui API Fonnte.
     */
    public function send(string $target, string $message): bool
    {
        $token = trim((string) config('services.fonnte.token', ''));
        $target = trim($target);

        if ($token === '' || $target === '') {
            Log::warning('Fonnte: token atau nomor tujuan kosong, pesan WhatsApp dilewati.', [
                'target' => $target,
                'token_configured' => $token !== '',
            ]);

            return false;
        }

        $url = (string) config('services.fonnte.url', 'https://api.fonnte.com/send');

        try {
            $response = Http::withHeaders(['Authorization' => $token])
                ->asForm()
                ->timeout(15)
                ->post($url, [
                    'target' => $target,
                    'message' => $message,
                    'preview' => 'false',
                ]);

            $payload = $response->json();
            $success = $response->successful()
                && is_array($payload)
                && ($payload['status'] ?? false) === true;

            if (! $success) {
                Log::warning('Fonnte gagal mengirim pesan WhatsApp.', [
                    'target' => $target,
                    'http_status' => $response->status(),
                    'reason' => is_array($payload)
                        ? ($payload['reason'] ?? $payload['detail'] ?? null)
                        : null,
                ]);
            }

            return $success;
        } catch (Throwable $exception) {
            Log::error('Fonnte request error saat mengirim pesan WhatsApp.', [
                'target' => $target,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
