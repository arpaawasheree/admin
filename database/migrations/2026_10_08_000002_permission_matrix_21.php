<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Matriks izin baru (21 izin). Menghapus izin usang menu yang dihapus
     * (Artikel, Event, Presensi, Halaman, Game) beserta baris pivot-nya,
     * lalu menambah izin baru. Idempotent, tanpa menghapus tabel/data lain.
     */
    public const LABELS = [
        'dashboard.view' => 'Melihat dashboard',
        'members.view' => 'Melihat anggota',
        'members.manage' => 'Mengelola anggota',
        'works.view' => 'Melihat karya',
        'works.manage' => 'Mengelola karya',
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
    ];

    public const OBSOLETE = [
        'articles.view', 'articles.create', 'articles.edit', 'articles.delete', 'articles.publish',
        'events.view', 'events.manage',
        'games.view', 'games.manage',
        'attendance.view', 'attendance.manage',
        'pages.manage',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }
        $obsoleteIds = Permission::whereIn('name', self::OBSOLETE)->pluck('id')->all();
        if ($obsoleteIds !== []) {
            DB::table('permission_role')->whereIn('permission_id', $obsoleteIds)->delete();
            Permission::whereIn('id', $obsoleteIds)->delete();
        }
        foreach (self::LABELS as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label]);
        }
        $dev = Role::where('slug', 'developer')->orWhere('name', 'Developer')->first();
        if ($dev) {
            $dev->permissions()->sync(Permission::pluck('id')->all());
        }
        // Ganti nama tampilan PJ -> Penanggung Jawab (slug tetap, rujukan kode aman).
        Role::where('slug', 'penanggung-jawab')->orWhere('name', 'PJ')->update([
            'slug' => 'penanggung-jawab',
            'name' => 'Penanggung Jawab',
        ]);
    }

    public function down(): void
    {
        // Sengaja tidak mengembalikan izin usang: penghapusan bersifat final.
    }
};
