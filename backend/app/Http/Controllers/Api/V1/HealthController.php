<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * GET /api/v1/health — status aplikasi dan koneksi database.
     */
    public function __invoke(): JsonResponse
    {
        $database = 'connected';

        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $database = 'disconnected';
        }

        return ApiResponse::success([
            'status' => $database === 'connected' ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'version' => 'v1',
            'database' => $database,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
