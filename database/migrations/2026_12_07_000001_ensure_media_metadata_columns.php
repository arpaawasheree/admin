<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jaring pengaman skema metadata media.
     *
     * Gejala yang diperbaiki: database produksi yang dipulihkan dari dump lama
     * tidak punya kolom image_alt / focal_x / focal_y / focal_zoom, sedangkan
     * kode dashboard sudah menulis kolom itu. Akibatnya unggah/ubah anggota,
     * karya, artikel, dan media situs gagal dengan
     * "SQLSTATE[42S22] Unknown column 'image_alt'".
     *
     * Migrasi ini idempoten: hanya menambah kolom yang benar-benar belum ada,
     * sehingga aman dijalankan setelah migration 2026_10_25 dan 2026_11_03.
     */
    public function up(): void
    {
        $tables = [
            'site_media' => false,
            'works' => true,
            'members' => false,
            'articles' => false,
        ];

        foreach ($tables as $tableName => $withZoom) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $withZoom) {
                if (! Schema::hasColumn($tableName, 'image_alt')) {
                    $table->string('image_alt', 255)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'focal_x')) {
                    $table->decimal('focal_x', 5, 2)->default(50);
                }
                if (! Schema::hasColumn($tableName, 'focal_y')) {
                    $table->decimal('focal_y', 5, 2)->default(50);
                }
                if ($withZoom && ! Schema::hasColumn($tableName, 'focal_zoom')) {
                    $table->decimal('focal_zoom', 4, 2)->default(1);
                }
            });
        }
    }

    /**
     * Rollback sengaja tidak menghapus kolom: kolom yang sama juga dipakai
     * migration lama. Menghapusnya berisiko kehilangan data pengguna.
     */
    public function down(): void
    {
        //
    }
};
