<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_rapor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_mapel_kelas_id')->constrained('guru_mapel_kelas')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->decimal('rerata_sumatif', 5, 2)->nullable();
            $table->decimal('nilai_sas_snapshot', 5, 2)->nullable();
            $table->decimal('nilai_rapor', 5, 2)->nullable();
            $table->text('capaian_html')->nullable();
            $table->text('capaian_plain')->nullable();
            $table->string('capaian_mode', 10)->default('auto'); // auto | manual
            $table->string('status', 12)->default('kosong'); // kosong | sebagian | lengkap
            $table->timestamp('dihitung_pada')->nullable();
            $table->timestamps();
            $table->unique(['guru_mapel_kelas_id', 'siswa_id']);
            $table->index('siswa_id', 'idx_nilai_rapor_siswa');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE nilai_rapor ADD CONSTRAINT nilai_rapor_mode_check CHECK (capaian_mode IN ('auto', 'manual'))");
            DB::statement("ALTER TABLE nilai_rapor ADD CONSTRAINT nilai_rapor_status_check CHECK (status IN ('kosong', 'sebagian', 'lengkap'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_rapor');
    }
};
