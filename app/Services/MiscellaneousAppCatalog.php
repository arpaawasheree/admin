<?php

namespace App\Services;

use App\Models\MiscellaneousApp;
use App\Models\User;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class MiscellaneousAppCatalog
{
    private const ROOT = 'miscellaneous';

    private const MAX_ARCHIVE_FILES = 300;

    private const MAX_UNCOMPRESSED_BYTES = 100_000_000;

    public function discoverLocalApps(): void
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory(self::ROOT);

        foreach ($disk->directories(self::ROOT) as $directory) {
            $htmlEntrypoint = $directory.'/index.html';
            $phpEntrypoint = $directory.'/index.php';

            if ($disk->exists($htmlEntrypoint)) {
                $this->registerDiscovered($directory, 'static', 'index.html');
            } elseif ($disk->exists($phpEntrypoint)) {
                $this->registerDiscovered($directory, 'php', 'index.php');
            }
        }
    }

    public function createFromUpload(UploadedFile $file, string $name, User $creator): MiscellaneousApp
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $storagePath = self::ROOT.'/'.Str::uuid();
        $disk = Storage::disk('local');
        $disk->makeDirectory($storagePath);

        try {
            if (in_array($extension, ['html', 'htm'], true)) {
                $this->storeFile($file->getRealPath(), $storagePath.'/index.html');
                $sourceType = 'static';
                $entrypoint = 'index.html';
            } elseif ($extension === 'php') {
                $this->storeFile($file->getRealPath(), $storagePath.'/index.php');
                $sourceType = 'php';
                $entrypoint = 'index.php';
            } else {
                $sourceType = $this->extractArchive($file, $storagePath);
                $entrypoint = $sourceType === 'static' ? 'index.html' : 'index.php';
            }

            return MiscellaneousApp::create([
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
                'source_type' => $sourceType,
                'status' => 'pending',
                'storage_path' => $storagePath,
                'entrypoint' => $entrypoint,
                'created_by' => $creator->id,
            ]);
        } catch (\Throwable $exception) {
            $disk->deleteDirectory($storagePath);
            throw $exception;
        }
    }

    public function createFromUrl(string $name, string $url, User $creator): MiscellaneousApp
    {
        $parts = parse_url($url);
        if (
            ! is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            throw ValidationException::withMessages([
                'url' => 'URL aplikasi harus menggunakan HTTPS dan tidak boleh memuat kredensial.',
            ]);
        }

        $currentHost = strtolower((string) request()->getHost());
        if ($currentHost === '') {
            $currentHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        }
        if (strtolower((string) $parts['host']) === $currentHost) {
            throw ValidationException::withMessages([
                'url' => 'URL deployment harus berada di domain yang berbeda dari dashboard.',
            ]);
        }

        return MiscellaneousApp::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
            'source_type' => 'url',
            'status' => 'pending',
            'target_url' => $url,
            'created_by' => $creator->id,
        ]);
    }

    public function createFromYoutube(string $name, string $url, User $creator): MiscellaneousApp
    {
        $id = self::youtubeId($url);
        if ($id === null) {
            throw ValidationException::withMessages([
                'url' => 'URL YouTube tidak valid. Tempel tautan video YouTube (watch, shorts, live, atau youtu.be).',
            ]);
        }

        return MiscellaneousApp::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
            'source_type' => 'youtube',
            'status' => 'pending',
            'target_url' => 'https://www.youtube.com/watch?v='.$id,
            'created_by' => $creator->id,
        ]);
    }

    public function createIntegrated(string $name, string $path, User $creator): MiscellaneousApp
    {
        $path = $this->validatedIntegratedPath($path);

        return MiscellaneousApp::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
            'source_type' => 'integrated',
            'status' => 'pending',
            'target_url' => $path,
            'created_by' => $creator->id,
        ]);
    }

    public static function youtubeId(string $url): ?string
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts)) {
            return null;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        $host = strtolower((string) $parts['host']);
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $path = trim((string) ($parts['path'] ?? ''), '/');
        $segments = $path === '' ? [] : explode('/', $path);
        $id = null;

        if ($host === 'youtu.be') {
            $id = $segments[0] ?? null;
        } elseif (in_array($host, ['youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com'], true)) {
            if (($segments[0] ?? '') === 'watch') {
                parse_str((string) ($parts['query'] ?? ''), $query);
                $id = is_string($query['v'] ?? null) ? $query['v'] : null;
            } elseif (in_array($segments[0] ?? '', ['embed', 'shorts', 'live', 'v'], true)) {
                $id = $segments[1] ?? null;
            }
        }

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : null;
    }

    public static function youtubeEmbedUrl(string $url): ?string
    {
        $id = self::youtubeId($url);

        return $id === null ? null : 'https://www.youtube.com/embed/'.$id.'?rel=0';
    }

    private function validatedIntegratedPath(string $path): string
    {
        $path = trim($path);
        if (
            $path === ''
            || strlen($path) > 2048
            || ! str_starts_with($path, '/')
            || str_starts_with($path, '//')
            || str_contains($path, '\\')
            || str_contains($path, '?')
            || str_contains($path, '#')
            || preg_match('/[\x00-\x1F\x7F\s]/', $path)
            || preg_match('/(^|\/)\.{1,2}(\/|$)/', $path)
        ) {
            throw ValidationException::withMessages([
                'path' => 'Path aplikasi terintegrasi harus berupa path internal yang diawali satu garis miring.',
            ]);
        }

        try {
            $route = Route::getRoutes()->match(HttpRequest::create($path, 'GET'));
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'path' => 'Path internal tidak ditemukan sebagai halaman GET di website ini.',
            ]);
        }

        $routeName = $route->getName();
        $blocked = ! is_string($routeName)
            || $routeName === ''
            || Str::startsWith($routeName, ['dashboard.miscellaneous.', 'dashboard.sessions', 'login', 'logout', 'admin.']);

        if ($blocked) {
            throw ValidationException::withMessages([
                'path' => 'Path internal tersebut tidak boleh dipakai sebagai aplikasi terintegrasi.',
            ]);
        }

        return $path;
    }

    public function setStatus(MiscellaneousApp $app, string $status, User $approver): MiscellaneousApp
    {
        if ($status === 'active' && $app->source_type === 'php') {
            throw ValidationException::withMessages([
                'status' => 'Aplikasi PHP lokal belum dapat dijalankan. Gunakan URL deployment atau sediakan runtime terisolasi yang diverifikasi.',
            ]);
        }

        if ($status === 'active' && $app->source_type === 'static') {
            $entrypoint = $app->storage_path.'/'.$app->entrypoint;
            if (! $app->storage_path || ! $app->entrypoint || ! Storage::disk('local')->exists($entrypoint)) {
                throw ValidationException::withMessages([
                    'status' => 'File awal aplikasi tidak ditemukan di penyimpanan privat.',
                ]);
            }
        }

        $app->status = $status;
        if ($status === 'active') {
            $app->approved_by = $approver->id;
        }
        $app->save();

        return $app->refresh();
    }

    public function deleteFiles(MiscellaneousApp $app): void
    {
        if ($app->storage_path && str_starts_with($app->storage_path, self::ROOT.'/')) {
            Storage::disk('local')->deleteDirectory($app->storage_path);
        }
    }

    private function registerDiscovered(string $directory, string $sourceType, string $entrypoint): void
    {
        $app = MiscellaneousApp::where('storage_path', $directory)->first();
        if ($app) {
            if ($app->source_type !== $sourceType || $app->entrypoint !== $entrypoint) {
                $app->update([
                    'source_type' => $sourceType,
                    'entrypoint' => $entrypoint,
                    'status' => 'pending',
                    'approved_by' => null,
                ]);
            }

            return;
        }

        $name = Str::headline(basename($directory)) ?: 'Aplikasi baru';

        MiscellaneousApp::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
            'source_type' => $sourceType,
            'status' => 'pending',
            'storage_path' => $directory,
            'entrypoint' => $entrypoint,
        ]);
    }

    private function storeFile(string|false $source, string $destination): void
    {
        if (! $source) {
            throw ValidationException::withMessages([
                'file' => 'Berkas unggahan tidak dapat dibaca.',
            ]);
        }

        $stream = fopen($source, 'rb');
        if (! is_resource($stream)) {
            throw ValidationException::withMessages([
                'file' => 'Berkas unggahan tidak dapat dibaca.',
            ]);
        }

        try {
            if (! Storage::disk('local')->put($destination, $stream)) {
                throw ValidationException::withMessages([
                    'file' => 'Berkas gagal disimpan.',
                ]);
            }
        } finally {
            fclose($stream);
        }
    }

    private function extractArchive(UploadedFile $file, string $destination): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages([
                'file' => 'Ekstensi ZIP PHP belum tersedia di server.',
            ]);
        }

        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            throw ValidationException::withMessages([
                'file' => 'Arsip ZIP tidak dapat dibuka.',
            ]);
        }

        try {
            $entries = $this->validatedArchiveEntries($zip);
            $prefix = $this->commonRootPrefix($entries);
            $hasHtmlEntrypoint = false;
            $hasPhpEntrypoint = false;

            foreach ($entries as $entry) {
                if ($entry['is_directory']) {
                    continue;
                }

                $relative = $prefix !== '' && str_starts_with($entry['name'], $prefix)
                    ? substr($entry['name'], strlen($prefix))
                    : $entry['name'];
                $hasHtmlEntrypoint = $hasHtmlEntrypoint || $relative === 'index.html';
                $hasPhpEntrypoint = $hasPhpEntrypoint || $relative === 'index.php';
            }

            if (! $hasHtmlEntrypoint && ! $hasPhpEntrypoint) {
                throw ValidationException::withMessages([
                    'file' => 'ZIP harus berisi index.html atau index.php di folder utama.',
                ]);
            }

            foreach ($entries as $entry) {
                if ($entry['is_directory']) {
                    continue;
                }

                $relative = $prefix !== '' && str_starts_with($entry['name'], $prefix)
                    ? substr($entry['name'], strlen($prefix))
                    : $entry['name'];
                if ($relative === '') {
                    continue;
                }

                $stream = $zip->getStream($entry['original_name']);
                if (! is_resource($stream)) {
                    throw ValidationException::withMessages([
                        'file' => 'Isi arsip ZIP tidak dapat dibaca.',
                    ]);
                }

                try {
                    if (! Storage::disk('local')->put($destination.'/'.$relative, $stream)) {
                        throw ValidationException::withMessages([
                            'file' => 'Berkas di dalam ZIP gagal disimpan.',
                        ]);
                    }
                } finally {
                    fclose($stream);
                }
            }

            return $hasHtmlEntrypoint ? 'static' : 'php';
        } finally {
            $zip->close();
        }
    }

    private function validatedArchiveEntries(ZipArchive $zip): array
    {
        if ($zip->numFiles < 1 || $zip->numFiles > self::MAX_ARCHIVE_FILES) {
            throw ValidationException::withMessages([
                'file' => 'ZIP harus berisi antara 1 dan '.self::MAX_ARCHIVE_FILES.' berkas.',
            ]);
        }

        $entries = [];
        $seen = [];
        $totalBytes = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $originalName = $zip->getNameIndex($index);
            $stat = $zip->statIndex($index);
            if (! is_string($originalName) || ! is_array($stat)) {
                throw ValidationException::withMessages([
                    'file' => 'ZIP berisi entri yang tidak valid.',
                ]);
            }

            if (
                $originalName === ''
                || str_starts_with($originalName, '/')
                || str_contains($originalName, '\\')
                || str_contains($originalName, "\0")
                || preg_match('/^[a-zA-Z]:/', $originalName)
            ) {
                throw ValidationException::withMessages([
                    'file' => 'ZIP berisi nama path yang tidak aman.',
                ]);
            }

            $isDirectory = str_ends_with($originalName, '/');
            $name = rtrim($originalName, '/');
            $segments = explode('/', $name);
            if ($name === '' || in_array('', $segments, true) || in_array('.', $segments, true) || in_array('..', $segments, true)) {
                throw ValidationException::withMessages([
                    'file' => 'ZIP berisi nama path yang tidak aman.',
                ]);
            }

            if (isset($seen[$name])) {
                throw ValidationException::withMessages([
                    'file' => 'ZIP berisi path duplikat.',
                ]);
            }
            $seen[$name] = true;

            $operatingSystem = 0;
            $attributes = 0;
            if (
                $zip->getExternalAttributesIndex($index, $operatingSystem, $attributes)
                && $operatingSystem === ZipArchive::OPSYS_UNIX
                && (($attributes >> 16) & 0170000) === 0120000
            ) {
                throw ValidationException::withMessages([
                    'file' => 'ZIP tidak boleh berisi symbolic link.',
                ]);
            }

            $size = (int) ($stat['size'] ?? 0);
            $totalBytes += $size;
            if ($totalBytes > self::MAX_UNCOMPRESSED_BYTES) {
                throw ValidationException::withMessages([
                    'file' => 'Ukuran isi ZIP setelah diekstrak melebihi batas 100 MB.',
                ]);
            }

            $entries[] = [
                'original_name' => $originalName,
                'name' => $name,
                'is_directory' => $isDirectory,
            ];
        }

        return $entries;
    }

    private function commonRootPrefix(array $entries): string
    {
        $files = array_values(array_filter($entries, fn (array $entry) => ! $entry['is_directory']));
        if ($files === [] || collect($files)->contains(fn (array $entry) => ! str_contains($entry['name'], '/'))) {
            return '';
        }

        $roots = array_unique(array_map(fn (array $entry) => explode('/', $entry['name'], 2)[0], $files));

        return count($roots) === 1 ? reset($roots).'/' : '';
    }
}
