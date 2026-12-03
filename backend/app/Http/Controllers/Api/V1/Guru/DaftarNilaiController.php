<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Models\KelasSiswa;
use App\Models\NilaiRapor;
use App\Models\Pengaturan;
use App\Models\Siswa;
use App\Services\HitungNilaiRapor;
use App\Support\Predikat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * GET /guru/guru-mapel-kelas/{gmk}/daftar-nilai.pdf — cetak daftar nilai
 * satu pengampu (ala tombol Print di halaman Penilaian RDM): rerata sumatif,
 * SAS, nilai rapor, predikat, dan capaian per siswa. Tidak terkunci status
 * kirim — guru boleh mencetak draf arsipnya kapan pun.
 */
class DaftarNilaiController extends GuruController
{
    public function pdf(Request $request, int $gmk, HitungNilaiRapor $hitung)
    {
        $pengampu = $this->gmk($request, $gmk)->loadMissing(['mapel', 'kelas.jurusan', 'kelas.tahunAjaran', 'guru']);

        $hitung->hitungSemua($pengampu);

        $raporPerSiswa = NilaiRapor::where('guru_mapel_kelas_id', $pengampu->id)
            ->get()->keyBy('siswa_id');

        $siswaIds = KelasSiswa::where('kelas_id', $pengampu->kelas_id)
            ->where('status', 'aktif')->pluck('siswa_id');
        $siswaList = Siswa::whereIn('id', $siswaIds)->orderBy('nama')->get();

        $ambang = $pengampu->ambangPredikat();
        $baris = $siswaList->map(function (Siswa $s) use ($raporPerSiswa, $ambang) {
            $r = $raporPerSiswa->get($s->id);

            return [
                'nisn' => $s->nisn,
                'nama' => $s->nama,
                'rerata_sumatif' => $r?->rerata_sumatif !== null ? (float) $r->rerata_sumatif : null,
                'nilai_sas' => $r?->nilai_sas_snapshot !== null ? (float) $r->nilai_sas_snapshot : null,
                'nilai_rapor' => $r?->nilai_rapor !== null ? (float) $r->nilai_rapor : null,
                'predikat' => Predikat::dariNilai($r?->nilai_rapor !== null ? (float) $r->nilai_rapor : null, $ambang),
                'capaian' => $r?->capaian_plain,
            ];
        })->values();

        $tempat = Pengaturan::ambil('tempat_rapor');
        $tanggal = Pengaturan::ambil('tanggal_rapor');
        $data = [
            'sekolah' => Pengaturan::ambil('nama_sekolah'),
            'alamat_sekolah' => Pengaturan::ambil('alamat_sekolah'),
            'mapel' => $pengampu->mapel->nama,
            'kelas' => $pengampu->kelas->nama,
            'jurusan' => $pengampu->kelas->jurusan?->nama,
            'guru' => $pengampu->guru?->nama,
            'nip_guru' => $pengampu->guru?->nip,
            'tahun_ajaran' => $pengampu->kelas->tahunAjaran?->nama,
            'semester_label' => $pengampu->semester === 'ganjil' ? 'Ganjil' : 'Genap',
            'status_kirim' => $pengampu->status_kirim,
            'baris' => $baris,
            'tempat' => $tempat ?: null,
            'tanggal' => $tanggal ? Carbon::parse($tanggal)->locale('id')->translatedFormat('d F Y') : null,
        ];

        $namaFile = 'daftar-nilai-'.preg_replace('/[^A-Za-z0-9]+/', '-', $pengampu->mapel->nama.'-'.$pengampu->kelas->nama).'.pdf';

        return Pdf::loadView('daftar-nilai', ['d' => $data])->setPaper('a4')->download($namaFile);
    }
}
