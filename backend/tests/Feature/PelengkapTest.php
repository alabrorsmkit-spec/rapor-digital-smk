<?php

namespace Tests\Feature;

use App\Models\GuruMapelKelas;
use App\Models\Pengingat;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PelengkapTest extends TestCase
{
    use RefreshDatabase;

    private User $mulyana;

    private string $token;

    private array $konteks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);

        $this->mulyana = User::where('username', '1234567890123456')->firstOrFail();
        $this->token = $this->mulyana->createToken('test')->plainTextToken;

        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();
        $this->konteks = ['X-Tahun-Ajaran-Id' => (string) $ta->id, 'X-Semester' => 'ganjil'];
    }

    private function auth(): static
    {
        return $this->withHeaders(array_merge(
            ['Authorization' => 'Bearer '.$this->token],
            $this->konteks,
        ));
    }

    public function test_ganti_password_sendiri(): void
    {
        // Password lama salah → 422.
        $this->auth()->putJson('/api/v1/auth/password', [
            'password_lama' => 'bukan-passwordnya',
            'password_baru' => 'rahasia-baru',
        ])->assertUnprocessable()->assertJsonValidationErrors('password_lama');

        // Password lama benar → berhasil.
        $this->auth()->putJson('/api/v1/auth/password', [
            'password_lama' => 'password',
            'password_baru' => 'rahasia-baru',
        ])->assertOk();

        // Login dengan password baru berhasil, password lama ditolak.
        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();
        $this->postJson('/api/v1/auth/login', [
            'username' => '1234567890123456',
            'password' => 'rahasia-baru',
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'ganjil',
        ])->assertOk();

        $this->postJson('/api/v1/auth/login', [
            'username' => '1234567890123456',
            'password' => 'password',
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'ganjil',
        ])->assertUnauthorized();
    }

    public function test_profil_lihat_dan_ubah(): void
    {
        $profil = $this->auth()->getJson('/api/v1/profil')->assertOk()->json('data');
        $this->assertSame('Mulyana', $profil['guru']['nama']);
        $this->assertSame('1234567890123456', $profil['guru']['nuptk']);
        $this->assertNull($profil['foto_url']);

        $diubah = $this->auth()->putJson('/api/v1/profil', [
            'nip' => '198501012010011001',
            'tempat_lahir' => 'Tasikmalaya',
            'tanggal_lahir' => '1985-01-01',
            'pendidikan_terakhir' => 'S1 Pendidikan Teknik Informatika',
            'email' => 'mulyana@smkit-alabror.sch.id',
        ])->assertOk()->json('data');

        $this->assertSame('198501012010011001', $diubah['guru']['nip']);
        $this->assertSame('Tasikmalaya', $diubah['guru']['tempat_lahir']);
        $this->assertSame('1985-01-01', $diubah['guru']['tanggal_lahir']);
        $this->assertSame('mulyana@smkit-alabror.sch.id', $diubah['email']);
    }

    public function test_unggah_foto_profil(): void
    {
        Storage::fake('public');

        $resp = $this->auth()->postJson('/api/v1/profil/foto', [
            'foto' => UploadedFile::fake()->image('foto.jpg', 200, 200),
        ])->assertOk();

        $url = $resp->json('data.foto_url');
        $this->assertNotNull($url);
        $this->assertStringContainsString('foto-profil/', $url);

        $this->mulyana->refresh();
        $this->assertNotNull($this->mulyana->foto_profil);
        Storage::disk('public')->assertExists($this->mulyana->foto_profil);

        // Berkas bukan gambar → 422.
        $this->auth()->postJson('/api/v1/profil/foto', [
            'foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertUnprocessable();
    }

    public function test_guru_membaca_pengingat_untuknya(): void
    {
        $gmk = GuruMapelKelas::where('guru_id', $this->mulyana->guru_id)->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        Pengingat::create([
            'guru_mapel_kelas_id' => $gmk->id,
            'dari_user_id' => $admin->id,
            'ke_guru_id' => $this->mulyana->guru_id,
            'pesan' => 'Mohon nilai segera dilengkapi',
            'kanal' => 'aplikasi',
        ]);

        // Pengingat untuk guru lain tidak ikut terbaca.
        $gmkLain = GuruMapelKelas::where('guru_id', '!=', $this->mulyana->guru_id)->firstOrFail();
        Pengingat::create([
            'guru_mapel_kelas_id' => $gmkLain->id,
            'dari_user_id' => $admin->id,
            'ke_guru_id' => $gmkLain->guru_id,
            'pesan' => 'Untuk guru lain',
            'kanal' => 'aplikasi',
        ]);

        $daftar = $this->auth()->getJson('/api/v1/guru/pengingat')->assertOk()->json('data');
        $this->assertCount(1, $daftar);
        $this->assertSame('Mohon nilai segera dilengkapi', $daftar[0]['pesan']);
        $this->assertNotNull($daftar[0]['mapel']);
        $this->assertNotNull($daftar[0]['kelas']);
    }
}
