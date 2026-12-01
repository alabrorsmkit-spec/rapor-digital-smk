<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guru_mapel_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('guru');
            $table->foreignId('mapel_id')->constrained('mapel');
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran');
            $table->string('semester', 10); // ganjil | genap
            $table->smallInteger('jam_per_minggu')->default(2);
            $table->smallInteger('bobot_sumatif')->default(1);
            $table->smallInteger('bobot_sas')->default(1);
            $table->string('status_kirim', 12)->default('draft'); // draft | terkirim
            $table->timestamp('dikirim_pada')->nullable();
            $table->foreignId('dikirim_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['guru_id', 'mapel_id', 'kelas_id', 'tahun_ajaran_id', 'semester']);
            $table->index(['kelas_id', 'tahun_ajaran_id', 'semester', 'status_kirim'], 'idx_gmk_monitoring');
            $table->index(['guru_id', 'tahun_ajaran_id', 'semester'], 'idx_gmk_guru');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE guru_mapel_kelas ADD CONSTRAINT gmk_semester_check CHECK (semester IN ('ganjil', 'genap'))");
            DB::statement('ALTER TABLE guru_mapel_kelas ADD CONSTRAINT gmk_jam_check CHECK (jam_per_minggu > 0)');
            DB::statement('ALTER TABLE guru_mapel_kelas ADD CONSTRAINT gmk_bobot_sumatif_check CHECK (bobot_sumatif >= 0)');
            DB::statement('ALTER TABLE guru_mapel_kelas ADD CONSTRAINT gmk_bobot_sas_check CHECK (bobot_sas >= 0)');
            DB::statement('ALTER TABLE guru_mapel_kelas ADD CONSTRAINT gmk_bobot_total_check CHECK (bobot_sumatif + bobot_sas > 0)');
            DB::statement("ALTER TABLE guru_mapel_kelas ADD CONSTRAINT gmk_status_check CHECK (status_kirim IN ('draft', 'terkirim'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guru_mapel_kelas');
    }
};
