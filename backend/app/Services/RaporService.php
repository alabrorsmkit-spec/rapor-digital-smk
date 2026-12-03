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
}
