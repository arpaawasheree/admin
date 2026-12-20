<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus pipeline layanan (form publik + inbox dihapus atas persetujuan).
     * Cadangkan dulu via menu Backup bila data masih diperlukan.
     */
    public function up(): void
    {
        Schema::dropIfExists('service_requests');
    }

    public function down(): void
    {
        // Sengaja tidak membuat ulang tabel: penghapusan bersifat final.
    }
};
