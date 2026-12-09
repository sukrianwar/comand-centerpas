<?php

namespace App\Support;

use App\Models\Area;
use App\Models\Checkpoint;

class CheckpointBarcode
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function generate(): string
    {
        do {
            $suffix = '';

            for ($index = 0; $index < 10; $index++) {
                $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }

            $barcode = 'PRM-'.$suffix;
        } while (Checkpoint::withTrashed()->where('barcode', $barcode)->exists());

        return $barcode;
    }

    /**
     * Pastikan seluruh checkpoint pada area perimeter punya barcode.
     */
    public static function ensureForArea(Area $area): void
    {
        if (! $area->isPerimeter()) {
            return;
        }

        $area->checkpoints()
            ->whereNull('barcode')
            ->get()
            ->each(fn (Checkpoint $checkpoint) => $checkpoint->update([
                'barcode' => self::generate(),
            ]));
    }

    public static function assign(Checkpoint $checkpoint): string
    {
        $barcode = self::generate();
        $checkpoint->update(['barcode' => $barcode]);

        return $barcode;
    }
}
