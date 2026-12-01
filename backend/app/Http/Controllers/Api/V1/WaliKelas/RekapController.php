<?php

namespace App\Http\Controllers\Api\V1\WaliKelas;

use App\Models\KelasSiswa;
use App\Models\NilaiRapor;
use App\Models\Siswa;
use App\Services\RaporService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Rekap nilai lintas mapel satu kelas: baris siswa × kolom mapel,
 * sel berisi nilai rapor + status kelengkapan sel itu.
 */
class RekapController extends WaliKelasController
{
    public function index(Request $request, int $kelasId, RaporService $raporService): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $konteks = $this->konteks($request);

        $pengampu = $raporService->pengampuKelas($kelas, $konteks['semester']);

        $siswaIds = KelasSiswa::where('kelas_id', $kelas->id)->where('status', 'aktif')->pluck('siswa_id');
        $siswaList = Siswa::whereIn('id', $siswaIds)->orderBy('nama')->get();

        $baris = $siswaList->map(function (Siswa $s) use ($pengampu) {
            $sel = [];
            foreach ($pengampu as $gmk) {
                $r = NilaiRapor::where('guru_mapel_kelas_id', $gmk->id)->where('siswa_id', $s->id)->first();
                $sel[(string) $gmk->id] = [
                    'nilai_rapor' => $r?->nilai_rapor !== null ? (float) $r->nilai_rapor : null,
                    'status' => $r?->status ?? 'kosong',
                ];
            }

            return ['siswa_id' => $s->id, 'nisn' => $s->nisn, 'nama' => $s->nama, 'nilai' => $sel];
        });

        return ApiResponse::success([
            'kelas' => ['id' => $kelas->id, 'nama' => $kelas->nama],
            'kolom_mapel' => $pengampu->map(fn ($g) => [
                'guru_mapel_kelas_id' => $g->id,
                'mapel' => $g->mapel->nama,
                'guru' => $g->guru->nama,
                'status_kirim' => $g->status_kirim,
            ])->values(),
            'baris' => $baris,
        ]);
    }
}
