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
    /** Judul kolom berkas siswa — empat pertama wajib, sisanya biodata opsional. */
    private const JUDUL = [
        'NIS', 'NISN', 'Nama', 'Jenis Kelamin',
        'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Alamat',
        'Nama Ayah', 'Pekerjaan Ayah', 'Nama Ibu', 'Pekerjaan Ibu',
        'Nama Wali', 'Pekerjaan Wali', 'Telepon Orang Tua',
    ];

    public function template(): StreamedResponse
    {
        return ExcelWorkbook::unduh('template-siswa.xlsx', self::JUDUL, [
            ['1001', '2011000001', 'Contoh Nama Siswa', 'L', 'Bandung', '2010-05-17', 'Islam', 'Jl. Contoh No. 1', 'Nama Ayah', 'Wiraswasta', 'Nama Ibu', 'Ibu Rumah Tangga', '', '', '081200000000'],
        ]);
    }

    public function export(): StreamedResponse
    {
        $baris = Siswa::orderBy('nama')->get()
            ->map(fn (Siswa $s) => [
                $s->nis, $s->nisn, $s->nama, $s->jenis_kelamin,
                $s->tempat_lahir, $s->tanggal_lahir?->format('Y-m-d'), $s->agama, $s->alamat,
                $s->nama_ayah, $s->pekerjaan_ayah, $s->nama_ibu, $s->pekerjaan_ibu,
                $s->nama_wali, $s->pekerjaan_wali, $s->telepon_ortu,
            ])
            ->all();

        return ExcelWorkbook::unduh('data-siswa.xlsx', self::JUDUL, $baris);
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

        // Petakan kolom dari baris judul (urutan kolom bebas). Judul khusus
        // (ayah/ibu/wali) diperiksa SEBELUM judul umum "nama".
        $judul = array_map(fn ($s) => strtolower(trim($s)), $barisFile[0]['sel']);
        $kol = [];
        foreach ($judul as $i => $nama) {
            if (str_contains($nama, 'nisn')) {
                $kol['nisn'] = $i;
            } elseif ($nama === 'nis') {
                $kol['nis'] = $i;
            } elseif (str_contains($nama, 'kelamin') || $nama === 'jk') {
                $kol['jenis_kelamin'] = $i;
            } elseif (str_contains($nama, 'tempat lahir')) {
                $kol['tempat_lahir'] = $i;
            } elseif (str_contains($nama, 'tanggal lahir')) {
                $kol['tanggal_lahir'] = $i;
            } elseif (str_contains($nama, 'agama')) {
                $kol['agama'] = $i;
            } elseif (str_contains($nama, 'alamat')) {
                $kol['alamat'] = $i;
            } elseif (str_contains($nama, 'nama ayah')) {
                $kol['nama_ayah'] = $i;
            } elseif (str_contains($nama, 'pekerjaan ayah')) {
                $kol['pekerjaan_ayah'] = $i;
            } elseif (str_contains($nama, 'nama ibu')) {
                $kol['nama_ibu'] = $i;
            } elseif (str_contains($nama, 'pekerjaan ibu')) {
                $kol['pekerjaan_ibu'] = $i;
            } elseif (str_contains($nama, 'nama wali')) {
                $kol['nama_wali'] = $i;
            } elseif (str_contains($nama, 'pekerjaan wali')) {
                $kol['pekerjaan_wali'] = $i;
            } elseif (str_contains($nama, 'telepon')) {
                $kol['telepon_ortu'] = $i;
            } elseif (str_contains($nama, 'nama')) {
                $kol['nama'] = $i;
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

            // Biodata opsional: hanya kolom yang ada di berkas dan terisi
            // yang ditulis; tanggal lahir diterima YYYY-MM-DD atau DD-MM-YYYY.
            $biodata = [];
            foreach (['tempat_lahir', 'agama', 'alamat', 'nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'nama_wali', 'pekerjaan_wali', 'telepon_ortu'] as $f) {
                if (isset($kol[$f]) && ($sel[$kol[$f]] ?? '') !== '') {
                    $biodata[$f] = $sel[$kol[$f]];
                }
            }
            if (isset($kol['tanggal_lahir']) && ($sel[$kol['tanggal_lahir']] ?? '') !== '') {
                $mentah = trim($sel[$kol['tanggal_lahir']]);
                foreach (['Y-m-d', 'd-m-Y', 'd/m/Y'] as $fmt) {
                    $dt = \DateTimeImmutable::createFromFormat($fmt, $mentah);
                    if ($dt !== false) {
                        $biodata['tanggal_lahir'] = $dt->format('Y-m-d');
                        break;
                    }
                }
            }

            $siswa = Siswa::withTrashed()->where('nisn', $nisn)->first();
            if ($siswa) {
                $siswa->restore();
                $siswa->update(['nis' => $nis !== '' ? $nis : $siswa->nis, 'nama' => $nama, 'jenis_kelamin' => $jk, ...$biodata]);
                $laporan['diperbarui']++;
            } else {
                Siswa::create(['nis' => $nis !== '' ? $nis : null, 'nisn' => $nisn, 'nama' => $nama, 'jenis_kelamin' => $jk, ...$biodata]);
                $laporan['berhasil']++;
            }
        }

        return ApiResponse::success($laporan);
    }
}
