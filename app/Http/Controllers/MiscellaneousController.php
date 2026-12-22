<?php

namespace App\Http\Controllers;

use App\Models\MiscellaneousApp;
use App\Services\MiscellaneousAppCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MiscellaneousController extends Controller
{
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
        ];

        return view('admin.miscellaneous', compact('clientConfig'));
    }

    public function store(Request $request, MiscellaneousAppCatalog $catalog)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'file' => ['nullable', 'file', 'max:20480', 'extensions:html,php,zip'],
            'url' => ['nullable', 'url', 'max:2048'],
        ]);

        $file = $request->file('file');
        $url = trim((string) ($data['url'] ?? ''));
        if (($file === null) === ($url === '')) {
            throw ValidationException::withMessages([
                'file' => 'Pilih satu berkas HTML/PHP/ZIP atau masukkan URL deployment.',
            ]);
        }

        $app = $file
            ? $catalog->createFromUpload($file, $data['name'], $request->user())
            : $catalog->createFromUrl($data['name'], $url, $request->user());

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
        $contentType = match ($extension) {
            'html', 'htm' => 'text/html; charset=UTF-8',
            'css' => 'text/css; charset=UTF-8',
            'js', 'mjs' => 'text/javascript; charset=UTF-8',
            'json', 'map' => 'application/json; charset=UTF-8',
            'txt' => 'text/plain; charset=UTF-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'otf' => 'font/otf',
            'mp3' => 'audio/mpeg',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            default => abort(404),
        };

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

    private function appList(bool $canManage): array
    {
        $query = MiscellaneousApp::query()->orderBy('name');

        if (! $canManage) {
            $query->where('status', 'active')->whereIn('source_type', ['static', 'url']);
        }

        return $query->get()->map(fn (MiscellaneousApp $app) => $this->serializeApp($app))->all();
    }

    private function serializeApp(MiscellaneousApp $app): array
    {
        $launchUrl = match ($app->source_type) {
            'static' => route('dashboard.miscellaneous.content', ['app' => $app, 'path' => $app->entrypoint]),
            'url' => $app->target_url,
            default => null,
        };

        return [
            'id' => $app->id,
            'name' => $app->name,
            'source_type' => $app->source_type,
            'status' => $app->status,
            'launch_url' => $launchUrl,
            'runtime_available' => $app->source_type !== 'php',
        ];
    }
}
