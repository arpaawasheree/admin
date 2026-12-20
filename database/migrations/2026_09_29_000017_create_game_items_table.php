<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_items', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('tipe', 20)->default('game');
            $table->text('description')->nullable();
            $table->string('entry_path', 255);
            $table->string('status', 30)->default('terdaftar');
            $table->string('source', 255)->nullable();
            $table->json('allowed_roles')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_items');
    }
};
