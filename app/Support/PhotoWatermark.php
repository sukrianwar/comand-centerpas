<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;

class PhotoWatermark
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * Gambar watermark lokasi + timestamp pada foto yang sudah tersimpan.
     *
     * Jika gambar tidak dapat diproses, file asli dibiarkan apa adanya agar
     * pencatatan patroli/insiden tidak gagal.
     */
    public static function apply(string $absolutePath, string $location, ?CarbonInterface $at = null): bool
    {
        if (! is_file($absolutePath)) {
            return false;
        }

        $info = @getimagesize($absolutePath);
        $mime = $info['mime'] ?? null;

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            Log::warning('PhotoWatermark: format gambar tidak didukung.', [
                'path' => $absolutePath,
                'mime' => $mime,
            ]);

            return false;
        }

        $contents = @file_get_contents($absolutePath);

        if ($contents === false || $contents === '') {
            return false;
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            Log::warning('PhotoWatermark: gagal membaca gambar.', ['path' => $absolutePath]);

            return false;
        }

        $tempPath = $absolutePath.'.wm'.bin2hex(random_bytes(4));

        try {
            if ($mime === 'image/jpeg') {
                $image = self::orientate($image, $absolutePath);
            }

            self::draw($image, $location, $at ?? now());

            $saved = match ($mime) {
                'image/jpeg' => imagejpeg($image, $tempPath, 85),
                'image/png' => imagepng($image, $tempPath, 6),
                'image/webp' => function_exists('imagewebp') && imagewebp($image, $tempPath, 85),
                default => false,
            };

            if (! $saved) {
                @unlink($tempPath);

                return false;
            }

            if (! @rename($tempPath, $absolutePath)) {
                @unlink($tempPath);

                return false;
            }

            return true;
        } finally {
            imagedestroy($image);
        }
    }

    /**
     * Perbaiki orientasi foto kamera berdasarkan tag EXIF.
     *
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private static function orientate($image, string $absolutePath)
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($absolutePath);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        return match ($orientation) {
            2 => self::flip($image, IMG_FLIP_HORIZONTAL),
            3 => self::rotate($image, 180),
            4 => self::flip($image, IMG_FLIP_VERTICAL),
            5 => self::flip(self::rotate($image, -90), IMG_FLIP_HORIZONTAL),
            6 => self::rotate($image, -90),
            7 => self::flip(self::rotate($image, -90), IMG_FLIP_VERTICAL),
            8 => self::rotate($image, 90),
            default => $image,
        };
    }

    /**
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private static function rotate($image, int $angle)
    {
        $rotated = imagerotate($image, $angle, 0);

        if ($rotated === false) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    /**
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private static function flip($image, int $mode)
    {
        imageflip($image, $mode);

        return $image;
    }

    /**
     * @param  \GdImage  $image
     */
    private static function draw($image, string $location, CarbonInterface $at): void
    {
        $width = imagesx($image);
        $height = imagesy($image);

        $fontPath = resource_path('fonts/DejaVuSans-Bold.ttf');
        $fontSize = (int) min(max(round(min($width, $height) * 0.035), 14), 40);
        $padding = (int) round($fontSize * 0.9);
        $lineHeight = (int) round($fontSize * 1.45);

        $timestamp = $at->copy()
            ->timezone(self::TIMEZONE)
            ->format('d/m/Y H:i:s').' WIB';

        $lines = self::wrapLocation($location, $width - ($padding * 2), $fontPath, $fontSize);
        $lines[] = $timestamp;

        $barHeight = ($padding * 2) + (count($lines) * $lineHeight);

        $barColor = imagecolorallocatealpha($image, 0, 0, 0, 35);
        imagefilledrectangle($image, 0, $height - $barHeight, $width, $height, $barColor);

        $textColor = imagecolorallocate($image, 255, 255, 255);
        $shadowColor = imagecolorallocatealpha($image, 0, 0, 0, 60);

        $y = $height - $barHeight + $padding + $fontSize;

        foreach ($lines as $line) {
            imagettftext($image, $fontSize, 0, $padding + 1, $y + 1, $shadowColor, $fontPath, $line);
            imagettftext($image, $fontSize, 0, $padding, $y, $textColor, $fontPath, $line);
            $y += $lineHeight;
        }
    }

    /**
     * Pecah teks lokasi menjadi maksimal dua baris sesuai lebar gambar.
     *
     * @return array<int, string>
     */
    private static function wrapLocation(string $location, int $maxWidth, string $fontPath, int $fontSize): array
    {
        $location = trim(preg_replace('/\s+/', ' ', $location) ?? '');

        if ($location === '' || $maxWidth <= 0) {
            return [];
        }

        $words = explode(' ', $location);
        $lines = [];
        $current = '';

        foreach ($words as $index => $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;

            if ($current === '' || self::textWidth($candidate, $fontPath, $fontSize) <= $maxWidth) {
                $current = $candidate;

                continue;
            }

            $lines[] = $current;

            // Baris kedua menampung sisa teks, lalu pemecahan berhenti.
            $rest = array_slice($words, $index);
            $current = implode(' ', $rest);
            break;
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        $lines = array_slice($lines, 0, 2);

        return array_map(
            fn (string $line) => self::truncate($line, $maxWidth, $fontPath, $fontSize),
            $lines
        );
    }

    private static function truncate(string $text, int $maxWidth, string $fontPath, int $fontSize): string
    {
        if (self::textWidth($text, $fontPath, $fontSize) <= $maxWidth) {
            return $text;
        }

        while ($text !== '' && self::textWidth($text.'…', $fontPath, $fontSize) > $maxWidth) {
            $text = mb_substr($text, 0, -1);
        }

        return $text.'…';
    }

    private static function textWidth(string $text, string $fontPath, int $fontSize): int
    {
        if ($text === '') {
            return 0;
        }

        $box = imagettfbbox($fontSize, 0, $fontPath, $text);

        if ($box === false) {
            return 0;
        }

        return abs($box[2] - $box[0]);
    }
}
