<?php

namespace App\Http\Controllers\Api\V1\WaliKelas;

use App\Models\Ekstrakurikuler;
use App\Models\Pkl;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pelengkap rapor per siswa per semester (PPA 2025): ekstrakurikuler
 * (daftar, disimpan sekaligus menggantikan daftar lama) dan PKL
 * (satu baris, upsert + hapus).
 */
class PelengkapRaporController extends WaliKelasController
{
    public function ekstrakurikulerIndex(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $daftar = $this->daftarEkskul($kelas->id, $siswaId, $kelas->tahun_ajaran_id, $konteks['semester']);

        return ApiResponse::success($daftar->map(fn (Ekstrakurikuler $e) => [
            'id' => $e->id,
            'kegiatan' => $e->kegiatan,
            'keterangan' => $e->keterangan,
        ])->values());
    }

    public function ekstrakurikulerUpdate(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $data = $request->validate([
            'items' => ['present', 'array', 'max:15'],
            'items.*.kegiatan' => ['required', 'string', 'max:120'],
            'items.*.keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($kelas, $siswaId, $konteks, $data) {
            Ekstrakurikuler::where('kelas_id', $kelas->id)->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->where('semester', $konteks['semester'])
                ->delete();

            foreach ($data['items'] as $item) {
                Ekstrakurikuler::create([
                    'siswa_id' => $siswaId,
                    'kelas_id' => $kelas->id,
                    'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                    'semester' => $konteks['semester'],
                    'kegiatan' => $item['kegiatan'],
                    'keterangan' => $item['keterangan'] ?? null,
                ]);
            }
        });

        return $this->ekstrakurikulerIndex($request, $kelasId, $siswaId);
    }

    public function pklShow(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $pkl = $this->cariPkl($kelas->id, $siswaId, $kelas->tahun_ajaran_id, $konteks['semester']);

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'pkl' => $pkl ? $this->formatPkl($pkl) : null,
        ]);
    }

    public function pklUpdate(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $data = $request->validate([
            'nama_dudi' => ['required', 'string', 'max:150'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'nilai' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);

        $pkl = Pkl::updateOrCreate(
            [
                'siswa_id' => $siswaId,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'semester' => $konteks['semester'],
            ],
            $data,
        );

        return ApiResponse::success(['siswa_id' => $siswaId, 'pkl' => $this->formatPkl($pkl)]);
    }

    public function pklDestroy(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        Pkl::where('kelas_id', $kelas->id)->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->where('semester', $konteks['semester'])
            ->delete();

        return ApiResponse::success(['siswa_id' => $siswaId, 'pkl' => null]);
    }

    private function daftarEkskul(int $kelasId, int $siswaId, int $taId, string $semester)
    {
        return Ekstrakurikuler::where('kelas_id', $kelasId)->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)->where('semester', $semester)
            ->orderBy('id')->get();
    }

    private function cariPkl(int $kelasId, int $siswaId, int $taId, string $semester): ?Pkl
    {
        return Pkl::where('kelas_id', $kelasId)->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)->where('semester', $semester)->first();
    }

    private function formatPkl(Pkl $pkl): array
    {
        return [
            'id' => $pkl->id,
            'nama_dudi' => $pkl->nama_dudi,
            'lokasi' => $pkl->lokasi,
            'tanggal_mulai' => $pkl->tanggal_mulai?->format('Y-m-d'),
            'tanggal_selesai' => $pkl->tanggal_selesai?->format('Y-m-d'),
            'nilai' => $pkl->nilai,
            'keterangan' => $pkl->keterangan,
        ];
    }
}
