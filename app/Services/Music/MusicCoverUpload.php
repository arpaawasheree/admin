<?php

namespace App\Services\Music;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Memproses cover musik secara privat: gambar selalu di-decode ulang ke
 * JPEG/PNG/WebP sebelum disimpan sehingga bukan berkas mentah dari klien.
 */
class MusicCoverUpload
{
    private const MAX_WIDTH = 4096;

    private const MAX_HEIGHT = 4096;

    private const MAX_PIXELS = 16_777_216;

    private string $root;

    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/\\');
    }

    /**
     * @return array{file: string, mime: string, size: int}
     */
    public function store(UploadedFile $file, string $field = 'cover'): array
    {
        $clientName = basename($file->getClientOriginalName());
        if (preg_match('/\.(?:php[0-9]*|phtml|phar|svg)\.(?:jpe?g|png|webp)$/i', $clientName)
            || preg_match('/\.svg$/i', $clientName)) {
            throw ValidationException::withMessages([$field => 'Nama berkas cover mengandung ekstensi yang tidak diizinkan.']);
        }

        if (! function_exists('imagecreatefromstring')) {
            throw ValidationException::withMessages([$field => 'Server belum memiliki ekstensi GD untuk memproses cover.']);
        }

        $path = $file->getRealPath();
        $info = $path ? @getimagesize($path) : false;
        $extensions = [
            IMAGETYPE_JPEG => ['jpg', 'image/jpeg'],
            IMAGETYPE_PNG => ['png', 'image/png'],
            IMAGETYPE_WEBP => ['webp', 'image/webp'],
        ];

        if (! is_array($info) || ! isset($extensions[$info[2] ?? null])) {
            throw ValidationException::withMessages([$field => 'Cover harus berupa gambar JPEG, PNG, atau WebP yang valid.']);
        }

        [$width, $height] = $info;
        if ($width < 1 || $height < 1 || $width > self::MAX_WIDTH || $height > self::MAX_HEIGHT || $width * $height > self::MAX_PIXELS) {
            throw ValidationException::withMessages([$field => 'Dimensi cover maksimal 4096 × 4096 piksel.']);
        }

        $contents = $path ? file_get_contents($path) : false;
        if (! is_string($contents)) {
            throw ValidationException::withMessages([$field => 'Cover tidak dapat dibaca.']);
        }

        $image = @imagecreatefromstring($contents);
        if (! $image instanceof \GdImage) {
            throw ValidationException::withMessages([$field => 'Cover tidak dapat diproses.']);
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            $image = $this->orientJpeg($image, $path);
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
            throw ValidationException::withMessages([$field => 'Cover gagal diproses ulang.']);
        }

        [$extension, $mime] = $extensions[$info[2]];
        $dir = $this->root.DIRECTORY_SEPARATOR.'covers';
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('Direktori cover musik tidak dapat dibuat.');
        }

        $name = Str::random(32).'.'.$extension;
        if (file_put_contents($dir.DIRECTORY_SEPARATOR.$name, $encoded, LOCK_EX) === false) {
            throw new RuntimeException('Cover musik gagal disimpan.');
        }

        return ['file' => $name, 'mime' => $mime, 'size' => strlen($encoded)];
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
            throw new RuntimeException('Cover JPEG gagal dinormalisasi.');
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
            throw new RuntimeException('Cover JPEG gagal diputar.');
        }

        return $rotated;
    }
}
