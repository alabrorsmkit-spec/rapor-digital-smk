<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JurusanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Jurusan::query()->orderBy('nama');

        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('nama', 'like', "%{$search}%")->orWhere('kode', 'like', "%{$search}%"));
        }

        return ApiResponse::paginated($query->paginate(min((int) $request->query('per_page', 20), 100)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:10', Rule::unique('jurusan', 'kode')],
            'nama' => ['required', 'string', 'max:80'],
        ]);

        return ApiResponse::success(Jurusan::create($data), [], 201);
    }

    public function show(Jurusan $jurusan): JsonResponse
    {
        return ApiResponse::success($jurusan);
    }

    public function update(Request $request, Jurusan $jurusan): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['sometimes', 'string', 'max:10', Rule::unique('jurusan', 'kode')->ignore($jurusan->id)],
            'nama' => ['sometimes', 'string', 'max:80'],
        ]);

        $jurusan->update($data);

        return ApiResponse::success($jurusan);
    }

    public function destroy(Jurusan $jurusan): JsonResponse
    {
        $jurusan->delete();

        return ApiResponse::success(['deleted' => true]);
    }
}
