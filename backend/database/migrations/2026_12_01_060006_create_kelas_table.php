<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusan');
            $table->smallInteger('tingkat'); // 10 | 11 | 12 (X / XI / XII)
            $table->smallInteger('nomor_rombel');
            $table->string('nama', 30); // label tampil, mis. XI TKJ 1
            $table->foreignId('wali_kelas_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->string('kurikulum', 30)->default('Kurikulum Merdeka');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['tahun_ajaran_id', 'jurusan_id', 'tingkat', 'nomor_rombel']);
            $table->index('tahun_ajaran_id');
            $table->index('wali_kelas_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE kelas ADD CONSTRAINT kelas_tingkat_check CHECK (tingkat IN (10, 11, 12))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
