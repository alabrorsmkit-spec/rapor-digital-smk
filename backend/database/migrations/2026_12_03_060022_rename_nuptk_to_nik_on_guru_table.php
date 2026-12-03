<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identitas guru memakai NIK (bukan NUPTK): guru SMK IT AL-ABROR
 * umumnya belum memiliki NUPTK. Kolom hanya berganti nama — data,
 * keunikan, dan indeks tetap; username/password awal guru yang
 * sudah terlanjur dibuat tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->renameColumn('nuptk', 'nik');
        });
    }

    public function down(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->renameColumn('nik', 'nuptk');
        });
    }
};
