<?php

namespace App\Http\Controllers;

use App\Http\Requests\FaqRequest;
use App\Models\Faq;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.faq');
        }

        $items = Faq::query()
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('q', 'like', '%'.$request->q.'%')->orWhere('a', 'like', '%'.$request->q.'%');
            }))
            ->orderBy('order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    public function store(FaqRequest $request)
    {
        $data = $request->validated();
        $data['order'] = $data['order'] ?? (int) (Faq::max('order') + 1);
        $data['visible'] = (bool) ($data['visible'] ?? true);

        $faq = Faq::create($data);
        $this->logActivity('faq.create', $faq);

        return response()->json(['ok' => true, 'data' => $faq], 201);
    }

    public function show(Faq $faq)
    {
        return response()->json(['ok' => true, 'data' => $faq]);
    }

    public function update(FaqRequest $request, Faq $faq)
    {
        $data = $request->validated();
        if (array_key_exists('visible', $data)) {
            $data['visible'] = (bool) $data['visible'];
        }
        $faq->update($data);
        $this->logActivity('faq.update', $faq);

        return response()->json(['ok' => true, 'data' => $faq->fresh()]);
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();
        $this->logActivity('faq.delete', $faq);

        return response()->json(['ok' => true]);
    }

    /** Geser urutan naik/turun dengan menukar nilai order dengan tetangga. */
    public function move(Request $request, Faq $faq)
    {
        $data = $request->validate(['direction' => 'required|in:up,down']);
        $neighbor = Faq::query()
            ->when($data['direction'] === 'up',
                fn ($q) => $q->where('order', '<=', $faq->order)->where('id', '!=', $faq->id)->orderByDesc('order')->orderByDesc('id'),
                fn ($q) => $q->where('order', '>=', $faq->order)->where('id', '!=', $faq->id)->orderBy('order')->orderBy('id'))
            ->first();

        if (! $neighbor) {
            return response()->json(['ok' => false, 'message' => 'Sudah di ujung.'], 422);
        }

        [$faq->order, $neighbor->order] = [$neighbor->order, $faq->order];
        $faq->save();
        $neighbor->save();
        $this->logActivity('faq.reorder', $faq);

        return response()->json(['ok' => true]);
    }
}
