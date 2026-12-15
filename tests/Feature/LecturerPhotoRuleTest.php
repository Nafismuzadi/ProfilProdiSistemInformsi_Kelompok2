<?php

namespace Tests\Feature;

use App\Rules\LecturerPhoto;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LecturerPhotoRuleTest extends TestCase
{
    private function passes(File $file): bool
    {
        return Validator::make(
            ['foto' => $file],
            ['foto' => [new LecturerPhoto]],
        )->passes();
    }

    public function test_accepts_jpg(): void
    {
        $this->assertTrue($this->passes(File::image('foto.jpg', 400, 500)));
    }

    public function test_accepts_webp(): void
    {
        $this->assertTrue($this->passes(File::image('foto.webp', 400, 500)));
    }

    public function test_accepts_opaque_png(): void
    {
        $this->assertTrue($this->passes(File::image('foto.png', 400, 500)));
    }

    public function test_rejects_gif(): void
    {
        $this->assertFalse($this->passes(File::image('foto.gif', 400, 500)));
    }

    public function test_rejects_image_smaller_than_100x100(): void
    {
        $this->assertFalse($this->passes(File::image('foto.jpg', 80, 80)));
    }

    public function test_accepts_image_at_minimum_100x100(): void
    {
        $this->assertTrue($this->passes(File::image('foto.jpg', 100, 100)));
    }

    public function test_accepts_small_webp_200x200(): void
    {
        $this->assertTrue($this->passes(File::image('foto.webp', 200, 200)));
    }

    public function test_rejects_non_image_file(): void
    {
        $this->assertFalse($this->passes(File::create('dokumen.pdf', 100)));
    }

    public function test_is_opaque_png_detects_opaque_png(): void
    {
        $file = File::image('foto.png', 400, 500);

        $this->assertTrue(LecturerPhoto::isOpaquePng($file->getRealPath()));
    }

    public function test_is_opaque_png_detects_transparent_png(): void
    {
        $this->assertFalse(LecturerPhoto::isOpaquePng($this->makeTransparentPng()));
    }

    private function makeTransparentPng(): string
    {
        $image = imagecreatetruecolor(400, 500);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        $path = tempnam(sys_get_temp_dir(), 'foto').'.png';
        imagepng($image, $path);
        imagedestroy($image);

        return $path;
    }
}
