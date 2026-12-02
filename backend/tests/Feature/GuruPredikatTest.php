<?php

namespace Tests\Feature;

use App\Models\GuruMapelKelas;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\NilaiSas;
use App\Models\NilaiSumatif;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\TpLingkupMateri;
use App\Models\User;
use App\Services\HitungNilaiRapor;
use App\Services\RaporService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruPredikatTest extends TestCase
{
    use RefreshDatabase;

    private Kelas $kelasXi;

    private array $konteks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $this->konteks = ['X-Tahun-Ajaran-Id' => (string) $ta->id, 'X-Semester' => 'ganjil'];
        $this->kelasXi = Kelas::where('nama', 'XI TKJ 1')->firstOrFail();
    }

    private function sebagaiMulyana()
    {
        $user = User::where('username', '1234567890123456')->firstOrFail();

        return $this->withHeaders(array_merge(
            ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken],
            $this->konteks,
        ));
    }

    /** Pengampu ASJ XI TKJ 1 milik Mulyana, semester ganjil. */
    private function pengampuAsj(): GuruMapelKelas
    {
        return GuruMapelKelas::where('kelas_id', $this->kelasXi->id)
            ->where('semester', 'ganjil')
            ->whereHas('mapel', fn ($q) => $q->where('kode', 'ASJ'))
            ->firstOrFail();
    }

    private function isiNilai(GuruMapelKelas $gmk, int $nilai): void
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
    }

    public function test_guru_membaca_ambang_bawaan(): void
    {
        $gmk = $this->pengampuAsj();

        $data = $this->sebagaiMulyana()
            ->getJson("/api/v1/guru/guru-mapel-kelas/{$gmk->id}/predikat")
            ->assertOk()->json('data');

        $this->assertEquals(90, $data['predikat_sangat_baik']);
        $this->assertEquals(80, $data['predikat_baik']);
        $this->assertEquals(70, $data['predikat_cukup']);
    }

    public function test_guru_mengubah_ambang_dan_predikat_rapor_mengikutinya(): void
    {
        $gmk = $this->pengampuAsj();
        $this->isiNilai($gmk, 92);

        $siswa = Siswa::findOrFail(
            KelasSiswa::where('kelas_id', $this->kelasXi->id)->where('status', 'aktif')->firstOrFail()->siswa_id
        );
        $predikatAsj = function () use ($siswa) {
            $data = app(RaporService::class)->dataRapor($this->kelasXi, $siswa, 'ganjil');

            return collect($data['nilai'])->firstWhere('kode_mapel', 'ASJ')['predikat'];
        };

        // Bawaan 90: nilai 92 menjadi Sangat Baik.
        $this->assertSame('Sangat Baik', $predikatAsj());

        $data = $this->sebagaiMulyana()
            ->putJson("/api/v1/guru/guru-mapel-kelas/{$gmk->id}/predikat", ['predikat_sangat_baik' => 95])
            ->assertOk()->json('data');
        $this->assertEquals(95, $data['predikat_sangat_baik']);
        $this->assertEquals(80, $data['predikat_baik']);

        // Ambang guru berlaku: 92 kini hanya Baik.
        $this->assertSame('Baik', $predikatAsj());
    }

    public function test_urutan_ambang_wajib_menurun(): void
    {
        $gmk = $this->pengampuAsj();

        $this->sebagaiMulyana()
            ->putJson("/api/v1/guru/guru-mapel-kelas/{$gmk->id}/predikat", ['predikat_baik' => 95])
            ->assertUnprocessable();
    }

    public function test_pengampu_guru_lain_tidak_ditemukan(): void
    {
        $pai = GuruMapelKelas::where('kelas_id', $this->kelasXi->id)
            ->where('semester', 'ganjil')
            ->whereHas('mapel', fn ($q) => $q->where('kode', 'PAI'))
            ->firstOrFail();

        $this->sebagaiMulyana()
            ->getJson("/api/v1/guru/guru-mapel-kelas/{$pai->id}/predikat")
            ->assertNotFound();
        $this->sebagaiMulyana()
            ->putJson("/api/v1/guru/guru-mapel-kelas/{$pai->id}/predikat", ['predikat_baik' => 75])
            ->assertNotFound();
    }

    public function test_terkunci_setelah_terkirim(): void
    {
        $gmk = $this->pengampuAsj();
        $gmk->update(['status_kirim' => 'terkirim', 'dikirim_pada' => now(), 'dikirim_oleh' => 1]);

        $this->sebagaiMulyana()
            ->putJson("/api/v1/guru/guru-mapel-kelas/{$gmk->id}/predikat", ['predikat_baik' => 75])
            ->assertStatus(423);
    }
}
