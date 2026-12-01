<?php

namespace Tests\Feature;

use App\Models\GuruMapelKelas;
use App\Models\KelasSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruPenilaianTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    private GuruMapelKelas $asj;

    private array $konteks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);

        $mulyana = User::where('username', '1234567890123456')->firstOrFail();
        $this->token = $mulyana->createToken('test')->plainTextToken;

        $this->asj = GuruMapelKelas::whereHas('mapel', fn ($q) => $q->where('kode', 'ASJ'))->firstOrFail();

        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();
        $this->konteks = ['X-Tahun-Ajaran-Id' => (string) $ta->id, 'X-Semester' => 'ganjil'];
    }

    private function guru(): static
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->token);
    }

    /** @return Siswa[] siswa aktif kelas pengampu, urut nama */
    private function siswaKelas(GuruMapelKelas $gmk): array
    {
        $ids = KelasSiswa::where('kelas_id', $gmk->kelas_id)->where('status', 'aktif')->pluck('siswa_id');

        return Siswa::whereIn('id', $ids)->orderBy('nama')->get()->all();
    }

    private function buatTp(int $gmkId, int $urutan, string $ringkasan, float $batas = 75): int
    {
        return $this->guru()->postJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/tp", [
            'urutan' => $urutan,
            'ringkasan_html' => '<p>'.$ringkasan.'</p>',
            'batas_ketercapaian' => $batas,
        ])->assertCreated()->json('data.id');
    }

    private function isiSumatif(int $gmkId, int $tpId, array $nilaiPerSiswa): void
    {
        $this->guru()->putJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/nilai-sumatif", [
            'tp_id' => $tpId,
            'nilai' => collect($nilaiPerSiswa)->map(fn ($nilai, $siswaId) => ['siswa_id' => $siswaId, 'nilai' => $nilai])->values()->all(),
        ])->assertOk();
    }

    private function isiSas(int $gmkId, array $nilaiPerSiswa): void
    {
        $this->guru()->putJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/nilai-sas", [
            'nilai' => collect($nilaiPerSiswa)->map(fn ($nilai, $siswaId) => ['siswa_id' => $siswaId, 'nilai' => $nilai])->values()->all(),
        ])->assertOk();
    }

    public function test_kelas_anda_dikelompokkan_per_mapel(): void
    {
        $response = $this->guru()->withHeaders($this->konteks)
            ->getJson('/api/v1/guru/kelas-anda')
            ->assertOk();

        $data = $response->json('data');
        $this->assertCount(3, $data);
        $asj = collect($data)->firstWhere('mapel.kode', 'ASJ');
        $this->assertSame('XI TKJ 1', $asj['kelas_list'][0]['kelas']);
        $this->assertSame('belum', $asj['kelas_list'][0]['status_nilai']);

        $this->guru()->getJson("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}")
            ->assertOk()
            ->assertJsonPath('data.jumlah_siswa', 10)
            ->assertJsonPath('data.kelas.nama', 'XI TKJ 1');
    }

    public function test_pengampu_guru_lain_dijawab_404(): void
    {
        $eva = User::where('username', '2234567890123456')->firstOrFail();
        $tokenEva = $eva->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$tokenEva)
            ->getJson("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}")
            ->assertNotFound();
    }

    public function test_tp_crud_dan_sanitasi_quill(): void
    {
        $response = $this->guru()->postJson("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/tp", [
            'urutan' => 1,
            'ringkasan_html' => '<p onclick="jahat()">Instalasi <strong>Windows</strong></p><script>alert(1)</script>',
            'batas_ketercapaian' => 75,
        ])->assertCreated();

        $html = $response->json('data.ringkasan_html');
        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertSame('Instalasi Windows', $response->json('data.ringkasan_plain'));

        // Urutan duplikat ditolak.
        $this->guru()->postJson("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/tp", [
            'urutan' => 1, 'ringkasan_html' => '<p>Lain</p>',
        ])->assertUnprocessable();
    }

    public function test_alur_nilai_capaian_bobot_sampai_kirim(): void
    {
        $gmkId = $this->asj->id;
        $siswa = $this->siswaKelas($this->asj);
        $dika = collect($siswa)->firstWhere('nama', 'Dika Maulana');

        $tp1 = $this->buatTp($gmkId, 1, 'Instalasi sistem operasi');
        $tp2 = $this->buatTp($gmkId, 2, 'Konfigurasi jaringan');

        $semua = collect($siswa)->mapWithKeys(fn (Siswa $s) => [$s->id => 85])->all();
        $this->isiSumatif($gmkId, $tp1, array_replace($semua, [$dika->id => 80]));
        $this->isiSumatif($gmkId, $tp2, array_replace($semua, [$dika->id => 90]));
        $this->isiSas($gmkId, array_replace($semua, [$dika->id => 78]));

        $baris = collect($this->guru()->getJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/penilaian")
            ->assertOk()->json('data'))->firstWhere('siswa_id', $dika->id);

        // Rerata (80+90)/2 = 85; rapor (85 + 78)/2 = 81,5 pada bobot 1:1.
        $this->assertEquals(85.0, $baris["rerata_sumatif"]);
        $this->assertEquals(81.5, $baris["nilai_rapor"]);
        $this->assertSame('lengkap', $baris['status']);
        $this->assertStringContainsString('Sangat baik dalam Konfigurasi jaringan', $baris['capaian_html']);
        $this->assertStringContainsString('Seluruh capaian telah tercapai', $baris['capaian_html']);

        // Capaian manual tidak ditimpa hitung ulang.
        $this->guru()->putJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/penilaian/{$dika->id}/capaian", [
            'capaian_html' => '<p>Capaian khusus dari guru</p>',
        ])->assertOk()->assertJsonPath('data.capaian_mode', 'manual');

        $this->isiSumatif($gmkId, $tp1, [$dika->id => 70]);
        $baris = collect($this->guru()->getJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/penilaian")
            ->json('data'))->firstWhere('siswa_id', $dika->id);
        $this->assertEquals(80.0, $baris["rerata_sumatif"]);
        $this->assertStringContainsString('Capaian khusus dari guru', $baris['capaian_html']);

        // Regenerasi → auto lagi; TP1 70 < 75 menjadi "Perlu peningkatan".
        $this->guru()->postJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/penilaian/{$dika->id}/capaian/regenerasi")
            ->assertOk()->assertJsonPath('data.capaian_mode', 'auto');
        $baris = collect($this->guru()->getJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/penilaian")
            ->json('data'))->firstWhere('siswa_id', $dika->id);
        $this->assertStringContainsString('Perlu peningkatan dalam Instalasi sistem operasi', $baris['capaian_html']);

        // Bobot 2:1 → rapor Dika = (80×2 + 78) / 3 = 79,33.
        $this->guru()->putJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/bobot", ['bobot_sumatif' => 2, 'bobot_sas' => 1])
            ->assertOk()->assertJsonPath('data.persentase.sumatif', 66.7);
        $baris = collect($this->guru()->getJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/penilaian")
            ->json('data'))->firstWhere('siswa_id', $dika->id);
        $this->assertEquals(79.33, $baris["nilai_rapor"]);

        // Kedua bobot 0 ditolak.
        $this->guru()->putJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/bobot", ['bobot_sumatif' => 0, 'bobot_sas' => 0])
            ->assertUnprocessable();

        // Kirim berhasil → terkunci.
        $this->guru()->postJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/kirim")
            ->assertOk()->assertJsonPath('data.status_kirim', 'terkirim');
        $this->assertDatabaseHas('audit_log', ['aksi' => 'nilai.kirim', 'entitas_id' => $gmkId]);

        $this->guru()->putJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/nilai-sas", [
            'nilai' => [['siswa_id' => $dika->id, 'nilai' => 90]],
        ])->assertStatus(423);
        $this->guru()->putJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/bobot", ['bobot_sas' => 2])
            ->assertStatus(423);
    }

    public function test_kirim_ditolak_dengan_daftar_siswa_belum_lengkap(): void
    {
        $gmkId = $this->asj->id;
        $siswa = $this->siswaKelas($this->asj);
        $tp1 = $this->buatTp($gmkId, 1, 'Instalasi sistem operasi');

        // Isi 9 dari 10 siswa; satu dilewati, SAS belum diisi siapa pun.
        $sembilan = collect($siswa)->take(9)->mapWithKeys(fn (Siswa $s) => [$s->id => 80])->all();
        $this->isiSumatif($gmkId, $tp1, $sembilan);
        $terlewat = $siswa[9];

        $response = $this->guru()->postJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/kirim")
            ->assertUnprocessable();

        $belum = $response->json('errors.siswa_belum_lengkap');
        $this->assertCount(10, $belum); // semua belum lengkap: 1 tanpa TP, 9 tanpa SAS
        $barisTerlewat = collect($belum)->firstWhere('siswa_id', $terlewat->id);
        $this->assertContains('TP Ke-1 kosong', $barisTerlewat['alasan']);
        $this->assertContains('SAS kosong', $barisTerlewat['alasan']);
    }

    public function test_bobot_sas_nol_nilai_rapor_sama_dengan_rerata(): void
    {
        $komjardas = GuruMapelKelas::whereHas('mapel', fn ($q) => $q->where('kode', 'KOMJARDAS'))->firstOrFail();
        $gmkId = $komjardas->id;
        $siswa = $this->siswaKelas($komjardas);

        $this->guru()->putJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/bobot", ['bobot_sas' => 0])->assertOk();
        $tp1 = $this->buatTp($gmkId, 1, 'Perakitan komputer');
        $this->isiSumatif($gmkId, $tp1, collect($siswa)->mapWithKeys(fn (Siswa $s) => [$s->id => 88])->all());

        $baris = $this->guru()->getJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/penilaian")
            ->assertOk()->json('data')[0];
        $this->assertEquals(88.0, $baris["rerata_sumatif"]);
        $this->assertEquals(88.0, $baris["nilai_rapor"]);
        $this->assertSame('lengkap', $baris['status']);

        // Tanpa SAS pun kirim bisa — syarat SAS gugur bila bobot_sas = 0.
        $this->guru()->postJson("/api/v1/guru/guru-mapel-kelas/{$gmkId}/kirim")->assertOk();
    }
}
