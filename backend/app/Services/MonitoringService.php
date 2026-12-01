<?php

namespace App\Services;

use App\Models\GuruMapelKelas;
use App\Models\KelasSiswa;
use App\Models\NilaiSas;
use App\Models\NilaiSumatif;

/**
 * Turunan monitoring upload nilai (Bab 6.2) — TIDAK ada kolom status
 * yang diisi manual; semua dihitung dari nilai yang ada:
 *
 * Siswa lengkap pada satu pengampu bila:
 *  1. punya nilai Sumatif untuk SEMUA TP pengampu itu, dan
 *  2. punya nilai SAS — hanya bila bobot_sas pengampu > 0.
 *
 * Label status per pengampu:
 *  lengkap = 0              → Belum Upload
 *  0 < lengkap < total      → Sebagian
 *  lengkap = total, draft   → Lengkap — Belum Dikirim
 *  lengkap = total, terkirim→ Sudah Upload
 */
class MonitoringService
{
    /**
     * @return array{
     *     total_siswa: int,
     *     siswa_lengkap: int,
     *     siswa_belum_lengkap: array<int, array{siswa_id: int, nama: string, alasan: string[]}>,
     *     status_key: string,
     *     label_status: string
     * }
     */
    public function statusPengampu(GuruMapelKelas $gmk): array
    {
        $gmk->loadMissing('tpLingkupMateri');
        $tps = $gmk->tpLingkupMateri;

        $anggota = KelasSiswa::with('siswa')
            ->where('kelas_id', $gmk->kelas_id)
            ->where('status', 'aktif')
            ->get();

        $total = $anggota->count();

        // Jumlah TP terisi per siswa untuk pengampu ini.
        $terisiPerSiswa = $tps->isEmpty()
            ? collect()
            : NilaiSumatif::whereIn('tp_id', $tps->pluck('id'))
                ->selectRaw('siswa_id, count(*) as jumlah')
                ->groupBy('siswa_id')
                ->pluck('jumlah', 'siswa_id');

        $sasPerSiswa = NilaiSas::where('guru_mapel_kelas_id', $gmk->id)
            ->pluck('nilai', 'siswa_id');

        $perluSas = $gmk->bobot_sas > 0;
        $lengkap = 0;
        $belum = [];

        foreach ($anggota as $angg) {
            $siswa = $angg->siswa;
            $alasan = [];

            if ($tps->isEmpty()) {
                $alasan[] = 'Belum ada TP/Lingkup Materi';
            } else {
                $terisi = (int) ($terisiPerSiswa[$siswa->id] ?? 0);
                if ($terisi < $tps->count()) {
                    // Sebutkan TP mana saja yang kosong.
                    $tpTerisi = NilaiSumatif::whereIn('tp_id', $tps->pluck('id'))
                        ->where('siswa_id', $siswa->id)
                        ->pluck('tp_id')->all();
                    foreach ($tps as $tp) {
                        if (! in_array($tp->id, $tpTerisi, true)) {
                            $alasan[] = 'TP Ke-'.$tp->urutan.' kosong';
                        }
                    }
                }
            }

            if ($perluSas && ! $sasPerSiswa->has($siswa->id)) {
                $alasan[] = 'SAS kosong';
            }

            if ($alasan === []) {
                $lengkap++;
            } else {
                $belum[] = [
                    'siswa_id' => $siswa->id,
                    'nama' => $siswa->nama,
                    'alasan' => $alasan,
                ];
            }
        }

        [$key, $label] = match (true) {
            $total > 0 && $lengkap === $total && $gmk->status_kirim === 'terkirim' => ['sudah_upload', 'Sudah Upload'],
            $total > 0 && $lengkap === $total => ['lengkap_belum_dikirim', 'Lengkap — Belum Dikirim'],
            $lengkap > 0 => ['sebagian', 'Sebagian'],
            default => ['belum_upload', 'Belum Upload'],
        };

        return [
            'total_siswa' => $total,
            'siswa_lengkap' => $lengkap,
            'siswa_belum_lengkap' => $belum,
            'status_key' => $key,
            'label_status' => $label,
        ];
    }

    /**
     * Ringkasan satu kelas pada satu konteks: dipakai monitoring admin,
     * monitoring wali kelas (Fase berikutnya), dan kunci cetak rapor.
     *
     * @return array{total_mapel: int, mapel_terkirim: int, mapel_belum: int, persen: float, rapor_cetak_terkunci: bool}
     */
    public function ringkasanKelas(int $kelasId, int $tahunAjaranId, string $semester, $daftarStatus = null): array
    {
        $totalMapel = GuruMapelKelas::where('kelas_id', $kelasId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('semester', $semester)
            ->count();

        $terkirim = GuruMapelKelas::where('kelas_id', $kelasId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('semester', $semester)
            ->where('status_kirim', 'terkirim')
            ->count();

        return [
            'total_mapel' => $totalMapel,
            'mapel_terkirim' => $terkirim,
            'mapel_belum' => $totalMapel - $terkirim,
            'persen' => $totalMapel > 0 ? round($terkirim / $totalMapel * 100, 1) : 0.0,
            // Terkunci bila belum semua terkirim — termasuk kelas tanpa pengampu (Bab 6.3).
            'rapor_cetak_terkunci' => $terkirim < $totalMapel || $totalMapel === 0,
        ];
    }
}
