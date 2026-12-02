<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Pengaturan aplikasi (key-value) yang dapat diubah admin dari
 * halaman Pengaturan: identitas sekolah untuk lembar rapor,
 * kepala sekolah & tanda tangan, interval predikat, dan batas
 * ketercapaian bawaan. Nilai bawaan berlaku bila baris belum ada.
 */
class Pengaturan extends Model
{
    protected $fillable = ['kunci', 'nilai'];

    /** Kunci yang dikenal beserta nilai bawaannya. */
    public const DAFTAR = [
        'nama_sekolah' => 'SMK IT AL-ABROR',
        'alamat_sekolah' => '',
        'kepala_sekolah' => '',
        'nip_kepala_sekolah' => '',
        'tempat_rapor' => '',
        'tanggal_rapor' => '',
        'predikat_sangat_baik' => '90',
        'predikat_baik' => '80',
        'predikat_cukup' => '70',
        'batas_ketercapaian_bawaan' => '75',
    ];

    /** Kunci bernilai angka (dikembalikan sebagai number di API). */
    public const ANGKA = [
        'predikat_sangat_baik',
        'predikat_baik',
        'predikat_cukup',
        'batas_ketercapaian_bawaan',
    ];

    public static function ambil(string $kunci, mixed $bawaan = null): ?string
    {
        try {
            $nilai = static::query()->where('kunci', $kunci)->value('nilai');
        } catch (QueryException) {
            $nilai = null; // tabel belum dimigrasi — pakai bawaan
        }

        return $nilai ?? ($bawaan !== null ? (string) $bawaan : (static::DAFTAR[$kunci] ?? null));
    }

    /** Seluruh pengaturan: bawaan ditimpa nilai tersimpan, sudah ditipisasi. */
    public static function semua(): array
    {
        $tersimpan = static::query()->pluck('nilai', 'kunci')->all();
        $hasil = [];
        foreach (static::DAFTAR as $kunci => $bawaan) {
            $nilai = $tersimpan[$kunci] ?? $bawaan;
            $hasil[$kunci] = in_array($kunci, static::ANGKA, true) ? $nilai + 0 : $nilai;
        }

        return $hasil;
    }

    public static function simpan(array $pasangan): void
    {
        foreach ($pasangan as $kunci => $nilai) {
            static::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai === null ? '' : (string) $nilai]);
        }
    }
}
