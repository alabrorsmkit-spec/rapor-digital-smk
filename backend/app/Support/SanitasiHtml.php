<?php

namespace App\Support;

/**
 * Sanitasi HTML hasil Quill.js (Bab 7.3) — wajib di server.
 * Hanya tag p, br, strong, em, u, ol, ul, li yang boleh lolos;
 * semua atribut, tautan, gambar, tabel, dan script dibuang.
 */
class SanitasiHtml
{
    private const TAG_DIIZINKAN = '<p><br><strong><em><u><ol><ul><li>';

    public static function bersihkan(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Buang elemen berbahaya BESERTA isinya (strip_tags saja menyisakan
        // teks di dalam <script> sebagai teks polos).
        $html = preg_replace('#<(script|style|iframe|object|embed|form|textarea|title)[^>]*>.*?</\1>#is', '', $html) ?? '';

        $bersih = strip_tags($html, self::TAG_DIIZINKAN);

        // Buang semua atribut dari tag yang diizinkan (onclick, style, dst).
        $bersih = preg_replace('/<(p|br|strong|em|u|ol|ul|li)(\s[^>]*)?>/i', '<$1>', $bersih) ?? '';

        return trim($bersih);
    }

    /** Versi teks polos dari HTML (untuk PDF, pencarian, capaian otomatis). */
    public static function kePlain(?string $html): string
    {
        if ($html === null) {
            return '';
        }

        $plain = strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ["\n", "\n", "\n", "\n"], $html));
        $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[ \t]+/', ' ', $plain) ?? '');
    }
}
