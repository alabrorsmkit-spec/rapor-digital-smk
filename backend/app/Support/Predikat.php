<?php

namespace App\Support;

/**
 * Predikat nilai rapor (Bab 5.3). Interval ini USULAN rancangan dan
 * masih menunggu ketetapan resmi sekolah — ubah di satu tempat ini
 * bila sekolah menetapkan interval lain.
 */
class Predikat
{
    public static function dariNilai(?float $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        return match (true) {
            $nilai >= 90 => 'Sangat Baik',
            $nilai >= 80 => 'Baik',
            $nilai >= 70 => 'Cukup',
            default => 'Perlu Bimbingan',
        };
    }
}
