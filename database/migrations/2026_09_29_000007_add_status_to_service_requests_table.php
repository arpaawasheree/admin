<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->string('status', 20)->default('baru')->after('kontak');
            $table->timestamp('read_at')->nullable()->after('status');
            $table->text('catatan_admin')->nullable()->after('read_at');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn(['status', 'read_at', 'catatan_admin']);
        });
    }
};
