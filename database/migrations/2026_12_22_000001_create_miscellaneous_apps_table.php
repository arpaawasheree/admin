<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('miscellaneous_apps')) {
            return;
        }

        Schema::create('miscellaneous_apps', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug')->unique();
            $table->string('source_type', 20);
            $table->string('status', 20)->default('pending')->index();
            $table->string('storage_path')->nullable();
            $table->string('entrypoint')->nullable();
            $table->text('target_url')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('miscellaneous_apps');
    }
};
