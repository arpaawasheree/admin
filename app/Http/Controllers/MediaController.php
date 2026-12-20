<?php

namespace App\Http\Controllers;

use App\Http\Requests\MediaUploadRequest;
use App\Models\MediaItem;
use App\Support\PublicImageUpload;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.media');
        }

        $items = MediaItem::query()
            ->when($request->filled('album_id'), fn ($q) => $q->where('album_id', $request->album_id))
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->kategori))
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString();

        $usage = (int) MediaItem::sum('size');

        return response()->json(['ok' => true, 'data' => $items, 'storage_bytes' => $usage]);
    }

    public function store(MediaUploadRequest $request)
    {
        $saved = [];

        foreach ($request->file('files') as $index => $file) {
            $path = app(PublicImageUpload::class)->store($file, 'media', "files.{$index}");
            $filename = basename($path);

            $saved[] = MediaItem::create([
                'filename' => $filename,
                'path' => $path,
                'mime' => Storage::disk('public')->mimeType($path),
                'size' => Storage::disk('public')->size($path),
                'album_id' => $request->album_id,
                'kategori' => $request->kategori,
            ]);
        }

        $this->logActivity('media.upload');

        return response()->json(['ok' => true, 'data' => $saved], 201);
    }

    public function destroy(MediaItem $medium)
    {
        Storage::disk('public')->delete($medium->path);
        $medium->delete();
        $this->logActivity('media.delete', $medium);

        return response()->json(['ok' => true]);
    }
}
