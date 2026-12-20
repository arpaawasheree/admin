<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('works', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)->default('article');
            $table->string('label', 30)->default('ARTICLE');
            $table->string('division', 30)->default('jurnalistik');
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('desc')->nullable();
            $table->string('tone', 20)->default('blue');
            $table->string('link', 255)->default('#');
            $table->string('image')->nullable();
            $table->json('stack')->nullable();
            $table->string('demo', 255)->default('#');
            $table->string('repo', 255)->default('#');
            $table->string('year', 10)->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('works');
    }
};
