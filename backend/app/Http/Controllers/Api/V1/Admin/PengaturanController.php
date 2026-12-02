<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan aplikasi — hanya admin.
 * GET  /admin/pengaturan : seluruh kunci beserta nilainya (bawaan bila belum diubah).
 * PUT  /admin/pengaturan : ubah sebagian/semua kunci; interval predikat
 *                          wajib menurun Sangat Baik > Baik > Cukup.
 */
class PengaturanController extends Controller
{
    public function index(): JsonResponse
    {
        return ApiResponse::success(Pengaturan::semua());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_sekolah' => ['sometimes', 'string', 'max:255'],
            'alamat_sekolah' => ['sometimes', 'nullable', 'string', 'max:500'],
            'kepala_sekolah' => ['sometimes', 'nullable', 'string', 'max:255'],
            'nip_kepala_sekolah' => ['sometimes', 'nullable', 'string', 'max:30'],
            'tempat_rapor' => ['sometimes', 'nullable', 'string', 'max:255'],
            'tanggal_rapor' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'predikat_sangat_baik' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'predikat_baik' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'predikat_cukup' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'batas_ketercapaian_bawaan' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);

        // Urutan interval diperiksa pada gabungan nilai baru + tersimpan.
        $gabungan = array_merge(Pengaturan::semua(), $data);
        if (! ($gabungan['predikat_sangat_baik'] > $gabungan['predikat_baik']
            && $gabungan['predikat_baik'] > $gabungan['predikat_cukup'])) {
            throw ValidationException::withMessages([
                'predikat_sangat_baik' => ['Interval predikat wajib menurun: Sangat Baik > Baik > Cukup.'],
                'predikat_baik' => ['Interval predikat wajib menurun: Sangat Baik > Baik > Cukup.'],
                'predikat_cukup' => ['Interval predikat wajib menurun: Sangat Baik > Baik > Cukup.'],
            ]);
        }

        Pengaturan::simpan($data);

        return ApiResponse::success(Pengaturan::semua());
    }
}
