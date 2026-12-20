<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberRequest;
use App\Models\Member;
use App\Support\PublicImageUpload;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MemberController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.members');
        }

        $items = Member::query()
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('name', 'like', '%'.$request->q.'%')->orWhere('role', 'like', '%'.$request->q.'%');
            }))
            ->when($request->filled('division'), fn ($q) => $q->where('division', $request->division))
            ->when($request->get('status') === 'active', fn ($q) => $q->where('visible', true))
            ->when($request->get('status') === 'hidden', fn ($q) => $q->where('visible', false))
            ->orderBy('order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    public function store(MemberRequest $request)
    {
        $data = $request->validated();
        $data['image'] = $this->storePhoto($request);
        $data['focal_x'] = $data['focal_x'] ?? 50;
        $data['focal_y'] = $data['focal_y'] ?? 50;
        unset($data['photo']);
        $data['visible'] = (bool) ($data['visible'] ?? true);

        $member = Member::create($data);
        $this->logActivity('member.create', $member);

        return response()->json(['ok' => true, 'data' => $member], 201);
    }

    public function show(Member $member)
    {
        return response()->json(['ok' => true, 'data' => $member]);
    }

    public function update(MemberRequest $request, Member $member)
    {
        $data = $request->validated();
        if ($request->hasFile('photo')) {
            $oldImage = $member->image;
            $data['image'] = $this->storePhoto($request);
        }
        unset($data['photo']);
        if (array_key_exists('visible', $data)) {
            $data['visible'] = (bool) $data['visible'];
        }

        $member->update($data);
        if (isset($oldImage)) {
            $this->deleteStoredPhoto($oldImage);
        }
        $this->logActivity('member.update', $member);

        return response()->json(['ok' => true, 'data' => $member->fresh()]);
    }

    public function destroy(Member $member)
    {
        $this->deleteStoredPhoto($member->image);
        $member->delete();
        $this->logActivity('member.delete', $member);

        return response()->json(['ok' => true]);
    }

    protected function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        return app(PublicImageUpload::class)->store($request->file('photo'), 'members', 'photo');
    }

    protected function deleteStoredPhoto(?string $image): void
    {
        if (! $image || str_starts_with($image, 'images/')) {
            return;
        }
        Storage::disk('public')->delete($image);
    }
}
