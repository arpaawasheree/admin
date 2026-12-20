<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PublicImageDerivative
{
    private const MAX_EDGE = 1920;

    private const WEBP_QUALITY = 84;

    private static array $urlCache = [];

    public function url(string $path): string
    {
        $path = trim($path);

        if ($path === '' || preg_match('~^(?:https?:)?//|^data:~i', $path)) {
            return $path;
        }

        $relativePath = ltrim(parse_url($path, PHP_URL_PATH) ?: $path, '/');
        $disk = Storage::disk('public');
        if (str_starts_with($relativePath, 'images/')) {
            $sourcePath = public_path($relativePath);
            $sourceRoot = public_path();
            $publicUrl = asset($relativePath);
        } elseif (str_starts_with($relativePath, 'storage/')) {
            $relativePath = substr($relativePath, strlen('storage/'));
            $sourcePath = $disk->path($relativePath);
            $sourceRoot = $disk->path('');
            $publicUrl = asset('storage/'.$relativePath);
        } else {
            $sourcePath = $disk->path($relativePath);
            $sourceRoot = $disk->path('');
            $publicUrl = asset('storage/'.$relativePath);
        }

        $sourcePath = realpath($sourcePath);
        $sourceRoot = realpath($sourceRoot);

        if (! $sourcePath || ! $sourceRoot || ! $this->isWithinRoot($sourcePath, $sourceRoot)) {
            return $this->originalUrl($relativePath);
        }

        $stat = @stat($sourcePath);
        if (! $stat) {
            return $publicUrl;
        }

        $fingerprint = $sourcePath.'|'.$stat['size'].'|'.$stat['mtime'].'|'.self::MAX_EDGE.'|'.self::WEBP_QUALITY.'|mild-sharpen-v1';
        $requestKey = $path.'|'.hash('sha256', $fingerprint);
        if (array_key_exists($requestKey, self::$urlCache)) {
            return self::$urlCache[$requestKey];
        }

        $fingerprintHash = hash('sha256', $fingerprint);
        $derivative = 'public-optimized/'.$fingerprintHash.'.webp';
        $derivativePath = $disk->path($derivative);
        $derivativeUrl = asset('storage/'.$derivative).'?v='.$fingerprintHash;

        if (is_file($derivativePath)) {
            return self::$urlCache[$requestKey] = $derivativeUrl;
        }

        $skipMarker = storage_path('framework/cache/public-image-derivatives/'.$fingerprintHash.'.skip');
        if (is_file($skipMarker)) {
            return self::$urlCache[$requestKey] = $publicUrl;
        }

        if (! function_exists('imagewebp')) {
            $this->markSkipped($skipMarker);

            return self::$urlCache[$requestKey] = $publicUrl;
        }

        $metadata = @getimagesize($sourcePath);
        if (! $metadata || empty($metadata[0]) || empty($metadata[1])
            || in_array($metadata[2] ?? null, [IMAGETYPE_GIF, IMAGETYPE_WEBP], true)
            || $metadata[0] * $metadata[1] > 18_000_000
            || $stat['size'] > 25 * 1024 * 1024) {
            $this->markSkipped($skipMarker);

            return self::$urlCache[$requestKey] = $publicUrl;
        }

        $orientation = $this->orientation($sourcePath, $metadata[2] ?? null);
        $this->createDerivative($sourcePath, $metadata[0], $metadata[1], $orientation, $stat['size'], $derivative);
        $hasDerivative = is_file($derivativePath);
        $result = $hasDerivative ? $derivativeUrl : $publicUrl;
        if (! $hasDerivative) {
            $this->markSkipped($skipMarker);
        }

        return self::$urlCache[$requestKey] = $result;
    }

    private function createDerivative(string $sourcePath, int $width, int $height, int $orientation, int $sourceSize, string $destination): void
    {
        $source = @imagecreatefromstring((string) file_get_contents($sourcePath));

        if (! $source) {
            return;
        }

        $source = $this->orient($source, $orientation);
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_EDGE / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imageconvolution($target, [
            [0, -0.2, 0],
            [-0.2, 1.8, -0.2],
            [0, -0.2, 0],
        ], 1, 0);

        ob_start();
        $encoded = imagewebp($target, null, self::WEBP_QUALITY);
        $contents = ob_get_clean();

        imagedestroy($source);
        imagedestroy($target);

        if ($encoded && is_string($contents) && $contents !== '' && strlen($contents) < $sourceSize) {
            Storage::disk('public')->put($destination, $contents);
        }
    }

    private function orientation(string $sourcePath, ?int $imageType): int
    {
        if ($imageType !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($sourcePath, 'IFD0', true, false);

        return (int) ($exif['IFD0']['Orientation'] ?? $exif['Orientation'] ?? 1);
    }

    private function markSkipped(string $marker): void
    {
        $directory = dirname($marker);
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        if (is_dir($directory)) {
            @file_put_contents($marker, '');
        }
    }

    private function orient(\GdImage $image, int $orientation): \GdImage
    {
        $rotation = match ($orientation) {
            3, 4 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };

        if ($rotation !== 0) {
            $rotated = imagerotate($image, $rotation, 0);
            if ($rotated) {
                imagedestroy($image);
                $image = $rotated;
            }
        }

        if ($orientation === 2 || $orientation === 5 || $orientation === 7) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        return $image;
    }

    private function originalUrl(string $relativePath): string
    {
        return asset(str_starts_with($relativePath, 'images/') ? $relativePath : 'storage/'.$relativePath);
    }

    private function isWithinRoot(string $path, string $root): bool
    {
        $path = strtolower(str_replace('\\', '/', $path));
        $root = rtrim(strtolower(str_replace('\\', '/', $root)), '/').'/';

        return str_starts_with($path, $root);
    }
}
