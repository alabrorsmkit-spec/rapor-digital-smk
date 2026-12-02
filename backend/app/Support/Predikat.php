<?php

namespace App\Support;

/**
 * Predikat nilai rapor. Ambang batas diatur oleh guru per
 * pengampu (lihat GuruMapelKelas::ambangPredikat); bila tidak
 * diberikan, dipakai bawaan Sangat Baik 90 / Baik 80 / Cukup 70,
 * di bawahnya "Perlu Bimbingan".
 */
class Predikat
{
    /**
     * @param  array{sangat_baik: float, baik: float, cukup: float}|null  $ambang
     */
    public static function dariNilai(?float $nilai, ?array $ambang = null): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $sangatBaik = $ambang['sangat_baik'] ?? 90;
        $baik = $ambang['baik'] ?? 80;
        $cukup = $ambang['cukup'] ?? 70;

        return match (true) {
            $nilai >= $sangatBaik => 'Sangat Baik',
            $nilai >= $baik => 'Baik',
            $nilai >= $cukup => 'Cukup',
            default => 'Perlu Bimbingan',
        };
    }
}
