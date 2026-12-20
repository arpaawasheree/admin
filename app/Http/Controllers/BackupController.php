<?php

namespace App\Http\Controllers;

use App\Support\CsvCell;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use ZipArchive;

class BackupController extends Controller
{
    use LogsActivity;

    /** Kolom sensitif yang TIDAK PERNAH ikut diekspor. */
    public const HIDDEN_COLUMNS = ['password', 'password_hash', 'remember_token'];

    /** Tabel teknis yang dikecualikan (sesi menyimpan IP, antrean/cache bukan data admin). */
    public const EXCLUDED_TABLES = [
        'sessions', 'password_reset_tokens',
        'cache', 'cache_locks', 'job_batches', 'jobs', 'failed_jobs',
        'migrations',
    ];

    /** Daftar tabel yang boleh diekspor (whitelist eksplisit). */
    public const ALLOWED_TABLES = [
        'roles', 'permissions', 'permission_role',
        'members', 'works',
        'faqs', 'announcements', 'gallery_items', 'media_items', 'albums',
        'aspirations', 'activity_logs',
        'settings',
        'socials', 'testimonials', 'hero_photos',
    ];

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.backup');
        }

        $tables = collect($this->tables())
            ->map(fn ($t) => ['table' => $t, 'rows' => DB::table($t)->count()]);

        return response()->json(['ok' => true, 'data' => $tables]);
    }

    public function exportCsv(string $table)
    {
        $table = $this->guardTable($table);
        $columns = $this->exportColumns($table);
        $name = "backup-{$table}-".now()->format('Ymd-His').'.csv';
        $this->logActivity('backup.export', null);

        return response()->streamDownload(function () use ($table, $columns) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $columns);
            DB::table($table)->orderBy('id')->chunk(500, function ($rows) use ($out, $columns) {
                foreach ($rows as $row) {
                    $line = [];
                    foreach ($columns as $c) {
                        $line[] = $this->cell($row->{$c} ?? null);
                    }
                    fputcsv($out, $line);
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }

    public function exportJson(string $table)
    {
        $table = $this->guardTable($table);
        $columns = $this->exportColumns($table);
        $rows = DB::table($table)->orderBy('id')->get($columns)->map(fn ($r) => (array) $r)->all();
        $this->logActivity('backup.export', null);

        return response()->json(['ok' => true, 'table' => $table, 'columns' => $columns, 'data' => $rows]);
    }

    /** ZIP semua tabel (masing-masing satu CSV). Hanya baca, tidak menghapus apa pun. */
    public function exportAll()
    {
        $stamp = now()->format('Ymd-His');
        $path = tempnam(storage_path('app'), 'backup-');
        if ($path === false) {
            throw new RuntimeException('Unable to create the backup archive.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->deleteTemporaryFile($path);
            throw new RuntimeException('Unable to open the backup archive.');
        }

        $csvPaths = [];
        $closed = false;
        try {
            foreach ($this->tables() as $table) {
                $csvPath = tempnam(storage_path('app'), 'backup-csv-');
                if ($csvPath === false) {
                    throw new RuntimeException('Unable to create a temporary CSV file.');
                }
                $csvPaths[] = $csvPath;
                $csv = fopen($csvPath, 'w');
                if ($csv === false) {
                    throw new RuntimeException('Unable to open a temporary CSV file.');
                }
                $columns = $this->exportColumns($table);
                try {
                    if (fputcsv($csv, $columns) === false) {
                        throw new RuntimeException('Unable to write the backup CSV header.');
                    }
                    DB::table($table)->orderBy('id')->chunk(500, function ($rows) use ($csv, $columns) {
                        foreach ($rows as $row) {
                            $written = fputcsv($csv, array_map(
                                fn ($column) => $this->cell($row->{$column} ?? null),
                                $columns
                            ));
                            if ($written === false) {
                                throw new RuntimeException('Unable to write a backup CSV row.');
                            }
                        }
                    });
                } finally {
                    fclose($csv);
                }
                if (! $zip->addFile($csvPath, "{$table}.csv")) {
                    throw new RuntimeException("Unable to add {$table} to the backup archive.");
                }
            }
            if (! $zip->close()) {
                throw new RuntimeException('Unable to finalize the backup archive.');
            }
            $closed = true;
        } finally {
            if (! $closed) {
                $zip->close();
                $this->deleteTemporaryFile($path);
            }
            foreach ($csvPaths as $csvPath) {
                $this->deleteTemporaryFile($csvPath);
            }
        }
        $this->logActivity('backup.export-all', null);

        return response()->download($path, "backup-semua-{$stamp}.zip", ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }

    /** @return list<string> */
    protected function tables(): array
    {
        return collect(self::ALLOWED_TABLES)
            ->filter(fn ($t) => Schema::hasTable($t))
            ->values()->all();
    }

    protected function guardTable(string $table): string
    {
        abort_unless(in_array($table, $this->tables(), true), 404, 'Tabel tidak tersedia.');

        return $table;
    }

    /** @return list<string> */
    protected function exportColumns(string $table): array
    {
        return collect(Schema::getColumnListing($table))
            ->reject(fn ($c) => in_array($c, self::HIDDEN_COLUMNS, true))
            ->values()->all();
    }

    protected function cell(mixed $v): mixed
    {
        if ($v instanceof \Stringable || is_object($v)) {
            $v = (string) $v;
        }

        return CsvCell::safe($v);
    }

    protected function deleteTemporaryFile(string $path): void
    {
        if (file_exists($path) && ! @unlink($path)) {
            logger()->warning('Unable to delete temporary backup file.', ['path' => $path]);
        }
    }
}
