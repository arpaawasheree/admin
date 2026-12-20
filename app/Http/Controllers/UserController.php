<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\CsvCell;
use App\Support\PasswordPolicy;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.users');
        }

        $items = User::query()
            ->with('role:id,name')
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('name', 'like', '%'.$request->q.'%')
                    ->orWhere('username', 'like', '%'.$request->q.'%')
                    ->orWhere('email', 'like', '%'.$request->q.'%');
            }))
            ->when($request->filled('level'), fn ($q) => $q->whereHas('role', fn ($r) => $r->where('slug', $request->level)))
            ->when($request->filled('division'), fn ($q) => $q->where('division', $request->division))
            ->when($request->get('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->get('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    public function store(UserRequest $request)
    {
        $data = $request->validated();
        $isActive = (bool) ($data['is_active'] ?? true);
        $user = User::create([
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'] ?? $data['username'].'@accounts.local',
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'],
            'division' => $data['division'] ?? null,
            'is_active' => $isActive,
            'status' => $isActive ? 'active' : 'suspended',
        ]);
        $this->logActivity('user.create', $user);

        return response()->json(['ok' => true, 'data' => $user->fresh()], 201);
    }

    public function show(User $user)
    {
        return response()->json(['ok' => true, 'data' => $user->load('role:id,name')]);
    }

    public function update(UserRequest $request, User $user)
    {
        $data = $request->validated();
        $passwordChanged = ! empty($data['password']);

        $newRole = Role::find($data['role_id']);
        $this->guardLastDeveloper($user, $newRole, $data);

        // Super Admin lama tetap diproteksi.
        if ($user->isSuperAdmin() && in_array($user->role->name ?? '', ['Super Admin'], true)) {
            return response()->json(['ok' => false, 'message' => 'Super Admin tidak boleh dikunci atau diganti perannya.'], 422);
        }

        $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $user->isActive();
        $user->update([
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'] ?? $user->email,
            'role_id' => $data['role_id'],
            'division' => $data['division'] ?? null,
            'is_active' => $isActive,
            'status' => $isActive ? 'active' : 'suspended',
        ]);
        if ($passwordChanged) {
            $user->forceFill([
                'password' => Hash::make($data['password']),
            ])->save();
            $this->revokeSessions($user, $user->id === $request->user()->id ? $request->session()->getId() : null);
        }
        $this->logActivity('user.update', $user);

        return response()->json(['ok' => true, 'data' => $user->fresh()]);
    }

    /** Reset password oleh Developer: langsung permanen, sepenuhnya diganti di sini. */
    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'max:100', PasswordPolicy::rule($user->password)],
        ], [
            'password.min' => 'Password minimal 14 karakter.',
        ]);

        if ($user->id === $request->user()->id) {
            return response()->json(['ok' => false, 'message' => 'Hubungi Developer lain untuk mereset akun sendiri.'], 422);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
        ])->save();
        $this->revokeSessions($user);
        $this->logActivity('user.reset-password', $user);

        return response()->json(['ok' => true]);
    }

    public function destroy(User $user)
    {
        if ($user->isSuperAdmin() && in_array($user->role->name ?? '', ['Super Admin'], true)) {
            return response()->json(['ok' => false, 'message' => 'Super Admin tidak boleh dihapus.'], 422);
        }
        if ($this->isLastActiveDeveloper($user)) {
            return response()->json(['ok' => false, 'message' => 'Developer terakhir tidak boleh dihapus.'], 422);
        }
        if ($user->id === auth()->id()) {
            return response()->json(['ok' => false, 'message' => 'Tidak bisa menghapus akun sendiri.'], 422);
        }

        $user->delete();
        $this->logActivity('user.delete', $user);

        return response()->json(['ok' => true]);
    }

    /** Ekspor CSV tanpa password/hash. */
    public function export()
    {
        $rows = User::with('role:id,name')->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['username', 'nama', 'level', 'divisi', 'status', 'last_login_at']);
            foreach ($rows as $u) {
                fputcsv($out, [
                    CsvCell::safe($u->username), CsvCell::safe($u->name), CsvCell::safe($u->role->name ?? ''),
                    CsvCell::safe($u->division ?? ''), CsvCell::safe($u->isActive() ? 'aktif' : 'nonaktif'),
                    CsvCell::safe($u->last_login_at),
                ]);
            }
            fclose($out);
        }, 'akun.csv', ['Content-Type' => 'text/csv']);
    }

    /** Pratinjau impor CSV (maks 1 MB, 500 baris, UTF-8). */
    public function importPreview(Request $request)
    {
        $request->validate(['file' => 'required|file|max:1024']);
        $rows = $this->parseCsv($request->file('file'));
        if (count($rows) > 500) {
            return response()->json(['ok' => false, 'message' => 'Maksimal 500 baris.'], 422);
        }
        $seen = [];
        $out = [];
        foreach ($rows as $i => $r) {
            $out[] = $this->validateImportRow($r, $i + 2, $seen);
            if (! empty($r['username'])) {
                $seen[strtolower(trim((string) $r['username']))] = true;
            }
        }

        return response()->json(['ok' => true, 'data' => $out]);
    }

    /** Konfirmasi impor: buat/update per username, laporkan per baris. */
    public function importConfirm(Request $request)
    {
        $data = $request->validate([
            'rows' => 'required|array|max:500',
            'rows.*.username' => 'required|string|min:3|max:30',
            'rows.*.nama' => 'required|string|max:120',
            'rows.*.level' => 'required|string|max:50',
            'rows.*.divisi' => 'nullable|string|max:60',
        ]);
        $results = [];
        $seen = [];
        foreach ($data['rows'] as $i => $r) {
            $username = trim((string) $r['username']);
            if (isset($seen[strtolower($username)])) {
                $results[] = ['baris' => $i + 2, 'username' => $username, 'status' => 'gagal', 'pesan' => 'Duplikat di file.'];

                continue;
            }
            $seen[strtolower($username)] = true;
            $role = Role::where('name', $r['level'])->first();
            if (! preg_match(User::USERNAME_PATTERN, $username) || ! $role) {
                $results[] = ['baris' => $i + 2, 'username' => $username, 'status' => 'gagal', 'pesan' => 'Baris tidak valid.'];

                continue;
            }
            if ($role->name === 'Developer' && ($r['divisi'] ?? '') !== '' && ! in_array($r['divisi'], User::DIVISIONS, true)) {
                $results[] = ['baris' => $i + 2, 'username' => $username, 'status' => 'gagal', 'pesan' => 'Divisi tidak dikenal.'];

                continue;
            }
            // Akun BARU dapat password acak (tampil sekali di hasil, langsung permanen).
            // Impor ulang TIDAK BOLEH menimpa password yang sudah ada.
            $temp = Str::random(24);
            $existing = User::where('username', $username)->first();
            if ($existing) {
                $isDeveloper = $role->slug === 'developer' || $role->name === 'Developer';
                if ($this->isLastActiveDeveloper($existing) && ! $isDeveloper) {
                    $results[] = ['baris' => $i + 2, 'username' => $username, 'status' => 'gagal', 'pesan' => 'Developer terakhir tidak boleh diturunkan.'];

                    continue;
                }
                $existing->forceFill([
                    'name' => trim((string) $r['nama']),
                    'role_id' => $role->id,
                    'division' => $r['divisi'] ?: null,
                    'is_active' => true,
                    'status' => 'active',
                ])->save();
                $user = $existing;
                $created = false;
            } else {
                $user = User::create([
                    'username' => $username,
                    'name' => trim((string) $r['nama']),
                    'role_id' => $role->id,
                    'division' => $r['divisi'] ?: null,
                    'is_active' => true,
                    'status' => 'active',
                    'email' => $username.'@accounts.local',
                    'password' => Hash::make($temp),
                ]);
                $created = true;
            }
            $results[] = [
                'baris' => $i + 2, 'username' => $username, 'status' => 'ok',
                'pesan' => $created ? 'Dibuat.' : 'Diperbarui.',
                'sementara' => $created ? $temp : null,
            ];
            $this->logActivity('user.import', $user);
        }

        return response()->json(['ok' => true, 'data' => $results]);
    }

    protected function guardLastDeveloper(User $user, ?Role $newRole, array $data): void
    {
        $isDev = ($user->role->slug ?? null) === 'developer' || ($user->role->name ?? null) === 'Developer';
        if (! $isDev) {
            return;
        }
        $newSlug = $newRole->slug ?? null;
        $willDemote = $newRole && $newSlug !== 'developer' && $newRole->name !== 'Developer';
        $willDeactivate = array_key_exists('is_active', $data) && ! (bool) $data['is_active'];
        if (($willDemote || $willDeactivate) && $this->isLastActiveDeveloper($user)) {
            abort(response()->json(['ok' => false, 'message' => 'Developer terakhir tidak boleh dinonaktifkan/diturunkan.'], 422));
        }
    }

    protected function isLastActiveDeveloper(User $user): bool
    {
        $slug = $user->role->slug ?? null;
        if (! in_array($slug, ['developer'], true) && ($user->role->name ?? null) !== 'Developer') {
            return false;
        }
        if (! $user->isActive()) {
            return false;
        }
        $count = User::whereHas('role', fn ($q) => $q->where('slug', 'developer')->orWhere('name', 'Developer'))
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->count();

        return $count < 1;
    }

    /** @return array<int, array<string, string>> */
    protected function parseCsv($file): array
    {
        $contents = file_get_contents($file->getRealPath());
        if (! is_string($contents) || ! mb_check_encoding($contents, 'UTF-8')) {
            abort(response()->json(['ok' => false, 'message' => 'Berkas CSV harus menggunakan UTF-8.'], 422));
        }
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $contents);
        rewind($handle);
        $head = fgetcsv($handle);
        $head = array_map(fn ($h) => strtolower(trim((string) $h)), $head ?: []);
        $allowedHeaders = ['username', 'nama', 'level', 'divisi', 'status', 'last_login_at'];
        if (array_diff(['username', 'nama', 'level', 'divisi'], $head)
            || array_diff($head, $allowedHeaders)
            || count($head) !== count(array_unique($head))) {
            fclose($handle);
            abort(response()->json(['ok' => false, 'message' => 'Header CSV harus: username,nama,level,divisi.'], 422));
        }
        $out = [];
        while (($line = fgetcsv($handle)) !== false) {
            if (count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            if (count($line) !== count($head)) {
                fclose($handle);
                abort(response()->json(['ok' => false, 'message' => 'Jumlah kolom pada berkas CSV tidak sesuai.'], 422));
            }
            $out[] = array_combine($head, $line);
        }
        fclose($handle);

        return $out;
    }

    /** @return array<string, mixed> */
    protected function validateImportRow(array $r, int $line, array $seen): array
    {
        $username = trim((string) ($r['username'] ?? ''));
        $nama = trim((string) ($r['nama'] ?? ''));
        // Terima "Penanggung Jawab", "penanggung-jawab", dan alias lama "pj".
        $levelIn = trim((string) ($r['level'] ?? ''));
        $slug = match (strtolower($levelIn)) {
            'developer' => 'developer',
            'penanggung jawab', 'penanggung jawab divisi', 'penanggung-jawab', 'pj' => 'penanggung-jawab',
            'member', 'anggota' => 'member',
            default => null,
        };
        $level = $slug ? (Role::where('slug', $slug)->first()->name ?? $levelIn) : $levelIn;
        $divisi = trim((string) ($r['divisi'] ?? ''));
        $problems = [];
        if (! preg_match(User::USERNAME_PATTERN, $username)) {
            $problems[] = 'Format username salah.';
        } elseif (isset($seen[strtolower($username)])) {
            $problems[] = 'Duplikat di file.';
        } elseif (User::where('username', $username)->exists()) {
            // Duplikat DB = update, bukan error (dilaporkan sebagai info).
        }
        if ($nama === '') {
            $problems[] = 'Nama kosong.';
        } elseif (mb_strlen($nama) > 120) {
            $problems[] = 'Nama maksimal 120 karakter.';
        }
        if ($slug === null) {
            $problems[] = 'Level tidak dikenal.';
        }
        if ($divisi !== '' && ! in_array($divisi, User::DIVISIONS, true)) {
            $problems[] = 'Divisi tidak dikenal.';
        }

        return ['baris' => $line, 'username' => $username, 'nama' => $nama, 'level' => $level, 'divisi' => $divisi, 'valid' => count($problems) === 0, 'masalah' => $problems];
    }

    protected function revokeSessions(User $user, ?string $exceptSessionId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($exceptSessionId, fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();
    }
}
