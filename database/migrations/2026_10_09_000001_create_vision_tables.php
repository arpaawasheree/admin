<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FASE 3: Visi & Misi (banyak baris) + Pesan Ketua Umum (satu baris).
     * Idempotent, tanpa menyentuh data lain.
     */
    public function up(): void
    {
        if (! Schema::hasTable('vision_items')) {
            Schema::create('vision_items', function (Blueprint $table) {
                $table->id();
                $table->string('type', 10);
                $table->string('headline', 100);
                $table->string('body', 240);
                $table->unsignedInteger('order')->default(0);
                $table->boolean('visible')->default(true);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('chair_messages')) {
            Schema::create('chair_messages', function (Blueprint $table) {
                $table->id();
                $table->string('quote', 400);
                $table->string('name', 80);
                $table->string('title', 120);
                $table->boolean('visible')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vision_items');
        Schema::dropIfExists('chair_messages');
    }
};
