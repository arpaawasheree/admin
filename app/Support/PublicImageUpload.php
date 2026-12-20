<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PublicImageUpload
{
    private const MAX_WIDTH = 4096;

    private const MAX_HEIGHT = 4096;

    private const MAX_PIXELS = 16_777_216;

    public function store(UploadedFile $file, string $directory, string $field = 'image_file'): string
    {
        $clientName = basename($file->getClientOriginalName());
        if (preg_match('/\.(?:php[0-9]*|phtml|phar|svg)\.(?:jpe?g|png|webp)$/i', $clientName)
            || preg_match('/\.svg$/i', $clientName)) {
            throw ValidationException::withMessages([$field => 'Nama berkas gambar mengandung ekstensi yang tidak diizinkan.']);
        }

        if (! function_exists('imagecreatefromstring')) {
            throw new RuntimeException('GD is required to process uploaded images.');
        }

        $path = $file->getRealPath();
        $info = $path ? @getimagesize($path) : false;
        $extensions = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];

        if (! is_array($info) || ! isset($extensions[$info[2] ?? null])) {
            throw ValidationException::withMessages([$field => 'Berkas harus berupa gambar JPEG, PNG, atau WebP yang valid.']);
        }

        [$width, $height] = $info;
        if ($width < 1 || $height < 1 || $width > self::MAX_WIDTH || $height > self::MAX_HEIGHT || $width * $height > self::MAX_PIXELS) {
            throw ValidationException::withMessages([$field => 'Dimensi gambar maksimal 4096 × 4096 piksel.']);
        }

        $contents = $path ? file_get_contents($path) : false;
        if (! is_string($contents)) {
            throw new RuntimeException('Unable to read the uploaded image.');
        }

        $image = @imagecreatefromstring($contents);
        if (! $image instanceof \GdImage) {
            throw ValidationException::withMessages([$field => 'Gambar tidak dapat diproses.']);
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            $image = $this->orientJpeg($image, $path);
        }

        $encoder = match ($info[2]) {
            IMAGETYPE_JPEG => 'imagejpeg',
            IMAGETYPE_PNG => 'imagepng',
            IMAGETYPE_WEBP => 'imagewebp',
        };
        if (! function_exists($encoder)) {
            imagedestroy($image);
            throw new RuntimeException("The GD encoder {$encoder} is not available.");
        }

        ob_start();
        $written = match ($info[2]) {
            IMAGETYPE_JPEG => imagejpeg($image, null, 85),
            IMAGETYPE_PNG => (function () use ($image) {
                imagealphablending($image, false);
                imagesavealpha($image, true);

                return imagepng($image, null, 6);
            })(),
            IMAGETYPE_WEBP => (function () use ($image) {
                imagealphablending($image, false);
                imagesavealpha($image, true);

                return imagewebp($image, null, 85);
            })(),
        };
        $encoded = ob_get_clean();
        imagedestroy($image);

        if (! $written || ! is_string($encoded) || $encoded === '') {
            throw new RuntimeException('Unable to re-encode the uploaded image.');
        }

        $extension = $extensions[$info[2]];
        $storedPath = trim($directory, '/').'/'.Str::random(40).'.'.$extension;
        if (! Storage::disk('public')->put($storedPath, $encoded)) {
            throw new RuntimeException('Unable to store the processed image.');
        }

        return $storedPath;
    }

    private function orientJpeg(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        $flip = match ($orientation) {
            2, 5, 7 => IMG_FLIP_HORIZONTAL,
            4 => IMG_FLIP_VERTICAL,
            default => null,
        };
        if ($flip !== null && ! imageflip($image, $flip)) {
            imagedestroy($image);
            throw new RuntimeException('Unable to orient the uploaded JPEG.');
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };
        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0xFFFFFF);
        imagedestroy($image);
        if (! $rotated instanceof \GdImage) {
            throw new RuntimeException('Unable to rotate the uploaded JPEG.');
        }

        return $rotated;
    }
}
