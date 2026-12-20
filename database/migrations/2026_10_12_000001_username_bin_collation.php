<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pastikan users.username memakai collation utf8mb4_bin pada MySQL/MariaDB
     * agar pencocokan login PERSIS huruf besar-kecil (seperti SQLite).
     * Dilewati total di SQLite (sudah case-sensitive). Unique index dipertahankan.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        $row = DB::selectOne(
            "SELECT COLLATION_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'username'"
        );
        $collation = $row->COLLATION_NAME ?? '';

        if ($collation !== 'utf8mb4_bin') {
            DB::statement('ALTER TABLE `users` MODIFY `username` VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL');
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE `users` MODIFY `username` VARCHAR(30) NULL');
    }
};
