<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * GET|PUT /guru/guru-mapel-kelas/{gmk}/predikat.
 * Ambang predikat nilai rapor diatur oleh guru pemilik pengampu
 * (per mapel+kelas), bukan lagi pengaturan global admin.
 * Kolom NULL berarti bawaan 90/80/70 — payload selalu menampilkan
 * nilai efektifnya. Terkunci setelah nilai dikirim (423), sama
 * seperti bobot.
 */
class PredikatController extends GuruController
{
    public function show(Request $request, int $gmk): JsonResponse
    {
        return ApiResponse::success($this->payload($this->gmk($request, $gmk)));
    }

    public function update(Request $request, int $gmk): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($resp = $this->tolakBilaTerkirim($pengampu)) {
            return $resp;
        }

        $data = $request->validate([
            'predikat_sangat_baik' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'predikat_baik' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'predikat_cukup' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);

        // Samakan kunci request (predikat_*) dengan kunci ambang.
        $baru = [];
        foreach (['sangat_baik' => 'predikat_sangat_baik', 'baik' => 'predikat_baik', 'cukup' => 'predikat_cukup'] as $kunci => $field) {
            if (array_key_exists($field, $data)) {
                $baru[$kunci] = (float) $data[$field];
            }
        }
        $ambang = array_merge($pengampu->ambangPredikat(), $baru);
        if (! ($ambang['sangat_baik'] > $ambang['baik'] && $ambang['baik'] > $ambang['cukup'])) {
            throw ValidationException::withMessages([
                'predikat_sangat_baik' => ['Urutan ambang wajib menurun: Sangat Baik > Baik > Cukup.'],
                'predikat_baik' => ['Urutan ambang wajib menurun: Sangat Baik > Baik > Cukup.'],
                'predikat_cukup' => ['Urutan ambang wajib menurun: Sangat Baik > Baik > Cukup.'],
            ]);
        }

        $pengampu->update([
            'predikat_sangat_baik' => $ambang['sangat_baik'],
            'predikat_baik' => $ambang['baik'],
            'predikat_cukup' => $ambang['cukup'],
        ]);

        return ApiResponse::success($this->payload($pengampu->fresh()));
    }

    private function payload($pengampu): array
    {
        $ambang = $pengampu->ambangPredikat();

        return [
            'guru_mapel_kelas_id' => $pengampu->id,
            'predikat_sangat_baik' => $ambang['sangat_baik'],
            'predikat_baik' => $ambang['baik'],
            'predikat_cukup' => $ambang['cukup'],
            'status_kirim' => $pengampu->status_kirim,
        ];
    }
}
