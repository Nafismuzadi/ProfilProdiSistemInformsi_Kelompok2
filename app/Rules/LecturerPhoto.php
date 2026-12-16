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
    private const MIN_WIDTH = 100;

    private const MIN_HEIGHT = 100;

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

        $extension = $value instanceof UploadedFile
            ? strtolower($value->getClientOriginalExtension())
            : '';

        if (in_array($extension, ['heic', 'heif'], true)) {
            $fail('Foto HEIC gagal dikonversi otomatis. Coba unggah ulang, atau ubah ke JPG/PNG.');

            return;
        }

        $info = @getimagesize($path);

        if (! $info) {
            $fail('File foto tidak dapat dibaca atau rusak. Coba simpan ulang sebagai JPG/PNG.');

            return;
        }

        if (! array_key_exists($info[2], self::ALLOWED_TYPES)) {
            $fail('Format foto tidak didukung. Gunakan PNG, JPG, atau WebP.');

            return;
        }

        if ($info[0] < self::MIN_WIDTH || $info[1] < self::MIN_HEIGHT) {
            $fail("Ukuran foto terlalu kecil ({$info[0]}×{$info[1]} piksel). Minimal 100×100 piksel.");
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
