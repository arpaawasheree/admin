<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_item_id')->constrained('game_items')->cascadeOnDelete();
            $table->string('filename');
            $table->string('path', 255);
            // Wajib diisi: homebrew, domain publik, atau milik sendiri.
            $table->string('source', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roms');
    }
};
