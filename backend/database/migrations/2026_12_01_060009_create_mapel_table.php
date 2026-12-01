<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapel', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 15)->unique(); // mis. ASJ, TLJ, KOMJARDAS
            $table->string('nama', 100);
            $table->string('kelompok', 20)->nullable(); // Umum | Kejuruan | Pilihan
            $table->smallInteger('urutan_rapor')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapel');
    }
};
