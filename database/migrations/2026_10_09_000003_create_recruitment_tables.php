<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FASE 5: pertanyaan formulir + jawaban pendaftar (salinan, tanpa IP/UA, tanpa updated_at).
     */
    public function up(): void
    {
        if (! Schema::hasTable('recruitment_questions')) {
            Schema::create('recruitment_questions', function (Blueprint $table) {
                $table->id();
                $table->string('label', 200);
                $table->string('type', 20);
                $table->json('options')->nullable();
                $table->boolean('required')->default(false);
                $table->string('help_text', 200)->nullable();
                $table->unsignedInteger('max_length')->nullable();
                $table->unsignedInteger('order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('recruitment_applications')) {
            Schema::create('recruitment_applications', function (Blueprint $table) {
                $table->id();
                $table->json('answers');
                $table->timestamp('read_at')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('recruitment_applications');
        Schema::dropIfExists('recruitment_questions');
    }
};
