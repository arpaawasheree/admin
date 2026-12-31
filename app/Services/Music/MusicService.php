<?php

namespace App\Services\Music;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MusicService
{
    public function __construct(private readonly MusicLibrary $library) {}

    /** @return array<int, array<string, mixed>> */
    public function adminTracks(): array
    {
        return $this->sorted($this->library->all());
    }

    /** @return array<int, array<string, mixed>> */
    public function publicTracks(): array
    {
        return array_values(array_filter(
            $this->sorted($this->library->all()),
            fn (array $track): bool => $this->isPubliclyVisible($track)
        ));
    }

    /** @return array<int, array<string, mixed>> */
    public function dashboardTracks(): array
    {
        return array_values(array_filter(
            $this->sorted($this->library->all()),
            fn (array $track): bool => $this->isDashboardVisible($track)
        ));
    }

    /** @return array<string, mixed>|null */
    public function find(string $id): ?array
    {
        return $this->library->find($id);
    }

    /** @param array<string, mixed> $track */
    public function isPubliclyVisible(array $track): bool
    {
        return ($track['status'] ?? 'draft') === 'published' && (bool) ($track['show_public'] ?? false);
    }

    /** @param array<string, mixed> $track */
    public function isDashboardVisible(array $track): bool
    {
        return ($track['status'] ?? 'draft') !== 'archived' && (bool) ($track['show_dashboard'] ?? false);
    }

    /**
     * @param  array<string, mixed>  $data  Data tervalidasi dari FormRequest.
     * @return array<string, mixed>
     */
    public function create(array $data, UploadedFile $audio, ?UploadedFile $cover, int $userId): array
    {
        $storedAudio = $this->storeAudio($audio);
        $storedCover = null;

        try {
            $storedCover = $cover ? $this->coverUploader()->store($cover) : null;

            $tracks = $this->library->all();
            $nextOrder = 10;
            foreach ($tracks as $track) {
                $nextOrder = max($nextOrder, ((int) ($track['sort_order'] ?? 0)) + 10);
            }

            $record = [
                'title' => $data['title'],
                'artist' => $data['artist'],
                'album' => $this->nullableString($data['album'] ?? null),
                'lyrics' => $this->nullableLyrics($data['lyrics'] ?? null),
                'duration' => $this->nullableDuration($data['duration'] ?? null),
                'status' => $data['status'],
                'show_public' => (bool) ($data['show_public'] ?? false),
                'show_dashboard' => (bool) ($data['show_dashboard'] ?? false),
                'sort_order' => max(0, (int) ($data['sort_order'] ?? $nextOrder)),
                'audio_file' => $storedAudio['file'],
                'audio_mime' => $storedAudio['mime'],
                'audio_size' => $storedAudio['size'],
                'audio_original_name' => $storedAudio['original_name'],
                'cover_file' => $storedCover['file'] ?? null,
                'cover_mime' => $storedCover['mime'] ?? null,
                'cover_size' => $storedCover['size'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ];

            try {
                return $this->library->create($record);
            } catch (Throwable $e) {
                $this->deleteStored($storedAudio['file'], null);
                if ($storedCover) {
                    $this->deleteStored(null, $storedCover['file']);
                }

                throw $e;
            }
        } catch (Throwable $e) {
            $this->deleteStored($storedAudio['file'], $storedCover['file'] ?? null);

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public function update(
        string $id,
        array $data,
        ?UploadedFile $audio,
        ?UploadedFile $cover,
        bool $removeCover,
        int $userId
    ): ?array {
        $existing = $this->library->find($id);
        if (! $existing) {
            return null;
        }

        $storedAudio = null;
        $storedCover = null;

        try {
            $storedAudio = $audio ? $this->storeAudio($audio) : null;
            $storedCover = $cover ? $this->coverUploader()->store($cover) : null;

            $changes = [
                'title' => $data['title'],
                'artist' => $data['artist'],
                'album' => $this->nullableString($data['album'] ?? null),
                'lyrics' => $this->nullableLyrics($data['lyrics'] ?? null),
                'duration' => $this->nullableDuration($data['duration'] ?? null),
                'status' => $data['status'],
                'show_public' => (bool) ($data['show_public'] ?? false),
                'show_dashboard' => (bool) ($data['show_dashboard'] ?? false),
                'sort_order' => max(0, (int) ($data['sort_order'] ?? ($existing['sort_order'] ?? 0))),
                'updated_by' => $userId,
            ];

            if ($storedAudio) {
                $changes['audio_file'] = $storedAudio['file'];
                $changes['audio_mime'] = $storedAudio['mime'];
                $changes['audio_size'] = $storedAudio['size'];
                $changes['audio_original_name'] = $storedAudio['original_name'];
            }
            if ($storedCover) {
                $changes['cover_file'] = $storedCover['file'];
                $changes['cover_mime'] = $storedCover['mime'];
                $changes['cover_size'] = $storedCover['size'];
            } elseif ($removeCover) {
                $changes['cover_file'] = null;
                $changes['cover_mime'] = null;
                $changes['cover_size'] = null;
            }

            $updated = $this->library->update($id, $changes);
            if (! $updated) {
                $this->deleteStored($storedAudio['file'] ?? null, $storedCover['file'] ?? null);

                return null;
            }

            $oldAudio = (string) ($existing['audio_file'] ?? '');
            if ($storedAudio && $oldAudio !== '' && $oldAudio !== $storedAudio['file']) {
                $this->deleteStored($oldAudio, null);
            }
            $oldCover = (string) ($existing['cover_file'] ?? '');
            $newCover = $updated['cover_file'] ?? null;
            if ($oldCover !== '' && $oldCover !== $newCover) {
                $this->deleteStored(null, $oldCover);
            }

            return $updated;
        } catch (Throwable $e) {
            $this->deleteStored($storedAudio['file'] ?? null, $storedCover['file'] ?? null);

            throw $e;
        }
    }

    public function delete(string $id): bool
    {
        $removed = $this->library->delete($id);
        if (! $removed) {
            return false;
        }

        $this->deleteStored(
            isset($removed['audio_file']) ? (string) $removed['audio_file'] : null,
            isset($removed['cover_file']) ? (string) $removed['cover_file'] : null
        );

        return true;
    }

    /** @param array<string, mixed> $track */
    public function audioPath(array $track): ?string
    {
        return $this->mediaPath('audio', $track['audio_file'] ?? null);
    }

    /** @param array<string, mixed> $track */
    public function coverPath(array $track): ?string
    {
        return $this->mediaPath('covers', $track['cover_file'] ?? null);
    }

    /** @param array<string, mixed> $track */
    public function audioMime(array $track): string
    {
        $mime = (string) ($track['audio_mime'] ?? 'application/octet-stream');

        return str_starts_with($mime, 'audio/') ? $mime : 'audio/mpeg';
    }

    /** @param array<string, mixed> $track */
    public function coverMime(array $track): string
    {
        $mime = (string) ($track['cover_mime'] ?? 'image/jpeg');

        return str_starts_with($mime, 'image/') ? $mime : 'image/jpeg';
    }

    /**
     * Bentuk data untuk player publik. Tidak pernah memuat path internal.
     *
     * @param  array<string, mixed>  $track
     * @return array<string, mixed>
     */
    public function serializePublic(array $track): array
    {
        return $this->basePayload($track, false);
    }

    /**
     * Bentuk data untuk player dashboard.
     *
     * @param  array<string, mixed>  $track
     * @return array<string, mixed>
     */
    public function serializeDashboard(array $track): array
    {
        return $this->basePayload($track, true);
    }

    /**
     * Bentuk data untuk halaman pengelolaan (termasuk status & penempatan).
     *
     * @param  array<string, mixed>  $track
     * @return array<string, mixed>
     */
    public function serializeAdmin(array $track): array
    {
        return array_merge($this->basePayload($track, true), [
            'status' => (string) ($track['status'] ?? 'draft'),
            'show_public' => (bool) ($track['show_public'] ?? false),
            'show_dashboard' => (bool) ($track['show_dashboard'] ?? false),
            'sort_order' => (int) ($track['sort_order'] ?? 0),
            'audio_original_name' => (string) ($track['audio_original_name'] ?? ''),
            'audio_size' => (int) ($track['audio_size'] ?? 0),
            'cover_size' => isset($track['cover_size']) ? (int) $track['cover_size'] : null,
            'created_at' => $track['created_at'] ?? null,
            'updated_at' => $track['updated_at'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $track
     * @return array<string, mixed>
     */
    private function basePayload(array $track, bool $dashboard): array
    {
        $id = rawurlencode((string) ($track['id'] ?? ''));
        $cover = ! empty($track['cover_file']);

        return [
            'id' => (string) ($track['id'] ?? ''),
            'title' => (string) ($track['title'] ?? ''),
            'artist' => (string) ($track['artist'] ?? ''),
            'album' => $track['album'] ?? null,
            'duration' => isset($track['duration']) ? (float) $track['duration'] : null,
            'lyrics' => $track['lyrics'] ?? null,
            'audio_url' => $dashboard
                ? route('dashboard.music.audio', ['track' => $id])
                : route('music.public.audio', ['track' => $id]),
            'cover_url' => $cover
                ? ($dashboard
                    ? route('dashboard.music.cover', ['track' => $id])
                    : route('music.public.cover', ['track' => $id]))
                : null,
            'updated_at' => $track['updated_at'] ?? null,
        ];
    }

    /** @param array<int, array<string, mixed>> $tracks */
    private function sorted(array $tracks): array
    {
        usort($tracks, function (array $a, array $b): int {
            $order = ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0));

            return $order !== 0 ? $order : strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? ''));
        });

        return $tracks;
    }

    /**
     * @return array{file: string, mime: string, size: int, original_name: string}
     */
    private function storeAudio(UploadedFile $file): array
    {
        $allowed = config('music.audio_mimes', []);
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());

        if (! isset($allowed[$extension]) || ! in_array($mime, $allowed[$extension], true)) {
            throw ValidationException::withMessages([
                'audio' => 'Format audio harus MP3, M4A, OGG, atau WAV yang valid.',
            ]);
        }
        if ($extension === 'm4a' && $mime === 'video/mp4') {
            // Sebagian container M4A terdeteksi finfo sebagai video/mp4.
            $mime = 'audio/mp4';
        }

        $dir = $this->root().DIRECTORY_SEPARATOR.'audio';
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new \RuntimeException('Direktori audio musik tidak dapat dibuat.');
        }

        $name = Str::random(40).'.'.$extension;
        $target = $dir.DIRECTORY_SEPARATOR.$name;
        $source = $file->getRealPath();
        if (! $source || (! is_uploaded_file($source) && ! is_file($source))) {
            throw ValidationException::withMessages(['audio' => 'Berkas audio tidak dapat dibaca.']);
        }
        if (! @copy($source, $target)) {
            throw new \RuntimeException('Berkas audio gagal disimpan.');
        }
        @chmod($target, 0644);

        $original = preg_replace('/[^\pL\pN._ -]+/u', '_', basename($file->getClientOriginalName())) ?: 'audio.'.$extension;

        return [
            'file' => $name,
            'mime' => $mime,
            'size' => (int) (filesize($target) ?: 0),
            'original_name' => mb_substr($original, 0, 180),
        ];
    }

    private function coverUploader(): MusicCoverUpload
    {
        return new MusicCoverUpload($this->root());
    }

    private function root(): string
    {
        return rtrim((string) config('music.storage_path'), '/\\');
    }

    private function mediaPath(string $subdir, mixed $name): ?string
    {
        $name = basename((string) $name);
        if ($name === '' || $name === '.' || $name === '..') {
            return null;
        }

        $path = $this->root().DIRECTORY_SEPARATOR.$subdir.DIRECTORY_SEPARATOR.$name;

        return is_file($path) ? $path : null;
    }

    private function deleteStored(?string $audioFile, ?string $coverFile): void
    {
        foreach ([['audio', $audioFile], ['covers', $coverFile]] as [$subdir, $file]) {
            if (! is_string($file) || $file === '') {
                continue;
            }
            $path = $this->mediaPath($subdir, $file);
            if ($path) {
                @unlink($path);
            }
        }
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function nullableLyrics(mixed $value): ?string
    {
        $value = str_replace(["\r\n", "\r"], "\n", (string) ($value ?? ''));

        return trim($value) === '' ? null : trim($value);
    }

    private function nullableDuration(mixed $value): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $duration = (float) $value;

        return $duration > 0 ? round($duration, 3) : null;
    }
}
