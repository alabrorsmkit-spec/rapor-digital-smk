<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Models\AuditLog;
use App\Models\KelasSiswa;
use App\Models\NilaiRapor;
use App\Models\Siswa;
use App\Services\HitungNilaiRapor;
use App\Services\MonitoringService;
use App\Support\ApiResponse;
use App\Support\SanitasiHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Penilaian Kurikulum Merdeka (satu-satunya sumber tabel Penilaian
 * di frontend), edit capaian Quill, regenerasi capaian, dan Kirim (Bab 5–6).
 */
class PenilaianController extends GuruController
{
    public function index(Request $request, int $gmk, HitungNilaiRapor $hitung): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        // Pastikan baris nilai_rapor mutakhir sebelum dibaca.
        $hitung->hitungSemua($pengampu);

        $raporPerSiswa = NilaiRapor::where('guru_mapel_kelas_id', $pengampu->id)
            ->get()->keyBy('siswa_id');

        $siswaIds = KelasSiswa::where('kelas_id', $pengampu->kelas_id)
            ->where('status', 'aktif')->pluck('siswa_id');
        $siswaList = Siswa::whereIn('id', $siswaIds)->orderBy('nama')->get();

        $data = $siswaList->map(function (Siswa $s) use ($raporPerSiswa) {
            $r = $raporPerSiswa->get($s->id);

            return [
                'siswa_id' => $s->id,
                'nisn' => $s->nisn,
                'nama' => $s->nama,
                'rerata_sumatif' => $r?->rerata_sumatif !== null ? (float) $r->rerata_sumatif : null,
                'nilai_sas' => $r?->nilai_sas_snapshot !== null ? (float) $r->nilai_sas_snapshot : null,
                'nilai_rapor' => $r?->nilai_rapor !== null ? (float) $r->nilai_rapor : null,
                'capaian_html' => $r?->capaian_html,
                'capaian_mode' => $r?->capaian_mode ?? 'auto',
                'status' => $r?->status ?? 'kosong',
            ];
        });

        $total = $pengampu->bobot_sumatif + $pengampu->bobot_sas;

        return ApiResponse::success($data, [
            'pengampu' => [
                'guru_mapel_kelas_id' => $pengampu->id,
                'status_kirim' => $pengampu->status_kirim,
                'bobot_sumatif' => $pengampu->bobot_sumatif,
                'bobot_sas' => $pengampu->bobot_sas,
                'persentase' => [
                    'sumatif' => $total > 0 ? round($pengampu->bobot_sumatif / $total * 100, 1) : 0.0,
                    'sas' => $total > 0 ? round($pengampu->bobot_sas / $total * 100, 1) : 0.0,
                ],
            ],
        ]);
    }

    /** PUT capaian hasil edit Quill → mode manual, tidak ditimpa hitung ulang. */
    public function capaianUpdate(Request $request, int $gmk, int $siswaId): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($resp = $this->tolakBilaTerkirim($pengampu)) {
            return $resp;
        }

        $data = $request->validate([
            'capaian_html' => ['required', 'string', 'max:2000'],
        ]);

        $this->pastikanAnggota($pengampu->kelas_id, $siswaId);

        $html = SanitasiHtml::bersihkan($data['capaian_html']);

        $rapor = NilaiRapor::updateOrCreate(
            ['guru_mapel_kelas_id' => $pengampu->id, 'siswa_id' => $siswaId],
            [
                'capaian_html' => $html,
                'capaian_plain' => SanitasiHtml::kePlain($html),
                'capaian_mode' => 'manual',
            ],
        );

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'capaian_html' => $rapor->capaian_html,
            'capaian_mode' => $rapor->capaian_mode,
        ]);
    }

    /** POST regenerasi: buat ulang capaian otomatis, mode kembali auto. */
    public function capaianRegenerasi(Request $request, int $gmk, int $siswaId, HitungNilaiRapor $hitung): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($resp = $this->tolakBilaTerkirim($pengampu)) {
            return $resp;
        }

        $this->pastikanAnggota($pengampu->kelas_id, $siswaId);
        $siswa = Siswa::findOrFail($siswaId);

        $rapor = NilaiRapor::firstOrCreate(
            ['guru_mapel_kelas_id' => $pengampu->id, 'siswa_id' => $siswaId],
        );
        $rapor->update(['capaian_mode' => 'auto']);

        $rapor = $hitung->hitungUntukSiswa($pengampu, $siswa);

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'capaian_html' => $rapor->capaian_html,
            'capaian_mode' => $rapor->capaian_mode,
        ]);
    }

    /**
     * POST kirim — semua siswa aktif harus lengkap (Bab 6.1).
     * Gagal: 422 + errors.siswa_belum_lengkap berisi nama + alasan per siswa.
     */
    public function kirim(Request $request, int $gmk, MonitoringService $monitoring): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($pengampu->status_kirim === 'terkirim') {
            return ApiResponse::error('Pengampu ini sudah dikirim sebelumnya.', [], 422);
        }

        $status = $monitoring->statusPengampu($pengampu);

        if ($status['siswa_belum_lengkap'] !== []) {
            return ApiResponse::error(
                'Belum semua siswa lengkap — periksa daftar siswa yang belum lengkap.',
                ['siswa_belum_lengkap' => $status['siswa_belum_lengkap']],
                422,
            );
        }

        if ($status['total_siswa'] === 0) {
            return ApiResponse::error('Kelas ini belum memiliki siswa aktif.', [], 422);
        }

        DB::transaction(function () use ($request, $pengampu) {
            $pengampu->update([
                'status_kirim' => 'terkirim',
                'dikirim_pada' => now(),
                'dikirim_oleh' => $request->user()->id,
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aksi' => 'nilai.kirim',
                'entitas' => 'guru_mapel_kelas',
                'entitas_id' => $pengampu->id,
                'detail' => ['kelas_id' => $pengampu->kelas_id, 'mapel_id' => $pengampu->mapel_id],
            ]);
        });

        return ApiResponse::success([
            'guru_mapel_kelas_id' => $pengampu->id,
            'status_kirim' => 'terkirim',
            'dikirim_pada' => $pengampu->fresh()->dikirim_pada?->toIso8601String(),
        ]);
    }

    private function pastikanAnggota(int $kelasId, int $siswaId): void
    {
        $ada = KelasSiswa::where('kelas_id', $kelasId)
            ->where('siswa_id', $siswaId)
            ->where('status', 'aktif')
            ->exists();

        if (! $ada) {
            abort(404, 'Siswa tidak ditemukan di kelas ini.');
        }
    }
}
