<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FASE 1.1: password per LEVEL (roles.password_hash) + akun username.
     * - roles.password_hash: Hash::make per level, login cek ke sini.
     * - users.username unik (MySQL utf8mb4_bin agar cocok persis huruf besar-kecil;
     *   SQLite sudah case-sensitive untuk =), division label, is_active.
     * - users.email -> nullable (unique tetap). users.password bawaan TIDAK dipakai
     *   login; dibuat nullable bila driver mendukung, fallback diisi hash acak.
     *   Pilihan: email nullable (agar akun tanpa email sah); password nullable
     *   (eksplisit tak terpakai) — bila ALTER gagal di SQLite lama, app tetap
     *   mengisi hash acak tak terpakai sehingga kolom NOT NULL lama tetap aman.
     * - articles.user_id: penulis untuk aturan "Member hanya draft milik sendiri".
     */
    public function up(): void
    {
        // PERBAIKAN MySQL (migrasi ini gagal di MySQL kosong karena ->change()
        // butuh doctrine/dbal): untuk driver mysql dipakai SQL MODIFY langsung;
        // jalur SQLite tidak berubah.
        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        Schema::table('roles', function (Blueprint $table) {
            $table->string('password_hash', 255)->nullable()->after('label');
        });

        if ($isMysql) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username', 30)->collation('utf8mb4_bin')->nullable()->after('name');
                $table->string('division', 50)->nullable()->after('username');
                $table->boolean('is_active')->default(true)->after('division');
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username', 30)->nullable()->after('name');
                $table->string('division', 50)->nullable()->after('username');
                $table->boolean('is_active')->default(true)->after('division');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });

        // Email -> nullable (unique tetap). Password bawaan -> nullable (tidak dipakai login).
        if ($isMysql) {
            DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(255) NULL');
            DB::statement('ALTER TABLE `users` MODIFY `password` VARCHAR(255) NULL');
        } else {
            try {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('email')->nullable()->change();
                });
            } catch (Throwable $e) {
                // SQLite lama / tanpa DBAL: biarkan NOT NULL, app mengisi placeholder.
            }
            try {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('password')->nullable()->change();
                });
            } catch (Throwable $e) {
                // Fallback: kolom tetap NOT NULL, diisi Hash::make(Str::random(40)) saat create.
            }
        }

        Schema::table('articles', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'division', 'is_active']);
        });
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('password_hash');
        });
    }
};
