<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Aspiration;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\RecruitmentApplication;
use App\Models\Work;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.dashboard');
        }
        $user = $request->user();
        $can = fn (string $p) => $user && $user->hasPermission($p);

        $stats = [
            'anggota' => Member::where('visible', true)->count(),
            'karya' => Work::where('visible', true)->count(),
            'galeri' => GalleryItem::where('visible', true)->count(),
            'aspirasi_belum_dibaca' => $can('inbox.view') ? Aspiration::whereNull('read_at')->count() : 0,
            'pendaftar_baru' => $can('recruitment.view') ? RecruitmentApplication::whereNull('read_at')->count() : 0,
        ];

        // Selalu kirim 30 titik (termasuk hari tanpa aktivitas) agar grafik
        // tidak melebar menjadi satu batang raksasa saat data sedikit.
        $start = now()->subDays(29)->startOfDay();
        $activityRows = ActivityLog::select(DB::raw('date(created_at) as day'), DB::raw('count(*) as total'))
            ->where('created_at', '>=', $start)
            ->groupBy('day')
            ->pluck('total', 'day');

        $activity30 = collect(range(0, 29))->map(function (int $i) use ($start, $activityRows) {
            $day = $start->copy()->addDays($i)->toDateString();

            return ['day' => $day, 'total' => (int) ($activityRows[$day] ?? 0)];
        })->all();

        $recent = ActivityLog::with('user:id,name')->latest('id')->limit(10)->get();

        $needs = [
            'aspirasi' => $can('inbox.view') ? Aspiration::whereNull('read_at')->count() : 0,
            'pendaftar' => $can('recruitment.view') ? RecruitmentApplication::whereNull('read_at')->count() : 0,
        ];

        return response()->json([
            'ok' => true,
            'stats' => $stats,
            'activity30' => $activity30,
            'recent' => $recent,
            'needs' => $needs,
        ]);
    }

    /** Global search: hanya data yang boleh diakses level tersebut. */
    public function search(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['ok' => true, 'data' => []]);
        }
        $user = $request->user();
        $can = fn (string $p) => $user && $user->hasPermission($p);
        $like = '%'.$q.'%';

        $out = [];
        if ($can('members.view')) {
            foreach (Member::where('name', 'like', $like)->limit(5)->get(['id', 'name']) as $m) {
                $out[] = ['tipe' => 'Anggota', 'judul' => $m->name, 'url' => route('dashboard.members.index')];
            }
        }
        if ($can('works.view')) {
            foreach (Work::where('title', 'like', $like)->limit(5)->get(['id', 'title']) as $w) {
                $out[] = ['tipe' => 'Karya', 'judul' => $w->title, 'url' => route('dashboard.works.index')];
            }
        }

        return response()->json(['ok' => true, 'data' => $out]);
    }

    /** Sesi admin aktif (hanya yang login, bukan pengunjung publik). */
    public function sessions()
    {
        $items = DB::table('sessions as s')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->whereNotNull('s.user_id')
            ->orderByDesc('s.last_activity')
            ->limit(50)
            ->get(['s.id', 's.ip_address', 's.user_agent', 's.last_activity', 'u.name', 'u.email']);

        return response()->json(['ok' => true, 'data' => $items]);
    }

    /** Cabut semua sesi kecuali sesi sendiri. */
    public function revokeSessions(Request $request)
    {
        $mine = $request->session()->getId();
        $count = DB::table('sessions')->where('id', '!=', $mine)->whereNotNull('user_id')->delete();

        return response()->json(['ok' => true, 'revoked' => $count]);
    }
}
