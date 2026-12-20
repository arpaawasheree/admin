<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'dashboard.view' => 'Melihat dashboard',
            'articles.view' => 'Melihat artikel',
            'articles.create' => 'Membuat artikel',
            'articles.edit' => 'Mengubah artikel',
            'articles.delete' => 'Menghapus artikel',
            'articles.publish' => 'Menerbitkan artikel',
            'gallery.view' => 'Melihat galeri',
            'gallery.manage' => 'Mengunggah dan menghapus media',
            'events.view' => 'Melihat event',
            'events.manage' => 'Mengelola event',
            'games.view' => 'Melihat game',
            'games.manage' => 'Mengelola game',
            'users.view' => 'Melihat pengguna',
            'users.manage' => 'Mengelola pengguna',
            'roles.view' => 'Melihat peran',
            'roles.manage' => 'Mengelola peran',
            'settings.manage' => 'Mengelola pengaturan',
            'inbox.view' => 'Melihat inbox',
            'inbox.manage' => 'Mengelola inbox',
            'pages.manage' => 'Mengelola halaman',
        ];

        foreach ($permissions as $name => $label) {
            Permission::firstOrCreate(['name' => $name], ['label' => $label]);
        }

        $all = Permission::pluck('id')->all();

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin'], ['label' => 'Akses penuh, tidak boleh dihapus']);
        $superAdmin->permissions()->sync($all);

        $admin = Role::firstOrCreate(['name' => 'Admin'], ['label' => 'Akses penuh kecuali kelola peran']);
        $admin->permissions()->sync(
            Permission::where('name', '!=', 'roles.manage')->pluck('id')->all()
        );

        $editor = Role::firstOrCreate(['name' => 'Editor'], ['label' => 'Kelola konten']);
        $editor->permissions()->sync(Permission::whereIn('name', [
            'dashboard.view',
            'articles.view', 'articles.create', 'articles.edit', 'articles.publish',
            'gallery.view', 'gallery.manage',
            'events.view', 'games.view', 'inbox.view',
        ])->pluck('id')->all());

        $viewer = Role::firstOrCreate(['name' => 'Viewer'], ['label' => 'Lihat dashboard saja']);
        $viewer->permissions()->sync(
            Permission::where('name', 'dashboard.view')->pluck('id')->all()
        );

        // PENTING: ganti password ini setelah login pertama.
        // Aman dijalankan ulang: user lama tidak dibuat duplikat, password tidak direset,
        // tapi role + status selalu dikembalikan ke Super Admin aktif.
        $admin = User::firstOrCreate(
            ['email' => 'admin@smaga.local'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role_id' => $superAdmin->id,
                'status' => 'active',
            ]
        );
        $admin->forceFill(['role_id' => $superAdmin->id, 'status' => 'active'])->save();
    }
}
