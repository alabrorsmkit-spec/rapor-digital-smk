<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Http\Controllers\Controller;
use App\Models\GuruMapelKelas;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dasar semua controller guru (Bab 8 — spesifikasi endpoint guru):
 * pengampu yang bukan milik guru yang login dijawab 404 (bukan 403)
 * agar keberadaan data guru lain tidak bocor.
 */
abstract class GuruController extends Controller
{
    protected function gmk(Request $request, int $id): GuruMapelKelas
    {
        $guruId = $request->user()->guru_id;

        $gmk = $guruId
            ? GuruMapelKelas::where('guru_id', $guruId)->find($id)
            : null;

        if (! $gmk) {
            abort(404, 'Pengampu tidak ditemukan.');
        }

        return $gmk;
    }

    /** Endpoint tulis menolak 423 bila pengampu sudah terkirim (Bab 6.1). */
    protected function tolakBilaTerkirim(GuruMapelKelas $gmk): ?JsonResponse
    {
        if ($gmk->status_kirim === 'terkirim') {
            return ApiResponse::error(
                'Nilai pengampu ini sudah dikirim dan terkunci. Hubungi admin untuk membuka kembali.',
                [],
                423,
            );
        }

        return null;
    }
}
