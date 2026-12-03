<?php

namespace App\Http\Controllers\Api\V1\WaliKelas;

use App\Models\CatatanWaliKelas;
use App\Models\Kehadiran;
use App\Models\KelasSiswa;
use App\Models\Siswa;
use App\Support\ApiResponse;
use App\Support\SanitasiHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Catatan wali kelas (Quill, tersanitasi) dan kehadiran per siswa
 * per (kelas, tahun ajaran, semester) — Bab 8 wali kelas.
 */
class CatatanKehadiranController extends WaliKelasController
{
    public function catatanShow(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $catatan = $this->cariCatatan($kelas->id, $siswaId, $kelas->tahun_ajaran_id, $konteks['semester']);

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'catatan_html' => $catatan?->catatan_html,
            'catatan_plain' => $catatan?->catatan_plain,
        ]);
    }

    public function catatanUpdate(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $data = $request->validate([
            'catatan_html' => ['required', 'string', 'max:5000'],
        ]);

        $html = SanitasiHtml::bersihkan($data['catatan_html']);

        $catatan = CatatanWaliKelas::updateOrCreate(
            [
                'siswa_id' => $siswaId,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'semester' => $konteks['semester'],
            ],
            [
                'catatan_html' => $html,
                'catatan_plain' => SanitasiHtml::kePlain($html),
                'ditulis_oleh' => $request->user()->id,
            ],
        );

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'catatan_html' => $catatan->catatan_html,
            'catatan_plain' => $catatan->catatan_plain,
        ]);
    }

    public function kokurikulerShow(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $catatan = $this->cariCatatan($kelas->id, $siswaId, $kelas->tahun_ajaran_id, $konteks['semester']);

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'kokurikuler_html' => $catatan?->kokurikuler_html,
            'kokurikuler_plain' => $catatan?->kokurikuler_plain,
        ]);
    }

    public function kokurikulerUpdate(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $data = $request->validate([
            'kokurikuler_html' => ['required', 'string', 'max:5000'],
        ]);

        $html = SanitasiHtml::bersihkan($data['kokurikuler_html']);

        $catatan = $this->cariCatatan($kelas->id, $siswaId, $kelas->tahun_ajaran_id, $konteks['semester']);

        if ($catatan) {
            $catatan->update([
                'kokurikuler_html' => $html,
                'kokurikuler_plain' => SanitasiHtml::kePlain($html),
                'ditulis_oleh' => $request->user()->id,
            ]);
        } else {
            $catatan = CatatanWaliKelas::create([
                'siswa_id' => $siswaId,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'semester' => $konteks['semester'],
                'catatan_html' => '',
                'catatan_plain' => '',
                'kokurikuler_html' => $html,
                'kokurikuler_plain' => SanitasiHtml::kePlain($html),
                'ditulis_oleh' => $request->user()->id,
            ]);
        }

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'kokurikuler_html' => $catatan->kokurikuler_html,
            'kokurikuler_plain' => $catatan->kokurikuler_plain,
        ]);
    }

    /** Daftar kehadiran seluruh siswa kelas (untuk halaman wali kelas). */
    public function kehadiranIndex(Request $request, int $kelasId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $konteks = $this->konteks($request);

        $siswaIds = KelasSiswa::where('kelas_id', $kelas->id)->where('status', 'aktif')->pluck('siswa_id');
        $siswaList = Siswa::whereIn('id', $siswaIds)->orderBy('nama')->get();
        $hadir = Kehadiran::where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('semester', $konteks['semester'])
            ->get()->keyBy('siswa_id');

        return ApiResponse::success($siswaList->map(fn (Siswa $s) => [
            'siswa_id' => $s->id,
            'nama' => $s->nama,
            'sakit' => $hadir->get($s->id)?->sakit ?? 0,
            'izin' => $hadir->get($s->id)?->izin ?? 0,
            'alpa' => $hadir->get($s->id)?->alpa ?? 0,
        ]));
    }

    public function kehadiranShow(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $h = $this->cariKehadiran($kelas->id, $siswaId, $kelas->tahun_ajaran_id, $konteks['semester']);

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'sakit' => $h?->sakit ?? 0,
            'izin' => $h?->izin ?? 0,
            'alpa' => $h?->alpa ?? 0,
        ]);
    }

    public function kehadiranUpdate(Request $request, int $kelasId, int $siswaId): JsonResponse
    {
        $kelas = $this->kelas($request, $kelasId);
        $this->pastikanAnggota($kelas, $siswaId);
        $konteks = $this->konteks($request);

        $data = $request->validate([
            'sakit' => ['sometimes', 'integer', 'min:0', 'max:366'],
            'izin' => ['sometimes', 'integer', 'min:0', 'max:366'],
            'alpa' => ['sometimes', 'integer', 'min:0', 'max:366'],
        ]);

        $h = Kehadiran::updateOrCreate(
            [
                'siswa_id' => $siswaId,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'semester' => $konteks['semester'],
            ],
            $data,
        );

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'sakit' => $h->sakit,
            'izin' => $h->izin,
            'alpa' => $h->alpa,
        ]);
    }

    private function cariCatatan(int $kelasId, int $siswaId, int $taId, string $semester): ?CatatanWaliKelas
    {
        return CatatanWaliKelas::where('kelas_id', $kelasId)->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)->where('semester', $semester)->first();
    }

    private function cariKehadiran(int $kelasId, int $siswaId, int $taId, string $semester): ?Kehadiran
    {
        return Kehadiran::where('kelas_id', $kelasId)->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)->where('semester', $semester)->first();
    }
}
