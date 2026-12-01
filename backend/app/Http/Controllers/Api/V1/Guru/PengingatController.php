<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Models\Pengingat;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /guru/pengingat — kotak masuk pengingat untuk guru yang login:
 * pengingat dari admin dan wali kelas tentang pengampu yang belum selesai.
 */
class PengingatController extends GuruController
{
    public function index(Request $request): JsonResponse
    {
        $guruId = $request->user()->guru_id;

        $daftar = Pengingat::where('ke_guru_id', $guruId)
            ->with(['guruMapelKelas.mapel', 'guruMapelKelas.kelas', 'dariUser'])
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (Pengingat $p) => [
                'id' => $p->id,
                'pesan' => $p->pesan,
                'dari' => $p->dariUser?->name ?? $p->dariUser?->username ?? 'Sistem',
                'mapel' => $p->guruMapelKelas?->mapel?->nama,
                'kelas' => $p->guruMapelKelas?->kelas?->nama,
                'semester' => $p->guruMapelKelas?->semester,
                'dibuat_pada' => $p->created_at?->toIso8601String(),
            ]);

        return ApiResponse::success($daftar);
    }
}
