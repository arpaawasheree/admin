<?php

namespace App\Http\Controllers;

use App\Models\SiteMedia;
use App\Support\PublicImageUpload;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SiteMediaController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.media');
        }

        $items = SiteMedia::query()
            ->when($request->filled('kind'), fn ($q) => $q->where('kind', $request->kind))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('title', 'like', '%'.$request->q.'%')->orWhere('description', 'like', '%'.$request->q.'%');
            }))
            ->orderBy('order')
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    protected function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(SiteMedia::KINDS)],
            'title' => 'nullable|string|max:200',
            'description' => 'nullable|string|max:1000',
            'image_alt' => 'nullable|string|max:255',
            'focal_x' => 'nullable|numeric|between:0,100',
            'focal_y' => 'nullable|numeric|between:0,100',
            'category' => ['nullable', 'string', 'max:60', Rule::in(SiteMedia::GALLERY_CATEGORIES)],
            'label' => 'nullable|string|max:100',
            'order' => 'nullable|integer|min:0|max:10000',
            'visible' => 'nullable|boolean',
            'image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        if (! $request->hasFile('image_file')) {
            return response()->json(['ok' => false, 'message' => 'Gambar wajib diunggah.'], 422);
        }
        $data['image'] = app(PublicImageUpload::class)->store($request->file('image_file'), 'site-media');
        $data['focal_x'] = $data['focal_x'] ?? 50;
        $data['focal_y'] = $data['focal_y'] ?? 50;
        unset($data['image_file']);
        $data['order'] = $data['order'] ?? (int) (SiteMedia::where('kind', $data['kind'])->max('order') + 1);
        $data['visible'] = (bool) ($data['visible'] ?? true);

        $item = SiteMedia::create($data);
        $this->logActivity('media.create', $item);

        return response()->json(['ok' => true, 'data' => $item], 201);
    }

    public function show(SiteMedia $siteMedium)
    {
        return response()->json(['ok' => true, 'data' => $siteMedium]);
    }

    public function update(Request $request, SiteMedia $siteMedium)
    {
        $data = $request->validate($this->rules());
        if ($request->hasFile('image_file')) {
            $oldImage = $siteMedium->image;
            $data['image'] = app(PublicImageUpload::class)->store($request->file('image_file'), 'site-media');
        }
        unset($data['image_file']);
        if (array_key_exists('visible', $data)) {
            $data['visible'] = (bool) $data['visible'];
        }
        $siteMedium->update($data);
        if (isset($oldImage)) {
            $this->deleteStoredImage($oldImage);
        }
        $this->logActivity('media.update', $siteMedium);

        return response()->json(['ok' => true, 'data' => $siteMedium->fresh()]);
    }

    public function destroy(SiteMedia $siteMedium)
    {
        $this->deleteStoredImage($siteMedium->image);
        $siteMedium->delete();
        $this->logActivity('media.delete', $siteMedium);

        return response()->json(['ok' => true]);
    }

    /** Geser urutan naik/turun dalam kind yang sama. */
    public function move(Request $request, SiteMedia $siteMedium)
    {
        $data = $request->validate(['direction' => 'required|in:up,down']);
        $neighbor = SiteMedia::where('kind', $siteMedium->kind)
            ->when($data['direction'] === 'up',
                fn ($q) => $q->where('order', '<=', $siteMedium->order)->where('id', '!=', $siteMedium->id)->orderByDesc('order')->orderByDesc('id'),
                fn ($q) => $q->where('order', '>=', $siteMedium->order)->where('id', '!=', $siteMedium->id)->orderBy('order')->orderBy('id'))
            ->first();

        if (! $neighbor) {
            return response()->json(['ok' => false, 'message' => 'Sudah di ujung.'], 422);
        }

        [$siteMedium->order, $neighbor->order] = [$neighbor->order, $siteMedium->order];
        $siteMedium->save();
        $neighbor->save();
        $this->logActivity('media.reorder', $siteMedium);

        return response()->json(['ok' => true]);
    }

    /** Hapus file lama HANYA bila di storage publik; JANGAN pernah menyentuh public/images/. */
    protected function deleteStoredImage(?string $image): void
    {
        if (! $image || str_starts_with($image, 'images/')) {
            return;
        }
        Storage::disk('public')->delete($image);
    }
}
