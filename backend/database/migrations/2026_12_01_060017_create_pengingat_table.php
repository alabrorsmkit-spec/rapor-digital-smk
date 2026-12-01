<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengingat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_mapel_kelas_id')->constrained('guru_mapel_kelas')->cascadeOnDelete();
            $table->foreignId('dari_user_id')->constrained('users');
            $table->foreignId('ke_guru_id')->constrained('guru');
            $table->text('pesan')->nullable();
            $table->string('kanal', 15)->default('aplikasi'); // aplikasi | whatsapp | email
            $table->timestamps(); // created_at = dibuat_pada
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengingat');
    }
};
