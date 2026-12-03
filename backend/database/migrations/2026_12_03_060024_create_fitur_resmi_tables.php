<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur resmi e-Rapor yang belum ada:
 * - biodata lengkap siswa (untuk halaman identitas rapor),
 * - prestasi peserta didik (banyak baris per siswa per semester),
 * - keputusan kenaikan kelas / kelulusan (satu baris per siswa per tahun),
 * - pembina ekstrakurikuler (master admin; baris ekstrakurikuler dari
 *   pembina ditandai pembina_id agar tidak tertimpa isian wali kelas).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->string('tempat_lahir', 60)->nullable()->after('jenis_kelamin');
            $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            $table->string('agama', 30)->nullable()->after('tanggal_lahir');
            $table->text('alamat')->nullable()->after('agama');
            $table->string('nama_ayah', 120)->nullable()->after('alamat');
            $table->string('pekerjaan_ayah', 120)->nullable()->after('nama_ayah');
            $table->string('nama_ibu', 120)->nullable()->after('pekerjaan_ayah');
            $table->string('pekerjaan_ibu', 120)->nullable()->after('nama_ibu');
            $table->string('nama_wali', 120)->nullable()->after('pekerjaan_ibu');
            $table->string('pekerjaan_wali', 120)->nullable()->after('nama_wali');
            $table->string('telepon_ortu', 30)->nullable()->after('pekerjaan_wali');
        });

        Schema::create('prestasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran');
            $table->string('semester', 10); // ganjil | genap
            $table->string('jenis_prestasi', 150);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('keputusan_kenaikan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran');
            $table->string('keputusan', 20); // naik | tidak_naik | lulus | tidak_lulus
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['siswa_id', 'kelas_id', 'tahun_ajaran_id']);
        });

        Schema::create('pembina_ekskul', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran');
            $table->string('kegiatan', 120);
            $table->foreignId('guru_id')->constrained('guru');
            $table->timestamps();
            $table->unique(['tahun_ajaran_id', 'kegiatan']);
        });

        Schema::table('ekstrakurikuler', function (Blueprint $table) {
            $table->foreignId('pembina_id')->nullable()->after('keterangan')
                ->constrained('pembina_ekskul')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ekstrakurikuler', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pembina_id');
        });
        Schema::dropIfExists('pembina_ekskul');
        Schema::dropIfExists('keputusan_kenaikan');
        Schema::dropIfExists('prestasi');
        Schema::table('siswa', function (Blueprint $table) {
            $table->dropColumn([
                'tempat_lahir', 'tanggal_lahir', 'agama', 'alamat',
                'nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu',
                'nama_wali', 'pekerjaan_wali', 'telepon_ortu',
            ]);
        });
    }
};
