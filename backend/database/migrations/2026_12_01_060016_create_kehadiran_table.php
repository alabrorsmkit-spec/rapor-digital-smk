<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kehadiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran');
            $table->string('semester', 10); // ganjil | genap
            $table->smallInteger('sakit')->default(0);
            $table->smallInteger('izin')->default(0);
            $table->smallInteger('alpa')->default(0);
            $table->timestamps();
            $table->unique(['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE kehadiran ADD CONSTRAINT kehadiran_nonneg_check CHECK (sakit >= 0 AND izin >= 0 AND alpa >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kehadiran');
    }
};
