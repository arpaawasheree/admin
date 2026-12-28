<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LevelAccessSeeder extends Seeder
{
    public const PERMISSIONS = [
        'dashboard.view' => 'Melihat dashboard',
        'members.view' => 'Melihat anggota',
        'members.manage' => 'Mengelola anggota',
        'works.view' => 'Melihat karya',
        'works.manage' => 'Mengelola karya',
        'articles.view' => 'Melihat artikel',
        'articles.manage' => 'Mengelola artikel',
        'faq.manage' => 'Mengelola FAQ',
        'announcements.manage' => 'Mengelola pengumuman',
        'gallery.view' => 'Melihat galeri',
        'gallery.manage' => 'Mengelola galeri',
        'vision.manage' => 'Mengelola Visi & Misi',
        'recruitment.view' => 'Melihat pendaftaran',
        'recruitment.manage' => 'Mengelola pendaftaran',
        'inbox.view' => 'Melihat inbox aspirasi',
        'inbox.manage' => 'Mengelola inbox aspirasi',
        'logs.view' => 'Melihat log aktivitas',
        'users.view' => 'Melihat akun',
        'users.manage' => 'Mengelola akun',
        'roles.view' => 'Melihat hak akses',
        'roles.manage' => 'Mengelola hak akses',
        'settings.manage' => 'Mengelola pengaturan',
        'backup.manage' => 'Mengelola backup',
        'music.view' => 'Melihat daftar musik',
        'music.manage' => 'Mengelola musik',
    ];

    public const PJ_PERMISSIONS = [
        'dashboard.view',
        'members.view', 'members.manage',
        'works.view', 'works.manage',
        'articles.view', 'articles.manage',
        'gallery.view', 'gallery.manage',
        'vision.manage',
        'recruitment.view', 'recruitment.manage',
        'music.view', 'music.manage',
    ];

    public const MEMBER_PERMISSIONS = [
        'dashboard.view',
        'members.view',
        'works.view',
        'gallery.view',
        'music.view',
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label]);
        }

        // Password level (lama, opsional): hanya diisi bila env tersedia.
        // Login memakai password PER PENGGUNA (users.password); hash level
        // dipertahankan untuk kompatibilitas dan tidak lagi dipakai login.
        $levelPasswords = [
            'developer' => (string) env('LEVEL_DEVELOPER_PASSWORD', ''),
            'penanggung-jawab' => (string) env('LEVEL_PJ_PASSWORD', ''),
            'member' => (string) env('LEVEL_MEMBER_PASSWORD', ''),
        ];

        $dev = Role::firstOrCreate(
            ['slug' => 'developer'],
            ['name' => 'Developer', 'label' => 'Akses penuh, tidak boleh dikurangi']
        );
        // Nama tampilan selalu dinormalisasi (mis. PJ lama -> Penanggung Jawab).
        $dev->forceFill(['name' => 'Developer', 'label' => 'Akses penuh, tidak boleh dikurangi'])->save();
        // Developer selalu penuh: tidak dapat dikurangi, juga tidak oleh seeder lain.
        $dev->permissions()->sync(Permission::pluck('id')->all());
        if ($levelPasswords['developer'] !== '') {
            $dev->forceFill(['password_hash' => Hash::make($levelPasswords['developer'])])->save();
        }

        // Penanggung Jawab & Member: sinkronisasi default HANYA saat pertama dibuat,
        // agar ubahan Developer lewat halaman Hak Akses tidak tertimpa seed ulang.
        $pj = Role::firstOrCreate(
            ['slug' => 'penanggung-jawab'],
            ['name' => 'Penanggung Jawab', 'label' => 'Koordinator divisi']
        );
        $pj->forceFill(['name' => 'Penanggung Jawab'])->save();
        if ($pj->wasRecentlyCreated) {
            $pj->permissions()->sync(Permission::whereIn('name', self::PJ_PERMISSIONS)->pluck('id')->all());
        } else {
            // Role lama: tambahkan default baru TANPA menghapus ubahan Developer.
            $pj->permissions()->syncWithoutDetaching(Permission::whereIn('name', self::PJ_PERMISSIONS)->pluck('id')->all());
        }
        if ($levelPasswords['penanggung-jawab'] !== '') {
            $pj->forceFill(['password_hash' => Hash::make($levelPasswords['penanggung-jawab'])])->save();
        }

        $member = Role::firstOrCreate(
            ['slug' => 'member'],
            ['name' => 'Member', 'label' => 'Anggota (4 izin)']
        );
        $member->forceFill(['name' => 'Member'])->save();
        if ($member->wasRecentlyCreated) {
            $member->permissions()->sync(Permission::whereIn('name', self::MEMBER_PERMISSIONS)->pluck('id')->all());
        } else {
            $member->permissions()->syncWithoutDetaching(Permission::whereIn('name', self::MEMBER_PERMISSIONS)->pluck('id')->all());
        }
        if ($levelPasswords['member'] !== '') {
            $member->forceFill(['password_hash' => Hash::make($levelPasswords['member'])])->save();
        }

        $this->importAccountsCsv();

        $devCount = User::whereHas('role', fn ($q) => $q->where('slug', 'developer'))->where('is_active', true)->count();
        if ($devCount < 1) {
            throw new \RuntimeException('Minimal 1 akun Developer aktif wajib ada.');
        }
        $this->command->info("LevelAccessSeeder: Developer={$devCount} akun aktif.");
    }

    protected function importAccountsCsv(): void
    {
        $path = database_path('seeders/data/accounts.csv');
        if (! is_file($path)) {
            $this->command->warn("accounts.csv tidak ditemukan di {$path}, lewati impor akun.");

            return;
        }
        $rows = $this->readCsv($path);
        $errors = [];
        $ok = 0;
        $seen = [];
        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $username = trim((string) ($row['username'] ?? ''));
            $nama = trim((string) ($row['nama'] ?? ''));
            $level = trim((string) ($row['level'] ?? ''));
            $divisi = trim((string) ($row['divisi'] ?? ''));
            // Menerima "penanggung jawab", "penanggung-jawab", dan alias lama "pj".
            $slug = match (strtolower($level)) {
                'developer' => 'developer',
                'pj', 'penanggung jawab', 'penanggung jawab divisi', 'penanggung-jawab' => 'penanggung-jawab',
                'member', 'anggota' => 'member',
                default => null,
            };

            $fail = function (string $msg) use (&$errors, $line, $username) {
                $errors[] = "Baris {$line} (username={$username}): {$msg}";
            };
            if (! preg_match(User::USERNAME_PATTERN, $username)) {
                $fail('format username salah (a-z 0-9 . _ - , 3-30 karakter).');

                continue;
            }
            if (isset($seen[$username])) {
                $fail('duplikat di file CSV.');

                continue;
            }
            $seen[$username] = true;
            if ($nama === '') {
                $fail('nama kosong.');

                continue;
            }
            $role = $slug ? Role::where('slug', $slug)->first() : null;
            if (! $role) {
                $fail("level '{$level}' tidak dikenal (Developer/Penanggung Jawab/Member).");

                continue;
            }
            if ($divisi !== '' && ! in_array($divisi, User::DIVISIONS, true)) {
                $fail("divisi '{$divisi}' tidak dikenal (".implode(', ', User::DIVISIONS).').');

                continue;
            }
            // Seed ulang TIDAK BOLEH menimpa password yang sudah diganti pengguna.
            $existing = User::where('username', $username)->first();
            if ($existing) {
                $existing->forceFill([
                    'name' => $nama,
                    'role_id' => $role->id,
                    'division' => $divisi ?: null,
                    'is_active' => true,
                    'status' => 'active',
                ])->save();
            } else {
                User::create([
                    'username' => $username,
                    'name' => $nama,
                    'role_id' => $role->id,
                    'division' => $divisi ?: null,
                    'is_active' => true,
                    'status' => 'active',
                    'email' => $username.'@accounts.local',
                    'password' => Hash::make(Str::random(40)),
                ]);
                $this->command->warn("Akun baru {$username}: password acak (Developer wajib me-reset via halaman Akun & Level).");
            }
            $ok++;
        }
        foreach ($errors as $e) {
            $this->command->warn($e);
        }
        $this->command->info("Impor akun: {$ok} OK, ".count($errors).' bermasalah (lihat peringatan di atas).');
        if ($ok === 0 && count($errors) > 0) {
            throw new \RuntimeException('Semua baris accounts.csv tidak valid. Perbaiki file lalu jalankan ulang.');
        }
    }

    /** @return array<int, array<string, string>> */
    protected function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return [];
        }
        $head = fgetcsv($handle);
        if (! $head) {
            fclose($handle);

            return [];
        }
        $head = array_map(fn ($h) => strtolower(trim((string) $h)), $head);
        $out = [];
        while (($line = fgetcsv($handle)) !== false) {
            if (count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $out[] = array_combine($head, array_pad($line, count($head), ''));
        }
        fclose($handle);

        return $out;
    }
}
