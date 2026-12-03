<?php

namespace App\Services;

use App\Models\CatatanWaliKelas;
use App\Models\Pengaturan;
use App\Models\GuruMapelKelas;
use App\Models\Kehadiran;
use App\Models\Kelas;
use App\Models\NilaiRapor;
use App\Models\Siswa;
use App\Support\Predikat;
use Illuminate\Support\Collection;

/**
 * Perakitan data rapor satu siswa + status kunci cetak (Bab 6.3).
 * Dipakai pratinjau JSON wali kelas dan cetak PDF agar isinya sama.
 * Kunci cetak adalah TURUNAN status_kirim semua pengampu kelas —
 * tidak ada kolom status cetak yang disimpan.
 */
class RaporService
{
    public function __construct(
        private HitungNilaiRapor $hitung,
        private MonitoringService $monitoring,
    ) {}

    /**
     * @return Collection<int, GuruMapelKelas> pengampu kelas pada semester,
     * urut kelompok mapel (Umum → Kejuruan → Pilihan) lalu urutan_rapor,
     * sesuai susunan tabel rapor.
     */
    public function pengampuKelas(Kelas $kelas, string $semester): Collection
    {
        $bobotKelompok = ['Umum' => 0, 'Kejuruan' => 1, 'Pilihan' => 2];

        return GuruMapelKelas::with(['mapel', 'guru'])
            ->where('kelas_id', $kelas->id)
            ->where('semester', $semester)
            ->get()
            ->sortBy([
                fn (GuruMapelKelas $g) => $bobotKelompok[$g->mapel->kelompok] ?? 3,
                fn (GuruMapelKelas $g) => $g->mapel->urutan_rapor ?? 999,
                fn (GuruMapelKelas $g) => $g->mapel->nama,
            ])
            ->values();
    }

    /** @return array{terkunci: bool, mapel_belum_terkirim: array} */
    public function statusCetak(Kelas $kelas, string $semester): array
    {
        $belum = [];

        foreach ($this->pengampuKelas($kelas, $semester) as $gmk) {
            if ($gmk->status_kirim !== 'terkirim') {
                $status = $this->monitoring->statusPengampu($gmk);
                $belum[] = [
                    'guru_mapel_kelas_id' => $gmk->id,
                    'mapel' => $gmk->mapel->nama,
                    'guru' => $gmk->guru->nama,
                    'label_status' => $status['label_status'],
                ];
            }
        }

        return [
            'terkunci' => $belum !== [] || $this->pengampuKelas($kelas, $semester)->isEmpty(),
            'mapel_belum_terkirim' => $belum,
        ];
    }

    /** Data rapor lengkap satu siswa pada konteks kelas + semester. */
    public function dataRapor(Kelas $kelas, Siswa $siswa, string $semester): array
    {
        $kelas->loadMissing(['jurusan', 'waliKelas', 'tahunAjaran']);

        $nilai = $this->pengampuKelas($kelas, $semester)->map(function (GuruMapelKelas $gmk) use ($siswa) {
            // Segarkan baris nilai_rapor siswa ini sebelum dibaca.
            $rapor = $this->hitung->hitungUntukSiswa($gmk, $siswa);

            return [
                'mapel' => $gmk->mapel->nama,
                'kode_mapel' => $gmk->mapel->kode,
                'kelompok' => $gmk->mapel->kelompok,
                'nilai_rapor' => $rapor->nilai_rapor !== null ? (float) $rapor->nilai_rapor : null,
                'predikat' => Predikat::dariNilai($rapor->nilai_rapor !== null ? (float) $rapor->nilai_rapor : null, $gmk->ambangPredikat()),
                'capaian' => $rapor->capaian_plain,
                'status' => $rapor->status,
            ];
        })->values();

        $kehadiran = Kehadiran::where('siswa_id', $siswa->id)
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('semester', $semester)
            ->first();

        $catatan = CatatanWaliKelas::where('siswa_id', $siswa->id)
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('semester', $semester)
            ->first();

        $ekstrakurikuler = \App\Models\Ekstrakurikuler::where('siswa_id', $siswa->id)
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('semester', $semester)
            ->orderBy('id')
            ->get()
            ->map(fn (\App\Models\Ekstrakurikuler $e) => [
                'kegiatan' => $e->kegiatan,
                'keterangan' => $e->keterangan,
            ])
            ->values();

        $pkl = \App\Models\Pkl::where('siswa_id', $siswa->id)
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('semester', $semester)
            ->first();

        $prestasi = \App\Models\Prestasi::where('siswa_id', $siswa->id)
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('semester', $semester)
            ->orderBy('id')
            ->get()
            ->map(fn (\App\Models\Prestasi $p) => [
                'jenis_prestasi' => $p->jenis_prestasi,
                'keterangan' => $p->keterangan,
            ])
            ->values();

        $keputusan = \App\Models\KeputusanKenaikan::where('siswa_id', $siswa->id)
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->first();

        return [
            'sekolah' => Pengaturan::ambil('nama_sekolah'),
            'alamat_sekolah' => Pengaturan::ambil('alamat_sekolah'),
            'kepala_sekolah' => Pengaturan::ambil('kepala_sekolah') ?: null,
            'nip_kepala_sekolah' => Pengaturan::ambil('nip_kepala_sekolah') ?: null,
            'tempat_tanggal' => $this->tempatTanggal(),
            'siswa' => [
                'id' => $siswa->id,
                'nis' => $siswa->nis,
                'nisn' => $siswa->nisn,
                'nama' => $siswa->nama,
                'jenis_kelamin' => $siswa->jenis_kelamin,
                'tempat_lahir' => $siswa->tempat_lahir,
                'tanggal_lahir' => $siswa->tanggal_lahir?->format('Y-m-d'),
                'agama' => $siswa->agama,
                'alamat' => $siswa->alamat,
                'nama_ayah' => $siswa->nama_ayah,
                'pekerjaan_ayah' => $siswa->pekerjaan_ayah,
                'nama_ibu' => $siswa->nama_ibu,
                'pekerjaan_ibu' => $siswa->pekerjaan_ibu,
                'nama_wali' => $siswa->nama_wali,
                'pekerjaan_wali' => $siswa->pekerjaan_wali,
                'telepon_ortu' => $siswa->telepon_ortu,
            ],
            'kelas' => [
                'id' => $kelas->id,
                'nama' => $kelas->nama,
                'tingkat' => $kelas->tingkat,
                'fase' => $kelas->tingkat === 10 ? 'Fase E' : 'Fase F',
                'jurusan' => $kelas->jurusan->nama,
                'wali_kelas' => $kelas->waliKelas?->nama,
            ],
            'tahun_ajaran' => $kelas->tahunAjaran->nama,
            'semester' => $semester,
            'semester_label' => $semester === 'ganjil' ? 'Ganjil' : 'Genap',
            'nilai' => $nilai,
            'kehadiran' => [
                'sakit' => $kehadiran?->sakit ?? 0,
                'izin' => $kehadiran?->izin ?? 0,
                'alpa' => $kehadiran?->alpa ?? 0,
            ],
            'catatan_wali_kelas' => $catatan?->catatan_plain,
            'kokurikuler' => $catatan?->kokurikuler_plain,
            'ekstrakurikuler' => $ekstrakurikuler,
            'pkl' => $pkl ? [
                'nama_dudi' => $pkl->nama_dudi,
                'lokasi' => $pkl->lokasi,
                'tanggal_mulai' => $pkl->tanggal_mulai?->format('Y-m-d'),
                'tanggal_selesai' => $pkl->tanggal_selesai?->format('Y-m-d'),
                'nilai' => $pkl->nilai,
                'keterangan' => $pkl->keterangan,
            ] : null,
            'prestasi' => $prestasi,
            'keputusan' => $keputusan ? [
                'keputusan' => $keputusan->keputusan,
                'keterangan' => $keputusan->keterangan,
                'label' => $this->labelKeputusan($keputusan->keputusan, $kelas->tingkat),
            ] : null,
            'status_cetak' => $this->statusCetak($kelas, $semester),
        ];
    }
    /** Label keputusan akhir tahun: kenaikan kelas atau kelulusan (XII). */
    public function labelKeputusan(string $keputusan, int $tingkat): string
    {
        $romawi = [10 => 'X', 11 => 'XI', 12 => 'XII'];

        return match ($keputusan) {
            'naik' => 'Naik ke Kelas '.($romawi[$tingkat + 1] ?? ''),
            'tidak_naik' => 'Tidak Naik Kelas (tetap di Kelas '.($romawi[$tingkat] ?? '').')',
            'lulus' => 'LULUS',
            'tidak_lulus' => 'TIDAK LULUS',
            default => $keputusan,
        };
    }

    /**
     * Data leger satu kelas: matriks nilai rapor siswa × mapel pada semester,
     * urutan mapel sama seperti rapor. Dipakai cetak leger wali kelas & admin.
     */
    public function dataLeger(Kelas $kelas, string $semester): array
    {
        $kelas->loadMissing(['jurusan', 'waliKelas', 'tahunAjaran']);
        $pengampu = $this->pengampuKelas($kelas, $semester);

        $siswaIds = \App\Models\KelasSiswa::where('kelas_id', $kelas->id)->where('status', 'aktif')->pluck('siswa_id');
        $daftarSiswa = Siswa::whereIn('id', $siswaIds)->orderBy('nama')->get();

        $baris = $daftarSiswa->map(function (Siswa $siswa) use ($pengampu) {
            $nilai = [];
            foreach ($pengampu as $gmk) {
                $rapor = $this->hitung->hitungUntukSiswa($gmk, $siswa);
                $nilai[] = $rapor->nilai_rapor !== null ? (float) $rapor->nilai_rapor : null;
            }
            $terisi = array_filter($nilai, fn ($n) => $n !== null);

            return [
                'nama' => $siswa->nama,
                'nisn' => $siswa->nisn,
                'nilai' => $nilai,
                'jumlah' => $terisi === [] ? null : array_sum($terisi),
                'rata_rata' => $terisi === [] ? null : round(array_sum($terisi) / count($terisi), 2),
            ];
        })->values();

        return [
            'sekolah' => Pengaturan::ambil('nama_sekolah'),
            'alamat_sekolah' => Pengaturan::ambil('alamat_sekolah'),
            'kepala_sekolah' => Pengaturan::ambil('kepala_sekolah') ?: null,
            'nip_kepala_sekolah' => Pengaturan::ambil('nip_kepala_sekolah') ?: null,
            'tempat_tanggal' => $this->tempatTanggal(),
            'kelas' => [
                'nama' => $kelas->nama,
                'fase' => $kelas->tingkat === 10 ? 'Fase E' : 'Fase F',
                'jurusan' => $kelas->jurusan->nama,
                'wali_kelas' => $kelas->waliKelas?->nama,
            ],
            'tahun_ajaran' => $kelas->tahunAjaran->nama,
            'semester' => $semester,
            'semester_label' => $semester === 'ganjil' ? 'Ganjil' : 'Genap',
            'mapel' => $pengampu->map(fn (GuruMapelKelas $g) => [
                'kode' => $g->mapel->kode,
                'nama' => $g->mapel->nama,
                'kelompok' => $g->mapel->kelompok,
            ])->values(),
            'baris' => $baris,
            'status_cetak' => $this->statusCetak($kelas, $semester),
        ];
    }

    /** "Tempat, Tanggal" untuk blok tanda tangan rapor, dari Pengaturan. */
    private function tempatTanggal(): ?string
    {
        $tempat = Pengaturan::ambil('tempat_rapor');
        $tanggal = Pengaturan::ambil('tanggal_rapor');
        $teksTanggal = $tanggal ? \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('d F Y') : null;

        return collect([$tempat ?: null, $teksTanggal])->filter()->implode(', ') ?: null;
    }

    /**
     * Data halaman sampul rapor (ala tombol "Sampul" RDM): identitas sekolah
     * dan peserta didik saja, tanpa nilai — tidak terkunci status kirim.
     */
    public function dataSampul(Kelas $kelas, Siswa $siswa, string $semester): array
    {
        $kelas->loadMissing(['jurusan', 'tahunAjaran']);

        return [
            'sekolah' => Pengaturan::ambil('nama_sekolah'),
            'alamat_sekolah' => Pengaturan::ambil('alamat_sekolah'),
            'siswa' => [
                'nama' => $siswa->nama,
                'nis' => $siswa->nis,
                'nisn' => $siswa->nisn,
            ],
            'kelas' => [
                'nama' => $kelas->nama,
                'tingkat' => $kelas->tingkat,
                'fase' => $kelas->tingkat === 10 ? 'E' : 'F',
                'jurusan' => $kelas->jurusan?->nama,
            ],
            'tahun_ajaran' => $kelas->tahunAjaran?->nama,
            'semester' => $semester,
            'semester_label' => $semester === 'ganjil' ? 'Ganjil' : 'Genap',
        ];
    }
}
