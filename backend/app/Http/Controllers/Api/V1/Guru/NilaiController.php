<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Models\KelasSiswa;
use App\Models\NilaiSas;
use App\Models\NilaiSumatif;
use App\Models\Siswa;
use App\Services\HitungNilaiRapor;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Tabel nilai Sumatif (per TP) dan SAS — baca utuh satu kelas,
 * simpan massal satu PUT (pola form Tambah Nilai RDM, Bab 8 guru).
 * Nilai null pada baris yang sudah ada = hapus nilai itu.
 */
class NilaiController extends GuruController
{
    public function sumatifIndex(Request $request, int $gmk): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        $data = $request->validate([
            'tp_id' => ['required', 'integer'],
        ]);

        $tp = $pengampu->tpLingkupMateri()->findOrFail($data['tp_id']);
        $nilai = NilaiSumatif::where('tp_id', $tp->id)->pluck('nilai', 'siswa_id');

        return ApiResponse::success([
            'tp' => ['id' => $tp->id, 'urutan' => $tp->urutan, 'ringkasan_plain' => $tp->ringkasan_plain],
            'siswa' => $this->daftarSiswa($pengampu->kelas_id)->map(fn (Siswa $s) => [
                'siswa_id' => $s->id,
                'nisn' => $s->nisn,
                'nama' => $s->nama,
                'nilai' => isset($nilai[$s->id]) ? (float) $nilai[$s->id] : null,
            ]),
        ]);
    }

    public function sumatifUpdate(Request $request, int $gmk, HitungNilaiRapor $hitung): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($resp = $this->tolakBilaTerkirim($pengampu)) {
            return $resp;
        }

        $data = $request->validate([
            'tp_id' => ['required', 'integer'],
            'nilai' => ['required', 'array'],
            'nilai.*.siswa_id' => ['required', 'integer'],
            'nilai.*.nilai' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $tp = $pengampu->tpLingkupMateri()->findOrFail($data['tp_id']);
        $anggota = $this->daftarSiswa($pengampu->kelas_id)->pluck('id')->all();

        DB::transaction(function () use ($data, $tp, $anggota) {
            foreach ($data['nilai'] as $baris) {
                if (! in_array($baris['siswa_id'], $anggota, true)) {
                    abort(422, 'Siswa bukan anggota kelas ini.');
                }
                if ($baris['nilai'] === null) {
                    NilaiSumatif::where('tp_id', $tp->id)->where('siswa_id', $baris['siswa_id'])->delete();
                } else {
                    NilaiSumatif::updateOrCreate(
                        ['tp_id' => $tp->id, 'siswa_id' => $baris['siswa_id']],
                        ['nilai' => $baris['nilai']],
                    );
                }
            }
        });

        $hitung->hitungSemua($pengampu);

        return $this->sumatifIndex($request->merge(['tp_id' => $tp->id]), $gmk);
    }

    public function sasIndex(Request $request, int $gmk): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);
        $nilai = NilaiSas::where('guru_mapel_kelas_id', $pengampu->id)->pluck('nilai', 'siswa_id');

        return ApiResponse::success([
            'siswa' => $this->daftarSiswa($pengampu->kelas_id)->map(fn (Siswa $s) => [
                'siswa_id' => $s->id,
                'nisn' => $s->nisn,
                'nama' => $s->nama,
                'nilai' => isset($nilai[$s->id]) ? (float) $nilai[$s->id] : null,
            ]),
        ]);
    }

    public function sasUpdate(Request $request, int $gmk, HitungNilaiRapor $hitung): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($resp = $this->tolakBilaTerkirim($pengampu)) {
            return $resp;
        }

        $data = $request->validate([
            'nilai' => ['required', 'array'],
            'nilai.*.siswa_id' => ['required', 'integer'],
            'nilai.*.nilai' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $anggota = $this->daftarSiswa($pengampu->kelas_id)->pluck('id')->all();

        DB::transaction(function () use ($data, $pengampu, $anggota) {
            foreach ($data['nilai'] as $baris) {
                if (! in_array($baris['siswa_id'], $anggota, true)) {
                    abort(422, 'Siswa bukan anggota kelas ini.');
                }
                if ($baris['nilai'] === null) {
                    NilaiSas::where('guru_mapel_kelas_id', $pengampu->id)->where('siswa_id', $baris['siswa_id'])->delete();
                } else {
                    NilaiSas::updateOrCreate(
                        ['guru_mapel_kelas_id' => $pengampu->id, 'siswa_id' => $baris['siswa_id']],
                        ['nilai' => $baris['nilai']],
                    );
                }
            }
        });

        $hitung->hitungSemua($pengampu);

        return $this->sasIndex($request, $gmk);
    }

    /** @return \Illuminate\Support\Collection<int, Siswa> siswa aktif kelas, urut nama */
    private function daftarSiswa(int $kelasId)
    {
        $ids = KelasSiswa::where('kelas_id', $kelasId)->where('status', 'aktif')->pluck('siswa_id');

        return Siswa::whereIn('id', $ids)->orderBy('nama')->get();
    }
}
