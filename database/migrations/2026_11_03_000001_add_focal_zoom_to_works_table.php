<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('works') && ! Schema::hasColumn('works', 'focal_zoom')) {
            Schema::table('works', function (Blueprint $table) {
                // 1 = tanpa zoom, 3 = diperbesar 3x. Dipakai bersama focal_x/focal_y.
                $table->decimal('focal_zoom', 4, 2)->default(1);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('works') && Schema::hasColumn('works', 'focal_zoom')) {
            Schema::table('works', function (Blueprint $table) {
                $table->dropColumn('focal_zoom');
            });
        }
    }
};
