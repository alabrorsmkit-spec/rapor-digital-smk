<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Format respons JSON seragam — Rancangan Database & API Rapor Digital SMK, Bab 8.
 *
 * Sukses: { "data": ..., "meta": { ... } }
 * Error:  { "message": "...", "errors": { ... } }
 *
 * TIDAK ada field "success".
 */
class ApiResponse
{
    public static function success(mixed $data = null, array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => $meta,
        ], $status);
    }

    /**
     * Daftar terpaginasi (Bab 8): data = isi halaman,
     * meta = { current_page, per_page, total, last_page }.
     */
    public static function paginated(\Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator): JsonResponse
    {
        return self::success($paginator->items(), [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    public static function error(string $message, array $errors = [], int $status = 400): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
