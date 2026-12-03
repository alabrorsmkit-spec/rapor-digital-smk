<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PembinaEkskul;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD pembina ekstrakurikuler: satu kegiatan per tahun ajaran dibina
 * satu guru. Guru pembina mengisi keterangan ekskul siswanya sendiri
 * lewat panel guru; hasilnya tampil di rapor melalui wali kelas.
 */
class PembinaEkskulController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PembinaEkskul::query()->with(['guru', 'tahunAjaran'])->orderBy('kegiatan');

        if ($search = $request->query('search')) {
            $query->where('kegiatan', 'like', "%{$search}%");
        }
        if ($ta = $request->query('tahun_ajaran_id')) {
            $query->where('tahun_ajaran_id', (int) $ta);
        }

        return ApiResponse::paginated($query->paginate(min((int) $request->query('per_page', 20), 100)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
            'kegiatan' => ['required', 'string', 'max:120'],
            'guru_id' => ['required', 'exists:guru,id'],
        ]);
        $data['kegiatan'] = trim($data['kegiatan']);

        $duplikat = PembinaEkskul::where('tahun_ajaran_id', $data['tahun_ajaran_id'])
            ->where('kegiatan', $data['kegiatan'])->exists();
        if ($duplikat) {
            return ApiResponse::error('Kegiatan ini sudah memiliki pembina pada tahun ajaran tersebut.', [
                'kegiatan' => ['Kegiatan ini sudah memiliki pembina pada tahun ajaran tersebut.'],
            ], 422);
        }

        $pembina = PembinaEkskul::create($data);

        return ApiResponse::success($pembina->load(['guru', 'tahunAjaran']), [], 201);
    }

    public function show(PembinaEkskul $pembinaEkskul): JsonResponse
    {
        return ApiResponse::success($pembinaEkskul->load(['guru', 'tahunAjaran']));
    }

    public function update(Request $request, PembinaEkskul $pembinaEkskul): JsonResponse
    {
        $data = $request->validate([
            'tahun_ajaran_id' => ['sometimes', 'exists:tahun_ajaran,id'],
            'kegiatan' => ['sometimes', 'string', 'max:120'],
            'guru_id' => ['sometimes', 'exists:guru,id'],
        ]);
        if (isset($data['kegiatan'])) {
            $data['kegiatan'] = trim($data['kegiatan']);
        }

        $taId = $data['tahun_ajaran_id'] ?? $pembinaEkskul->tahun_ajaran_id;
        $kegiatan = $data['kegiatan'] ?? $pembinaEkskul->kegiatan;
        $duplikat = PembinaEkskul::where('tahun_ajaran_id', $taId)->where('kegiatan', $kegiatan)
            ->whereKeyNot($pembinaEkskul->id)->exists();
        if ($duplikat) {
            return ApiResponse::error('Kegiatan ini sudah memiliki pembina pada tahun ajaran tersebut.', [
                'kegiatan' => ['Kegiatan ini sudah memiliki pembina pada tahun ajaran tersebut.'],
            ], 422);
        }

        $pembinaEkskul->update($data);

        return ApiResponse::success($pembinaEkskul->load(['guru', 'tahunAjaran']));
    }

    public function destroy(PembinaEkskul $pembinaEkskul): JsonResponse
    {
        $pembinaEkskul->delete();

        return ApiResponse::success(['deleted' => true]);
    }
}
