<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.faq');
        }

        $items = Announcement::query()
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'))
            ->orderBy('order')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    public function store(AnnouncementRequest $request)
    {
        $data = $request->validated();
        $data['order'] = $data['order'] ?? 0;
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        $announcement = Announcement::create($data);
        $this->logActivity('announcement.create', $announcement);

        return response()->json(['ok' => true, 'data' => $announcement], 201);
    }

    public function show(Announcement $announcement)
    {
        return response()->json(['ok' => true, 'data' => $announcement]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement)
    {
        $data = $request->validated();
        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = (bool) $data['is_active'];
        }
        $announcement->update($data);
        $this->logActivity('announcement.update', $announcement);

        return response()->json(['ok' => true, 'data' => $announcement->fresh()]);
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();
        $this->logActivity('announcement.delete', $announcement);

        return response()->json(['ok' => true]);
    }
}
