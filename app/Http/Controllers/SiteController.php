<?php

namespace App\Http\Controllers;

use App\Models\Aspiration;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    // POST /aspirasi — Kotak Aspirasi anonim (tidak menyimpan identitas apa pun).
    public function storeAspirasi(Request $request)
    {
        // Honeypot: bot yang mengisi field tersembunyi langsung "berhasil" tanpa menyimpan.
        if ($request->filled('website')) {
            return response()->json(['ok' => true, 'message' => 'Aspirasi diterima. Terima kasih sudah menyampaikan.']);
        }

        $data = $request->validate([
            'message' => 'required|string|min:10|max:1000',
            'website' => 'nullable|string|max:0',
        ]);

        Aspiration::create(['message' => $data['message']]);

        return response()->json(['ok' => true, 'message' => 'Aspirasi diterima. Terima kasih sudah menyampaikan.']);
    }

    // GET /admin/aspirasi — daftar aspirasi (yang belum dibaca dulu).
    public function adminAspirasi()
    {
        $items = Aspiration::orderBy('read_at')->orderByDesc('created_at')->paginate(25);

        return view('admin.aspirations', ['items' => $items]);
    }

    // PATCH /admin/aspirasi/{aspiration}/read — tandai sudah dibaca.
    public function markAspirasiRead(Aspiration $aspiration)
    {
        $aspiration->read_at = now();
        $aspiration->save();

        return response()->json(['ok' => true]);
    }
}
