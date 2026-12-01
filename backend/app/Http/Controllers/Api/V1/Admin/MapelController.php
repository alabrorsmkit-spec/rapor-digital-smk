<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mapel;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MapelController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Mapel::query()->orderBy('urutan_rapor')->orderBy('nama');

        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('nama', 'like', "%{$search}%")->orWhere('kode', 'like', "%{$search}%"));
        }

        return ApiResponse::paginated($query->paginate(min((int) $request->query('per_page', 20), 100)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:15', Rule::unique('mapel', 'kode')],
            'nama' => ['required', 'string', 'max:100'],
            'kelompok' => ['nullable', 'string', 'max:20'],
            'urutan_rapor' => ['nullable', 'integer', 'min:0'],
        ]);

        return ApiResponse::success(Mapel::create($data), [], 201);
    }

    public function show(Mapel $mapel): JsonResponse
    {
        return ApiResponse::success($mapel);
    }

    public function update(Request $request, Mapel $mapel): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['sometimes', 'string', 'max:15', Rule::unique('mapel', 'kode')->ignore($mapel->id)],
            'nama' => ['sometimes', 'string', 'max:100'],
            'kelompok' => ['nullable', 'string', 'max:20'],
            'urutan_rapor' => ['nullable', 'integer', 'min:0'],
        ]);

        $mapel->update($data);

        return ApiResponse::success($mapel);
    }

    public function destroy(Mapel $mapel): JsonResponse
    {
        $mapel->delete(); // soft delete — riwayat nilai tidak hilang (Bab 3)

        return ApiResponse::success(['deleted' => true]);
    }
}
