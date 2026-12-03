<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Models\KelasSiswa;
use App\Models\NilaiRapor;
use App\Models\Siswa;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Perkembangan nilai rapor: riwayat nilai akhir tiap siswa kelas ini
 * untuk mapel yang sama lintas tahun ajaran dan semester (fitur resmi
 * e-Rapor "Perkembangan Nilai Rapor").
 */
class PerkembanganController extends GuruController
{
    public function index(Request $request, int $gmk): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);
        $mapelId = $pengampu->mapel_id;

        $siswaIds = KelasSiswa::where('kelas_id', $pengampu->kelas_id)->where('status', 'aktif')->pluck('siswa_id');
        $daftarSiswa = Siswa::whereIn('id', $siswaIds)->orderBy('nama')->get();

        $semua = NilaiRapor::with(['guruMapelKelas.kelas.tahunAjaran'])
            ->whereIn('siswa_id', $siswaIds)
            ->whereHas('guruMapelKelas', fn ($q) => $q->where('mapel_id', $mapelId))
            ->get()
            ->groupBy('siswa_id');

        $daftar = $daftarSiswa->map(function (Siswa $siswa) use ($semua) {
            $riwayat = ($semua->get($siswa->id) ?? collect())
                ->sort(fn (NilaiRapor $a, NilaiRapor $b) => [
                    $a->guruMapelKelas->kelas->tahun_ajaran_id,
                    $a->guruMapelKelas->semester === 'ganjil' ? 0 : 1,
                ] <=> [
                    $b->guruMapelKelas->kelas->tahun_ajaran_id,
                    $b->guruMapelKelas->semester === 'ganjil' ? 0 : 1,
                ])
                ->map(fn (NilaiRapor $n) => [
                    'tahun_ajaran' => $n->guruMapelKelas->kelas->tahunAjaran->nama,
                    'semester' => $n->guruMapelKelas->semester,
                    'kelas' => $n->guruMapelKelas->kelas->nama,
                    'nilai_rapor' => $n->nilai_rapor !== null ? (float) $n->nilai_rapor : null,
                ])
                ->values();

            return [
                'siswa_id' => $siswa->id,
                'nama' => $siswa->nama,
                'riwayat' => $riwayat,
            ];
        })->values();

        return ApiResponse::success([
            'mapel' => [
                'id' => $pengampu->mapel->id,
                'kode' => $pengampu->mapel->kode,
                'nama' => $pengampu->mapel->nama,
            ],
            'kelas' => $pengampu->kelas->nama,
            'daftar' => $daftar,
        ]);
    }
}
