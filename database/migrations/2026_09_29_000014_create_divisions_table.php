<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->string('label', 80);
            $table->string('title', 80);
            $table->string('tagline', 255)->nullable();
            $table->text('description')->nullable();
            $table->json('focus')->nullable();
            $table->string('output', 255)->nullable();
            $table->string('tone', 20)->default('cyan');
            $table->string('icon', 30)->default('news');
            $table->unsignedInteger('order')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('divisions');
    }
};
