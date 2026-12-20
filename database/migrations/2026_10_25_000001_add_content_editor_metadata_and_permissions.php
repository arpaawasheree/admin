<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['site_media', 'works', 'members', 'articles'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'image_alt')) {
                    $table->string('image_alt', 255)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'focal_x')) {
                    $table->decimal('focal_x', 5, 2)->default(50);
                }
                if (! Schema::hasColumn($tableName, 'focal_y')) {
                    $table->decimal('focal_y', 5, 2)->default(50);
                }
            });
        }

        if (Schema::hasTable('permissions')) {
            Permission::updateOrCreate(['name' => 'articles.view'], ['label' => 'Melihat artikel']);
            Permission::updateOrCreate(['name' => 'articles.manage'], ['label' => 'Mengelola artikel']);

            $developer = Role::where('slug', 'developer')->first();
            if ($developer) {
                $developer->permissions()->syncWithoutDetaching(
                    Permission::whereIn('name', ['articles.view', 'articles.manage'])->pluck('id')
                );
            }

            $pj = Role::where('slug', 'penanggung-jawab')->first();
            if ($pj) {
                $pj->permissions()->syncWithoutDetaching(
                    Permission::whereIn('name', ['articles.view', 'articles.manage'])->pluck('id')
                );
            }
        }
    }

    public function down(): void
    {
        foreach (['site_media', 'works', 'members', 'articles'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $columns = array_values(array_filter(
                ['image_alt', 'focal_x', 'focal_y'],
                fn (string $column) => Schema::hasColumn($tableName, $column)
            ));

            if ($columns !== []) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }

        if (Schema::hasTable('permissions')) {
            $permissions = Permission::whereIn('name', ['articles.view', 'articles.manage'])->get();
            foreach ($permissions as $permission) {
                $permission->roles()->detach();
                $permission->delete();
            }
        }
    }
};
