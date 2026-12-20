<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FASE 1.5: hapus tabel games/roms (izin penghapusan sudah diberikan).
     * Folder/berkas public/games dan public/apps TIDAK disentuh.
     */
    public function up(): void
    {
        Schema::dropIfExists('roms');
        Schema::dropIfExists('game_items');
    }

    public function down(): void
    {
        // Sengaja tidak membuat ulang tabel: penghapusan bersifat final.
        // Kembalikan via backup database bila diperlukan.
    }
};
