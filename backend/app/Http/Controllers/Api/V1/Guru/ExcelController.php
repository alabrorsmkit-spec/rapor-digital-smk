<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Models\KelasSiswa;
use App\Models\NilaiRapor;
use App\Models\NilaiSas;
use App\Models\NilaiSumatif;
use App\Models\Siswa;
use App\Services\HitungNilaiRapor;
use App\Support\ApiResponse;
use App\Support\ExcelWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Template, upload, dan export Excel per pengampu (Bab 7.1).
 * Pencocokan baris memakai NISN; sel kosong = tidak diubah;
 * baris gagal tidak menggagalkan baris lain — hasil berupa laporan
 * {total_baris, berhasil, diperbarui, gagal[], ganda[]}.
 */
class ExcelController extends GuruController
{
    public function template(Request $request, int $gmk): StreamedResponse|JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);
        $type = $request->query('type', 'sumatif');

        if (! in_array($type, ['sumatif', 'sas'], true)) {
            return ApiResponse::error('Parameter type harus sumatif atau sas.', [], 422);
        }

        $siswa = $this->daftarSiswa($pengampu->kelas_id);
        $namaFile = $this->namaFile('template-'.$type, $pengampu);

        if ($type === 'sas') {
            $nilai = NilaiSas::where('guru_mapel_kelas_id', $pengampu->id)->pluck('nilai', 'siswa_id');
            $baris = $siswa->map(fn (Siswa $s) => [$s->nisn, $s->nama, $nilai[$s->id] ?? null])->all();

            return ExcelWorkbook::unduh($namaFile, ['NISN', 'Nama', 'SAS'], $baris);
        }

        $tps = $pengampu->tpLingkupMateri;
        $header = array_merge(['NISN', 'Nama'], $tps->map(fn ($tp) => 'TP Ke-'.$tp->urutan)->all());
        $nilai = $tps->isEmpty()
            ? collect()
            : NilaiSumatif::whereIn('tp_id', $tps->pluck('id'))->get()
                ->mapToGroups(fn ($n) => [$n->siswa_id => $n]);

        $baris = $siswa->map(function (Siswa $s) use ($tps, $nilai) {
            $perTp = ($nilai[$s->id] ?? collect())->keyBy('tp_id');
            $row = [$s->nisn, $s->nama];
            foreach ($tps as $tp) {
                $row[] = isset($perTp[$tp->id]) ? (float) $perTp[$tp->id]->nilai : null;
            }

            return $row;
        })->all();

        return ExcelWorkbook::unduh($namaFile, $header, $baris);
    }

    public function upload(Request $request, int $gmk, HitungNilaiRapor $hitung): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($resp = $this->tolakBilaTerkirim($pengampu)) {
            return $resp;
        }

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
            'type' => ['required', 'in:sumatif,sas'],
        ]);

        $tps = $data['type'] === 'sumatif' ? $pengampu->tpLingkupMateri : collect();
        if ($data['type'] === 'sumatif' && $tps->isEmpty()) {
            return ApiResponse::error('Belum ada TP/Lingkup Materi — buat TP dulu sebelum mengunggah nilai Sumatif.', [], 422);
        }

        try {
            $barisFile = ExcelWorkbook::baca($data['file']);
        } catch (\Throwable) {
            return ApiResponse::error('Berkas tidak dapat dibaca sebagai Excel.', ['file' => ['Berkas rusak atau bukan Excel.']], 422);
        }

        if ($barisFile === [] || strcasecmp($barisFile[0]['sel'][0] ?? '', 'NISN') !== 0) {
            return ApiResponse::error('Format template tidak dikenal: sel pertama baris judul harus NISN.', [], 422);
        }

        $anggota = $this->daftarSiswa($pengampu->kelas_id)->keyBy('nisn');
        $laporan = ['total_baris' => 0, 'berhasil' => 0, 'diperbarui' => 0, 'gagal' => [], 'ganda' => []];
        $terlihat = [];

        foreach (array_slice($barisFile, 1) as $baris) {
            $nisn = $baris['sel'][0] ?? '';
            if ($nisn === '') {
                continue;
            }
            $laporan['total_baris']++;

            if (isset($terlihat[$nisn])) {
                $laporan['ganda'][] = ['baris' => $baris['baris'], 'nisn' => $nisn, 'pesan' => 'NISN muncul lebih dari sekali di berkas; baris ini dilewati.'];

                continue;
            }
            $terlihat[$nisn] = true;

            $siswa = $anggota->get($nisn);
            if (! $siswa) {
                $laporan['gagal'][] = ['baris' => $baris['baris'], 'nisn' => $nisn, 'pesan' => 'NISN tidak ditemukan di kelas ini.'];

                continue;
            }

            // Kumpulkan target kolom: untuk sumatif indeks 2.. = TP urut;
            // untuk sas hanya indeks 2.
            $target = [];
            if ($data['type'] === 'sas') {
                $target[] = ['label' => 'SAS', 'sel' => $baris['sel'][2] ?? '', 'tp' => null];
            } else {
                foreach ($tps->values() as $i => $tp) {
                    $target[] = ['label' => 'TP Ke-'.$tp->urutan, 'sel' => $baris['sel'][2 + $i] ?? '', 'tp' => $tp];
                }
            }

            $pesanSalah = null;
            $adaIsi = false;
            $adaSebelumnya = false;
            foreach ($target as $t) {
                if ($t['sel'] === '') {
                    continue;
                }
                $adaIsi = true;
                if (! is_numeric($t['sel']) || (float) $t['sel'] < 0 || (float) $t['sel'] > 100) {
                    $pesanSalah = "Nilai {$t['label']} tidak valid: '{$t['sel']}' (harus angka 0–100).";
                    break;
                }
            }

            if ($pesanSalah !== null) {
                $laporan['gagal'][] = ['baris' => $baris['baris'], 'nisn' => $nisn, 'pesan' => $pesanSalah];

                continue;
            }
            if (! $adaIsi) {
                continue; // baris tanpa nilai apa pun: tidak dihitung
            }

            DB::transaction(function () use ($target, $pengampu, $siswa, &$adaSebelumnya) {
                foreach ($target as $t) {
                    if ($t['sel'] === '') {
                        continue;
                    }
                    if ($t['tp'] === null) {
                        $lama = NilaiSas::where('guru_mapel_kelas_id', $pengampu->id)->where('siswa_id', $siswa->id)->first();
                        $adaSebelumnya = $adaSebelumnya || $lama !== null;
                        NilaiSas::updateOrCreate(
                            ['guru_mapel_kelas_id' => $pengampu->id, 'siswa_id' => $siswa->id],
                            ['nilai' => (float) $t['sel']],
                        );
                    } else {
                        $lama = NilaiSumatif::where('tp_id', $t['tp']->id)->where('siswa_id', $siswa->id)->first();
                        $adaSebelumnya = $adaSebelumnya || $lama !== null;
                        NilaiSumatif::updateOrCreate(
                            ['tp_id' => $t['tp']->id, 'siswa_id' => $siswa->id],
                            ['nilai' => (float) $t['sel']],
                        );
                    }
                }
            });

            $adaSebelumnya ? $laporan['diperbarui']++ : $laporan['berhasil']++;
        }

        $hitung->hitungSemua($pengampu);

        return ApiResponse::success($laporan);
    }

    public function export(Request $request, int $gmk, HitungNilaiRapor $hitung): StreamedResponse|JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);
        $type = $request->query('type', 'nilai');

        if (! in_array($type, ['nilai', 'rekap'], true)) {
            return ApiResponse::error('Parameter type harus nilai atau rekap.', [], 422);
        }

        $hitung->hitungSemua($pengampu);

        $siswa = $this->daftarSiswa($pengampu->kelas_id);
        $rapor = NilaiRapor::where('guru_mapel_kelas_id', $pengampu->id)->get()->keyBy('siswa_id');

        if ($type === 'rekap') {
            $baris = $siswa->map(fn (Siswa $s) => [
                $s->nisn, $s->nama,
                $this->angka($rapor->get($s->id)?->rerata_sumatif),
                $this->angka($rapor->get($s->id)?->nilai_sas_snapshot),
                $this->angka($rapor->get($s->id)?->nilai_rapor),
                $rapor->get($s->id)?->status ?? 'kosong',
            ])->all();

            return ExcelWorkbook::unduh($this->namaFile('rekap', $pengampu), ['NISN', 'Nama', 'Rerata Sumatif', 'SAS', 'Nilai Rapor', 'Status'], $baris);
        }

        $tps = $pengampu->tpLingkupMateri;
        $header = array_merge(
            ['NISN', 'Nama'],
            $tps->map(fn ($tp) => 'TP Ke-'.$tp->urutan)->all(),
            ['SAS', 'Rerata Sumatif', 'Nilai Rapor', 'Capaian'],
        );

        $nilai = $tps->isEmpty()
            ? collect()
            : NilaiSumatif::whereIn('tp_id', $tps->pluck('id'))->get()->mapToGroups(fn ($n) => [$n->siswa_id => $n]);
        $sas = NilaiSas::where('guru_mapel_kelas_id', $pengampu->id)->pluck('nilai', 'siswa_id');

        $baris = $siswa->map(function (Siswa $s) use ($tps, $nilai, $sas, $rapor) {
            $perTp = ($nilai[$s->id] ?? collect())->keyBy('tp_id');
            $row = [$s->nisn, $s->nama];
            foreach ($tps as $tp) {
                $row[] = isset($perTp[$tp->id]) ? (float) $perTp[$tp->id]->nilai : null;
            }
            $row[] = isset($sas[$s->id]) ? (float) $sas[$s->id] : null;
            $row[] = $this->angka($rapor->get($s->id)?->rerata_sumatif);
            $row[] = $this->angka($rapor->get($s->id)?->nilai_rapor);
            $row[] = $rapor->get($s->id)?->capaian_plain;

            return $row;
        })->all();

        return ExcelWorkbook::unduh($this->namaFile('nilai', $pengampu), $header, $baris);
    }

    /** @return \Illuminate\Support\Collection<int, Siswa> */
    private function daftarSiswa(int $kelasId)
    {
        $ids = KelasSiswa::where('kelas_id', $kelasId)->where('status', 'aktif')->pluck('siswa_id');

        return Siswa::whereIn('id', $ids)->orderBy('nama')->get();
    }

    private function angka($nilai): ?float
    {
        return $nilai !== null ? (float) $nilai : null;
    }

    private function namaFile(string $prefix, $pengampu): string
    {
        $pengampu->loadMissing(['mapel', 'kelas']);
        $bersih = fn (string $s) => preg_replace('/[^A-Za-z0-9]+/', '-', $s);

        return $prefix.'-'.$bersih($pengampu->mapel->nama).'-'.$bersih($pengampu->kelas->nama).'.xlsx';
    }
}
