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

    public static function error(string $message, array $errors = [], int $status = 400): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
