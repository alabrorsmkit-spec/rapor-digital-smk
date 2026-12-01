<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pembungkus tipis PhpSpreadsheet (dari paket maatwebsite/excel)
 * untuk unduh template/export dan baca berkas unggahan (Bab 7).
 */
class ExcelWorkbook
{
    /** Unduh .xlsx: baris pertama header (tebal), sisanya data. */
    public static function unduh(string $namaFile, array $header, array $baris): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->fromArray($header, null, 'A1');
        if ($baris !== []) {
            $sheet->fromArray($baris, null, 'A2');
        }

        $sheet->getStyle('A1:'.self::hurufKolom(count($header)).'1')->getFont()->setBold(true);
        foreach (range(1, count($header)) as $kolom) {
            $sheet->getColumnDimension(self::hurufKolom($kolom))->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $namaFile, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Baca berkas unggahan menjadi daftar baris:
     * [['baris' => nomor baris di sheet (mulai 1), 'sel' => [teks, ...]], ...]
     * Sel dinormalkan ke teks; angka bulat tidak menjadi "2011000001.0".
     */
    public static function baca(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();

        $hasil = [];
        foreach ($sheet->toArray(null, true, true, false) as $i => $sel) {
            $sel = array_map(fn ($v) => self::teks($v), $sel ?? []);
            if (implode('', $sel) === '') {
                continue; // baris kosong penuh dilewati
            }
            $hasil[] = ['baris' => $i + 1, 'sel' => $sel];
        }

        $spreadsheet->disconnectWorksheets();

        return $hasil;
    }

    public static function teks(mixed $nilai): string
    {
        if ($nilai === null) {
            return '';
        }
        if (is_float($nilai) && floor($nilai) === $nilai && abs($nilai) < 1e15) {
            return (string) (int) $nilai;
        }

        return trim((string) $nilai);
    }

    private static function hurufKolom(int $n): string
    {
        $huruf = '';
        while ($n > 0) {
            $n--;
            $huruf = chr(65 + ($n % 26)).$huruf;
            $n = intdiv($n, 26);
        }

        return $huruf;
    }
}
