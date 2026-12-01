<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /admin/audit-log — riwayat aksi penting (Bab 4.8):
 * pengiriman nilai (nilai.kirim) dan pembukaan kembali oleh admin
 * (nilai.reopen, beserta alasannya pada kolom detail).
 */
class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'aksi' => ['nullable', 'string', 'max:60'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AuditLog::with('user')->latest('id');

        if (! empty($validated['aksi'])) {
            $query->where('aksi', $validated['aksi']);
        }

        $paginator = $query->paginate($validated['per_page'] ?? 25);
        $paginator->getCollection()->transform(fn (AuditLog $log) => [
            'id' => $log->id,
            'waktu' => $log->created_at?->toIso8601String(),
            'pengguna' => $log->user?->name ?? $log->user?->username,
            'username' => $log->user?->username,
            'aksi' => $log->aksi,
            'entitas' => $log->entitas,
            'entitas_id' => $log->entitas_id,
            'detail' => $log->detail,
        ]);

        return ApiResponse::paginated($paginator);
    }
}
