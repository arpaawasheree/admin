<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menambahkan izin modul musik tanpa membuat tabel database.
 * Developer dan Penanggung Jawab mendapat music.manage; Member hanya music.view.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $permissions = [
            'music.view' => 'Melihat daftar musik',
            'music.manage' => 'Mengelola musik',
        ];

        foreach ($permissions as $name => $label) {
            if (! DB::table('permissions')->where('name', $name)->exists()) {
                DB::table('permissions')->insert([
                    'name' => $name,
                    'label' => $label,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $ids = DB::table('permissions')->whereIn('name', array_keys($permissions))->pluck('id', 'name');
        $roles = DB::table('roles')->whereIn('slug', ['developer', 'penanggung-jawab', 'member'])->pluck('id', 'slug');

        $matrix = [
            'developer' => ['music.view', 'music.manage'],
            'penanggung-jawab' => ['music.view', 'music.manage'],
            'member' => ['music.view'],
        ];

        foreach ($matrix as $slug => $names) {
            if (! isset($roles[$slug])) {
                continue;
            }
            foreach ($names as $name) {
                if (! isset($ids[$name])) {
                    continue;
                }
                $exists = DB::table('permission_role')
                    ->where('role_id', $roles[$slug])
                    ->where('permission_id', $ids[$name])
                    ->exists();
                if (! $exists) {
                    DB::table('permission_role')->insert([
                        'role_id' => $roles[$slug],
                        'permission_id' => $ids[$name],
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', ['music.view', 'music.manage'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
