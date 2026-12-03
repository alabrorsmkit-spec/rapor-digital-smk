<?php

namespace App\Http\Controllers\Api\V1\WaliKelas;

use App\Models\KelasSiswa;
use App\Models\Siswa;
use App\Services\RaporService;
use App\Support\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pratinjau rapor (JSON) dan cetak PDF — Bab 8 wali kelas & Bab 6.3.
 * Cetak DITOLAK 422 selama masih ada pengampu kelas yang belum terkirim;
 * kunci adalah turunan status_kirim (RaporService::statusCetak).
 * Format lembar mengikuti tata letak umum rapor SMK; format resmi
 * sekolah tinggal mengganti view rapor bila contoh resmi sudah ada.
 */
class RaporController extends WaliKelasController
{
    public function preview(Request $request, int $kelasId, int $siswaId, RaporService $raporService): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $siswa = Siswa::findOrFail($siswaId);

        return ApiResponse::success($raporService->dataRapor($kelas, $siswa, $konteks['semester']));
    }

    public function pdf(Request $request, int $kelasId, int $siswaId, RaporService $raporService)
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        if ($resp = $this->tolakBilaTerkunci($raporService, $kelas, $konteks['semester'])) {
            return $resp;
        }

        $siswa = Siswa::findOrFail($siswaId);
        $rapor = $raporService->dataRapor($kelas, $siswa, $konteks['semester']);

        $namaFile = 'rapor-'.preg_replace('/[^A-Za-z0-9]+/', '-', $siswa->nama).'-'.preg_replace('/[^A-Za-z0-9]+/', '-', $kelas->nama).'.pdf';

        return Pdf::loadView('rapor', ['rapor' => $rapor])->setPaper('a4')->download($namaFile);
    }

    public function pdfMassal(Request $request, int $kelasId, RaporService $raporService)
    {
        $kelas = $this->kelas($request, $kelasId);
        $konteks = $this->konteks($request);

        if ($resp = $this->tolakBilaTerkunci($raporService, $kelas, $konteks['semester'])) {
            return $resp;
        }

        $siswaIds = KelasSiswa::where('kelas_id', $kelas->id)->where('status', 'aktif')->pluck('siswa_id');
        $daftar = Siswa::whereIn('id', $siswaIds)->orderBy('nama')->get()
            ->map(fn (Siswa $s) => $raporService->dataRapor($kelas, $s, $konteks['semester']));

        $namaFile = 'rapor-'.preg_replace('/[^A-Za-z0-9]+/', '-', $kelas->nama).'-semua.pdf';

        return Pdf::loadView('rapor-massal', ['daftarRapor' => $daftar])->setPaper('a4')->download($namaFile);
    }

    /** Cetak leger kelas (PDF lanskap) — terkunci selama ada mapel belum terkirim. */
    public function legerPdf(Request $request, int $kelasId, RaporService $raporService)
    {
        $kelas = $this->kelas($request, $kelasId);
        $konteks = $this->konteks($request);

        if ($resp = $this->tolakBilaTerkunci($raporService, $kelas, $konteks['semester'])) {
            return $resp;
        }

        $leger = $raporService->dataLeger($kelas, $konteks['semester']);
        $namaFile = 'leger-'.preg_replace('/[^A-Za-z0-9]+/', '-', $kelas->nama).'.pdf';

        return Pdf::loadView('leger', ['leger' => $leger])->setPaper('a4', 'landscape')->download($namaFile);
    }

    /** Halaman identitas (keterangan diri) peserta didik — tanpa kunci cetak nilai. */
    /** GET sampul.pdf — halaman sampul rapor satu siswa (tidak terkunci). */
    public function sampulPdf(Request $request, int $kelasId, int $siswaId, RaporService $raporService)
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $siswa = Siswa::findOrFail($siswaId);
        $data = $raporService->dataSampul($kelas, $siswa, $konteks['semester']);
        $namaFile = 'sampul-'.preg_replace('/[^A-Za-z0-9]+/', '-', $siswa->nama).'.pdf';

        return Pdf::loadView('sampul', ['daftar' => [$data]])->setPaper('a4')->download($namaFile);
    }

    /** GET sampul.pdf (kelas) — sampul rapor seluruh siswa satu kelas. */
    public function sampulMassalPdf(Request $request, int $kelasId, RaporService $raporService)
    {
        $kelas = $this->kelas($request, $kelasId);
        $konteks = $this->konteks($request);

        $siswaIds = KelasSiswa::where('kelas_id', $kelas->id)->where('status', 'aktif')->pluck('siswa_id');
        $daftar = Siswa::whereIn('id', $siswaIds)->orderBy('nama')->get()
            ->map(fn (Siswa $s) => $raporService->dataSampul($kelas, $s, $konteks['semester']))
            ->all();
        $namaFile = 'sampul-'.preg_replace('/[^A-Za-z0-9]+/', '-', $kelas->nama).'.pdf';

        return Pdf::loadView('sampul', ['daftar' => $daftar])->setPaper('a4')->download($namaFile);
    }

    public function identitasPdf(Request $request, int $kelasId, int $siswaId, RaporService $raporService)
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $siswa = Siswa::findOrFail($siswaId);
        $rapor = $raporService->dataRapor($kelas, $siswa, $konteks['semester']);
        $namaFile = 'identitas-'.preg_replace('/[^A-Za-z0-9]+/', '-', $siswa->nama).'.pdf';

        return Pdf::loadView('identitas', ['rapor' => $rapor])->setPaper('a4')->download($namaFile);
    }

    private function tolakBilaTerkunci(RaporService $raporService, $kelas, string $semester): ?JsonResponse
    {
        $status = $raporService->statusCetak($kelas, $semester);

        if ($status['terkunci']) {
            return ApiResponse::error(
                'Rapor belum dapat dicetak: masih ada mata pelajaran yang belum dikirim gurunya.',
                ['mapel_belum_terkirim' => $status['mapel_belum_terkirim']],
                422,
            );
        }

        return null;
    }
}
