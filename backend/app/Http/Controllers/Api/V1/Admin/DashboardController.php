<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\GuruMapelKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Support\ApiResponse;
use App\Support\Konteks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /admin/dashboard — ringkasan konteks aktif (Bab 8.2).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $konteks = Konteks::fromRequest($request);

        $pengampu = GuruMapelKelas::where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])
            ->where('semester', $konteks['semester']);
        $totalPengampu = (clone $pengampu)->count();
        $terkirim = (clone $pengampu)->where('status_kirim', 'terkirim')->count();

        return ApiResponse::success([
            'konteks' => $konteks,
            'jumlah_guru' => Guru::count(),
            'jumlah_siswa' => Siswa::count(),
            'jumlah_kelas' => Kelas::where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])->count(),
            'jumlah_mapel' => Mapel::count(),
            'pengampu' => [
                'total' => $totalPengampu,
                'terkirim' => $terkirim,
                'persen_terkirim' => $totalPengampu > 0 ? round($terkirim / $totalPengampu * 100, 1) : 0.0,
            ],
        ]);
    }
}
