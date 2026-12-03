<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\GuruMapelKelas;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    private string $tokenAdmin;

    private array $konteks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->tokenAdmin = $admin->createToken('test')->plainTextToken;

        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();
        $this->konteks = ['X-Tahun-Ajaran-Id' => (string) $ta->id, 'X-Semester' => 'ganjil'];
    }

    private function admin(): static
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->tokenAdmin);
    }

    public function test_bukan_admin_ditolak_403(): void
    {
        $guru = User::where('username', '1234567890123456')->firstOrFail();
        $token = $guru->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/admin/jurusan')
            ->assertForbidden()
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_tahun_ajaran_crud_dan_aktifkan(): void
    {
        $id = $this->admin()->postJson('/api/v1/admin/tahun-ajaran', ['nama' => '2027/2028'])
            ->assertCreated()
            ->assertJsonPath('data.nama', '2027/2028')
            ->json('data.id');

        $this->admin()->postJson("/api/v1/admin/tahun-ajaran/{$id}/aktifkan")->assertOk();
        $this->assertDatabaseHas('tahun_ajaran', ['id' => $id, 'is_active' => true]);
        $this->assertDatabaseHas('tahun_ajaran', ['nama' => '2026/2027', 'is_active' => false]);

        $this->admin()->putJson("/api/v1/admin/tahun-ajaran/{$id}", ['nama' => '2028/2029'])
            ->assertOk()->assertJsonPath('data.nama', '2028/2029');

        // TA aktif tidak boleh dihapus; aktifkan lagi 2026/2027, baru hapus.
        $this->admin()->deleteJson("/api/v1/admin/tahun-ajaran/{$id}")->assertUnprocessable();
        $taLama = TahunAjaran::where('nama', '2026/2027')->firstOrFail();
        $this->admin()->postJson("/api/v1/admin/tahun-ajaran/{$taLama->id}/aktifkan")->assertOk();
        $this->admin()->deleteJson("/api/v1/admin/tahun-ajaran/{$id}")->assertOk();
        $this->assertDatabaseMissing('tahun_ajaran', ['id' => $id]);
    }

    public function test_jurusan_dan_mapel_crud(): void
    {
        $jurusanId = $this->admin()->postJson('/api/v1/admin/jurusan', ['kode' => 'RPL', 'nama' => 'Rekayasa Perangkat Lunak'])
            ->assertCreated()->json('data.id');
        $this->admin()->putJson("/api/v1/admin/jurusan/{$jurusanId}", ['nama' => 'Pengembangan Perangkat Lunak dan Gim'])
            ->assertOk()->assertJsonPath('data.nama', 'Pengembangan Perangkat Lunak dan Gim');
        $this->admin()->deleteJson("/api/v1/admin/jurusan/{$jurusanId}")->assertOk();

        $mapelId = $this->admin()->postJson('/api/v1/admin/mapel', ['kode' => 'BING', 'nama' => 'Bahasa Inggris', 'kelompok' => 'Umum'])
            ->assertCreated()->json('data.id');
        $this->admin()->getJson('/api/v1/admin/mapel?search=Inggris')
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->admin()->deleteJson("/api/v1/admin/mapel/{$mapelId}")->assertOk();
        $this->assertSoftDeleted('mapel', ['id' => $mapelId]);
    }

    public function test_guru_create_membuat_akun_login_dan_reset_password(): void
    {
        $guruId = $this->admin()->postJson('/api/v1/admin/guru', [
            'nama' => 'Guru Baru',
            'nik' => '9999888877776666',
            'jenis_kelamin' => 'P',
        ])->assertCreated()
            ->assertJsonPath('data.user.username', '9999888877776666')
            ->json('data.id');

        $this->assertDatabaseHas('user_roles', ['role' => 'guru']);

        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();
        // Login awal: password bawaan = NIK.
        $this->postJson('/api/v1/auth/login', [
            'username' => '9999888877776666',
            'password' => '9999888877776666',
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'ganjil',
        ])->assertOk()->assertJsonPath('data.roles', ['guru']);

        // Reset password oleh admin → password lama mati, baru berlaku.
        $this->admin()->postJson("/api/v1/admin/guru/{$guruId}/reset-password", ['password' => 'baru12345'])->assertOk();
        $this->postJson('/api/v1/auth/login', [
            'username' => '9999888877776666',
            'password' => '9999888877776666',
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'ganjil',
        ])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', [
            'username' => '9999888877776666',
            'password' => 'baru12345',
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'ganjil',
        ])->assertOk();
    }

    public function test_update_nik_guru_menyinkronkan_username_login(): void
    {
        $guruId = $this->admin()->postJson('/api/v1/admin/guru', [
            'nama' => 'Guru Koreksi',
            'nik' => '1111222233334444',
            'jenis_kelamin' => 'L',
        ])->assertCreated()->json('data.id');

        // Koreksi NIK (salah ketik satu digit) → username login ikut berubah.
        $this->admin()->putJson("/api/v1/admin/guru/{$guruId}", ['nik' => '1111222233334445'])
            ->assertOk()
            ->assertJsonPath('data.nik', '1111222233334445')
            ->assertJsonPath('data.user.username', '1111222233334445');

        $this->assertDatabaseHas('users', ['username' => '1111222233334445']);
        $this->assertDatabaseMissing('users', ['username' => '1111222233334444']);

        // Login dengan username baru berhasil (password tidak ikut berubah).
        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();
        $this->postJson('/api/v1/auth/login', [
            'username' => '1111222233334445',
            'password' => '1111222233334444',
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'ganjil',
        ])->assertOk();
    }

    public function test_siswa_crud(): void
    {
        $id = $this->admin()->postJson('/api/v1/admin/siswa', [
            'nis' => '9001', 'nisn' => '9001000001', 'nama' => 'Siswa Uji', 'jenis_kelamin' => 'L',
        ])->assertCreated()->json('data.id');

        $this->admin()->putJson("/api/v1/admin/siswa/{$id}", ['nama' => 'Siswa Uji Revisi'])
            ->assertOk()->assertJsonPath('data.nama', 'Siswa Uji Revisi');

        $this->admin()->deleteJson("/api/v1/admin/siswa/{$id}")->assertOk();
        $this->assertSoftDeleted('siswa', ['id' => $id]);
    }

    public function test_kelas_wali_kelas_dan_anggota(): void
    {
        $tkj = Jurusan::where('kode', 'TKJ')->firstOrFail();
        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();

        $kelasId = $this->admin()->postJson('/api/v1/admin/kelas', [
            'tahun_ajaran_id' => $ta->id,
            'jurusan_id' => $tkj->id,
            'tingkat' => 10,
            'nomor_rombel' => 2,
        ])->assertCreated()
            ->assertJsonPath('data.nama', 'X TKJ 2')
            ->json('data.id');

        // Tetapkan Eva sebagai wali kelas → akunnya mendapat peran wali_kelas.
        $eva = Guru::where('nama', 'Eva Latipatul Huda')->firstOrFail();
        $this->assertSame(['guru'], $eva->user->roleNames());

        $this->admin()->putJson("/api/v1/admin/kelas/{$kelasId}/wali-kelas", ['guru_id' => $eva->id])
            ->assertOk()
            ->assertJsonPath('data.peran_wali_kelas_diberikan', true)
            ->assertJsonPath('data.kelas.wali_kelas_id', $eva->id);
        $this->assertSame(['guru', 'wali_kelas'], $eva->user->fresh()->roleNames());

        // Anggota kelas: tambah lalu keluarkan.
        $siswa = Siswa::firstOrFail();
        $this->admin()->postJson("/api/v1/admin/kelas/{$kelasId}/siswa", ['siswa_id' => $siswa->id])->assertCreated();
        $this->admin()->postJson("/api/v1/admin/kelas/{$kelasId}/siswa", ['siswa_id' => $siswa->id])
            ->assertUnprocessable(); // duplikat ditolak
        $this->admin()->getJson("/api/v1/admin/kelas/{$kelasId}/siswa")
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->admin()->deleteJson("/api/v1/admin/kelas/{$kelasId}/siswa/{$siswa->id}")->assertOk();
    }

    public function test_gmk_crud_dan_duplikat_ditolak(): void
    {
        $fahmi = Guru::where('nama', 'Fahmi Rahmatillah')->firstOrFail();
        $mtk = Mapel::where('kode', 'MTK')->firstOrFail();
        $kelasX = Kelas::where('nama', 'X TKJ 1')->firstOrFail();

        $payload = [
            'guru_id' => $fahmi->id, 'mapel_id' => $mtk->id, 'kelas_id' => $kelasX->id,
            'semester' => 'ganjil', 'jam_per_minggu' => 3,
        ];

        $id = $this->admin()->postJson('/api/v1/admin/guru-mapel-kelas', $payload)
            ->assertCreated()
            ->assertJsonPath('data.tahun_ajaran_id', $kelasX->tahun_ajaran_id)
            ->json('data.id');

        $this->admin()->postJson('/api/v1/admin/guru-mapel-kelas', $payload)->assertUnprocessable();

        $this->admin()->putJson("/api/v1/admin/guru-mapel-kelas/{$id}", ['bobot_sumatif' => 2, 'bobot_sas' => 1])
            ->assertOk()->assertJsonPath('data.bobot_sumatif', 2);

        $this->admin()->deleteJson("/api/v1/admin/guru-mapel-kelas/{$id}")->assertOk();
    }

    public function test_dashboard_dan_monitoring(): void
    {
        $this->admin()->withHeaders($this->konteks)
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.jumlah_guru', 4)
            ->assertJsonPath('data.pengampu.total', 6);

        $response = $this->admin()->withHeaders($this->konteks)
            ->getJson('/api/v1/admin/monitoring')
            ->assertOk()
            ->assertJsonPath('meta.total_pengampu', 6);

        $asj = collect($response->json('data.daftar'))->firstWhere('mapel', 'Administrasi Sistem Jaringan');
        $this->assertSame('Belum Upload', $asj['label_status']);
        $this->assertSame(10, $asj['total_siswa']);
        $this->assertSame('Belum ada TP/Lingkup Materi', $asj['siswa_belum_lengkap'][0]['alasan'][0]);

        // Tanpa konteks → 422. (Header dikosongkan eksplisit karena
        // header konteks dari panggilan sebelumnya menempel di test case.)
        $this->admin()->withHeaders(['X-Tahun-Ajaran-Id' => '', 'X-Semester' => ''])
            ->getJson('/api/v1/admin/monitoring')->assertUnprocessable();
    }

    public function test_reopen_hanya_dari_terkirim_dengan_alasan_dan_pengingat(): void
    {
        $gmk = GuruMapelKelas::firstOrFail();
        $gmk->update(['status_kirim' => 'terkirim', 'dikirim_pada' => now(), 'dikirim_oleh' => 1]);

        // Terkunci: ubah bobot ditolak 423.
        $this->admin()->putJson("/api/v1/admin/guru-mapel-kelas/{$gmk->id}", ['bobot_sas' => 2])
            ->assertStatus(423);

        // Reopen tanpa alasan → 422; dengan alasan → draft + audit_log.
        $this->admin()->postJson("/api/v1/admin/guru-mapel-kelas/{$gmk->id}/reopen", [])
            ->assertUnprocessable();
        $this->admin()->postJson("/api/v1/admin/guru-mapel-kelas/{$gmk->id}/reopen", ['alasan' => 'Ada nilai salah input'])
            ->assertOk()
            ->assertJsonPath('data.status_kirim', 'draft')
            ->assertJsonPath('data.dikirim_pada', null);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'nilai.reopen', 'entitas' => 'guru_mapel_kelas', 'entitas_id' => $gmk->id,
        ]);

        // Pengingat tercatat.
        $this->admin()->postJson("/api/v1/admin/guru-mapel-kelas/{$gmk->id}/pengingat", ['pesan' => 'Mohon segera dilengkapi'])
            ->assertCreated();
        $this->assertDatabaseHas('pengingat', [
            'guru_mapel_kelas_id' => $gmk->id, 'ke_guru_id' => $gmk->guru_id, 'kanal' => 'aplikasi',
        ]);
    }
}
