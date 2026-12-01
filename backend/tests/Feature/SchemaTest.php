<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Semua tabel bernama di Bab 3–4 dokumen rancangan harus ada.
     * (Dokumen menyebut "17 tabel inti"; daftar namanya sendiri berisi 18 —
     * kedelapan belasnya dibuat.)
     */
    public function test_semua_tabel_rancangan_ada(): void
    {
        $tabel = [
            'users', 'user_roles', 'guru',
            'tahun_ajaran', 'jurusan', 'kelas', 'siswa', 'kelas_siswa', 'mapel',
            'guru_mapel_kelas',
            'tp_lingkup_materi', 'nilai_sumatif', 'nilai_sas', 'nilai_rapor',
            'catatan_wali_kelas', 'kehadiran',
            'pengingat', 'audit_log',
        ];

        foreach ($tabel as $nama) {
            $this->assertTrue(Schema::hasTable($nama), "Tabel {$nama} tidak ada");
        }

        $this->assertTrue(Schema::hasColumns('guru_mapel_kelas', [
            'guru_id', 'mapel_id', 'kelas_id', 'tahun_ajaran_id', 'semester',
            'jam_per_minggu', 'bobot_sumatif', 'bobot_sas', 'status_kirim',
            'dikirim_pada', 'dikirim_oleh',
        ]));
    }
}
