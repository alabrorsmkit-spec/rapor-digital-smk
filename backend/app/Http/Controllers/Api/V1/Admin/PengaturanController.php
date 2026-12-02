<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pengaturan aplikasi — hanya admin.
 * GET  /admin/pengaturan : seluruh kunci beserta nilainya (bawaan bila belum diubah).
 * PUT  /admin/pengaturan : ubah sebagian/semua kunci.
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
        ]);

        Pengaturan::simpan($data);

        return ApiResponse::success(Pengaturan::semua());
    }
}
