<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_melihat_audit_log_dan_filter_aksi(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $mulyana = User::where('username', '1234567890123456')->firstOrFail();

        AuditLog::create([
            'user_id' => $mulyana->id,
            'aksi' => 'nilai.kirim',
            'entitas' => 'guru_mapel_kelas',
            'entitas_id' => 2,
            'detail' => ['kelas_id' => 2, 'mapel_id' => 2],
        ]);
        AuditLog::create([
            'user_id' => $admin->id,
            'aksi' => 'nilai.reopen',
            'entitas' => 'guru_mapel_kelas',
            'entitas_id' => 2,
            'detail' => ['alasan' => 'Ada nilai salah input'],
        ]);

        $token = $admin->createToken('test')->plainTextToken;
        $auth = $this->withHeaders(['Authorization' => 'Bearer '.$token]);

        $semua = $auth->getJson('/api/v1/admin/audit-log')->assertOk();
        $this->assertSame(2, $semua->json('meta.total'));
        $baris = $semua->json('data');
        // Terbaru dulu: reopen (admin) di atas kirim (Mulyana).
        $this->assertSame('nilai.reopen', $baris[0]['aksi']);
        $this->assertSame('Ada nilai salah input', $baris[0]['detail']['alasan']);
        $this->assertSame('nilai.kirim', $baris[1]['aksi']);
        $this->assertSame('1234567890123456', $baris[1]['username']);

        $reopenSaja = $auth->getJson('/api/v1/admin/audit-log?aksi=nilai.reopen')->assertOk();
        $this->assertSame(1, $reopenSaja->json('meta.total'));
    }

    public function test_guru_tidak_boleh_mengakses_audit_log(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevSeeder::class);

        $mulyana = User::where('username', '1234567890123456')->firstOrFail();
        $tokenGuru = $mulyana->createToken('guru')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$tokenGuru])
            ->getJson('/api/v1/admin/audit-log')
            ->assertForbidden();
    }
}
