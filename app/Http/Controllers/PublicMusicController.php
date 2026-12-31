<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServesMusicFiles;
use App\Services\Music\MusicService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicMusicController extends Controller
{
    use ServesMusicFiles;

    public function index(MusicService $music): JsonResponse
    {
        $tracks = array_map(
            fn (array $track): array => $music->serializePublic($track),
            $music->publicTracks()
        );

        return response()->json(['ok' => true, 'data' => $tracks]);
    }

    public function audio(string $track, MusicService $music): BinaryFileResponse
    {
        $record = $music->find($track);
        abort_unless($record && $music->isPubliclyVisible($record), 404);

        $path = $music->audioPath($record);
        abort_unless($path !== null, 404);

        return $this->musicFileResponse($path, $music->audioMime($record), $track.'.'.pathinfo($path, PATHINFO_EXTENSION));
    }

    public function cover(string $track, MusicService $music): BinaryFileResponse
    {
        $record = $music->find($track);
        abort_unless($record && $music->isPubliclyVisible($record), 404);

        $path = $music->coverPath($record);
        abort_unless($path !== null, 404);

        return $this->musicFileResponse($path, $music->coverMime($record), $track.'.'.pathinfo($path, PATHINFO_EXTENSION));
    }
}
