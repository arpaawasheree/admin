<?php

namespace App\Http\Controllers;

use App\Models\ChairMessage;
use App\Models\VisionItem;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VisionController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.vision');
        }

        $items = VisionItem::query()
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->orderBy('order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    protected function itemRules(): array
    {
        return [
            'type' => ['required', Rule::in(VisionItem::TYPES)],
            'headline' => 'required|string|max:100',
            'body' => 'required|string|max:240',
            'order' => 'nullable|integer|min:0|max:10000',
            'visible' => 'nullable|boolean',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->itemRules());
        $data['order'] = $data['order'] ?? (int) (VisionItem::where('type', $data['type'])->max('order') + 1);
        $data['visible'] = (bool) ($data['visible'] ?? true);

        $item = VisionItem::create($data);
        $this->logActivity('vision.create', $item);

        return response()->json(['ok' => true, 'data' => $item], 201);
    }

    public function show(VisionItem $vision)
    {
        return response()->json(['ok' => true, 'data' => $vision]);
    }

    public function update(Request $request, VisionItem $vision)
    {
        $data = $request->validate($this->itemRules());
        if (array_key_exists('visible', $data)) {
            $data['visible'] = (bool) $data['visible'];
        }
        $vision->update($data);
        $this->logActivity('vision.update', $vision);

        return response()->json(['ok' => true, 'data' => $vision->fresh()]);
    }

    public function destroy(VisionItem $vision)
    {
        $vision->delete();
        $this->logActivity('vision.delete', $vision);

        return response()->json(['ok' => true]);
    }

    /** Geser urutan naik/turun dalam tipe yang sama. */
    public function move(Request $request, VisionItem $vision)
    {
        $data = $request->validate(['direction' => 'required|in:up,down']);
        $neighbor = VisionItem::where('type', $vision->type)
            ->when($data['direction'] === 'up',
                fn ($q) => $q->where(function ($w) use ($vision) {
                    $w->where('order', '<', $vision->order)->orWhere(function ($w2) use ($vision) {
                        $w2->where('order', $vision->order)->where('id', '<', $vision->id);
                    });
                })->orderByDesc('order')->orderByDesc('id'),
                fn ($q) => $q->where(function ($w) use ($vision) {
                    $w->where('order', '>', $vision->order)->orWhere(function ($w2) use ($vision) {
                        $w2->where('order', $vision->order)->where('id', '>', $vision->id);
                    });
                })->orderBy('order')->orderBy('id'))
            ->first();

        if (! $neighbor) {
            return response()->json(['ok' => false, 'message' => 'Sudah di ujung.'], 422);
        }

        [$vision->order, $neighbor->order] = [$neighbor->order, $vision->order];
        $vision->save();
        $neighbor->save();
        $this->logActivity('vision.reorder', $vision);

        return response()->json(['ok' => true]);
    }

    public function chair()
    {
        return response()->json(['ok' => true, 'data' => ChairMessage::orderByDesc('id')->first()]);
    }

    public function updateChair(Request $request)
    {
        $data = $request->validate([
            'quote' => 'required|string|max:400',
            'name' => 'required|string|max:80',
            'title' => 'required|string|max:120',
            'visible' => 'nullable|boolean',
        ]);
        if (array_key_exists('visible', $data)) {
            $data['visible'] = (bool) $data['visible'];
        }
        $chair = ChairMessage::orderByDesc('id')->first() ?? new ChairMessage;
        $chair->fill($data)->save();
        $this->logActivity('vision.chair', $chair);

        return response()->json(['ok' => true, 'data' => $chair->fresh()]);
    }
}
