<?php

namespace App\Services;

use App\Models\GuruMapelKelas;
use App\Models\KelasSiswa;
use App\Models\NilaiRapor;
use App\Models\NilaiSas;
use App\Models\NilaiSumatif;
use App\Models\Siswa;
use App\Support\SanitasiHtml;

/**
 * Satu-satunya tempat rumus nilai rapor dihitung (Bab 5).
 *
 * - Rerata Sumatif = AVG nilai Sumatif yang ADA (TP kosong tidak dihitung;
 *   tanpa nilai sama sekali → NULL, tampil "Belum ada").
 * - Nilai Rapor berbobot; bobot_sas = 0 → Nilai Rapor = Rerata Sumatif;
 *   bobot_sumatif = 0 → Nilai Rapor = SAS; komponen berbobot yang belum
 *   ada nilainya → Nilai Rapor NULL dan status belum lengkap.
 * - Capaian otomatis dari TP tertinggi yang tercapai dan TP terendah yang
 *   belum tercapai (dibandingkan dengan batas_ketercapaian tiap TP).
 *   Capaian mode manual TIDAK ditimpa hitung ulang.
 */
class HitungNilaiRapor
{
    public function hitungSemua(GuruMapelKelas $gmk): void
    {
        $siswaIds = KelasSiswa::where('kelas_id', $gmk->kelas_id)
            ->where('status', 'aktif')
            ->pluck('siswa_id');

        foreach (Siswa::whereIn('id', $siswaIds)->get() as $siswa) {
            $this->hitungUntukSiswa($gmk, $siswa);
        }
    }

    public function hitungUntukSiswa(GuruMapelKelas $gmk, Siswa $siswa): NilaiRapor
    {
        $gmk->loadMissing('tpLingkupMateri');
        $tps = $gmk->tpLingkupMateri;

        $nilaiPerTp = $tps->isEmpty()
            ? collect()
            : NilaiSumatif::whereIn('tp_id', $tps->pluck('id'))
                ->where('siswa_id', $siswa->id)
                ->pluck('nilai', 'tp_id');

        $adaNilai = $nilaiPerTp->count();
        $rerata = $adaNilai > 0 ? round($nilaiPerTp->sum() / $adaNilai, 2) : null;

        $nilaiSas = NilaiSas::where('guru_mapel_kelas_id', $gmk->id)
            ->where('siswa_id', $siswa->id)
            ->value('nilai');
        $nilaiSas = $nilaiSas !== null ? (float) $nilaiSas : null;

        $perluSas = $gmk->bobot_sas > 0;
        $perluSumatif = $gmk->bobot_sumatif > 0;

        // Kelengkapan (selaras MonitoringService Bab 6.2).
        $semuaTpTerisi = $tps->isNotEmpty() && $adaNilai === $tps->count();
        $lengkap = $semuaTpTerisi && (! $perluSas || $nilaiSas !== null);
        $status = $lengkap
            ? 'lengkap'
            : (($adaNilai > 0 || $nilaiSas !== null) ? 'sebagian' : 'kosong');

        // Nilai rapor berbobot (Bab 5.2).
        $nilaiRapor = null;
        if (! $perluSas) {
            $nilaiRapor = $rerata;
        } elseif (! $perluSumatif) {
            $nilaiRapor = $nilaiSas;
        } elseif ($rerata !== null && $nilaiSas !== null) {
            $totalBobot = $gmk->bobot_sumatif + $gmk->bobot_sas;
            $nilaiRapor = round(($rerata * $gmk->bobot_sumatif + $nilaiSas * $gmk->bobot_sas) / $totalBobot, 2);
        }

        $rapor = NilaiRapor::firstOrNew([
            'guru_mapel_kelas_id' => $gmk->id,
            'siswa_id' => $siswa->id,
        ]);

        $rapor->rerata_sumatif = $rerata;
        $rapor->nilai_sas_snapshot = $nilaiSas;
        $rapor->nilai_rapor = $nilaiRapor;
        $rapor->status = $status;
        $rapor->dihitung_pada = now();

        // Capaian otomatis hanya menimpa mode auto.
        if ($rapor->capaian_mode !== 'manual') {
            $teks = $this->buatCapaianOtomatis($tps, $nilaiPerTp);
            $rapor->capaian_plain = $teks;
            $rapor->capaian_html = $teks !== null ? '<p>'.e($teks).'</p>' : null;
            $rapor->capaian_mode = 'auto';
        }

        $rapor->save();

        return $rapor;
    }

    /**
     * Template kalimat Bab 5.4. Mengembalikan null bila belum ada nilai TP.
     *
     * @param  \Illuminate\Support\Collection  $tps
     * @param  \Illuminate\Support\Collection  $nilaiPerTp  tp_id => nilai
     */
    public function buatCapaianOtomatis($tps, $nilaiPerTp): ?string
    {
        $tercapai = [];
        $belum = [];

        foreach ($tps as $tp) {
            if (! $nilaiPerTp->has($tp->id)) {
                continue;
            }
            $nilai = (float) $nilaiPerTp->get($tp->id);
            $ringkasan = rtrim($tp->ringkasan_plain, '.');
            if ($nilai >= (float) $tp->batas_ketercapaian) {
                $tercapai[] = ['nilai' => $nilai, 'urutan' => $tp->urutan, 'ringkasan' => $ringkasan];
            } else {
                $belum[] = ['nilai' => $nilai, 'urutan' => $tp->urutan, 'ringkasan' => $ringkasan];
            }
        }

        if ($tercapai === [] && $belum === []) {
            return null;
        }

        // Tertinggi: nilai terbesar di antara tercapai (seri → urutan terkecil).
        usort($tercapai, fn ($a, $b) => ($b['nilai'] <=> $a['nilai']) ?: ($a['urutan'] <=> $b['urutan']));
        // Terendah: nilai terkecil di antara belum tercapai (seri → urutan terkecil).
        usort($belum, fn ($a, $b) => ($a['nilai'] <=> $b['nilai']) ?: ($a['urutan'] <=> $b['urutan']));

        $kalimat = [];

        if ($tercapai !== []) {
            $kalimat[] = 'Sangat baik dalam '.$tercapai[0]['ringkasan'].'.';
        } else {
            $kalimat[] = 'Masih memerlukan bimbingan dalam penguasaan materi.';
        }

        if ($belum !== []) {
            $kalimat[] = 'Perlu peningkatan dalam '.$belum[0]['ringkasan'].'.';
        } elseif ($tercapai !== []) {
            $kalimat[] = 'Seluruh capaian telah tercapai dengan baik, pertahankan.';
        }

        return implode(' ', $kalimat);
    }
}
