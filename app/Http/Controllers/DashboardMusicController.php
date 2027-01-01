<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServesMusicFiles;
use App\Http\Requests\StoreMusicTrackRequest;
use App\Http\Requests\UpdateMusicTrackRequest;
use App\Services\Music\MusicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardMusicController extends Controller
{
    use ServesMusicFiles;

    public function index(Request $request, MusicService $music): JsonResponse|\Illuminate\View\View
    {
        $canManage = $request->user()?->hasPermission('music.manage') ?? false;

        if ($request->expectsJson()) {
            return $this->library($request, $music);
        }

        $clientConfig = [
            'canManage' => $canManage,
            'listUrl' => route('dashboard.music.library'),
            'storeUrl' => route('dashboard.music.store'),
            'updateUrl' => route('dashboard.music.update', ['track' => '__ID__']),
            'deleteUrl' => route('dashboard.music.destroy', ['track' => '__ID__']),
            'maxAudioKb' => (int) config('music.max_audio_kb', 25600),
            'maxCoverKb' => (int) config('music.max_cover_kb', 2048),
            'maxLyricsChars' => (int) config('music.max_lyrics_chars', 100000),
            'metadataParser' => (bool) config('music.player.features.metadataParser', true),
        ];

        return view('admin.music', compact('clientConfig'));
    }

    /**
     * Daftar lengkap untuk halaman kelola musik (termasuk draft/arsip).
     */
    public function library(Request $request, MusicService $music): JsonResponse
    {
        $canManage = $request->user()?->hasPermission('music.manage') ?? false;

        return response()->json([
            'ok' => true,
            'data' => array_map(
                fn (array $track): array => $music->serializeAdmin($track),
                $music->adminTracks()
            ),
            'can_manage' => $canManage,
        ]);
    }

    /**
     * Katalog untuk pemutar musik di dashboard: hanya lagu non-arsip
     * yang ditempatkan untuk dashboard.
     */
    public function tracks(MusicService $music): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => array_map(
                fn (array $track): array => $music->serializeDashboard($track),
                $music->dashboardTracks()
            ),
        ]);
    }

    public function store(StoreMusicTrackRequest $request, MusicService $music): JsonResponse
    {
        $record = $music->create(
            $request->normalized(),
            $request->file('audio'),
            $request->file('cover'),
            (int) $request->user()->id
        );

        return response()->json([
            'ok' => true,
            'message' => 'Lagu berhasil ditambahkan.',
            'data' => $music->serializeAdmin($record),
        ], 201);
    }

    public function update(UpdateMusicTrackRequest $request, string $track, MusicService $music): JsonResponse
    {
        $record = $music->update(
            $track,
            $request->normalized(),
            $request->file('audio'),
            $request->file('cover'),
            $request->boolean('remove_cover'),
            (int) $request->user()->id
        );

        if (! $record) {
            return response()->json(['ok' => false, 'message' => 'Lagu tidak ditemukan.'], 404);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Lagu berhasil diperbarui.',
            'data' => $music->serializeAdmin($record),
        ]);
    }

    public function destroy(string $track, MusicService $music): JsonResponse
    {
        if (! $music->delete($track)) {
            return response()->json(['ok' => false, 'message' => 'Lagu tidak ditemukan.'], 404);
        }

        return response()->json(['ok' => true, 'message' => 'Lagu berhasil dihapus.']);
    }

    public function audio(string $track, MusicService $music): BinaryFileResponse
    {
        $record = $music->find($track);
        abort_unless($record !== null, 404);

        $path = $music->audioPath($record);
        abort_unless($path !== null, 404);

        return $this->musicFileResponse($path, $music->audioMime($record), $track.'.'.pathinfo($path, PATHINFO_EXTENSION));
    }

    public function cover(string $track, MusicService $music): BinaryFileResponse
    {
        $record = $music->find($track);
        abort_unless($record !== null, 404);

        $path = $music->coverPath($record);
        abort_unless($path !== null, 404);

        return $this->musicFileResponse($path, $music->coverMime($record), $track.'.'.pathinfo($path, PATHINFO_EXTENSION));
    }
}
