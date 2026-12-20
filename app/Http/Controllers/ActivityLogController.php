<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\CsvCell;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.logs');
        }

        $items = ActivityLog::query()
            ->with('user:id,name')
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', '%'.$request->action.'%'))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    public function export(Request $request): StreamedResponse
    {
        $items = ActivityLog::query()
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', '%'.$request->action.'%'))
            ->orderBy('id')
            ->cursor();

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'user_id', 'action', 'subject', 'ip', 'created_at']);
            foreach ($items as $log) {
                fputcsv($out, array_map(CsvCell::safe(...), [
                    $log->id, $log->user_id, $log->action,
                    trim(($log->subject_type ?? '').'#'.($log->subject_id ?? '')),
                    $log->ip, $log->created_at,
                ]));
            }
            fclose($out);
        }, 'activity-logs.csv', ['Content-Type' => 'text/csv']);
    }
}
