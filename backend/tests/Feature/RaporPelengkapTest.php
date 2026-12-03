<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pelengkap rapor PPA 2025: ekstrakurikuler, kokurikuler, PKL (wali kelas),
 * serta fase dan pengelompokan mapel pada data rapor.
 */
class RaporPelengkapTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    private Kelas $kelasXi;

    private int $siswaId;

    private array $konteks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);

        $mulyana = User::where('username', '1234567890123456')->firstOrFail();
        $this->token = $mulyana->createToken('test')->plainTextToken;

        $this->kelasXi = Kelas::where('nama', 'XI TKJ 1')->firstOrFail();
        $this->siswaId = KelasSiswa::where('kelas_id', $this->kelasXi->id)
            ->where('status', 'aktif')->orderBy('siswa_id')->firstOrFail()->siswa_id;

        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();
        $this->konteks = ['X-Tahun-Ajaran-Id' => (string) $ta->id, 'X-Semester' => 'ganjil'];
    }

    private function wali(): static
    {
        return $this->withHeaders(array_merge(
            ['Authorization' => 'Bearer '.$this->token],
            $this->konteks,
        ));
    }

    private function dasar(): string
    {
        return "/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/siswa/{$this->siswaId}";
    }

    public function test_ekstrakurikuler_simpan_dan_ganti_seluruh_daftar(): void
    {
        $this->wali()->getJson($this->dasar().'/ekstrakurikuler')
            ->assertOk()->assertJsonCount(0, 'data');

        $this->wali()->putJson($this->dasar().'/ekstrakurikuler', [
            'items' => [
                ['kegiatan' => 'Pramuka', 'keterangan' => 'Aktif, mengikuti perkemahan'],
                ['kegiatan' => 'Futsal', 'keterangan' => null],
            ],
        ])->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.kegiatan', 'Pramuka');

        $this->assertDatabaseHas('ekstrakurikuler', [
            'siswa_id' => $this->siswaId, 'kegiatan' => 'Futsal', 'semester' => 'ganjil',
        ]);

        // Simpan ulang = daftar lama digantikan sepenuhnya.
        $this->wali()->putJson($this->dasar().'/ekstrakurikuler', [
            'items' => [['kegiatan' => 'Rohis', 'keterangan' => 'Pengurus']],
        ])->assertOk()->assertJsonCount(1, 'data');

        $this->assertDatabaseMissing('ekstrakurikuler', [
            'siswa_id' => $this->siswaId, 'kegiatan' => 'Pramuka',
        ]);
    }

    public function test_kokurikuler_tersimpan_dan_masuk_rapor(): void
    {
        $this->wali()->putJson($this->dasar().'/kokurikuler', [
            'kokurikuler_html' => '<p>Menunjukkan <strong>gotong royong</strong> yang baik.</p>',
        ])->assertOk()->assertJsonPath('data.kokurikuler_plain', 'Menunjukkan gotong royong yang baik.');

        $rapor = $this->wali()->getJson($this->dasar().'/rapor')->assertOk()->json('data');
        $this->assertSame('Menunjukkan gotong royong yang baik.', $rapor['kokurikuler']);
        $this->assertSame('Fase F', $rapor['kelas']['fase']);
    }

    public function test_pkl_upsert_dan_hapus(): void
    {
        $this->wali()->getJson($this->dasar().'/pkl')
            ->assertOk()->assertJsonPath('data.pkl', null);

        $this->wali()->putJson($this->dasar().'/pkl', [
            'nama_dudi' => 'PT Telkom Akses',
            'lokasi' => 'Bandung',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-10-13',
            'nilai' => 90.5,
            'keterangan' => 'Disiplin dan terampil dalam instalasi jaringan.',
        ])->assertOk()->assertJsonPath('data.pkl.nama_dudi', 'PT Telkom Akses');

        $rapor = $this->wali()->getJson($this->dasar().'/rapor')->assertOk()->json('data');
        $this->assertSame('PT Telkom Akses', $rapor['pkl']['nama_dudi']);
        $this->assertSame(90.5, $rapor['pkl']['nilai']);

        $this->wali()->deleteJson($this->dasar().'/pkl')->assertOk();
        $rapor = $this->wali()->getJson($this->dasar().'/rapor')->assertOk()->json('data');
        $this->assertNull($rapor['pkl']);
    }

    public function test_rapor_mengandung_ekskul_dan_mapel_terkelompok(): void
    {
        $this->wali()->putJson($this->dasar().'/ekstrakurikuler', [
            'items' => [['kegiatan' => 'Pramuka', 'keterangan' => 'Baik']],
        ])->assertOk();

        $rapor = $this->wali()->getJson($this->dasar().'/rapor')->assertOk()->json('data');
        $this->assertSame('Pramuka', $rapor['ekstrakurikuler'][0]['kegiatan']);

        // Semua mapel Umum mendahului mapel Kejuruan pada daftar nilai.
        $kelompok = array_map(fn ($n) => $n['kelompok'], $rapor['nilai']);
        $tanpaNull = array_values(array_filter($kelompok, fn ($k) => $k !== null));
        $posisiUmum = array_keys($tanpaNull, 'Umum');
        $posisiKejuruan = array_keys($tanpaNull, 'Kejuruan');
        if ($posisiUmum && $posisiKejuruan) {
            $this->assertLessThan(min($posisiKejuruan), max($posisiUmum));
        }
    }

    public function test_kelas_bukan_walian_ditolak_404(): void
    {
        $kelasX = Kelas::where('nama', 'X TKJ 1')->firstOrFail();
        $siswaX = KelasSiswa::where('kelas_id', $kelasX->id)->where('status', 'aktif')->firstOrFail()->siswa_id;

        $this->wali()->getJson("/api/v1/wali-kelas/kelas/{$kelasX->id}/siswa/{$siswaX}/ekstrakurikuler")->assertNotFound();
        $this->wali()->putJson("/api/v1/wali-kelas/kelas/{$kelasX->id}/siswa/{$siswaX}/pkl", [
            'nama_dudi' => 'PT X',
        ])->assertNotFound();
    }
}
