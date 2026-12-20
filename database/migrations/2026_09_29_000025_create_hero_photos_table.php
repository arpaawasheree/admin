<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_photos', function (Blueprint $table) {
            $table->id();
            $table->string('src', 255);
            $table->string('caption', 255)->nullable();
            $table->string('badge', 80)->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_photos');
    }
};
