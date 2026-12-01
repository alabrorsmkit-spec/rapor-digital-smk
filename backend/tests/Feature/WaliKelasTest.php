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
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaliKelasTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    private Kelas $kelasXi;

    private array $konteks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);

        $mulyana = User::where('username', '1234567890123456')->firstOrFail();
        $this->token = $mulyana->createToken('test')->plainTextToken;

        $this->kelasXi = Kelas::where('nama', 'XI TKJ 1')->firstOrFail();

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
        $gmk->update(['status_kirim' => 'terkirim', 'dikirim_pada' => now(), 'dikirim_oleh' => 1]);
    }

    /** @return GuruMapelKelas[] pengampu XI TKJ 1 semester ganjil */
    private function pengampuXi(): array
    {
        return GuruMapelKelas::where('kelas_id', $this->kelasXi->id)->where('semester', 'ganjil')->get()->all();
    }

    public function test_kelas_saya_monitoring_dan_404_kelas_lain(): void
    {
        $data = $this->wali()->getJson('/api/v1/wali-kelas/kelas-saya')->assertOk()->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('XI TKJ 1', $data[0]['nama']);
        $this->assertSame(4, $data[0]['total_mapel']);
        $this->assertSame(0, $data[0]['mapel_terkirim']);
        $this->assertTrue($data[0]['rapor_cetak_terkunci']);

        $monitoring = $this->wali()->getJson("/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/monitoring")
            ->assertOk()->json('data');
        $this->assertCount(4, $monitoring['daftar']);
        $this->assertSame('Belum Upload', $monitoring['daftar'][0]['label_status']);

        $kelasX = Kelas::where('nama', 'X TKJ 1')->firstOrFail();
        $this->wali()->getJson("/api/v1/wali-kelas/kelas/{$kelasX->id}/monitoring")->assertNotFound();
    }

    public function test_pengingat_ke_guru_pengampu(): void
    {
        $pai = collect($this->pengampuXi())->first(fn ($g) => $g->mapel->kode === 'PAI');

        $this->wali()->postJson("/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/pengingat/{$pai->id}", [
            'pesan' => 'Mohon nilai PAI segera dilengkapi',
        ])->assertCreated()->assertJsonPath('data.ke_guru', 'Eva Latipatul Huda');

        $this->assertDatabaseHas('pengingat', [
            'guru_mapel_kelas_id' => $pai->id,
            'ke_guru_id' => $pai->guru_id,
            'kanal' => 'aplikasi',
        ]);
    }

    public function test_catatan_dan_kehadiran(): void
    {
        $siswa = Siswa::where('nama', 'Dika Maulana')->firstOrFail();
        $dasar = "/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/siswa/{$siswa->id}";

        $this->wali()->putJson("{$dasar}/catatan", [
            'catatan_html' => '<p>Siswa <strong>rajin</strong> dan disiplin.</p><script>alert(1)</script>',
        ])->assertOk()
            ->assertJsonPath('data.catatan_plain', 'Siswa rajin dan disiplin.');

        $this->wali()->getJson("{$dasar}/catatan")
            ->assertOk()
            ->assertJsonPath('data.catatan_plain', 'Siswa rajin dan disiplin.');

        $this->wali()->putJson("{$dasar}/kehadiran", ['sakit' => 2, 'izin' => 1, 'alpa' => 0])
            ->assertOk()
            ->assertJsonPath('data.sakit', 2)
            ->assertJsonPath('data.izin', 1);

        $daftar = $this->wali()->getJson("/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/kehadiran")
            ->assertOk()->json('data');
        $baris = collect($daftar)->firstWhere('siswa_id', $siswa->id);
        $this->assertSame(2, $baris['sakit']);

        // Siswa kelas lain → 404.
        $kelasX = Kelas::where('nama', 'X TKJ 1')->firstOrFail();
        $siswaXId = KelasSiswa::where('kelas_id', $kelasX->id)->firstOrFail()->siswa_id;
        $siswaX = Siswa::findOrFail($siswaXId);
        $this->wali()->getJson("/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/siswa/{$siswaX->id}/catatan")
            ->assertNotFound();
    }

    public function test_rekap_lintas_mapel(): void
    {
        $asj = collect($this->pengampuXi())->first(fn ($g) => $g->mapel->kode === 'ASJ');
        $this->isiLengkapTerkirim($asj, 90);

        $data = $this->wali()->getJson("/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/rekap")
            ->assertOk()->json('data');

        $this->assertCount(4, $data['kolom_mapel']);
        $baris = $data['baris'][0];
        $this->assertEquals(90.0, $baris['nilai'][(string) $asj->id]['nilai_rapor']);
        $this->assertSame('lengkap', $baris['nilai'][(string) $asj->id]['status']);

        $pai = collect($this->pengampuXi())->first(fn ($g) => $g->mapel->kode === 'PAI');
        $this->assertNull($baris['nilai'][(string) $pai->id]['nilai_rapor']);
        $this->assertSame('kosong', $baris['nilai'][(string) $pai->id]['status']);
    }

    public function test_rapor_terkunci_selama_belum_semua_terkirim(): void
    {
        $siswa = Siswa::where('nama', 'Dika Maulana')->firstOrFail();
        $dasar = "/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/siswa/{$siswa->id}";

        $preview = $this->wali()->getJson("{$dasar}/rapor")->assertOk()->json('data');
        $this->assertTrue($preview['status_cetak']['terkunci']);
        $this->assertCount(4, $preview['status_cetak']['mapel_belum_terkirim']);

        $this->wali()->get("{$dasar}/rapor.pdf")
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['mapel_belum_terkirim']]);

        $this->wali()->get("/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/rapor.pdf")
            ->assertUnprocessable();
    }

    public function test_rapor_bisa_dicetak_setelah_semua_terkirim(): void
    {
        foreach ($this->pengampuXi() as $gmk) {
            $this->isiLengkapTerkirim($gmk, 85);
        }

        $siswa = Siswa::where('nama', 'Dika Maulana')->firstOrFail();
        $dasar = "/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/siswa/{$siswa->id}";

        $this->wali()->putJson("{$dasar}/catatan", ['catatan_html' => '<p>Pertahankan prestasimu.</p>'])->assertOk();
        $this->wali()->putJson("{$dasar}/kehadiran", ['sakit' => 1, 'izin' => 0, 'alpa' => 0])->assertOk();

        $preview = $this->wali()->getJson("{$dasar}/rapor")->assertOk()->json('data');
        $this->assertFalse($preview['status_cetak']['terkunci']);
        $asj = collect($preview['nilai'])->firstWhere('kode_mapel', 'ASJ');
        $this->assertEquals(85.0, $asj['nilai_rapor']);
        $this->assertSame('Baik', $asj['predikat']);
        $this->assertSame('Pertahankan prestasimu.', $preview['catatan_wali_kelas']);
        $this->assertSame(1, $preview['kehadiran']['sakit']);

        $pdf = $this->wali()->get("{$dasar}/rapor.pdf")->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $massal = $this->wali()->get("/api/v1/wali-kelas/kelas/{$this->kelasXi->id}/rapor.pdf")->assertOk();
        $this->assertStringStartsWith('%PDF', $massal->getContent());
    }
}
