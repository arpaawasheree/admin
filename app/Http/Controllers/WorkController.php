<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkRequest;
use App\Models\Work;
use App\Support\PublicImageUpload;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WorkController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.works');
        }

        $items = Work::query()
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'))
            ->when($request->filled('division'), fn ($q) => $q->where('division', $request->division))
            ->when($request->get('status') === 'active', fn ($q) => $q->where('visible', true))
            ->when($request->get('status') === 'hidden', fn ($q) => $q->where('visible', false))
            ->orderBy('order')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    public function store(WorkRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['image'] = $this->storeImage($request, null);
        $data['focal_x'] = $data['focal_x'] ?? 50;
        $data['focal_y'] = $data['focal_y'] ?? 50;
        $data['focal_zoom'] = $data['focal_zoom'] ?? 1;
        unset($data['image_file']);
        $data += ['category' => 'article', 'label' => 'ARTICLE', 'link' => '#', 'demo' => '#', 'repo' => '#'];
        $data['visible'] = (bool) ($data['visible'] ?? true);
        $data['show_soon'] = (bool) ($data['show_soon'] ?? true);

        $work = Work::create($data);
        $this->logActivity('work.create', $work);

        return response()->json(['ok' => true, 'data' => $work], 201);
    }

    public function show(Work $work)
    {
        return response()->json(['ok' => true, 'data' => $work]);
    }

    public function update(WorkRequest $request, Work $work)
    {
        $data = $request->validated();
        if (($data['title'] ?? $work->title) !== $work->title) {
            $data['slug'] = $this->uniqueSlug($data['title'] ?? $work->title, $work->id);
        }
        if ($request->hasFile('image_file')) {
            $oldImage = $work->image;
            $data['image'] = $this->storeImage($request, $work);
        }
        unset($data['image_file']);
        if (array_key_exists('visible', $data)) {
            $data['visible'] = (bool) $data['visible'];
        }
        if (array_key_exists('show_soon', $data)) {
            $data['show_soon'] = (bool) $data['show_soon'];
        }

        $work->update($data);
        if (isset($oldImage)) {
            $this->deleteStoredImage($oldImage);
        }
        $this->logActivity('work.update', $work);

        return response()->json(['ok' => true, 'data' => $work->fresh()]);
    }

    public function destroy(Work $work)
    {
        $this->deleteStoredImage($work->image);
        $work->delete();
        $this->logActivity('work.delete', $work);

        return response()->json(['ok' => true]);
    }

    protected function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'karya';
        $base = substr($base, 0, 180);
        $slug = $base;
        $i = 2;
        while (Work::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $suffix = '-'.$i++;
            $slug = substr($base, 0, 200 - strlen($suffix)).$suffix;
        }

        return $slug;
    }

    protected function storeImage(Request $request, ?Work $work): ?string
    {
        if (! $request->hasFile('image_file')) {
            return $work?->image;
        }

        return app(PublicImageUpload::class)->store($request->file('image_file'), 'works');
    }

    protected function deleteStoredImage(?string $image): void
    {
        if (! $image || str_starts_with($image, 'images/')) {
            return;
        }
        Storage::disk('public')->delete($image);
    }
}
