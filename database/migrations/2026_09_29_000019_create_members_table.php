<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('role', 60)->default('Anggota');
            $table->string('division', 60)->default('Jurnalistik');
            $table->string('image')->nullable();
            $table->string('ig', 60)->nullable();
            $table->string('batch', 10)->default('17');
            $table->unsignedInteger('order')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
