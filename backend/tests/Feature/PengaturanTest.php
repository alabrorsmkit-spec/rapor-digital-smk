<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\RaporService;
use App\Support\Predikat;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);
    }

    private function sebagaiAdmin()
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        return $this->withHeaders(['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken]);
    }

    public function test_admin_membaca_nilai_bawaan(): void
    {
        $data = $this->sebagaiAdmin()->getJson('/api/v1/admin/pengaturan')->assertOk()->json('data');

        $this->assertSame('SMK IT AL-ABROR', $data['nama_sekolah']);
        $this->assertSame(90, $data['predikat_sangat_baik']);
        $this->assertSame(80, $data['predikat_baik']);
        $this->assertSame(70, $data['predikat_cukup']);
        $this->assertSame(75, $data['batas_ketercapaian_bawaan']);
        $this->assertSame('', $data['kepala_sekolah']);
    }

    public function test_admin_mengubah_dan_tersimpan(): void
    {
        $data = $this->sebagaiAdmin()->putJson('/api/v1/admin/pengaturan', [
            'kepala_sekolah' => 'H. Contoh Kepala, S.Pd.',
            'nip_kepala_sekolah' => '197001012000011001',
            'tempat_rapor' => 'Kota Contoh',
            'tanggal_rapor' => '2026-06-12',
            'predikat_sangat_baik' => 92,
        ])->assertOk()->json('data');

        $this->assertSame('H. Contoh Kepala, S.Pd.', $data['kepala_sekolah']);
        $this->assertSame(92, $data['predikat_sangat_baik']);
        $this->assertSame('2026-06-12', $data['tanggal_rapor']);

        $lagi = $this->sebagaiAdmin()->getJson('/api/v1/admin/pengaturan')->assertOk()->json('data');
        $this->assertSame('H. Contoh Kepala, S.Pd.', $lagi['kepala_sekolah']);
    }

    public function test_urutan_interval_predikat_wajib_menurun(): void
    {
        $this->sebagaiAdmin()->putJson('/api/v1/admin/pengaturan', [
            'predikat_baik' => 95, // lebih besar dari Sangat Baik (90)
        ])->assertUnprocessable();
    }

    public function test_angka_di_luar_rentang_ditolak(): void
    {
        $this->sebagaiAdmin()->putJson('/api/v1/admin/pengaturan', [
            'predikat_cukup' => 101,
        ])->assertUnprocessable();

        $this->sebagaiAdmin()->putJson('/api/v1/admin/pengaturan', [
            'tanggal_rapor' => '12-06-2026',
        ])->assertUnprocessable();
    }

    public function test_guru_tidak_boleh_mengakses_pengaturan(): void
    {
        $guru = User::where('username', '1234567890123456')->firstOrFail();
        $sebagaiGuru = $this->withHeaders(['Authorization' => 'Bearer '.$guru->createToken('test')->plainTextToken]);

        $sebagaiGuru->getJson('/api/v1/admin/pengaturan')->assertForbidden();
        $sebagaiGuru->putJson('/api/v1/admin/pengaturan', ['nama_sekolah' => 'X'])->assertForbidden();
    }

    public function test_predikat_mengikuti_pengaturan(): void
    {
        $this->assertSame('Sangat Baik', Predikat::dariNilai(92.0));

        Pengaturan::simpan(['predikat_sangat_baik' => 95]);

        $this->assertSame('Baik', Predikat::dariNilai(92.0));
        $this->assertSame('Sangat Baik', Predikat::dariNilai(96.0));
    }

    public function test_data_rapor_memakai_pengaturan(): void
    {
        Pengaturan::simpan([
            'kepala_sekolah' => 'H. Contoh Kepala, S.Pd.',
            'nip_kepala_sekolah' => '197001012000011001',
            'tempat_rapor' => 'Kota Contoh',
            'tanggal_rapor' => '2026-06-12',
        ]);

        $kelas = Kelas::whereNotNull('wali_kelas_id')->firstOrFail();
        $siswa = $kelas->siswa()->firstOrFail();

        $data = app(RaporService::class)->dataRapor($kelas, $siswa, 'ganjil');

        $this->assertSame('SMK IT AL-ABROR', $data['sekolah']);
        $this->assertSame('H. Contoh Kepala, S.Pd.', $data['kepala_sekolah']);
        $this->assertSame('197001012000011001', $data['nip_kepala_sekolah']);
        $this->assertSame('Kota Contoh, 12 Juni 2026', $data['tempat_tanggal']);
    }
}
