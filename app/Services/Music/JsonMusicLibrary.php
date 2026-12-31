<?php

namespace App\Services\Music;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Library musik beta berbasis satu berkas JSON di ./data/music/tracks.json.
 * Penulisan memakai lock berkas agar dua admin tidak saling menimpa.
 */
class JsonMusicLibrary implements MusicLibrary
{
    private string $root;

    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/\\');
    }

    public function all(): array
    {
        return $this->withLock(LOCK_SH, function (): array {
            return $this->read();
        });
    }

    public function find(string $id): ?array
    {
        foreach ($this->all() as $track) {
            if (($track['id'] ?? null) === $id) {
                return $track;
            }
        }

        return null;
    }

    public function create(array $track): array
    {
        return $this->withLock(LOCK_EX, function () use ($track): array {
            $tracks = $this->read();
            $now = now()->toIso8601String();
            $track['id'] = $track['id'] ?? (string) Str::uuid();
            $track['created_at'] = $track['created_at'] ?? $now;
            $track['updated_at'] = $now;
            $tracks[] = $track;
            $this->write($tracks);

            return $track;
        });
    }

    public function update(string $id, array $attributes): ?array
    {
        return $this->withLock(LOCK_EX, function () use ($id, $attributes): ?array {
            $tracks = $this->read();
            foreach ($tracks as $index => $track) {
                if (($track['id'] ?? null) !== $id) {
                    continue;
                }
                unset($attributes['id'], $attributes['created_at']);
                $updated = array_merge($track, $attributes);
                $updated['updated_at'] = now()->toIso8601String();
                $tracks[$index] = $updated;
                $this->write($tracks);

                return $updated;
            }

            return null;
        });
    }

    public function delete(string $id): ?array
    {
        return $this->withLock(LOCK_EX, function () use ($id): ?array {
            $tracks = $this->read();
            foreach ($tracks as $index => $track) {
                if (($track['id'] ?? null) !== $id) {
                    continue;
                }
                array_splice($tracks, $index, 1);
                $this->write($tracks);

                return $track;
            }

            return null;
        });
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function withLock(int $mode, callable $callback): mixed
    {
        $this->ensureRoot();
        $lockPath = $this->root.DIRECTORY_SEPARATOR.'.lock';
        $handle = @fopen($lockPath, 'c');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuka lock penyimpanan musik.');
        }

        try {
            if (! flock($handle, $mode)) {
                throw new RuntimeException('Tidak dapat mengunci penyimpanan musik.');
            }

            return $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function read(): array
    {
        $path = $this->tracksPath();
        if (! is_file($path)) {
            return [];
        }

        $raw = file_get_contents($path);
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Berkas data musik rusak dan tidak dapat dibaca.');
        }

        return array_values(array_filter($decoded, 'is_array'));
    }

    /** @param array<int, array<string, mixed>> $tracks */
    private function write(array $tracks): void
    {
        $json = json_encode(array_values($tracks), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (! is_string($json)) {
            throw new RuntimeException('Data musik gagal diubah menjadi JSON.');
        }

        $path = $this->tracksPath();
        $temp = $path.'.tmp';
        if (file_put_contents($temp, $json, LOCK_EX) === false) {
            throw new RuntimeException('Data musik gagal disimpan.');
        }

        if (is_file($path) && DIRECTORY_SEPARATOR === '\\') {
            @unlink($path);
        }
        if (! @rename($temp, $path)) {
            @unlink($temp);
            throw new RuntimeException('Data musik gagal dipindahkan ke lokasi akhir.');
        }
    }

    private function ensureRoot(): void
    {
        foreach ([$this->root, $this->root.DIRECTORY_SEPARATOR.'audio', $this->root.DIRECTORY_SEPARATOR.'covers'] as $dir) {
            if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
                throw new RuntimeException("Direktori musik tidak dapat dibuat: {$dir}");
            }
        }
    }

    private function tracksPath(): string
    {
        return $this->root.DIRECTORY_SEPARATOR.'tracks.json';
    }
}
