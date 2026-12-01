<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\GuruMapelKelas;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder data contoh untuk pengembangan lokal — JANGAN dipakai di produksi.
 *
 * Mengikuti Lampiran dokumen rancangan & data contoh mockup:
 * konteks 2026/2027 — Ganjil, jurusan TKJ, guru contoh Mulyana dengan
 * tiga pengampu (KOMJARDAS X TKJ 1, ASJ XI TKJ 1, TLJ XII TKJ 1),
 * Mulyana sekaligus wali kelas XI TKJ 1 (multi-peran).
 *
 * Semua akun guru contoh memakai password "password" (khusus lokal).
 * Jalankan: php artisan db:seed --class=DevSeeder
 */
class DevSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $ta = TahunAjaran::where('nama', '2026/2027')->firstOrFail();

        $tkj = Jurusan::firstOrCreate(
            ['kode' => 'TKJ'],
            ['nama' => 'Teknik Komputer dan Jaringan'],
        );

        // --- Guru contoh (dari mockup & data UAS SMK IT AL-ABROR) ---
        $guruData = [
            ['nama' => 'Mulyana', 'nuptk' => '1234567890123456', 'jk' => 'L'],
            ['nama' => 'Eva Latipatul Huda', 'nuptk' => '2234567890123456', 'jk' => 'P'],
            ['nama' => 'Fahmi Rahmatillah', 'nuptk' => '3234567890123456', 'jk' => 'L'],
            ['nama' => 'Reza Renjani', 'nuptk' => '4234567890123456', 'jk' => 'L'],
        ];

        $guru = [];
        foreach ($guruData as $g) {
            $guru[$g['nama']] = Guru::firstOrCreate(
                ['nuptk' => $g['nuptk']],
                [
                    'nama' => $g['nama'],
                    'jenis_kelamin' => $g['jk'],
                    'pendidikan_terakhir' => 'Sarjana (S1)',
                ],
            );

            $user = User::firstOrCreate(
                ['username' => $g['nuptk']],
                [
                    'name' => $g['nama'],
                    'password' => Hash::make('password'),
                    'guru_id' => $guru[$g['nama']]->id,
                    'is_active' => true,
                ],
            );
            $user->userRoles()->firstOrCreate(['role' => UserRole::GURU]);
        }

        // --- Kelas X / XI / XII TKJ 1 ---
        $kelas = [];
        foreach ([10 => 'X', 11 => 'XI', 12 => 'XII'] as $tingkat => $romawi) {
            $kelas[$tingkat] = Kelas::firstOrCreate(
                [
                    'tahun_ajaran_id' => $ta->id,
                    'jurusan_id' => $tkj->id,
                    'tingkat' => $tingkat,
                    'nomor_rombel' => 1,
                ],
                [
                    'nama' => $romawi.' TKJ 1',
                    'wali_kelas_id' => $tingkat === 11 ? $guru['Mulyana']->id : null,
                    'kurikulum' => 'Kurikulum Merdeka',
                ],
            );
        }

        // Mulyana = wali kelas XI TKJ 1 → peran tambahan wali_kelas (multi-peran).
        User::where('username', $guru['Mulyana']->nuptk)->first()
            ?->userRoles()->firstOrCreate(['role' => UserRole::WALI_KELAS]);

        // --- Siswa contoh: 10 siswa XI TKJ 1 (mengikuti mockup), 5 di X dan XII ---
        $siswaXi = [
            ['nama' => 'Asfia Ismi Latifah', 'jk' => 'P'],
            ['nama' => 'Dika Maulana', 'jk' => 'L'],
            ['nama' => 'Rizky Ramadhan', 'jk' => 'L'],
            ['nama' => 'Siti Nurhaliza', 'jk' => 'P'],
            ['nama' => 'Andi Pratama', 'jk' => 'L'],
            ['nama' => 'Dewi Lestari', 'jk' => 'P'],
            ['nama' => 'Bagas Saputra', 'jk' => 'L'],
            ['nama' => 'Putri Ayu Lestari', 'jk' => 'P'],
            ['nama' => 'Fajar Nugroho', 'jk' => 'L'],
            ['nama' => 'Nabila Zahra', 'jk' => 'P'],
        ];

        $urutan = 0;
        foreach ($siswaXi as $s) {
            $urutan++;
            $siswa = Siswa::firstOrCreate(
                ['nisn' => '2011000'.str_pad((string) $urutan, 3, '0', STR_PAD_LEFT)],
                ['nis' => 'XI-'.str_pad((string) $urutan, 3, '0', STR_PAD_LEFT), 'nama' => $s['nama'], 'jenis_kelamin' => $s['jk']],
            );
            KelasSiswa::firstOrCreate(
                ['kelas_id' => $kelas[11]->id, 'siswa_id' => $siswa->id],
                ['status' => 'aktif'],
            );
        }

        foreach ([10, 12] as $tingkat) {
            for ($i = 1; $i <= 5; $i++) {
                $siswa = Siswa::firstOrCreate(
                    ['nisn' => '20'.$tingkat.'000'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)],
                    [
                        'nis' => $tingkat.'-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                        'nama' => 'Siswa Contoh '.$tingkat.'-'.$i,
                        'jenis_kelamin' => $i % 2 === 0 ? 'P' : 'L',
                    ],
                );
                KelasSiswa::firstOrCreate(
                    ['kelas_id' => $kelas[$tingkat]->id, 'siswa_id' => $siswa->id],
                    ['status' => 'aktif'],
                );
            }
        }

        // --- Mapel ---
        $mapelData = [
            ['kode' => 'KOMJARDAS', 'nama' => 'Komputer dan Jaringan Dasar', 'kelompok' => 'Kejuruan'],
            ['kode' => 'ASJ', 'nama' => 'Administrasi Sistem Jaringan', 'kelompok' => 'Kejuruan'],
            ['kode' => 'TLJ', 'nama' => 'Teknologi Layanan Jaringan', 'kelompok' => 'Kejuruan'],
            ['kode' => 'PAI', 'nama' => 'Pendidikan Agama Islam', 'kelompok' => 'Umum'],
            ['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'Umum'],
            ['kode' => 'INDO', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'Umum'],
        ];
        $mapel = [];
        foreach ($mapelData as $m) {
            $mapel[$m['kode']] = Mapel::firstOrCreate(
                ['kode' => $m['kode']],
                ['nama' => $m['nama'], 'kelompok' => $m['kelompok']],
            );
        }

        // --- Pengampu (guru_mapel_kelas) — Lampiran rancangan, semester ganjil ---
        $pengampu = [
            // Tiga menu Mulyana di mockup
            ['guru' => 'Mulyana', 'mapel' => 'KOMJARDAS', 'tingkat' => 10],
            ['guru' => 'Mulyana', 'mapel' => 'ASJ', 'tingkat' => 11],
            ['guru' => 'Mulyana', 'mapel' => 'TLJ', 'tingkat' => 12],
            // Pengampu XI TKJ 1 lain untuk contoh monitoring wali kelas
            ['guru' => 'Eva Latipatul Huda', 'mapel' => 'PAI', 'tingkat' => 11],
            ['guru' => 'Fahmi Rahmatillah', 'mapel' => 'MTK', 'tingkat' => 11],
            ['guru' => 'Reza Renjani', 'mapel' => 'INDO', 'tingkat' => 11],
        ];
        foreach ($pengampu as $p) {
            GuruMapelKelas::firstOrCreate(
                [
                    'guru_id' => $guru[$p['guru']]->id,
                    'mapel_id' => $mapel[$p['mapel']]->id,
                    'kelas_id' => $kelas[$p['tingkat']]->id,
                    'tahun_ajaran_id' => $ta->id,
                    'semester' => 'ganjil',
                ],
                ['jam_per_minggu' => 2, 'bobot_sumatif' => 1, 'bobot_sas' => 1, 'status_kirim' => 'draft'],
            );
        }
    }
}
