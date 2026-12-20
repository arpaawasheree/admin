<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.settings');
        }

        return response()->json([
            'ok' => true,
            'data' => Setting::where('key', 'not like', 'website_copy.%')->orderBy('key')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string|max:80',
            'settings.*.value' => 'nullable|string',
        ]);

        foreach ($data['settings'] as $row) {
            Setting::updateOrCreate(['key' => $row['key']], ['value' => $row['value'] ?? null]);
        }
        $this->logActivity('settings.update');

        return response()->json(['ok' => true]);
    }
}
