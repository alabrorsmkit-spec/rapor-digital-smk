<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Services\HitungNilaiRapor;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET|PUT /guru/guru-mapel-kelas/{gmk}/bobot (Bab 8 — endpoint guru).
 * Bobot disimpan mentah (mis. 1 dan 1); persentase hanya turunan tampilan.
 */
class BobotController extends GuruController
{
    public function show(Request $request, int $gmk): JsonResponse
    {
        return ApiResponse::success($this->payload($this->gmk($request, $gmk)));
    }

    public function update(Request $request, int $gmk, HitungNilaiRapor $hitung): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($resp = $this->tolakBilaTerkirim($pengampu)) {
            return $resp;
        }

        $data = $request->validate([
            'jam_per_minggu' => ['sometimes', 'integer', 'min:1'],
            'bobot_sumatif' => ['sometimes', 'integer', 'min:0'],
            'bobot_sas' => ['sometimes', 'integer', 'min:0'],
        ]);

        $sumatif = $data['bobot_sumatif'] ?? $pengampu->bobot_sumatif;
        $sas = $data['bobot_sas'] ?? $pengampu->bobot_sas;

        if ($sumatif + $sas <= 0) {
            return ApiResponse::error('Total bobot tidak boleh nol.', ['bobot_sumatif' => ['Bobot Sumatif dan SAS tidak boleh keduanya 0.']], 422);
        }

        $pengampu->update($data);

        // Bobot berubah → nilai rapor semua siswa dihitung ulang (Bab 4.6).
        $hitung->hitungSemua($pengampu);

        return ApiResponse::success($this->payload($pengampu->fresh()));
    }

    private function payload($pengampu): array
    {
        $total = $pengampu->bobot_sumatif + $pengampu->bobot_sas;

        return [
            'guru_mapel_kelas_id' => $pengampu->id,
            'jam_per_minggu' => $pengampu->jam_per_minggu,
            'bobot_sumatif' => $pengampu->bobot_sumatif,
            'bobot_sas' => $pengampu->bobot_sas,
            'persentase' => [
                'sumatif' => $total > 0 ? round($pengampu->bobot_sumatif / $total * 100, 1) : 0.0,
                'sas' => $total > 0 ? round($pengampu->bobot_sas / $total * 100, 1) : 0.0,
            ],
            'status_kirim' => $pengampu->status_kirim,
        ];
    }
}
