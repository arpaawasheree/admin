<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FASE 4: gambar situs (hero, galeri, sorotan) + bio anggota.
     * Idempotent, tanpa menyentuh file di public/images/.
     */
    public function up(): void
    {
        if (! Schema::hasTable('site_media')) {
            Schema::create('site_media', function (Blueprint $table) {
                $table->id();
                $table->string('kind', 20);
                $table->string('image')->nullable();
                $table->string('title', 200)->nullable();
                $table->text('description')->nullable();
                $table->string('category', 60)->nullable();
                $table->string('label', 100)->nullable();
                $table->unsignedInteger('order')->default(0);
                $table->boolean('visible')->default(true);
                $table->timestamps();
            });
        }
        if (! Schema::hasColumn('members', 'bio')) {
            Schema::table('members', function (Blueprint $table) {
                $table->text('bio')->nullable()->after('role');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_media');
        if (Schema::hasColumn('members', 'bio')) {
            Schema::table('members', function (Blueprint $table) {
                $table->dropColumn('bio');
            });
        }
    }
};
