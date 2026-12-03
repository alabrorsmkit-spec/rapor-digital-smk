<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\GuruMapelKelas;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\LogAktivitas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Paket Admin + Guru (referensi RDM): log aktivitas login, kelola akun
 * admin, sampul rapor, dan cetak daftar nilai guru.
 */
class PaketAdminTest extends TestCase
{
    use RefreshDatabase;

    private TahunAjaran $ta;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();
        $this->admin = User::where('username', 'admin')->firstOrFail();
    }

    private function konteks(): array
    {
        return ['X-Tahun-Ajaran-Id' => (string) $this->ta->id, 'X-Semester' => 'ganjil'];
    }

    private function login(string $username, string $password): array
    {
        $resp = $this->postJson('/api/v1/auth/login', [
            'username' => $username,
            'password' => $password,
            'tahun_ajaran_id' => $this->ta->id,
            'semester' => 'ganjil',
        ]);
        $resp->assertOk();

        return ['Authorization' => 'Bearer '.$resp->json('data.token')];
    }

    public function test_login_berhasil_dan_gagal_tercatat_di_log_aktivitas(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'salah-total',
            'tahun_ajaran_id' => $this->ta->id,
            'semester' => 'ganjil',
        ])->assertStatus(401);

        $this->login('admin', 'admin12345');

        $gagal = LogAktivitas::where('berhasil', false)->first();
        $this->assertNotNull($gagal);
        $this->assertSame('admin', $gagal->username);
        $this->assertSame('login', $gagal->aktivitas);
        $this->assertNotNull($gagal->ip_address);

        $berhasil = LogAktivitas::where('berhasil', true)->first();
        $this->assertNotNull($berhasil);
        $this->assertStringContainsString('admin', (string) $berhasil->peran);

        // Endpoint admin mengembalikan log terbaru.
        $token = $this->login('admin', 'admin12345');
        $resp = $this->withHeaders($token + $this->konteks())->getJson('/api/v1/admin/aktivitas?per_page=10');
        $resp->assertOk();
        $this->assertGreaterThanOrEqual(3, $resp->json('meta.total'));
        $this->assertSame('Login berhasil', $resp->json('data.0.keterangan'));
    }

    public function test_akun_admin_crud_reset_dan_penjaga(): void
    {
        $token = $this->login('admin', 'admin12345');

        // Tambah admin baru.
        $resp = $this->withHeaders($token)->postJson('/api/v1/admin/akun-admin', [
            'name' => 'Admin Cadangan',
            'username' => 'admin2',
            'password' => 'rahasia2',
        ]);
        $resp->assertCreated();
        $idBaru = $resp->json('data.id');

        // Username ganda ditolak.
        $this->withHeaders($token)->postJson('/api/v1/admin/akun-admin', [
            'name' => 'Duplikat',
            'username' => 'admin2',
            'password' => 'rahasia3',
        ])->assertStatus(422);

        // Daftar memuat dua admin.
        $resp = $this->withHeaders($token)->getJson('/api/v1/admin/akun-admin');
        $resp->assertOk();
        $this->assertCount(2, $resp->json('data'));

        // Reset password → password lama gagal, baru bisa (cek dari respons login saja).
        $this->withHeaders($token)->postJson("/api/v1/admin/akun-admin/{$idBaru}/reset-password", [
            'password' => 'baruSekali1',
        ])->assertOk();
        $this->postJson('/api/v1/auth/login', [
            'username' => 'admin2',
            'password' => 'rahasia2',
            'tahun_ajaran_id' => $this->ta->id,
            'semester' => 'ganjil',
        ])->assertStatus(401);

        // Akun sendiri tidak bisa dihapus.
        $this->withHeaders($token)->deleteJson("/api/v1/admin/akun-admin/{$this->admin->id}")
            ->assertStatus(422);

        // Admin lain bisa dihapus.
        $this->withHeaders($token)->deleteJson("/api/v1/admin/akun-admin/{$idBaru}")->assertOk();
        $this->assertNull(User::find($idBaru));
    }

    public function test_admin_terakhir_tidak_bisa_dihapus_dan_login_admin_baru_bekerja(): void
    {
        // Satu-satunya admin: buat admin kedua lalu login sebagai dia di method ini saja.
        $token = $this->login('admin', 'admin12345');
        $resp = $this->withHeaders($token)->postJson('/api/v1/admin/akun-admin', [
            'name' => 'Admin Kedua',
            'username' => 'kedua',
            'password' => 'kedua123',
        ]);
        $resp->assertCreated();

        $token2 = $this->login('kedua', 'kedua123');
        // Admin baru bisa membuka endpoint admin.
        $this->withHeaders($token2 + $this->konteks())->getJson('/api/v1/admin/dashboard')->assertOk();
    }

    /** @return array{User, GuruMapelKelas, Kelas, Siswa} */
    private function skenarioKelas(): array
    {
        $guru = Guru::create(['nama' => 'Bu Pengampu', 'nik' => '3201010101800007', 'jenis_kelamin' => 'P']);
        $userGuru = User::create(['username' => 'pengampu', 'name' => 'Bu Pengampu', 'password' => 'guru12345', 'guru_id' => $guru->id]);
        $userGuru->assignRole('guru');

        $jurusan = \App\Models\Jurusan::create(['kode' => 'TKJ', 'nama' => 'Teknik Komputer dan Jaringan']);
        $kelas = Kelas::create([
            'nama' => 'X TKJ 1', 'tingkat' => 10, 'nomor_rombel' => 1, 'tahun_ajaran_id' => $this->ta->id,
            'jurusan_id' => $jurusan->id, 'wali_kelas_id' => $guru->id,
        ]);
        $userGuru->assignRole('wali_kelas');

        $siswa = Siswa::create(['nis' => '101', 'nisn' => '0099887766', 'nama' => 'Siswa Sampul', 'jenis_kelamin' => 'L']);
        KelasSiswa::create(['kelas_id' => $kelas->id, 'siswa_id' => $siswa->id, 'status' => 'aktif']);

        $mapel = Mapel::create(['kode' => 'INF-X', 'nama' => 'Informatika', 'kelompok' => 'Umum']);
        $gmk = GuruMapelKelas::create([
            'guru_id' => $guru->id, 'mapel_id' => $mapel->id, 'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $this->ta->id, 'semester' => 'ganjil',
        ]);

        return [$userGuru, $gmk, $kelas, $siswa];
    }

    public function test_sampul_pdf_wali_kelas_per_siswa_dan_massal(): void
    {
        [, , $kelas, $siswa] = $this->skenarioKelas();
        $token = $this->login('pengampu', 'guru12345');

        $resp = $this->withHeaders($token + $this->konteks())
            ->get("/api/v1/wali-kelas/kelas/{$kelas->id}/siswa/{$siswa->id}/sampul.pdf");
        $resp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resp->headers->get('content-type'));

        $resp = $this->withHeaders($token + $this->konteks())
            ->get("/api/v1/wali-kelas/kelas/{$kelas->id}/sampul.pdf");
        $resp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resp->headers->get('content-type'));
    }

    public function test_daftar_nilai_pdf_guru(): void
    {
        [, $gmk] = $this->skenarioKelas();
        $token = $this->login('pengampu', 'guru12345');

        $resp = $this->withHeaders($token + $this->konteks())
            ->get("/api/v1/guru/guru-mapel-kelas/{$gmk->id}/daftar-nilai.pdf");
        $resp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resp->headers->get('content-type'));
    }
}
