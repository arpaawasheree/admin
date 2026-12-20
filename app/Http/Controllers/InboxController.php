<?php

namespace App\Http\Controllers;

use App\Models\Aspiration;
use App\Support\CsvCell;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InboxController extends Controller
{
    use LogsActivity;

    public function aspirations(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.inbox');
        }

        $items = Aspiration::query()
            ->when($request->get('filter') === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($request->get('filter') === 'read', fn ($q) => $q->whereNotNull('read_at'))
            ->orderByRaw('read_at IS NOT NULL, created_at DESC')
            ->paginate(25)
            ->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    public function readAspiration(Aspiration $aspiration)
    {
        $aspiration->read_at = now();
        $aspiration->save();
        $this->logActivity('inbox.read', $aspiration);

        return response()->json(['ok' => true, 'data' => $aspiration->fresh()]);
    }

    public function destroyAspiration(Aspiration $aspiration)
    {
        $aspiration->delete();
        $this->logActivity('inbox.delete', $aspiration);

        return response()->json(['ok' => true]);
    }

    public function exportAspirasi(): StreamedResponse
    {
        return $this->csv('aspirasi.csv', ['id', 'message', 'created_at', 'read_at'],
            Aspiration::orderBy('id')->cursor()->map(fn ($a) => [$a->id, $a->message, $a->created_at, $a->read_at]));
    }

    protected function csv(string $filename, array $head, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $head);
            foreach ($rows as $row) {
                fputcsv($out, array_map(CsvCell::safe(...), (array) $row));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
