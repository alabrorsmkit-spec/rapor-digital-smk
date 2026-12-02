<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guru_mapel_kelas', function (Blueprint $table) {
            // Ambang predikat per pengampu, diatur guru sendiri.
            // NULL = pakai bawaan 90/80/70.
            $table->decimal('predikat_sangat_baik', 5, 2)->nullable();
            $table->decimal('predikat_baik', 5, 2)->nullable();
            $table->decimal('predikat_cukup', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('guru_mapel_kelas', function (Blueprint $table) {
            $table->dropColumn(['predikat_sangat_baik', 'predikat_baik', 'predikat_cukup']);
        });
    }
};
