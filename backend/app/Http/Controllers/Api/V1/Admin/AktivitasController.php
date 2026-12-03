<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /admin/aktivitas — riwayat login/logout untuk panel admin (ala RDM). */
class AktivitasController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:berhasil,gagal'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = LogAktivitas::query()->latest('id');

        if (($validated['status'] ?? null) === 'berhasil') {
            $query->where('berhasil', true);
        } elseif (($validated['status'] ?? null) === 'gagal') {
            $query->where('berhasil', false);
        }

        if (! empty($validated['q'])) {
            $q = $validated['q'];
            $query->where(fn ($w) => $w->where('nama', 'ilike', "%{$q}%")->orWhere('username', 'ilike', "%{$q}%"));
        }

        $paginator = $query->paginate($validated['per_page'] ?? 25);
        $paginator->getCollection()->transform(fn (LogAktivitas $log) => [
            'id' => $log->id,
            'waktu' => $log->created_at?->toIso8601String(),
            'nama' => $log->nama ?? $log->username,
            'username' => $log->username,
            'peran' => $log->peran,
            'aktivitas' => $log->aktivitas,
            'berhasil' => $log->berhasil,
            'keterangan' => $log->aktivitas === 'login'
                ? ($log->berhasil ? 'Login berhasil' : 'Login gagal')
                : 'Logout',
            'ip_address' => $log->ip_address,
        ]);

        return ApiResponse::paginated($paginator);
    }
}
