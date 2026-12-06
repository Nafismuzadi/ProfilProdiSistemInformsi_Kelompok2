<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Foto dosen: PNG, JPG/JPEG, atau WebP. Background transparan opsional.
 * ponytail: cek alpha sampling 1/16 piksel — cukup untuk mendeteksi PNG opaque,
 * naikkan presisi kalau ada false-positive.
 */
class LecturerPhoto implements ValidationRule
{
    private const MIN_WIDTH = 200;

    private const MIN_HEIGHT = 200;

    /**
     * @var array<int, string>
     */
    private const ALLOWED_TYPES = [
        IMAGETYPE_PNG => 'PNG',
        IMAGETYPE_JPEG => 'JPG',
        IMAGETYPE_WEBP => 'WebP',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $path = $value instanceof UploadedFile ? $value->getRealPath() : null;

        if (! $path || ! is_file($path)) {
            return; // biarkan rule lain yang menangani file hilang
        }

        $info = @getimagesize($path);

        if (! $info || ! array_key_exists($info[2], self::ALLOWED_TYPES)) {
            $fail('Foto harus berupa PNG, JPG, atau WebP.');

            return;
        }

        if ($info[0] < self::MIN_WIDTH || $info[1] < self::MIN_HEIGHT) {
            $fail('Ukuran foto minimal 200x200 piksel.');
        }
    }

    /**
     * True bila file PNG tidak punya satu pun piksel transparan.
     * Dipakai untuk memberi peringatan non-blocking setelah upload.
     */
    public static function isOpaquePng(string $absolutePath): bool
    {
        if (! is_file($absolutePath) || ! function_exists('imagecreatefrompng')) {
            return false;
        }

        $info = @getimagesize($absolutePath);

        if (! $info || $info[2] !== IMAGETYPE_PNG) {
            return false;
        }

        $image = @imagecreatefrompng($absolutePath);

        if (! $image) {
            return false;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $transparent = false;

        for ($y = 0; $y < $height && ! $transparent; $y += 16) {
            for ($x = 0; $x < $width; $x += 16) {
                $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7F;

                if ($alpha > 0) {
                    $transparent = true;
                    break;
                }
            }
        }

        imagedestroy($image);

        return ! $transparent;
    }
}
