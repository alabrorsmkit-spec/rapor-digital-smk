<?php

namespace App\Http\Controllers\Api\V1\WaliKelas;

use App\Models\GuruMapelKelas;
use App\Models\Kelas;
use App\Models\Pengingat;
use App\Services\MonitoringService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Kelas walian, pantauan upload per pengampu, dan kirim pengingat —
 * wujud aturan Bab 6.3 di sisi wali kelas (sumber angka sama dengan
 * monitoring admin: MonitoringService).
 */
class KelasSayaController extends WaliKelasController
{
    public function index(Request $request, MonitoringService $monitoring): JsonResponse
    {
        $konteks = $this->konteks($request);
        $guruId = $request->user()->guru_id;

        if (! $guruId) {
            return ApiResponse::success([]);
        }

        $kelasList = Kelas::where('wali_kelas_id', $guruId)
            ->where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])
            ->get();

        $data = $kelasList->map(function (Kelas $kelas) use ($monitoring, $konteks) {
            $ringkasan = $monitoring->ringkasanKelas($kelas->id, $konteks['tahun_ajaran_id'], $konteks['semester']);

            return [
                'kelas_id' => $kelas->id,
                'nama' => $kelas->nama,
                'jumlah_siswa' => \App\Models\KelasSiswa::where('kelas_id', $kelas->id)->where('status', 'aktif')->count(),
                'total_mapel' => $ringkasan['total_mapel'],
                'mapel_terkirim' => $ringkasan['mapel_terkirim'],
                'persen_terkirim' => $ringkasan['persen'],
                'rapor_cetak_terkunci' => $ringkasan['rapor_cetak_terkunci'],
            ];
        });

        return ApiResponse::success($data);
    }

    public function monitoring(Request $request, int $kelasId, MonitoringService $monitoring): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $konteks = $this->konteks($request);

        $pengampu = GuruMapelKelas::with(['mapel', 'guru'])
            ->where('kelas_id', $kelas->id)
            ->where('semester', $konteks['semester'])
            ->get();

        $daftar = $pengampu->map(function (GuruMapelKelas $gmk) use ($monitoring) {
            $status = $monitoring->statusPengampu($gmk);

            return [
                'guru_mapel_kelas_id' => $gmk->id,
                'mapel' => $gmk->mapel->nama,
                'guru' => $gmk->guru->nama,
                'label_status' => $status['label_status'],
                'status_key' => $status['status_key'],
                'siswa_lengkap' => $status['siswa_lengkap'],
                'total_siswa' => $status['total_siswa'],
                'siswa_belum_lengkap' => $status['siswa_belum_lengkap'],
            ];
        })->sortBy('mapel')->values();

        return ApiResponse::success([
            'kelas' => ['id' => $kelas->id, 'nama' => $kelas->nama],
            'ringkasan' => $monitoring->ringkasanKelas($kelas->id, $konteks['tahun_ajaran_id'], $konteks['semester']),
            'daftar' => $daftar,
        ]);
    }

    public function pengingat(Request $request, int $kelasId, int $gmkId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $konteks = $this->konteks($request);

        $data = $request->validate([
            'pesan' => ['nullable', 'string', 'max:500'],
        ]);

        $gmk = GuruMapelKelas::where('kelas_id', $kelas->id)
            ->where('semester', $konteks['semester'])
            ->findOrFail($gmkId);

        $pengingat = Pengingat::create([
            'guru_mapel_kelas_id' => $gmk->id,
            'dari_user_id' => $request->user()->id,
            'ke_guru_id' => $gmk->guru_id,
            'pesan' => $data['pesan'] ?? null,
            'kanal' => 'aplikasi',
        ]);

        return ApiResponse::success([
            'id' => $pengingat->id,
            'guru_mapel_kelas_id' => $gmk->id,
            'ke_guru' => $gmk->guru->nama,
            'pesan' => $pengingat->pesan,
            'kanal' => $pengingat->kanal,
        ], [], 201);
    }
}
