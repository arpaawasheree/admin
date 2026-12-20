<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('works') && ! Schema::hasColumn('works', 'show_soon')) {
            Schema::table('works', function (Blueprint $table) {
                // Tag "Segera hadir" untuk karya programming tanpa Demo/Repo.
                $table->boolean('show_soon')->default(true)->after('visible');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('works') && Schema::hasColumn('works', 'show_soon')) {
            Schema::table('works', function (Blueprint $table) {
                $table->dropColumn('show_soon');
            });
        }
    }
};
