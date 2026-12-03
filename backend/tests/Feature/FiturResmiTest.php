<?php

namespace Tests\Feature;

use App\Models\GuruMapelKelas;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\NilaiRapor;
use App\Models\NilaiSas;
use App\Models\NilaiSumatif;
use App\Models\TahunAjaran;
use App\Models\TpLingkupMateri;
use App\Models\User;
use App\Services\HitungNilaiRapor;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fitur resmi e-Rapor: prestasi, keputusan kenaikan, leger, halaman
 * identitas + biodata siswa, perkembangan nilai guru, pembina ekskul.
 */
class FiturResmiTest extends TestCase
{
    use RefreshDatabase;

    private string $tokenAdmin;

    private string $tokenWali;

    private string $tokenEva;

    private Kelas $kelasXi;

    private int $siswaId;

    private array $konteks;

    private array $konteksGenap;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);

        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();
        $this->konteks = ['X-Tahun-Ajaran-Id' => (string) $ta->id, 'X-Semester' => 'ganjil'];
        $this->konteksGenap = ['X-Tahun-Ajaran-Id' => (string) $ta->id, 'X-Semester' => 'genap'];

        $this->tokenAdmin = User::where('username', 'admin')->firstOrFail()->createToken('test')->plainTextToken;
        $this->tokenWali = User::where('username', '1234567890123456')->firstOrFail()->createToken('test')->plainTextToken;
        $this->tokenEva = User::where('username', '2234567890123456')->firstOrFail()->createToken('test')->plainTextToken;

        $this->kelasXi = Kelas::where('nama', 'XI TKJ 1')->firstOrFail();
        $this->siswaId = KelasSiswa::where('kelas_id', $this->kelasXi->id)
            ->where('status', 'aktif')->orderBy('siswa_id')->firstOrFail()->siswa_id;
    }

    private function admin(array $konteks = []): static
    {
        return $this->withHeaders(array_merge(['Authorization' => 'Bearer '.$this->tokenAdmin], $konteks));
    }

    private function wali(array $konteks): static
    {
        return $this->withHeaders(array_merge(['Authorization' => 'Bearer '.$this->tokenWali], $konteks));
    }

    private function eva(array $konteks): static
    {
        return $this->withHeaders(array_merge(['Authorization' => 'Bearer '.$this->tokenEva], $konteks));
    }

    private function dasarWali(): string
    {
        return "/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/siswa/{$this->siswaId}";
    }

    /** Isi lengkap satu pengampu lewat model lalu tandai terkirim. */
    private function isiLengkapTerkirim(GuruMapelKelas $gmk, int $nilai = 85): void
    {
        $tp = TpLingkupMateri::create([
            'guru_mapel_kelas_id' => $gmk->id,
            'urutan' => 1,
            'ringkasan_html' => '<p>Materi pokok</p>',
            'ringkasan_plain' => 'Materi pokok',
            'batas_ketercapaian' => 75,
        ]);

        $siswaIds = KelasSiswa::where('kelas_id', $gmk->kelas_id)->where('status', 'aktif')->pluck('siswa_id');
        foreach ($siswaIds as $siswaId) {
            NilaiSumatif::create(['tp_id' => $tp->id, 'siswa_id' => $siswaId, 'nilai' => $nilai]);
            NilaiSas::create(['guru_mapel_kelas_id' => $gmk->id, 'siswa_id' => $siswaId, 'nilai' => $nilai]);
        }

        app(HitungNilaiRapor::class)->hitungSemua($gmk);
        $adminId = User::where('username', 'admin')->firstOrFail()->id;
        $gmk->update(['status_kirim' => 'terkirim', 'dikirim_pada' => now(), 'dikirim_oleh' => $adminId]);
    }

    public function test_prestasi_simpan_dan_masuk_rapor(): void
    {
        $this->wali($this->konteks)->putJson($this->dasarWali().'/prestasi', [
            'items' => [
                ['jenis_prestasi' => 'Juara 1 LKS Tingkat Kabupaten', 'keterangan' => 'Bidang lomba jaringan'],
                ['jenis_prestasi' => 'Juara 2 Futsal Antar SMK', 'keterangan' => null],
            ],
        ])->assertOk()->assertJsonCount(2, 'data');

        $rapor = $this->wali($this->konteks)->getJson($this->dasarWali().'/rapor')->assertOk()->json('data');
        $this->assertSame('Juara 1 LKS Tingkat Kabupaten', $rapor['prestasi'][0]['jenis_prestasi']);
    }

    public function test_keputusan_hanya_genap_dan_label_naik(): void
    {
        // Semester ganjil ditolak.
        $this->wali($this->konteks)->putJson($this->dasarWali().'/keputusan', [
            'keputusan' => 'naik',
        ])->assertUnprocessable();

        // Kelas XI tidak boleh memakai istilah kelulusan.
        $this->wali($this->konteksGenap)->putJson($this->dasarWali().'/keputusan', [
            'keputusan' => 'lulus',
        ])->assertUnprocessable();

        $this->wali($this->konteksGenap)->putJson($this->dasarWali().'/keputusan', [
            'keputusan' => 'naik', 'keterangan' => 'Memenuhi syarat kenaikan kelas.',
        ])->assertOk()->assertJsonPath('data.keputusan.keputusan', 'naik');

        $rapor = $this->wali($this->konteksGenap)->getJson($this->dasarWali().'/rapor')->assertOk()->json('data');
        $this->assertSame('Naik ke Kelas XII', $rapor['keputusan']['label']);
    }

    public function test_leger_wali_terkunci_lalu_terbuka_dan_identitas(): void
    {
        // Wali kelas: leger terkunci selama belum semua terkirim.
        $this->wali($this->konteks)->getJson("/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/leger.pdf")
            ->assertUnprocessable();

        // Halaman identitas tidak terkunci.
        $respId = $this->wali($this->konteks)->get($this->dasarWali().'/identitas.pdf');
        $respId->assertOk();
        $this->assertStringContainsString('application/pdf', $respId->headers->get('content-type'));

        foreach (GuruMapelKelas::where('kelas_id', $this->kelasXi->id)->where('semester', 'ganjil')->get() as $gmk) {
            $this->isiLengkapTerkirim($gmk);
        }

        $resp = $this->wali($this->konteks)->get("/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/leger.pdf");
        $resp->assertOk();
        $this->assertStringContainsString('application/pdf', $resp->headers->get('content-type'));
    }

    public function test_leger_admin_tidak_terkunci(): void
    {
        $resp = $this->admin($this->konteks)->get("/api/v1/admin/kelas/{$this->kelasXi->id}/leger.pdf");
        $resp->assertOk();
        $this->assertStringContainsString('application/pdf', $resp->headers->get('content-type'));
    }

    public function test_biodata_siswa_tersimpan_lewat_admin(): void
    {
        $id = $this->admin()->postJson('/api/v1/admin/siswa', [
            'nis' => '99901',
            'nisn' => '9999000011',
            'nama' => 'Siswa Biodata',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2010-04-12',
            'agama' => 'Islam',
            'alamat' => 'Jl. Merdeka No. 10',
            'nama_ayah' => 'Ayah Siswa',
            'nama_ibu' => 'Ibu Siswa',
            'telepon_ortu' => '081234567890',
        ])->assertCreated()
            ->assertJsonPath('data.tempat_lahir', 'Bandung')
            ->assertJsonPath('data.nama_ayah', 'Ayah Siswa')
            ->json('data.id');

        $this->assertDatabaseHas('siswa', ['id' => $id, 'agama' => 'Islam', 'telepon_ortu' => '081234567890']);
    }

    public function test_perkembangan_nilai_guru_lintas_semester(): void
    {
        $gmkGanjil = GuruMapelKelas::where('kelas_id', $this->kelasXi->id)
            ->where('semester', 'ganjil')
            ->whereHas('guru', fn ($q) => $q->where('nama', 'Eva Latipatul Huda'))
            ->firstOrFail();

        NilaiRapor::create([
            'guru_mapel_kelas_id' => $gmkGanjil->id, 'siswa_id' => $this->siswaId,
            'nilai_rapor' => 80, 'status' => 'lengkap',
        ]);

        $gmkGenap = GuruMapelKelas::create([
            'guru_id' => $gmkGanjil->guru_id, 'mapel_id' => $gmkGanjil->mapel_id,
            'kelas_id' => $gmkGanjil->kelas_id, 'tahun_ajaran_id' => $gmkGanjil->tahun_ajaran_id,
            'semester' => 'genap', 'status_kirim' => 'draft',
        ]);
        NilaiRapor::create([
            'guru_mapel_kelas_id' => $gmkGenap->id, 'siswa_id' => $this->siswaId,
            'nilai_rapor' => 88, 'status' => 'lengkap',
        ]);

        $data = $this->eva($this->konteks)->getJson("/api/v1/guru/guru-mapel-kelas/{$gmkGanjil->id}/perkembangan")
            ->assertOk()->json('data');
        $baris = collect($data['daftar'])->firstWhere('siswa_id', $this->siswaId);
        $this->assertCount(2, $baris['riwayat']);
        $this->assertSame('ganjil', $baris['riwayat'][0]['semester']);
        $this->assertEquals(88, $baris['riwayat'][1]['nilai_rapor']);
    }

    public function test_admin_kelola_pembina_dan_tolak_ganda(): void
    {
        $eva = User::where('username', '2234567890123456')->firstOrFail();

        $this->admin()->postJson('/api/v1/admin/pembina-ekskul', [
            'tahun_ajaran_id' => $this->kelasXi->tahun_ajaran_id,
            'kegiatan' => 'Pramuka',
            'guru_id' => $eva->guru_id,
        ])->assertCreated();

        $this->admin()->postJson('/api/v1/admin/pembina-ekskul', [
            'tahun_ajaran_id' => $this->kelasXi->tahun_ajaran_id,
            'kegiatan' => 'Pramuka',
            'guru_id' => $eva->guru_id,
        ])->assertUnprocessable();
    }

    public function test_pembina_input_ekskul_sendiri(): void
    {
        $eva = User::where('username', '2234567890123456')->firstOrFail();
        $pembina = \App\Models\PembinaEkskul::create([
            'tahun_ajaran_id' => $this->kelasXi->tahun_ajaran_id,
            'kegiatan' => 'Pramuka',
            'guru_id' => $eva->guru_id,
        ]);

        $this->eva($this->konteks)->getJson('/api/v1/guru/ekskul')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->eva($this->konteks)->putJson(
            "/api/v1/guru/ekskul/{$pembina->id}/kelas/{$this->kelasXi->id}/siswa/{$this->siswaId}",
            ['ikut' => true, 'keterangan' => 'Aktif sebagai pradana']
        )->assertOk()->assertJsonPath('data.ikut', true);

        $this->assertDatabaseHas('ekstrakurikuler', [
            'siswa_id' => $this->siswaId, 'kegiatan' => 'Pramuka', 'pembina_id' => $pembina->id,
        ]);
    }

    public function test_ekskul_pembina_tidak_tertimpa_isian_wali(): void
    {
        $eva = User::where('username', '2234567890123456')->firstOrFail();
        $pembina = \App\Models\PembinaEkskul::create([
            'tahun_ajaran_id' => $this->kelasXi->tahun_ajaran_id,
            'kegiatan' => 'Pramuka',
            'guru_id' => $eva->guru_id,
        ]);
        \App\Models\Ekstrakurikuler::create([
            'siswa_id' => $this->siswaId, 'kelas_id' => $this->kelasXi->id,
            'tahun_ajaran_id' => $this->kelasXi->tahun_ajaran_id, 'semester' => 'ganjil',
            'kegiatan' => 'Pramuka', 'keterangan' => 'Aktif sebagai pradana', 'pembina_id' => $pembina->id,
        ]);

        // Wali kelas menyimpan daftar ekskulnya sendiri — baris pembina aman.
        $this->wali($this->konteks)->putJson($this->dasarWali().'/ekstrakurikuler', [
            'items' => [['kegiatan' => 'Futsal', 'keterangan' => 'Kiper utama']],
        ])->assertOk();

        $this->assertDatabaseHas('ekstrakurikuler', [
            'siswa_id' => $this->siswaId, 'kegiatan' => 'Pramuka', 'pembina_id' => $pembina->id,
        ]);

        $rapor = $this->wali($this->konteks)->getJson($this->dasarWali().'/rapor')->assertOk()->json('data');
        $kegiatan = array_map(fn ($e) => $e['kegiatan'], $rapor['ekstrakurikuler']);
        $this->assertContains('Pramuka', $kegiatan);
        $this->assertContains('Futsal', $kegiatan);
    }
}
