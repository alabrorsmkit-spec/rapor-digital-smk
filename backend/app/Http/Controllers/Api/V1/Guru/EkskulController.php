<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\PembinaEkskul;
use App\Models\Siswa;
use App\Support\ApiResponse;
use App\Support\Konteks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Panel guru pembina ekstrakurikuler: pembina menilai peserta kegiatan
 * binaannya per kelas. Baris tersimpan pada tabel ekstrakurikuler dengan
 * penanda pembina_id, sehingga tampil di rapor siswa lewat wali kelas
 * dan tidak tertimpa isian wali kelas.
 */
class EkskulController extends GuruController
{
    /** Daftar penugasan pembina milik guru yang login pada konteks TA. */
    public function index(Request $request): JsonResponse
    {
        $konteks = Konteks::fromRequest($request);
        $guruId = $request->user()->guru_id;

        if (! $guruId) {
            return ApiResponse::success([]);
        }

        $daftar = PembinaEkskul::where('guru_id', $guruId)
            ->where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])
            ->orderBy('kegiatan')
            ->get()
            ->map(fn (PembinaEkskul $p) => [
                'id' => $p->id,
                'kegiatan' => $p->kegiatan,
                'tahun_ajaran_id' => $p->tahun_ajaran_id,
            ]);

        return ApiResponse::success($daftar);
    }

    /** Semua kelas pada tahun ajaran konteks (untuk dipilih pembina). */
    public function kelas(Request $request, int $pembinaId): JsonResponse
    {
        $pembina = $this->pembina($request, $pembinaId);
        $konteks = Konteks::fromRequest($request);

        $daftar = Kelas::where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])
            ->orderBy('tingkat')->orderBy('nomor_rombel')->orderBy('nama')
            ->get()
            ->map(fn (Kelas $k) => ['id' => $k->id, 'nama' => $k->nama]);

        return ApiResponse::success(['pembina' => $this->ringkas($pembina), 'kelas' => $daftar]);
    }

    /** Siswa satu kelas beserta status ikut + keterangan kegiatan ini. */
    public function siswa(Request $request, int $pembinaId, int $kelasId): JsonResponse
    {
        $pembina = $this->pembina($request, $pembinaId);
        $konteks = Konteks::fromRequest($request);
        $kelas = Kelas::where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])->findOrFail($kelasId);

        $siswaIds = KelasSiswa::where('kelas_id', $kelas->id)->where('status', 'aktif')->pluck('siswa_id');
        $daftarSiswa = Siswa::whereIn('id', $siswaIds)->orderBy('nama')->get();

        $baris = Ekstrakurikuler::where('pembina_id', $pembina->id)
            ->where('kelas_id', $kelas->id)
            ->where('semester', $konteks['semester'])
            ->get()->keyBy('siswa_id');

        return ApiResponse::success([
            'pembina' => $this->ringkas($pembina),
            'kelas' => ['id' => $kelas->id, 'nama' => $kelas->nama],
            'daftar' => $daftarSiswa->map(fn (Siswa $s) => [
                'siswa_id' => $s->id,
                'nama' => $s->nama,
                'ikut' => $baris->has($s->id),
                'keterangan' => $baris->get($s->id)?->keterangan,
            ])->values(),
        ]);
    }

    /** Tandai ikut/tidak + keterangan seorang siswa pada kegiatan ini. */
    public function siswaUpdate(Request $request, int $pembinaId, int $kelasId, int $siswaId): JsonResponse
    {
        $pembina = $this->pembina($request, $pembinaId);
        $konteks = Konteks::fromRequest($request);
        $kelas = Kelas::where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])->findOrFail($kelasId);

        $anggota = KelasSiswa::where('kelas_id', $kelas->id)->where('siswa_id', $siswaId)
            ->where('status', 'aktif')->exists();
        if (! $anggota) {
            abort(404, 'Siswa tidak ditemukan di kelas ini.');
        }

        $data = $request->validate([
            'ikut' => ['required', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $kunci = [
            'siswa_id' => $siswaId,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $konteks['tahun_ajaran_id'],
            'semester' => $konteks['semester'],
            'pembina_id' => $pembina->id,
        ];

        if ($data['ikut']) {
            Ekstrakurikuler::updateOrCreate($kunci, [
                'kegiatan' => $pembina->kegiatan,
                'keterangan' => $data['keterangan'] ?? null,
            ]);
        } else {
            Ekstrakurikuler::where($kunci)->delete();
        }

        return ApiResponse::success([
            'siswa_id' => $siswaId,
            'ikut' => (bool) $data['ikut'],
            'keterangan' => $data['ikut'] ? ($data['keterangan'] ?? null) : null,
        ]);
    }

    private function pembina(Request $request, int $pembinaId): PembinaEkskul
    {
        $guruId = $request->user()->guru_id;

        $pembina = $guruId
            ? PembinaEkskul::where('guru_id', $guruId)->find($pembinaId)
            : null;

        if (! $pembina) {
            abort(404, 'Penugasan pembina tidak ditemukan.');
        }

        return $pembina;
    }

    private function ringkas(PembinaEkskul $p): array
    {
        return ['id' => $p->id, 'kegiatan' => $p->kegiatan, 'tahun_ajaran_id' => $p->tahun_ajaran_id];
    }
}
