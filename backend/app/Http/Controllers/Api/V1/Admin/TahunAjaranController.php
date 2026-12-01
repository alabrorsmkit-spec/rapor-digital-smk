<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TahunAjaranController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = TahunAjaran::query()->orderByDesc('nama');

        if ($search = $request->query('search')) {
            $query->where('nama', 'like', "%{$search}%");
        }

        return ApiResponse::paginated($query->paginate(min((int) $request->query('per_page', 20), 100)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:9', 'regex:/^\\d{4}\\/\\d{4}$/', Rule::unique('tahun_ajaran', 'nama')],
            'is_active' => ['sometimes', 'boolean'],
        ], ['nama.regex' => 'Format tahun ajaran harus seperti 2026/2027.']);

        $ta = DB::transaction(function () use ($data) {
            if ($data['is_active'] ?? false) {
                TahunAjaran::query()->update(['is_active' => false]);
            }

            return TahunAjaran::create($data);
        });

        return ApiResponse::success($ta, [], 201);
    }

    public function show(TahunAjaran $tahunAjaran): JsonResponse
    {
        return ApiResponse::success($tahunAjaran);
    }

    public function update(Request $request, TahunAjaran $tahunAjaran): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['sometimes', 'string', 'max:9', 'regex:/^\\d{4}\\/\\d{4}$/', Rule::unique('tahun_ajaran', 'nama')->ignore($tahunAjaran->id)],
        ], ['nama.regex' => 'Format tahun ajaran harus seperti 2026/2027.']);

        $tahunAjaran->update($data);

        return ApiResponse::success($tahunAjaran);
    }

    public function destroy(TahunAjaran $tahunAjaran): JsonResponse
    {
        if ($tahunAjaran->is_active) {
            return ApiResponse::error('Tahun ajaran aktif tidak boleh dihapus. Aktifkan tahun ajaran lain dulu.', [], 422);
        }

        $tahunAjaran->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    /** POST /admin/tahun-ajaran/{id}/aktifkan — menonaktifkan yang lain. */
    public function aktifkan(TahunAjaran $tahunAjaran): JsonResponse
    {
        DB::transaction(function () use ($tahunAjaran) {
            TahunAjaran::query()->update(['is_active' => false]);
            $tahunAjaran->update(['is_active' => true]);
        });

        return ApiResponse::success($tahunAjaran->fresh());
    }
}
