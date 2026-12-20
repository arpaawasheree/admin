<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Kolom slug stabil untuk roles agar ganti nama tampilan
     * (mis. PJ -> Penanggung Jawab) tidak merusak rujukan kode.
     * Idempotent dan aman untuk database berisi data.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('roles', 'slug')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('slug', 50)->nullable()->after('name');
            });
        }

        $map = [
            'Developer' => 'developer',
            'PJ' => 'penanggung-jawab',
            'Member' => 'member',
            'Super Admin' => 'super-admin',
            'Admin' => 'admin',
            'Editor' => 'editor',
            'Viewer' => 'viewer',
        ];
        $used = [];
        foreach (DB::table('roles')->orderBy('id')->get(['id', 'name', 'slug']) as $role) {
            if (! empty($role->slug)) {
                $used[$role->slug] = true;

                continue;
            }
            $slug = $map[$role->name] ?? Str::slug((string) $role->name);
            if ($slug === '' || isset($used[$slug])) {
                $slug = trim($slug.'-'.$role->id, '-');
            }
            $used[$slug] = true;
            DB::table('roles')->where('id', $role->id)->update(['slug' => $slug]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('roles', 'slug')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn('slug');
            });
        }
    }
};
