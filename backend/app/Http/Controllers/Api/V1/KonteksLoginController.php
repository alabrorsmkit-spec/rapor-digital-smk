<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/v1/konteks-login — publik, untuk dropdown halaman login (Bab 8.1).
 */
class KonteksLoginController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return ApiResponse::success([
            'tahun_ajaran' => TahunAjaran::orderByDesc('nama')
                ->get(['id', 'nama', 'is_active']),
            'semester' => ['ganjil', 'genap'],
        ]);
    }
}
