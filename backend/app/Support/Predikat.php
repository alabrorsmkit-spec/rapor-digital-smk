<?php

namespace App\Support;

use App\Models\Pengaturan;

/**
 * Predikat nilai rapor (Bab 5.3). Interval dibaca dari Pengaturan (halaman admin);
 * nilai bawaan 90/80/70 adalah usulan rancangan.
 */
class Predikat
{
    public static function dariNilai(?float $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $sangatBaik = (float) Pengaturan::ambil('predikat_sangat_baik', 90);
        $baik = (float) Pengaturan::ambil('predikat_baik', 80);
        $cukup = (float) Pengaturan::ambil('predikat_cukup', 70);

        return match (true) {
            $nilai >= $sangatBaik => 'Sangat Baik',
            $nilai >= $baik => 'Baik',
            $nilai >= $cukup => 'Cukup',
            default => 'Perlu Bimbingan',
        };
    }
}
