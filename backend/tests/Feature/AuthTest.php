<?php

namespace Tests\Feature;

use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_membuat_admin_dan_tahun_ajaran_aktif(): void
    {
        $this->assertDatabaseHas('tahun_ajaran', ['nama' => '2026/2027', 'is_active' => true]);
        $this->assertDatabaseHas('users', ['username' => 'admin']);
        $this->assertDatabaseHas('user_roles', ['role' => 'admin']);
    }

    public function test_login_berhasil_dengan_konteks(): void
    {
        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin12345', // dari ADMIN_PASSWORD di phpunit.xml
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'ganjil',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user', 'roles', 'konteks'], 'meta'])
            ->assertJsonPath('data.roles', ['admin'])
            ->assertJsonPath('data.konteks.tahun_ajaran', '2026/2027')
            ->assertJsonPath('data.konteks.semester', 'ganjil')
            ->assertJsonMissingPath('success');
    }

    public function test_login_gagal_password_salah(): void
    {
        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();

        $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'bukan-passwordnya',
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'ganjil',
        ])->assertUnauthorized()
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_me_menolak_tanpa_token(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_me_dengan_token_berhasil(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $token = $admin->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.username', 'admin')
            ->assertJsonPath('data.roles', ['admin']);
    }

    public function test_logout_mencabut_token(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $token = $admin->createToken('test')->plainTextToken;

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        // Token benar-benar dicabut dari database (permintaan berikutnya
        // dengan token ini akan ditolak 401 oleh Sanctum).
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_middleware_peran_menolak_guru(): void
    {
        Route::middleware(['auth:sanctum', 'role:admin'])->get('/api/v1/probe-admin', fn () => response()->json(['ok' => true]));

        $guru = User::factory()->create();
        $guru->assignRole('guru');
        $tokenGuru = $guru->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$tokenGuru)
            ->getJson('/api/v1/probe-admin')
            ->assertForbidden()
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_middleware_peran_menerima_admin(): void
    {
        Route::middleware(['auth:sanctum', 'role:admin'])->get('/api/v1/probe-admin', fn () => response()->json(['ok' => true]));

        $admin = User::where('username', 'admin')->firstOrFail();
        $tokenAdmin = $admin->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$tokenAdmin)
            ->getJson('/api/v1/probe-admin')
            ->assertOk();
    }

    public function test_konteks_login_publik(): void
    {
        $this->getJson('/api/v1/konteks-login')
            ->assertOk()
            ->assertJsonPath('data.semester', ['ganjil', 'genap'])
            ->assertJsonStructure(['data' => ['tahun_ajaran', 'semester'], 'meta']);
    }
}
