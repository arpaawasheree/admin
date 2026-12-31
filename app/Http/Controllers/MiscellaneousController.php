<?php

namespace App\Http\Controllers;

use App\Models\MiscellaneousApp;
use App\Services\MiscellaneousAppCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class MiscellaneousController extends Controller
{
    private const CONTENT_TYPES = [
        'html' => 'text/html; charset=UTF-8',
        'htm' => 'text/html; charset=UTF-8',
        'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8',
        'mjs' => 'text/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'map' => 'application/json; charset=UTF-8',
        'txt' => 'text/plain; charset=UTF-8',
        'csv' => 'text/csv; charset=UTF-8',
        'xml' => 'application/xml; charset=UTF-8',
        'webmanifest' => 'application/manifest+json; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'bmp' => 'image/bmp',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
        'eot' => 'application/vnd.ms-fontobject',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'oga' => 'audio/ogg',
        'm4a' => 'audio/mp4',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'mov' => 'video/quicktime',
        'wasm' => 'application/wasm',
    ];

    public function index(Request $request, MiscellaneousAppCatalog $catalog)
    {
        $canManage = $request->user()?->isDeveloper() ?? false;

        if ($request->expectsJson()) {
            $catalog->discoverLocalApps();

            return response()->json([
                'ok' => true,
                'data' => $this->appList($canManage),
                'can_manage' => $canManage,
            ]);
        }

        $clientConfig = [
            'canManage' => $canManage,
            'listUrl' => route('dashboard.miscellaneous.index'),
            'storeUrl' => route('dashboard.miscellaneous.store'),
            'statusUrl' => route('dashboard.miscellaneous.status', ['app' => '__APP__']),
            'deleteUrl' => route('dashboard.miscellaneous.destroy', ['app' => '__APP__']),
            'loginUrl' => route('login'),
        ];

        return view('admin.miscellaneous', compact('clientConfig'));
    }

    public function store(Request $request, MiscellaneousAppCatalog $catalog)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['nullable', Rule::in(['url', 'youtube', 'integrated'])],
            'file' => ['nullable', 'file', 'max:20480', 'extensions:html,htm,php,zip'],
            'url' => ['nullable', 'url', 'max:2048'],
            'path' => ['nullable', 'string', 'max:2048'],
        ]);

        $file = $request->file('file');
        $url = trim((string) ($data['url'] ?? ''));
        $path = trim((string) ($data['path'] ?? ''));
        $kind = $data['kind'] ?? null;

        if ($file !== null) {
            if ($url !== '' || $path !== '' || $kind !== null) {
                throw ValidationException::withMessages([
                    'file' => 'Pilih satu: unggah berkas atau isi URL/path, bukan keduanya.',
                ]);
            }
            $app = $catalog->createFromUpload($file, $data['name'], $request->user());
        } elseif ($kind === 'youtube') {
            if ($url === '') {
                throw ValidationException::withMessages([
                    'url' => 'Masukkan URL video YouTube.',
                ]);
            }
            $app = $catalog->createFromYoutube($data['name'], $url, $request->user());
        } elseif ($kind === 'integrated') {
            if ($path === '') {
                throw ValidationException::withMessages([
                    'path' => 'Masukkan path internal aplikasi terintegrasi.',
                ]);
            }
            $app = $catalog->createIntegrated($data['name'], $path, $request->user());
        } else {
            if ($url === '') {
                throw ValidationException::withMessages([
                    'file' => 'Pilih satu berkas HTML/PHP/ZIP atau masukkan URL deployment.',
                ]);
            }
            $app = $catalog->createFromUrl($data['name'], $url, $request->user());
        }

        return response()->json([
            'ok' => true,
            'message' => 'Aplikasi ditambahkan dan menunggu persetujuan Developer.',
            'data' => $this->serializeApp($app),
        ], 201);
    }

    public function updateStatus(Request $request, MiscellaneousApp $app, MiscellaneousAppCatalog $catalog)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $app = $catalog->setStatus($app, $data['status'], $request->user());

        return response()->json([
            'ok' => true,
            'message' => $app->status === 'active' ? 'Aplikasi disetujui dan diaktifkan.' : 'Aplikasi dinonaktifkan.',
            'data' => $this->serializeApp($app),
        ]);
    }

    public function destroy(MiscellaneousApp $app, MiscellaneousAppCatalog $catalog)
    {
        $catalog->deleteFiles($app);
        $app->delete();

        return response()->json(['ok' => true, 'message' => 'Aplikasi dihapus.']);
    }

    public function content(MiscellaneousApp $app, ?string $path = null): BinaryFileResponse
    {
        abort_unless($app->status === 'active' && $app->source_type === 'static', 404);

        $path ??= $app->entrypoint;
        abort_if(
            ! is_string($path)
            || $path === ''
            || str_contains($path, '\\')
            || str_contains($path, "\0")
            || preg_match('/(^|\/)\.{1,2}(\/|$)/', $path),
            404
        );

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $contentType = self::CONTENT_TYPES[$extension] ?? null;
        abort_if($contentType === null, 404);

        $disk = Storage::disk('local');
        $relativePath = $app->storage_path.'/'.$path;
        if (! $disk->exists($relativePath)) {
            abort(404);
        }

        $storageRoot = realpath($disk->path($app->storage_path));
        $absolutePath = realpath($disk->path($relativePath));
        abort_unless(
            $storageRoot
            && $absolutePath
            && str_starts_with($absolutePath, $storageRoot.DIRECTORY_SEPARATOR)
            && is_file($absolutePath),
            404
        );

        $response = new BinaryFileResponse($absolutePath);
        $response->headers->set('Content-Type', $contentType);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    public function download(MiscellaneousApp $app): BinaryFileResponse
    {
        abort_unless($app->status === 'active' && $app->source_type === 'static', 404);

        $disk = Storage::disk('local');
        $root = $app->storage_path ? realpath($disk->path($app->storage_path)) : false;
        abort_unless($root && is_dir($root), 404);

        $files = [];
        foreach ($disk->allFiles($app->storage_path) as $relativeFullPath) {
            $relativePath = ltrim(substr($relativeFullPath, strlen($app->storage_path)), '/');
            $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
            if ($relativePath === '' || ! isset(self::CONTENT_TYPES[$extension])) {
                continue;
            }
            $absolutePath = realpath($disk->path($relativeFullPath));
            if (
                ! $absolutePath
                || ! is_file($absolutePath)
                || ! str_starts_with($absolutePath, $root.DIRECTORY_SEPARATOR)
            ) {
                continue;
            }
            $files[$relativePath] = $absolutePath;
        }
        abort_if($files === [], 404);

        $downloadName = Str::slug($app->name) ?: 'aplikasi';

        if (count($files) === 1 && array_key_first($files) === $app->entrypoint
            && strtolower(pathinfo($app->entrypoint, PATHINFO_EXTENSION)) === 'html') {
            $response = new BinaryFileResponse($files[$app->entrypoint]);
            $response->setContentDisposition('attachment', $downloadName.'.html');
            $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->setPrivate();
            $response->setMaxAge(0);
            $response->headers->addCacheControlDirective('no-store');

            return $response;
        }

        if (! class_exists(ZipArchive::class)) {
            abort(503, 'Ekstensi ZIP PHP belum tersedia di server.');
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'misc-download-');
        abort_if($temporaryPath === false, 503, 'Arsip unduhan tidak dapat dibuat.');
        $zip = new ZipArchive;
        if ($zip->open($temporaryPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($temporaryPath);
            abort(503, 'Arsip unduhan tidak dapat dibuat.');
        }
        foreach ($files as $relativePath => $absolutePath) {
            $zip->addFile($absolutePath, $relativePath);
        }
        $zip->close();

        $response = response()->download($temporaryPath, $downloadName.'.zip', ['Content-Type' => 'application/zip']);
        $response->deleteFileAfterSend(true);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    private function appList(bool $canManage): array
    {
        $query = MiscellaneousApp::query()->orderBy('name');

        if (! $canManage) {
            $query->where('status', 'active')->whereIn('source_type', ['static', 'url', 'youtube', 'integrated']);
        }

        return $query->get()->map(fn (MiscellaneousApp $app) => $this->serializeApp($app))->all();
    }

    private function serializeApp(MiscellaneousApp $app): array
    {
        $launchUrl = match ($app->source_type) {
            'static' => route('dashboard.miscellaneous.content', ['app' => $app, 'path' => $app->entrypoint]),
            'url' => $app->target_url,
            'youtube' => MiscellaneousAppCatalog::youtubeEmbedUrl((string) $app->target_url) ?? $app->target_url,
            'integrated' => $app->target_url ? url($app->target_url) : null,
            default => null,
        };
        $openUrl = match ($app->source_type) {
            'url', 'youtube' => $app->target_url,
            'integrated' => $app->target_url ? url($app->target_url) : null,
            default => null,
        };
        $downloadUrl = $app->source_type === 'static' && $app->status === 'active'
            ? route('dashboard.miscellaneous.download', $app)
            : null;
        $typeLabel = match ($app->source_type) {
            'static' => 'HTML',
            'php' => 'PHP',
            'url' => 'URL',
            'youtube' => 'YouTube',
            'integrated' => 'Terintegrasi',
            default => strtoupper((string) $app->source_type),
        };

        return [
            'id' => $app->id,
            'name' => $app->name,
            'source_type' => $app->source_type,
            'type_label' => $typeLabel,
            'status' => $app->status,
            'launch_url' => $launchUrl,
            'open_url' => $openUrl,
            'download_url' => $downloadUrl,
            'runtime_available' => $app->source_type !== 'php',
        ];
    }
}
