<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log aktivitas login (ala tabel "Aktifitas" RDM): setiap percobaan login
 * berhasil/gagal dicatat beserta IP, agar admin bisa memantau akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('username', 50);
            $table->string('nama')->nullable();
            $table->string('peran')->nullable();
            $table->string('aktivitas', 30); // login | logout
            $table->boolean('berhasil')->default(true);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
