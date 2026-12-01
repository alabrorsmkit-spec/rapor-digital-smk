<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuruMapelKelas;
use App\Models\Kelas;
use App\Services\MonitoringService;
use App\Support\ApiResponse;
use App\Support\Konteks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /admin/monitoring — monitoring semua kelas (Bab 6.2 & 8.2).
 * Filter: ?kelas_id= dan ?status=<status_key>.
 */
class MonitoringController extends Controller
{
    public function __invoke(Request $request, MonitoringService $monitoring): JsonResponse
    {
        $konteks = Konteks::fromRequest($request);

        $query = GuruMapelKelas::with(['guru', 'mapel', 'kelas'])
            ->where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])
            ->where('semester', $konteks['semester'])
            ->orderBy('kelas_id');

        if ($kelasId = $request->query('kelas_id')) {
            $query->where('kelas_id', $kelasId);
        }

        $daftar = [];
        foreach ($query->get() as $gmk) {
            $status = $monitoring->statusPengampu($gmk);

            if (($s = $request->query('status')) && $s !== $status['status_key']) {
                continue;
            }

            $daftar[] = [
                'guru_mapel_kelas_id' => $gmk->id,
                'kelas' => ['id' => $gmk->kelas->id, 'nama' => $gmk->kelas->nama],
                'mapel' => $gmk->mapel->nama,
                'guru' => $gmk->guru->nama,
                'status_kirim' => $gmk->status_kirim,
                'label_status' => $status['label_status'],
                'status_key' => $status['status_key'],
                'siswa_lengkap' => $status['siswa_lengkap'],
                'total_siswa' => $status['total_siswa'],
                'siswa_belum_lengkap' => $status['siswa_belum_lengkap'],
            ];
        }

        $kelasIds = collect($daftar)->pluck('kelas.id')->unique();
        $ringkasanPerKelas = $kelasIds->mapWithKeys(function ($kelasId) use ($monitoring, $konteks) {
            $kelas = Kelas::find($kelasId);

            return [$kelasId => [
                'kelas' => ['id' => $kelas->id, 'nama' => $kelas->nama],
                'ringkasan' => $monitoring->ringkasanKelas($kelasId, $konteks['tahun_ajaran_id'], $konteks['semester']),
            ]];
        })->values();

        return ApiResponse::success([
            'konteks' => $konteks,
            'per_kelas' => $ringkasanPerKelas,
            'daftar' => $daftar,
        ], ['total_pengampu' => count($daftar)]);
    }
}
