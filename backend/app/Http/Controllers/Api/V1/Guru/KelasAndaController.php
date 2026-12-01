<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Models\GuruMapelKelas;
use App\Models\KelasSiswa;
use App\Services\MonitoringService;
use App\Support\ApiResponse;
use App\Support\Konteks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /guru/kelas-anda — pengampu guru ini pada konteks aktif,
 * dikelompokkan per mapel untuk menu sidebar (mapel → dropdown kelas).
 * GET /guru/guru-mapel-kelas/{gmk} — Beranda Kelas.
 */
class KelasAndaController extends GuruController
{
    public function index(Request $request, MonitoringService $monitoring): JsonResponse
    {
        $konteks = Konteks::fromRequest($request);
        $guruId = $request->user()->guru_id;

        if (! $guruId) {
            return ApiResponse::success([]);
        }

        $pengampu = GuruMapelKelas::with(['mapel', 'kelas'])
            ->where('guru_id', $guruId)
            ->where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])
            ->where('semester', $konteks['semester'])
            ->get();

        $kelompok = $pengampu
            ->groupBy('mapel_id')
            ->map(function ($grup) use ($monitoring) {
                $pertama = $grup->first();

                return [
                    'mapel' => [
                        'id' => $pertama->mapel->id,
                        'kode' => $pertama->mapel->kode,
                        'nama' => $pertama->mapel->nama,
                    ],
                    'kelas_list' => $grup->map(fn (GuruMapelKelas $gmk) => [
                        'gmk_id' => $gmk->id,
                        'kelas' => $gmk->kelas->nama,
                        'status_nilai' => $this->statusNilai($gmk, $monitoring),
                        'status_kirim' => $gmk->status_kirim,
                    ])->values(),
                ];
            })
            ->values();

        return ApiResponse::success($kelompok);
    }

    /** Beranda Kelas: rincian kelas + daftar siswa aktif. */
    public function show(Request $request, int $gmk): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);
        $pengampu->load(['mapel', 'kelas.jurusan', 'kelas.waliKelas', 'tahunAjaran']);

        $siswa = KelasSiswa::with('siswa')
            ->where('kelas_id', $pengampu->kelas_id)
            ->where('status', 'aktif')
            ->get()
            ->sortBy(fn ($ks) => $ks->siswa->nama)
            ->values()
            ->map(fn ($ks) => [
                'siswa_id' => $ks->siswa->id,
                'nis' => $ks->siswa->nis,
                'nisn' => $ks->siswa->nisn,
                'nama' => $ks->siswa->nama,
                'jenis_kelamin' => $ks->siswa->jenis_kelamin,
            ]);

        return ApiResponse::success([
            'guru_mapel_kelas_id' => $pengampu->id,
            'mapel' => [
                'id' => $pengampu->mapel->id,
                'kode' => $pengampu->mapel->kode,
                'nama' => $pengampu->mapel->nama,
            ],
            'kelas' => [
                'id' => $pengampu->kelas->id,
                'nama' => $pengampu->kelas->nama,
                'kurikulum' => $pengampu->kelas->kurikulum,
                'wali_kelas' => $pengampu->kelas->waliKelas?->nama,
            ],
            'tahun_ajaran' => $pengampu->tahunAjaran->nama,
            'semester' => $pengampu->semester,
            'jam_per_minggu' => $pengampu->jam_per_minggu,
            'status_kirim' => $pengampu->status_kirim,
            'jumlah_siswa' => $siswa->count(),
            'siswa' => $siswa,
        ]);
    }

    private function statusNilai(GuruMapelKelas $gmk, MonitoringService $monitoring): string
    {
        if ($gmk->status_kirim === 'terkirim') {
            return 'terkirim';
        }

        $status = $monitoring->statusPengampu($gmk);

        return match (true) {
            $status['total_siswa'] > 0 && $status['siswa_lengkap'] === $status['total_siswa'] => 'lengkap',
            $status['siswa_lengkap'] > 0 => 'sebagian',
            default => 'belum',
        };
    }
}
