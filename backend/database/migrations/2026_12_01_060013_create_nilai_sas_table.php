<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_sas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_mapel_kelas_id')->constrained('guru_mapel_kelas')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->decimal('nilai', 5, 2);
            $table->timestamps();
            $table->unique(['guru_mapel_kelas_id', 'siswa_id']);
            $table->index('siswa_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE nilai_sas ADD CONSTRAINT nilai_sas_nilai_check CHECK (nilai >= 0 AND nilai <= 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_sas');
    }
};
