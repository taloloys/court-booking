<?php

namespace App\Services;

use App\Exceptions\InvalidImageUploadException;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ImageUploadService
{
    public const PRESET_RECEIPT = 'receipt';

    public const PRESET_PHOTO = 'photo';

    public const PRESET_QR = 'qr';

    public const MAX_RAW_BYTES = 5_242_880; // 5 MiB

    public const MAX_SOURCE_DIMENSION = 8_000;

    public const MAX_SOURCE_PIXELS = 25_000_000; // 25 MP (~100 MB RGBA cap)

    /**
     * @var array<string, array{max_dimension: int, webp_quality: int, jpeg_quality: int, fallback: 'jpeg'|'png'}>
     */
    private const PRESETS = [
        self::PRESET_RECEIPT => [
            'max_dimension' => 1600,
            'webp_quality' => 80,
            'jpeg_quality' => 82,
            'fallback' => 'jpeg',
        ],
        self::PRESET_PHOTO => [
            'max_dimension' => 1600,
            'webp_quality' => 78,
            'jpeg_quality' => 80,
            'fallback' => 'jpeg',
        ],
        self::PRESET_QR => [
            'max_dimension' => 1000,
            'webp_quality' => 90,
            'jpeg_quality' => 92,
            'fallback' => 'png',
        ],
    ];

    /**
     * Validate, EXIF-orient, downscale, strip metadata, re-encode, and persist an uploaded image.
     *
     * @throws InvalidArgumentException
     * @throws InvalidImageUploadException
     */
    public function store(
        UploadedFile $file,
        string $directory,
        string $preset = self::PRESET_RECEIPT,
        ?string $disk = null,
    ): string {
        $config = $this->resolvePreset($preset);
        $cleanDirectory = $this->normalizeDirectory($directory);

        if (! extension_loaded('gd')) {
            throw new InvalidImageUploadException('Image processing is temporarily unavailable. Please try again later.');
        }

        $rawBytes = $this->readUploadedBytes($file);
        $imageInfo = $this->inspectAndGuardSourceImage($rawBytes);

        $source = @imagecreatefromstring($rawBytes);
        if (! $source instanceof GdImage) {
            throw new InvalidImageUploadException('Uploaded file could not be decoded as a valid image.');
        }

        if (! imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }

        imagealphablending($source, false);
        imagesavealpha($source, true);

        if ($imageInfo['type'] === IMAGETYPE_JPEG) {
            $source = $this->applyExifOrientation($source, $rawBytes);
        }

        $canvas = $this->downscaleIfNeeded($source, $config['max_dimension']);
        unset($source);

        [$encodedBytes, $extension] = $this->encodeImage($canvas, $config);
        unset($canvas);

        $path = $cleanDirectory.'/'.Str::uuid()->toString().'.'.$extension;
        $stored = Storage::disk($disk)->put($path, $encodedBytes);

        if (! $stored) {
            throw new InvalidImageUploadException('Unable to save the processed image right now. Please try again.');
        }

        return $path;
    }

    /**
     * @return array{max_dimension: int, webp_quality: int, jpeg_quality: int, fallback: 'jpeg'|'png'}
     */
    private function resolvePreset(string $preset): array
    {
        if (! isset(self::PRESETS[$preset])) {
            throw new InvalidArgumentException("Unsupported image upload preset: {$preset}");
        }

        return self::PRESETS[$preset];
    }

    private function normalizeDirectory(string $directory): string
    {
        $clean = trim(str_replace('\\', '/', $directory), '/');

        if ($clean === '' || str_contains($clean, '..')) {
            throw new InvalidArgumentException('Invalid storage directory.');
        }

        return $clean;
    }

    private function readUploadedBytes(UploadedFile $file): string
    {
        try {
            $rawBytes = $file->get();
        } catch (\Throwable) {
            $rawBytes = false;
        }

        if (! is_string($rawBytes) || $rawBytes === '') {
            $realPath = $file->getRealPath();
            if (is_string($realPath) && $realPath !== '' && is_readable($realPath)) {
                $rawBytes = @file_get_contents($realPath);
            }
        }

        if (! is_string($rawBytes) || $rawBytes === '') {
            throw new InvalidImageUploadException('Uploaded image file is empty or unreadable.');
        }

        if (strlen($rawBytes) > self::MAX_RAW_BYTES) {
            throw new InvalidImageUploadException('Image file exceeds the maximum allowed size of 5 MB.');
        }

        return $rawBytes;
    }

    /**
     * Inspect headers before pixel decoding to block corrupted files, unsupported formats, and decompression bombs.
     *
     * @return array{width: int, height: int, type: int}
     */
    private function inspectAndGuardSourceImage(string $rawBytes): array
    {
        $info = @getimagesizefromstring($rawBytes);
        if (! is_array($info) || count($info) < 3) {
            throw new InvalidImageUploadException('Uploaded file must be a valid JPG, PNG, or WebP image.');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        $type = (int) $info[2];

        if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new InvalidImageUploadException('Only JPG, PNG, and WebP images are supported.');
        }

        if ($width <= 0 || $height <= 0) {
            throw new InvalidImageUploadException('Uploaded image has invalid dimensions.');
        }

        if ($width > self::MAX_SOURCE_DIMENSION || $height > self::MAX_SOURCE_DIMENSION) {
            throw new InvalidImageUploadException('Image dimensions are too large. Maximum allowed width or height is 8000 pixels.');
        }

        if (($width * $height) > self::MAX_SOURCE_PIXELS) {
            throw new InvalidImageUploadException('Image resolution is too large. Please upload a smaller image (under 25 megapixels).');
        }

        return [
            'width' => $width,
            'height' => $height,
            'type' => $type,
        ];
    }

    private function applyExifOrientation(GdImage $image, string $rawBytes): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $stream = @fopen('php://temp', 'rb+');
        if ($stream === false) {
            return $image;
        }

        try {
            fwrite($stream, $rawBytes);
            rewind($stream);
            $exif = @exif_read_data($stream, 'IFD0', false, false);
        } finally {
            fclose($stream);
        }

        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $rotated = match ($orientation) {
            2 => $this->flipImage($image, IMG_FLIP_HORIZONTAL),
            3 => $this->rotateImage($image, 180),
            4 => $this->flipImage($image, IMG_FLIP_VERTICAL),
            5 => $this->flipImage($this->rotateImage($image, -90), IMG_FLIP_HORIZONTAL),
            6 => $this->rotateImage($image, -90),
            7 => $this->flipImage($this->rotateImage($image, 90), IMG_FLIP_HORIZONTAL),
            8 => $this->rotateImage($image, 90),
            default => $image,
        };

        imagealphablending($rotated, false);
        imagesavealpha($rotated, true);

        return $rotated;
    }

    private function rotateImage(GdImage $image, float $degrees): GdImage
    {
        $rotated = @imagerotate($image, $degrees, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function flipImage(GdImage $image, int $mode): GdImage
    {
        imageflip($image, $mode);

        return $image;
    }

    private function downscaleIfNeeded(GdImage $source, int $maxDimension): GdImage
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $largestSide = max($sourceWidth, $sourceHeight);

        if ($largestSide <= $maxDimension) {
            return $source;
        }

        $scale = $maxDimension / $largestSide;
        $targetWidth = max(1, (int) round($sourceWidth * $scale));
        $targetHeight = max(1, (int) round($sourceHeight * $scale));

        $resized = imagecreatetruecolor($targetWidth, $targetHeight);
        if (! $resized instanceof GdImage) {
            throw new InvalidImageUploadException('Unable to resize the uploaded image.');
        }

        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        if ($transparent !== false) {
            imagefilledrectangle($resized, 0, 0, $targetWidth, $targetHeight, $transparent);
        }

        $ok = imagecopyresampled(
            $resized,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $sourceWidth,
            $sourceHeight,
        );

        if (! $ok) {
            throw new InvalidImageUploadException('Unable to resize the uploaded image.');
        }

        return $resized;
    }

    /**
     * @param  array{max_dimension: int, webp_quality: int, jpeg_quality: int, fallback: 'jpeg'|'png'}  $config
     * @return array{0: string, 1: string}
     */
    private function encodeImage(GdImage $canvas, array $config): array
    {
        if ($this->supportsWebp()) {
            $bytes = $this->captureBuffer(static fn (): bool => imagewebp($canvas, null, $config['webp_quality']));
            if ($bytes !== '') {
                return [$bytes, 'webp'];
            }
        }

        if ($config['fallback'] === 'png') {
            $bytes = $this->captureBuffer(static fn (): bool => imagepng($canvas, null, 6));
            if ($bytes !== '') {
                return [$bytes, 'png'];
            }
        }

        $opaque = $this->flattenOntoWhite($canvas);
        $bytes = $this->captureBuffer(static fn (): bool => imagejpeg($opaque, null, $config['jpeg_quality']));
        unset($opaque);

        if ($bytes === '') {
            throw new InvalidImageUploadException('Unable to encode the uploaded image.');
        }

        return [$bytes, 'jpg'];
    }

    protected function supportsWebp(): bool
    {
        if (! function_exists('imagewebp')) {
            return false;
        }

        $info = gd_info();

        return (bool) ($info['WebP Support'] ?? false);
    }

    private function flattenOntoWhite(GdImage $source): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $opaque = imagecreatetruecolor($width, $height);

        if (! $opaque instanceof GdImage) {
            throw new InvalidImageUploadException('Unable to prepare image for encoding.');
        }

        $white = imagecolorallocate($opaque, 255, 255, 255);
        if ($white !== false) {
            imagefilledrectangle($opaque, 0, 0, $width, $height, $white);
        }

        imagealphablending($opaque, true);
        imagecopy($opaque, $source, 0, 0, 0, 0, $width, $height);

        return $opaque;
    }

    /**
     * @param  callable(): bool  $writer
     */
    private function captureBuffer(callable $writer): string
    {
        ob_start();
        try {
            $ok = $writer();
            $output = ob_get_clean();
        } catch (\Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $e;
        }

        return ($ok && is_string($output)) ? $output : '';
    }
}
