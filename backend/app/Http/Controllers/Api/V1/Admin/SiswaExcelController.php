<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Support\ApiResponse;
use App\Support\ExcelWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Template, impor, dan export Excel data siswa (Bab 7.2).
 * Kunci pencocokan NISN: NISN yang sudah ada DIPERBARUI (dihitung
 * "diperbarui"), NISN ganda di dalam berkas dilewati ("ganda"),
 * baris tidak sah masuk "gagal" — laporan sama seperti upload nilai.
 */
class SiswaExcelController extends Controller
{
    public function template(): StreamedResponse
    {
        return ExcelWorkbook::unduh('template-siswa.xlsx', ['NIS', 'NISN', 'Nama', 'Jenis Kelamin'], [
            ['1001', '2011000001', 'Contoh Nama Siswa', 'L'],
        ]);
    }

    public function export(): StreamedResponse
    {
        $baris = Siswa::orderBy('nama')->get()
            ->map(fn (Siswa $s) => [$s->nis, $s->nisn, $s->nama, $s->jenis_kelamin])
            ->all();

        return ExcelWorkbook::unduh('data-siswa.xlsx', ['NIS', 'NISN', 'Nama', 'Jenis Kelamin'], $baris);
    }

    public function import(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        try {
            $barisFile = ExcelWorkbook::baca($data['file']);
        } catch (\Throwable) {
            return ApiResponse::error('Berkas tidak dapat dibaca sebagai Excel.', ['file' => ['Berkas rusak atau bukan Excel.']], 422);
        }

        if ($barisFile === []) {
            return ApiResponse::error('Berkas kosong.', [], 422);
        }

        // Petakan kolom dari baris judul (urutan kolom bebas).
        $judul = array_map(fn ($s) => strtolower(trim($s)), $barisFile[0]['sel']);
        $kol = [];
        foreach ($judul as $i => $nama) {
            if (str_contains($nama, 'nisn')) {
                $kol['nisn'] = $i;
            } elseif ($nama === 'nis') {
                $kol['nis'] = $i;
            } elseif (str_contains($nama, 'nama')) {
                $kol['nama'] = $i;
            } elseif (str_contains($nama, 'kelamin') || $nama === 'jk') {
                $kol['jenis_kelamin'] = $i;
            }
        }

        if (! isset($kol['nisn'], $kol['nama'], $kol['jenis_kelamin'])) {
            return ApiResponse::error('Format template tidak dikenal: judul wajib memuat NISN, Nama, dan Jenis Kelamin.', [], 422);
        }

        $laporan = ['total_baris' => 0, 'berhasil' => 0, 'diperbarui' => 0, 'gagal' => [], 'ganda' => []];
        $terlihat = [];

        foreach (array_slice($barisFile, 1) as $baris) {
            $sel = $baris['sel'];
            $nisn = $sel[$kol['nisn']] ?? '';
            $nama = $sel[$kol['nama']] ?? '';
            $jkMentah = $sel[$kol['jenis_kelamin']] ?? '';
            $nis = isset($kol['nis']) ? ($sel[$kol['nis']] ?? '') : '';

            if ($nisn === '' && $nama === '') {
                continue;
            }
            $laporan['total_baris']++;

            if (isset($terlihat[$nisn])) {
                $laporan['ganda'][] = ['baris' => $baris['baris'], 'nisn' => $nisn, 'pesan' => 'NISN muncul lebih dari sekali di berkas; baris ini dilewati.'];

                continue;
            }
            $terlihat[$nisn] = true;

            $jk = match (strtolower($jkMentah)) {
                'l', 'laki-laki', 'laki laki' => 'L',
                'p', 'perempuan' => 'P',
                default => null,
            };

            if ($nisn === '' || $nama === '' || $jk === null) {
                $pesan = $nisn === '' ? 'NISN kosong.' : ($nama === '' ? 'Nama kosong.' : "Jenis kelamin tidak dikenal: '{$jkMentah}' (isi L atau P).");
                $laporan['gagal'][] = ['baris' => $baris['baris'], 'nisn' => $nisn, 'pesan' => $pesan];

                continue;
            }

            $siswa = Siswa::withTrashed()->where('nisn', $nisn)->first();
            if ($siswa) {
                $siswa->restore();
                $siswa->update(['nis' => $nis !== '' ? $nis : $siswa->nis, 'nama' => $nama, 'jenis_kelamin' => $jk]);
                $laporan['diperbarui']++;
            } else {
                Siswa::create(['nis' => $nis !== '' ? $nis : null, 'nisn' => $nisn, 'nama' => $nama, 'jenis_kelamin' => $jk]);
                $laporan['berhasil']++;
            }
        }

        return ApiResponse::success($laporan);
    }
}
