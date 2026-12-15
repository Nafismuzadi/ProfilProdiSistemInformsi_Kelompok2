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

    /**
     * Batas piksel aman untuk GD (~24 MP sudah makan >300 MB).
     * Di atas ini pemotongan dilewati supaya tidak OOM di hosting terbatas.
     */
    private const MAX_PIXELS = 16_000_000;

    /** Jarak sampling saat mendeteksi ada/tidaknya piksel transparan. */
    private const PROBE_STEP = 8;

    /**
     * @return bool True bila PNG memang dipotong (artinya punya area transparan).
     */
    public static function apply(string $absolutePath): bool
    {
        if (! function_exists('imagecreatefrompng') || ! is_file($absolutePath)) {
            return false;
        }

        if (strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION)) !== 'png') {
            return false;
        }

        $info = @getimagesize($absolutePath);

        if (! $info || $info[2] !== IMAGETYPE_PNG) {
            return false;
        }

        // PNG opaque tidak punya padding untuk dipotong: lewati scan penuh yang mahal.
        if (($info[0] * $info[1]) > self::MAX_PIXELS || ! self::mayHaveTransparency($absolutePath)) {
            return false;
        }

        $image = @imagecreatefrompng($absolutePath);

        if (! $image) {
            return false;
        }

        // PNG palette: imagecolorat() mengembalikan indeks palet, bukan RGBA,
        // jadi alpha tidak terbaca. Konversi dulu agar deteksi tetap benar.
        if (! imageistruecolor($image)) {
            @imagepalettetotruecolor($image);
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if (! self::hasTransparentPixel($image, $width, $height)) {
            imagedestroy($image);

            return false;
        }

        $bbox = self::boundingBox($image, $width, $height);

        if ($bbox === null) {
            imagedestroy($image);

            return true; // transparan, tapi tak ada piksel solid untuk dipertahankan
        }

        [$left, $top, $right, $bottom] = $bbox;

        // Tidak ada yang perlu dipotong.
        if ($left === 0 && $top === 0 && $right === $width - 1 && $bottom === $height - 1) {
            imagedestroy($image);

            return true;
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

        return true;
    }

    /**
     * PNG hanya mungkin transparan bila color type 4/6 (punya kanal alpha)
     * atau ada chunk tRNS. Cukup baca header chunk — jauh lebih murah dari decode penuh.
     */
    private static function mayHaveTransparency(string $absolutePath): bool
    {
        $handle = @fopen($absolutePath, 'rb');

        if (! $handle) {
            return true; // ragu-ragu: biarkan jalur normal yang memutuskan
        }

        $header = fread($handle, 26);
        fclose($handle);

        if (strlen($header) < 26 || substr($header, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return false;
        }

        $colorType = ord($header[25]);

        // 4 = grayscale+alpha, 6 = RGBA: pasti punya kanal alpha.
        if ($colorType === 4 || $colorType === 6) {
            return true;
        }

        // 0/2/3 bisa transparan lewat chunk tRNS yang muncul sebelum IDAT.
        return self::hasTrnsChunk($absolutePath);
    }

    private static function hasTrnsChunk(string $absolutePath): bool
    {
        $handle = @fopen($absolutePath, 'rb');

        if (! $handle) {
            return false;
        }

        fseek($handle, 8); // lewati signature

        while (! feof($handle)) {
            $chunkHeader = fread($handle, 8);

            if (strlen($chunkHeader) < 8) {
                break;
            }

            $type = substr($chunkHeader, 4, 4);

            if ($type === 'tRNS') {
                fclose($handle);

                return true;
            }

            if ($type === 'IDAT' || $type === 'IEND') {
                break; // metadata sudah lewat
            }

            $length = unpack('N', substr($chunkHeader, 0, 4))[1];
            fseek($handle, $length + 4, SEEK_CUR); // isi chunk + CRC
        }

        fclose($handle);

        return false;
    }

    /**
     * Sampling cepat: apakah ada piksel yang benar-benar transparan?
     * Menghindari scan penuh untuk PNG opaque yang sering diupload.
     */
    private static function hasTransparentPixel(\GdImage $image, int $width, int $height): bool
    {
        for ($y = 0; $y < $height; $y += self::PROBE_STEP) {
            for ($x = 0; $x < $width; $x += self::PROBE_STEP) {
                if (((imagecolorat($image, $x, $y) >> 24) & 0x7F) >= 100) {
                    return true;
                }
            }
        }

        return false;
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
