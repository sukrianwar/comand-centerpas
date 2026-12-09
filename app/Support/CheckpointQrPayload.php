<?php

namespace App\Support;

use App\Models\Checkpoint;

/**
 * Format payload QR perimeter:
 *   PRM1.<checkpoint_id>.<barcode>.<hmac>
 *
 * Tanda tangan HMAC-SHA256 memungkinkan validasi QR secara offline di
 * perangkat petugas. Barcode lama (plain) tetap diterima online selama
 * masa transisi sampai seluruh label dicetak ulang.
 */
class CheckpointQrPayload
{
    public const PREFIX = 'PRM1';

    public static function make(Checkpoint $checkpoint): string
    {
        $payload = self::PREFIX.'.'.$checkpoint->id.'.'.$checkpoint->barcode;

        return $payload.'.'.self::sign($payload);
    }

    /**
     * @return array{checkpoint_id: int|null, barcode: string, signed: bool}|null
     */
    public static function parse(?string $value): ?array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        // Label lama: barcode polos.
        if (! str_starts_with($value, self::PREFIX.'.')) {
            return [
                'checkpoint_id' => null,
                'barcode' => strtoupper($value),
                'signed' => false,
            ];
        }

        $parts = explode('.', $value);

        if (count($parts) !== 4) {
            return null;
        }

        [$prefix, $checkpointId, $barcode, $signature] = $parts;

        if ($prefix !== self::PREFIX || ! ctype_digit($checkpointId) || $barcode === '' || $signature === '') {
            return null;
        }

        $expected = self::sign($prefix.'.'.$checkpointId.'.'.$barcode);

        if (! hash_equals($expected, $signature)) {
            return null;
        }

        return [
            'checkpoint_id' => (int) $checkpointId,
            'barcode' => strtoupper($barcode),
            'signed' => true,
        ];
    }

    public static function sign(string $payload): string
    {
        $hash = hash_hmac('sha256', $payload, self::secret(), true);

        return rtrim(strtr(base64_encode($hash), '+/', '-_'), '=');
    }

    /**
     * Secret untuk verifikasi offline di perangkat (dikirim lewat bootstrap
     * terautentikasi). Catatan: secret ini dapat diekstrak dari perangkat.
     */
    public static function secretForClient(): string
    {
        return self::secret();
    }

    private static function secret(): string
    {
        $secret = config('patrol.qr_secret') ?: config('app.key');

        return is_string($secret) && $secret !== '' ? $secret : 'sentinel-guard-qr';
    }
}
