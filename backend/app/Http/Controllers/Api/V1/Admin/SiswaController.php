<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SiswaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Siswa::query()->orderBy('nama');

        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('nama', 'like', "%{$search}%")
                ->orWhere('nis', 'like', "%{$search}%")
                ->orWhere('nisn', 'like', "%{$search}%"));
        }

        return ApiResponse::paginated($query->paginate(min((int) $request->query('per_page', 20), 100)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nis' => ['required', 'string', 'max:15', Rule::unique('siswa', 'nis')],
            'nisn' => ['required', 'string', 'max:15', Rule::unique('siswa', 'nisn')],
            'nama' => ['required', 'string', 'max:120'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            ...$this->aturanBiodata(),
        ]);

        return ApiResponse::success(Siswa::create($data), [], 201);
    }

    public function show(Siswa $siswa): JsonResponse
    {
        return ApiResponse::success($siswa);
    }

    public function update(Request $request, Siswa $siswa): JsonResponse
    {
        $data = $request->validate([
            'nis' => ['sometimes', 'string', 'max:15', Rule::unique('siswa', 'nis')->ignore($siswa->id)],
            'nisn' => ['sometimes', 'string', 'max:15', Rule::unique('siswa', 'nisn')->ignore($siswa->id)],
            'nama' => ['sometimes', 'string', 'max:120'],
            'jenis_kelamin' => ['sometimes', Rule::in(['L', 'P'])],
            ...$this->aturanBiodata(),
        ]);

        $siswa->update($data);

        return ApiResponse::success($siswa);
    }

    public function destroy(Siswa $siswa): JsonResponse
    {
        $siswa->delete(); // soft delete

        return ApiResponse::success(['deleted' => true]);
    }

    /** Biodata pelengkap halaman identitas rapor — semua opsional. */
    private function aturanBiodata(): array
    {
        return [
            'tempat_lahir' => ['nullable', 'string', 'max:60'],
            'tanggal_lahir' => ['nullable', 'date'],
            'agama' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'nama_ayah' => ['nullable', 'string', 'max:120'],
            'pekerjaan_ayah' => ['nullable', 'string', 'max:120'],
            'nama_ibu' => ['nullable', 'string', 'max:120'],
            'pekerjaan_ibu' => ['nullable', 'string', 'max:120'],
            'nama_wali' => ['nullable', 'string', 'max:120'],
            'pekerjaan_wali' => ['nullable', 'string', 'max:120'],
            'telepon_ortu' => ['nullable', 'string', 'max:30'],
        ];
    }
}
