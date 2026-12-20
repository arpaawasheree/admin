<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CATATAN PRIVASI: tabel ini menyimpan data kontak (WhatsApp/IG) pemohon.
        // Jangan digabung dengan tabel aspirations yang anonim.
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->text('deskripsi');
            $table->date('tenggat')->nullable();
            $table->string('kontak', 100);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
