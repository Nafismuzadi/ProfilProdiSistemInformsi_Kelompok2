<?php

namespace Tests\Feature;

use App\Support\TrimTransparentPadding;
use Tests\TestCase;

class TrimTransparentPaddingTest extends TestCase
{
    /**
     * @var array<int, string>
     */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    private function tempPath(string $suffix): string
    {
        $path = tempnam(sys_get_temp_dir(), 'trim').$suffix;
        $this->tempFiles[] = $path;

        return $path;
    }

    private function savePng(\GdImage $image): string
    {
        $path = $this->tempPath('.png');
        imagepng($image, $path);
        imagedestroy($image);

        return $path;
    }

    public function test_trims_transparent_rgba_padding(): void
    {
        $image = imagecreatetruecolor(600, 800);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagealphablending($image, true);
        imagefilledellipse($image, 300, 400, 200, 200, imagecolorallocatealpha($image, 200, 50, 50, 0));

        $path = $this->savePng($image);

        $this->assertTrue(TrimTransparentPadding::apply($path));

        $info = getimagesize($path);
        $this->assertLessThan(600, $info[0]);
        $this->assertLessThan(800, $info[1]);
    }

    public function test_trims_palette_png_with_transparency(): void
    {
        $image = imagecreate(600, 800);
        $background = imagecolorallocate($image, 0, 0, 0);
        imagecolortransparent($image, $background);
        imagefill($image, 0, 0, $background);
        imagefilledellipse($image, 300, 400, 200, 200, imagecolorallocate($image, 255, 0, 0));

        $path = $this->savePng($image);

        $this->assertTrue(TrimTransparentPadding::apply($path));

        $info = getimagesize($path);
        $this->assertLessThan(600, $info[0]);
    }

    public function test_leaves_opaque_png_untouched(): void
    {
        $image = imagecreatetruecolor(600, 800);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 50, 50));

        $path = $this->savePng($image);
        $before = md5_file($path);

        $this->assertFalse(TrimTransparentPadding::apply($path));

        $this->assertSame($before, md5_file($path));
    }

    public function test_ignores_non_png_file(): void
    {
        $path = $this->tempPath('.jpg');

        $image = imagecreatetruecolor(600, 800);
        imagefill($image, 0, 0, imagecolorallocate($image, 10, 20, 30));
        imagejpeg($image, $path);
        imagedestroy($image);

        $before = md5_file($path);

        TrimTransparentPadding::apply($path);

        $this->assertSame($before, md5_file($path));
    }

    public function test_ignores_missing_file(): void
    {
        TrimTransparentPadding::apply(sys_get_temp_dir().DIRECTORY_SEPARATOR.'tidak-ada-'.uniqid().'.png');

        $this->assertTrue(true);
    }
}
