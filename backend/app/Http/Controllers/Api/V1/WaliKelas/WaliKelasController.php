<?php

namespace App\Http\Controllers\Api\V1\WaliKelas;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Support\Konteks;
use Illuminate\Http\Request;

/**
 * Dasar controller wali kelas: kelas yang bukan walian guru yang login
 * (atau beda tahun ajaran konteks) dijawab 404.
 */
abstract class WaliKelasController extends Controller
{
    /** @return array{tahun_ajaran_id: int, semester: string} */
    protected function konteks(Request $request): array
    {
        return Konteks::fromRequest($request);
    }

    protected function kelas(Request $request, int $kelasId): Kelas
    {
        $konteks = $this->konteks($request);
        $guruId = $request->user()->guru_id;

        $kelas = $guruId
            ? Kelas::where('wali_kelas_id', $guruId)
                ->where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])
                ->find($kelasId)
            : null;

        if (! $kelas) {
            abort(404, 'Kelas tidak ditemukan atau bukan kelas walian Anda.');
        }

        return $kelas;
    }

    protected function pastikanAnggota(Kelas $kelas, int $siswaId): void
    {
        $ada = KelasSiswa::where('kelas_id', $kelas->id)
            ->where('siswa_id', $siswaId)
            ->where('status', 'aktif')
            ->exists();

        if (! $ada) {
            abort(404, 'Siswa tidak ditemukan di kelas ini.');
        }
    }
}
