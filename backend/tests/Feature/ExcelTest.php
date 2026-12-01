<?php

namespace Tests\Feature;

use App\Models\GuruMapelKelas;
use App\Models\KelasSiswa;
use App\Models\NilaiSumatif;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ExcelTest extends TestCase
{
    use RefreshDatabase;

    private string $tokenGuru;

    private string $tokenAdmin;

    private GuruMapelKelas $asj;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);

        $mulyana = User::where('username', '1234567890123456')->firstOrFail();
        $this->tokenGuru = $mulyana->createToken('test')->plainTextToken;

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->tokenAdmin = $admin->createToken('test')->plainTextToken;

        $this->asj = GuruMapelKelas::whereHas('mapel', fn ($q) => $q->where('kode', 'ASJ'))->firstOrFail();
    }

    private function guru(): static
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->tokenGuru);
    }

    private function admin(): static
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->tokenAdmin);
    }

    /** @return Siswa[] */
    private function siswaKelas(GuruMapelKelas $gmk): array
    {
        $ids = KelasSiswa::where('kelas_id', $gmk->kelas_id)->where('status', 'aktif')->pluck('siswa_id');

        return Siswa::whereIn('id', $ids)->orderBy('nama')->get()->all();
    }

    private function berkasExcel(array $baris, string $nama = 'unggah.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($baris);
        $path = tempnam(sys_get_temp_dir(), 'xl').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile($path, $nama, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    /** Baca isi respons unduhan .xlsx menjadi array baris teks. */
    private function bacaUnduhan($response): array
    {
        $path = tempnam(sys_get_temp_dir(), 'dl').'.xlsx';
        file_put_contents($path, $response->streamedContent());
        $spreadsheet = IOFactory::load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        $spreadsheet->disconnectWorksheets();

        return array_map(
            fn ($row) => array_map(fn ($v) => $v === null ? '' : (string) (is_float($v) && floor($v) === $v ? (int) $v : $v), $row),
            $rows,
        );
    }

    private function buatTp(int $urutan, string $ringkasan): void
    {
        $this->guru()->postJson("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/tp", [
            'urutan' => $urutan, 'ringkasan_html' => '<p>'.$ringkasan.'</p>', 'batas_ketercapaian' => 75,
        ])->assertCreated();
    }

    public function test_template_sumatif_dan_sas(): void
    {
        $this->buatTp(1, 'Instalasi sistem operasi');
        $this->buatTp(2, 'Konfigurasi jaringan');

        $rows = $this->bacaUnduhan($this->guru()->get("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/template?type=sumatif")->assertOk());
        $this->assertSame(['NISN', 'Nama', 'TP Ke-1', 'TP Ke-2'], array_slice($rows[0], 0, 4));
        $this->assertCount(11, $rows); // judul + 10 siswa

        $rows = $this->bacaUnduhan($this->guru()->get("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/template?type=sas")->assertOk());
        $this->assertSame(['NISN', 'Nama', 'SAS'], array_slice($rows[0], 0, 3));
    }

    public function test_upload_sumatif_laporan_dan_hasil(): void
    {
        $this->buatTp(1, 'Instalasi sistem operasi');
        $this->buatTp(2, 'Konfigurasi jaringan');
        $siswa = $this->siswaKelas($this->asj);
        $dika = collect($siswa)->firstWhere('nama', 'Dika Maulana');

        $baris = [['NISN', 'Nama', 'TP Ke-1', 'TP Ke-2']];
        foreach ($siswa as $s) {
            $baris[] = $s->id === $dika->id
                ? [$s->nisn, $s->nama, 'abc', 90]            // tidak valid → gagal
                : [$s->nisn, $s->nama, 80, 90];              // 9 siswa sah
        }
        $baris[] = ['0000000000', 'Tidak Dikenal', 70, 70];  // NISN asing → gagal
        $baris[] = [$siswa[0]->nisn, $siswa[0]->nama, 80, 90]; // duplikat → ganda

        $laporan = $this->guru()->post("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/upload", [
            'type' => 'sumatif',
            'file' => $this->berkasExcel($baris),
        ])->assertOk()->json('data');

        $this->assertSame(12, $laporan['total_baris']);
        $this->assertSame(9, $laporan['berhasil']);
        $this->assertCount(2, $laporan['gagal']);
        $this->assertCount(1, $laporan['ganda']);
        $this->assertSame(18, NilaiSumatif::count()); // 9 siswa × 2 TP
        $this->assertSame(0, NilaiSumatif::where('siswa_id', $dika->id)->count());

        // Unggah ulang berkas yang sama → terhitung diperbarui.
        $laporan2 = $this->guru()->post("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/upload", [
            'type' => 'sumatif',
            'file' => $this->berkasExcel($baris),
        ])->assertOk()->json('data');
        $this->assertSame(9, $laporan2['diperbarui']);
    }

    public function test_upload_sas_dan_terkunci_saat_terkirim(): void
    {
        $siswa = $this->siswaKelas($this->asj);
        $baris = [['NISN', 'Nama', 'SAS']];
        foreach ($siswa as $s) {
            $baris[] = [$s->nisn, $s->nama, 77];
        }

        $laporan = $this->guru()->post("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/upload", [
            'type' => 'sas',
            'file' => $this->berkasExcel($baris),
        ])->assertOk()->json('data');
        $this->assertSame(10, $laporan['berhasil']);

        $this->asj->update(['status_kirim' => 'terkirim', 'dikirim_pada' => now(), 'dikirim_oleh' => 1]);
        $this->guru()->post("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/upload", [
            'type' => 'sas',
            'file' => $this->berkasExcel($baris),
        ])->assertStatus(423);
    }

    public function test_upload_sumatif_tanpa_tp_ditolak(): void
    {
        $komjardas = GuruMapelKelas::whereHas('mapel', fn ($q) => $q->where('kode', 'KOMJARDAS'))->firstOrFail();

        $this->guru()->post("/api/v1/guru/guru-mapel-kelas/{$komjardas->id}/upload", [
            'type' => 'sumatif',
            'file' => $this->berkasExcel([['NISN', 'Nama', 'TP Ke-1'], ['2010000001', 'X', 80]]),
        ])->assertUnprocessable();
    }

    public function test_export_nilai_dan_rekap(): void
    {
        $this->buatTp(1, 'Instalasi sistem operasi');
        $siswa = $this->siswaKelas($this->asj);
        $baris = [['NISN', 'Nama', 'TP Ke-1']];
        foreach ($siswa as $s) {
            $baris[] = [$s->nisn, $s->nama, 90];
        }
        $this->guru()->post("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/upload", [
            'type' => 'sumatif', 'file' => $this->berkasExcel($baris),
        ])->assertOk();

        $rows = $this->bacaUnduhan($this->guru()->get("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/export?type=nilai")->assertOk());
        $this->assertContains('Nilai Rapor', $rows[0]);
        $this->assertContains('Capaian', $rows[0]);
        $this->assertSame('90', $rows[1][4]); // Rerata Sumatif
        $this->assertSame('', $rows[1][5]);   // Nilai Rapor kosong: SAS berbobot belum diisi (Bab 5.2)

        $rows = $this->bacaUnduhan($this->guru()->get("/api/v1/guru/guru-mapel-kelas/{$this->asj->id}/export?type=rekap")->assertOk());
        $this->assertSame(['NISN', 'Nama', 'Rerata Sumatif', 'SAS', 'Nilai Rapor', 'Status'], array_slice($rows[0], 0, 6));
    }

    public function test_admin_import_siswa(): void
    {
        $asfia = Siswa::where('nama', 'Asfia Ismi Latifah')->firstOrFail();

        $baris = [
            ['NIS', 'NISN', 'Nama', 'Jenis Kelamin'],
            ['3001', '3099000001', 'Siswa Impor Satu', 'L'],
            ['3002', '3099000002', 'Siswa Impor Dua', 'Perempuan'],
            ['1001', $asfia->nisn, 'Asfia Diperbarui', 'P'],
            ['3003', '3099000003', 'Siswa Rusak', 'X'],
            ['3001', '3099000001', 'Siswa Impor Satu Lagi', 'L'],
        ];

        $laporan = $this->admin()->post('/api/v1/admin/siswa/import', [
            'file' => $this->berkasExcel($baris, 'siswa.xlsx'),
        ])->assertOk()->json('data');

        $this->assertSame(5, $laporan['total_baris']);
        $this->assertSame(2, $laporan['berhasil']);
        $this->assertSame(1, $laporan['diperbarui']);
        $this->assertCount(1, $laporan['gagal']);
        $this->assertCount(1, $laporan['ganda']);

        $this->assertDatabaseHas('siswa', ['nisn' => '3099000001', 'nama' => 'Siswa Impor Satu']);
        $this->assertDatabaseHas('siswa', ['nisn' => '3099000002', 'jenis_kelamin' => 'P']);
        $this->assertDatabaseHas('siswa', ['nisn' => $asfia->nisn, 'nama' => 'Asfia Diperbarui']);
    }

    public function test_admin_template_dan_export_siswa(): void
    {
        $rows = $this->bacaUnduhan($this->admin()->get('/api/v1/admin/siswa/template')->assertOk());
        $this->assertSame(['NIS', 'NISN', 'Nama', 'Jenis Kelamin'], array_slice($rows[0], 0, 4));

        $rows = $this->bacaUnduhan($this->admin()->get('/api/v1/admin/siswa/export')->assertOk());
        $this->assertCount(21, $rows); // judul + 20 siswa contoh
    }
}
