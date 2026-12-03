<?php

namespace App\Http\Controllers\Api\V1\WaliKelas;

use App\Models\Ekstrakurikuler;
use App\Models\KeputusanKenaikan;
use App\Models\Pkl;
use App\Models\Prestasi;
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
            // Hanya baris isian wali kelas sendiri (pembina_id kosong) yang
            // digantikan — baris dari guru pembina ekskul tidak ikut terhapus.
            Ekstrakurikuler::where('kelas_id', $kelas->id)->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->where('semester', $konteks['semester'])
                ->whereNull('pembina_id')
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
        // Daftar yang diedit wali kelas hanya berisi isiannya sendiri;
        // isian pembina tampil di rapor tetapi tidak diedit dari sini.
        return Ekstrakurikuler::where('kelas_id', $kelasId)->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)->where('semester', $semester)
            ->whereNull('pembina_id')
            ->orderBy('id')->get();
    }

    public function prestasiIndex(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $daftar = Prestasi::where('kelas_id', $kelas->id)->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->where('semester', $konteks['semester'])
            ->orderBy('id')->get();

        return ApiResponse::success($daftar->map(fn (Prestasi $p) => [
            'id' => $p->id,
            'jenis_prestasi' => $p->jenis_prestasi,
            'keterangan' => $p->keterangan,
        ])->values());
    }

    public function prestasiUpdate(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $data = $request->validate([
            'items' => ['present', 'array', 'max:15'],
            'items.*.jenis_prestasi' => ['required', 'string', 'max:150'],
            'items.*.keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($kelas, $siswaId, $konteks, $data) {
            Prestasi::where('kelas_id', $kelas->id)->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->where('semester', $konteks['semester'])
                ->delete();

            foreach ($data['items'] as $item) {
                Prestasi::create([
                    'siswa_id' => $siswaId,
                    'kelas_id' => $kelas->id,
                    'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                    'semester' => $konteks['semester'],
                    'jenis_prestasi' => $item['jenis_prestasi'],
                    'keterangan' => $item['keterangan'] ?? null,
                ]);
            }
        });

        return $this->prestasiIndex($request, $kelasId, $siswaId);
    }

    public function keputusanShow(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);

        $keputusan = KeputusanKenaikan::where('kelas_id', $kelas->id)->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->first();

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'keputusan' => $keputusan ? [
                'keputusan' => $keputusan->keputusan,
                'keterangan' => $keputusan->keterangan,
            ] : null,
        ]);
    }

    public function keputusanUpdate(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        if ($konteks['semester'] !== 'genap') {
            return ApiResponse::error('Keputusan kenaikan kelas hanya diisi pada semester genap.', [], 422);
        }

        $data = $request->validate([
            'keputusan' => ['required', 'in:naik,tidak_naik,lulus,tidak_lulus'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        // Tingkat 12 memakai istilah kelulusan, tingkat lain kenaikan kelas.
        $kelulusan = $kelas->tingkat === 12;
        if ($kelulusan && in_array($data['keputusan'], ['naik', 'tidak_naik'], true)) {
            return ApiResponse::error('Untuk kelas XII gunakan keputusan lulus / tidak lulus.', [], 422);
        }
        if (! $kelulusan && in_array($data['keputusan'], ['lulus', 'tidak_lulus'], true)) {
            return ApiResponse::error('Keputusan lulus hanya untuk kelas XII; gunakan naik / tidak naik.', [], 422);
        }

        $keputusan = KeputusanKenaikan::updateOrCreate(
            [
                'siswa_id' => $siswaId,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            ],
            $data,
        );

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'keputusan' => [
                'keputusan' => $keputusan->keputusan,
                'keterangan' => $keputusan->keterangan,
            ],
        ]);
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
