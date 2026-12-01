<?php

namespace Database\Seeders;

use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seeder utama (aman untuk produksi):
     * - Tahun ajaran 2026/2027 sebagai tahun ajaran aktif.
     * - Satu akun admin awal. Password diambil dari .env ADMIN_PASSWORD —
     *   tidak pernah ditulis hardcoded di kode.
     */
    public function run(): void
    {
        TahunAjaran::firstOrCreate(
            ['nama' => '2026/2027'],
            ['is_active' => true],
        );

        $password = env('ADMIN_PASSWORD');

        if (empty($password)) {
            throw new RuntimeException(
                'ADMIN_PASSWORD belum diisi di .env — akun admin awal tidak dibuat. '
                .'Isi ADMIN_PASSWORD lalu jalankan ulang: php artisan db:seed'
            );
        }

        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@smkit-alabror.sch.id',
                'password' => Hash::make($password),
                'is_active' => true,
            ],
        );

        $admin->userRoles()->firstOrCreate(['role' => UserRole::ADMIN]);
    }
}
