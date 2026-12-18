<?php

namespace Tests\Unit;

use App\Exceptions\InvalidImageUploadException;
use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class ImageUploadServiceTest extends TestCase
{
    public function test_it_downscales_and_compresses_oversized_images_to_webp_without_upscaling_small_images(): void
    {
        Storage::fake('local');
        $service = app(ImageUploadService::class);

        // Large noisy PNG (2400x1800) to guarantee measurable compression savings
        $largePngBytes = $this->makeNoisyPngBytes(2400, 1800);
        $largeUpload = UploadedFile::fake()->createWithContent('receipt.png', $largePngBytes);

        $receiptPath = $service->store($largeUpload, 'payment-proofs', ImageUploadService::PRESET_RECEIPT);

        $this->assertStringStartsWith('payment-proofs/', $receiptPath);
        $this->assertStringEndsWith('.webp', $receiptPath);
        Storage::disk('local')->assertExists($receiptPath);

        $storedReceiptBytes = Storage::disk('local')->get($receiptPath);
        $info = getimagesizefromstring($storedReceiptBytes);
        $this->assertIsArray($info);
        $this->assertSame(1600, $info[0]);
        $this->assertSame(1200, $info[1]);
        $this->assertSame(IMAGETYPE_WEBP, $info[2]);
        $this->assertLessThan(strlen($largePngBytes), strlen($storedReceiptBytes));

        // QR preset caps at 1000px
        $largeQr = UploadedFile::fake()->image('qr.png', 1800, 1800);
        $qrPath = $service->store($largeQr, 'payment-qrs', ImageUploadService::PRESET_QR);
        $qrInfo = getimagesizefromstring(Storage::disk('local')->get($qrPath));
        $this->assertSame(1000, $qrInfo[0]);
        $this->assertSame(1000, $qrInfo[1]);

        // Small image must NOT be upscaled
        $smallPhoto = UploadedFile::fake()->image('small.jpg', 420, 300);
        $smallPath = $service->store($smallPhoto, 'showroom-photos', ImageUploadService::PRESET_PHOTO);
        $smallInfo = getimagesizefromstring(Storage::disk('local')->get($smallPath));
        $this->assertSame(420, $smallInfo[0]);
        $this->assertSame(300, $smallInfo[1]);
    }

    public function test_it_auto_orients_jpeg_from_exif_and_strips_all_exif_metadata(): void
    {
        Storage::fake('local');
        $service = app(ImageUploadService::class);

        $jpegWithExif = $this->makeJpegWithExifOrientationAndCameraMake(600, 300, 6, 'SecretCameraGPS');
        $this->assertStringContainsString('SecretCameraGPS', $jpegWithExif);

        $upload = UploadedFile::fake()->createWithContent('mobile-photo.jpg', $jpegWithExif);
        $storedPath = $service->store($upload, 'payment-proofs', ImageUploadService::PRESET_RECEIPT);

        $storedBytes = Storage::disk('local')->get($storedPath);
        $info = getimagesizefromstring($storedBytes);

        // Orientation=6 rotates 600x300 (90 deg CW) into 300x600
        $this->assertIsArray($info);
        $this->assertSame(300, $info[0]);
        $this->assertSame(600, $info[1]);

        // All EXIF metadata must be completely stripped
        $this->assertStringNotContainsString('SecretCameraGPS', $storedBytes);
        $this->assertStringNotContainsString('Exif', $storedBytes);
    }

    public function test_it_handles_palette_and_transparent_pngs_and_supports_jpeg_and_png_fallbacks(): void
    {
        Storage::fake('local');

        // 8-bit indexed/palette PNG with transparency
        $palettePngBytes = $this->makePaletteTransparentPngBytes(300, 200);
        $paletteUpload = UploadedFile::fake()->createWithContent('indexed.png', $palettePngBytes);

        $service = app(ImageUploadService::class);
        $webpPath = $service->store($paletteUpload, 'payment-proofs', ImageUploadService::PRESET_RECEIPT);
        $webpInfo = getimagesizefromstring(Storage::disk('local')->get($webpPath));
        $this->assertSame(IMAGETYPE_WEBP, $webpInfo[2]);
        $this->assertSame(300, $webpInfo[0]);
        $this->assertSame(200, $webpInfo[1]);

        // Force fallback path (no WebP support): receipt -> jpg (white background), qr -> png
        $fallbackService = new class extends ImageUploadService
        {
            protected function supportsWebp(): bool
            {
                return false;
            }
        };

        $receiptFallbackPath = $fallbackService->store(
            UploadedFile::fake()->createWithContent('alpha-receipt.png', $palettePngBytes),
            'payment-proofs',
            ImageUploadService::PRESET_RECEIPT,
        );
        $this->assertStringEndsWith('.jpg', $receiptFallbackPath);
        $jpgBytes = Storage::disk('local')->get($receiptFallbackPath);
        $jpgImg = imagecreatefromstring($jpgBytes);
        $this->assertNotFalse($jpgImg);
        // Corner pixel was fully transparent -> must be flattened to near-white, never black
        $rgb = imagecolorat($jpgImg, 1, 1);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        $this->assertGreaterThan(240, $r);
        $this->assertGreaterThan(240, $g);
        $this->assertGreaterThan(240, $b);

        $qrFallbackPath = $fallbackService->store(
            UploadedFile::fake()->createWithContent('qr.png', $palettePngBytes),
            'payment-qrs',
            ImageUploadService::PRESET_QR,
        );
        $this->assertStringEndsWith('.png', $qrFallbackPath);
        $pngInfo = getimagesizefromstring(Storage::disk('local')->get($qrFallbackPath));
        $this->assertSame(IMAGETYPE_PNG, $pngInfo[2]);
    }

    public function test_it_rejects_decompression_bombs_before_pixel_decoding(): void
    {
        Storage::fake('local');
        $service = app(ImageUploadService::class);

        // Minimal PNG header claiming 10000x10000 (exceeds 8000px dimension cap)
        $hugeDimensionPng = $this->makeFakePngHeaderBytes(10_000, 10_000);
        $uploadHuge = UploadedFile::fake()->createWithContent('bomb-dim.png', $hugeDimensionPng);

        try {
            $service->store($uploadHuge, 'payment-proofs');
            $this->fail('Expected InvalidImageUploadException for oversized dimensions.');
        } catch (InvalidImageUploadException $e) {
            $this->assertStringContainsString('8000', $e->getMessage());
        }

        // Minimal PNG header claiming 6000x5000 (within 8000px/side, but 30MP > 25MP limit)
        $hugePixelsPng = $this->makeFakePngHeaderBytes(6_000, 5_000);
        $uploadPixels = UploadedFile::fake()->createWithContent('bomb-mp.png', $hugePixelsPng);

        try {
            $service->store($uploadPixels, 'payment-proofs');
            $this->fail('Expected InvalidImageUploadException for oversized pixel count.');
        } catch (InvalidImageUploadException $e) {
            $this->assertStringContainsString('25 megapixels', $e->getMessage());
        }

        $this->assertEmpty(Storage::disk('local')->allFiles('payment-proofs'));
    }

    public function test_it_rejects_invalid_corrupt_and_unsupported_files(): void
    {
        Storage::fake('local');
        $service = app(ImageUploadService::class);

        // Plain text / PHP script disguised as .jpg
        $fakePhp = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo "owned"; ?>');
        try {
            $service->store($fakePhp, 'payment-proofs');
            $this->fail('Expected InvalidImageUploadException for disguised text payload.');
        } catch (InvalidImageUploadException) {
            $this->assertTrue(true);
        }

        // Unsupported GIF format
        $gif = imagecreatetruecolor(40, 40);
        ob_start();
        imagegif($gif);
        $gifBytes = (string) ob_get_clean();
        $gifUpload = UploadedFile::fake()->createWithContent('anim.gif', $gifBytes);

        try {
            $service->store($gifUpload, 'payment-proofs');
            $this->fail('Expected InvalidImageUploadException for GIF upload.');
        } catch (InvalidImageUploadException $e) {
            $this->assertStringContainsString('JPG, PNG, and WebP', $e->getMessage());
        }

        // Explicit custom disk targeting works
        Storage::fake('public');
        $valid = UploadedFile::fake()->image('cover.jpg', 800, 600);
        $publicPath = $service->store($valid, 'covers', ImageUploadService::PRESET_PHOTO, 'public');
        Storage::disk('public')->assertExists($publicPath);
        Storage::disk('local')->assertMissing($publicPath);

        $this->assertEmpty(Storage::disk('local')->allFiles('payment-proofs'));
    }

    public function test_it_rejects_invalid_preset_or_traversal_directory(): void
    {
        Storage::fake('local');
        $service = app(ImageUploadService::class);
        $file = UploadedFile::fake()->image('test.jpg', 200, 200);

        $this->expectException(InvalidArgumentException::class);
        $service->store($file, '../etc', ImageUploadService::PRESET_RECEIPT);
    }

    private function makeNoisyPngBytes(int $width, int $height): string
    {
        $img = imagecreatetruecolor($width, $height);
        for ($y = 0; $y < $height; $y += 8) {
            $color = imagecolorallocate($img, ($y * 7) % 255, ($y * 13) % 255, ($y * 29) % 255);
            imagefilledrectangle($img, 0, $y, $width - 1, min($height - 1, $y + 7), $color);
        }

        ob_start();
        imagepng($img, null, 1);

        return (string) ob_get_clean();
    }

    private function makePaletteTransparentPngBytes(int $width, int $height): string
    {
        $img = imagecreate($width, $height);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagecolortransparent($img, $transparent);
        imagefilledrectangle($img, 0, 0, $width - 1, $height - 1, $transparent);
        $blue = imagecolorallocate($img, 40, 80, 200);
        imagefilledrectangle($img, 50, 50, $width - 50, $height - 50, $blue);

        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    /**
     * Craft a valid JPEG containing an EXIF APP1 segment with Orientation & Make tags.
     */
    private function makeJpegWithExifOrientationAndCameraMake(int $width, int $height, int $orientation, string $make): string
    {
        $img = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($img, 240, 245, 255);
        $accent = imagecolorallocate($img, 30, 64, 175);
        imagefilledrectangle($img, 0, 0, $width - 1, $height - 1, $bg);
        imagefilledrectangle($img, 20, 20, 120, 80, $accent);

        ob_start();
        imagejpeg($img, null, 90);
        $jpeg = (string) ob_get_clean();

        // Build minimal little-endian TIFF/EXIF APP1 payload with 2 IFD0 entries: Make (0x010F) & Orientation (0x0112)
        $makeAscii = $make."\0";
        $makeLen = strlen($makeAscii);
        $ifdOffset = 8; // immediately after TIFF header
        $numEntries = 2;
        $dataOffset = $ifdOffset + 2 + ($numEntries * 12) + 4; // offset where Make string starts

        $tiff = 'II'
            .pack('v', 42)
            .pack('V', $ifdOffset)
            .pack('v', $numEntries)
            // Tag 0x010F (Make), ASCII (2), count, offset
            .pack('vvVV', 0x010F, 2, $makeLen, $dataOffset)
            // Tag 0x0112 (Orientation), SHORT (3), count=1, value
            .pack('vvVvv', 0x0112, 3, 1, $orientation, 0)
            // Next IFD offset = 0
            .pack('V', 0)
            .$makeAscii;

        $app1Body = "Exif\0\0".$tiff;
        $app1Segment = "\xFF\xE1".pack('n', strlen($app1Body) + 2).$app1Body;

        // Insert APP1 right after SOI marker (\xFF\xD8)
        return substr($jpeg, 0, 2).$app1Segment.substr($jpeg, 2);
    }

    /**
     * Build a tiny valid PNG signature + IHDR chunk declaring arbitrary dimensions without allocating pixels.
     */
    private function makeFakePngHeaderBytes(int $width, int $height): string
    {
        $ihdrData = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        $ihdrCrc = pack('N', crc32('IHDR'.$ihdrData));

        return "\x89PNG\r\n\x1a\n"
            .pack('N', strlen($ihdrData))
            .'IHDR'
            .$ihdrData
            .$ihdrCrc;
    }
}
