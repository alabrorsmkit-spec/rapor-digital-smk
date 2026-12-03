<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pelengkap rapor sesuai komponen minimal PPA 2025:
 * - kokurikuler (deskripsi capaian kokurikuler / Profil Lulusan) menempel
 *   pada baris catatan_wali_kelas yang sama,
 * - ekstrakurikuler: banyak baris per siswa per semester,
 * - pkl: satu baris per siswa per semester (hasil Praktik Kerja Lapangan
 *   dari dunia kerja, khusus SMK).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catatan_wali_kelas', function (Blueprint $table) {
            $table->text('kokurikuler_html')->nullable()->after('catatan_plain');
            $table->text('kokurikuler_plain')->nullable()->after('kokurikuler_html');
        });

        Schema::create('ekstrakurikuler', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran');
            $table->string('semester', 10); // ganjil | genap
            $table->string('kegiatan', 120);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('pkl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran');
            $table->string('semester', 10); // ganjil | genap
            $table->string('nama_dudi', 150);
            $table->string('lokasi', 150)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->decimal('nilai', 5, 2)->nullable();
            $table->text('keterangan')->nullable(); // deskripsi dari dunia kerja
            $table->timestamps();
            $table->unique(['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pkl');
        Schema::dropIfExists('ekstrakurikuler');
        Schema::table('catatan_wali_kelas', function (Blueprint $table) {
            $table->dropColumn(['kokurikuler_html', 'kokurikuler_plain']);
        });
    }
};
