<?php

namespace App\Support;

/**
 * Potong padding transparan PNG supaya kepala dosen tidak jauh dari border atas.
 * ponytail: GD saja, tanpa dependency. Kalau butuh resize/compress, pakai Intervention.
 */
class TrimTransparentPadding
{
    /** Sisa padding atas relatif terhadap padding asli. */
    private const TOP_PADDING_RATIO = 0.35;

    public static function apply(string $absolutePath): void
    {
        if (! function_exists('imagecreatefrompng') || ! is_file($absolutePath)) {
            return;
        }

        if (strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION)) !== 'png') {
            return;
        }

        $image = @imagecreatefrompng($absolutePath);

        if (! $image) {
            return;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $bbox = self::boundingBox($image, $width, $height);

        if ($bbox === null) {
            imagedestroy($image);

            return;
        }

        [$left, $top, $right, $bottom] = $bbox;

        // Tidak ada yang perlu dipotong.
        if ($left === 0 && $top === 0 && $right === $width - 1 && $bottom === $height - 1) {
            imagedestroy($image);

            return;
        }

        $keepTop = (int) round($top * self::TOP_PADDING_RATIO);
        $newWidth = $right - $left + 1;
        $newHeight = $bottom - $top + 1 + $keepTop;

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagealphablending($canvas, true);

        imagecopy($canvas, $image, 0, $keepTop, $left, $top, $newWidth, $bottom - $top + 1);

        imagepng($canvas, $absolutePath, 6);

        imagedestroy($canvas);
        imagedestroy($image);
    }

    /**
     * @return array{0:int,1:int,2:int,3:int}|null [left, top, right, bottom]
     */
    private static function boundingBox(\GdImage $image, int $width, int $height): ?array
    {
        $left = $width;
        $top = $height;
        $right = -1;
        $bottom = -1;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7F;

                if ($alpha >= 100) {
                    continue;
                }

                if ($x < $left) {
                    $left = $x;
                }
                if ($x > $right) {
                    $right = $x;
                }
                if ($y < $top) {
                    $top = $y;
                }
                if ($y > $bottom) {
                    $bottom = $y;
                }
            }
        }

        return $right < 0 ? null : [$left, $top, $right, $bottom];
    }
}
