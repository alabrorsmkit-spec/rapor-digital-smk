<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 14mm 12mm; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #111; }
  .kop { text-align: center; border-bottom: 2.5px double #111; padding-bottom: 3mm; }
  .kop .nama { font-size: 14pt; font-weight: bold; text-transform: uppercase; }
  .kop .alamat { font-size: 8.5pt; }
  h1 { text-align: center; font-size: 12.5pt; margin: 5mm 0 1mm; }
  .sub { text-align: center; font-size: 9.5pt; margin-bottom: 4mm; }
  table.meta { width: 100%; margin-bottom: 4mm; }
  table.meta td { padding: 0.6mm 1mm; vertical-align: top; }
  table.nilai { width: 100%; border-collapse: collapse; }
  table.nilai th, table.nilai td { border: 0.6pt solid #555; padding: 1.4mm 1.6mm; vertical-align: top; }
  table.nilai th { background: #e8e8e8; text-align: center; }
  td.tengah { text-align: center; }
  .ttd { margin-top: 10mm; width: 100%; }
  .ttd td { width: 50%; vertical-align: top; }
  .ttd .kanan { text-align: left; padding-left: 55%; }
  .nama-ttd { margin-top: 20mm; font-weight: bold; text-decoration: underline; }
</style>
</head>
<body>
  <div class="kop">
    <div class="nama">{{ $d['sekolah'] }}</div>
    @if($d['alamat_sekolah'])<div class="alamat">{{ $d['alamat_sekolah'] }}</div>@endif
  </div>

  <h1>DAFTAR NILAI</h1>
  <div class="sub">Tahun Ajaran {{ $d['tahun_ajaran'] }} — Semester {{ $d['semester_label'] }}@if($d['status_kirim'] !== 'terkirim') (Draf — belum dikirim)@endif</div>

  <table class="meta">
    <tr>
      <td style="width:18%">Mata Pelajaran</td><td style="width:2%">:</td><td style="width:30%">{{ $d['mapel'] }}</td>
      <td style="width:12%">Kelas</td><td style="width:2%">:</td><td>{{ $d['kelas'] }}@if($d['jurusan']) — {{ $d['jurusan'] }}@endif</td>
    </tr>
    <tr>
      <td>Guru Pengampu</td><td>:</td><td>{{ $d['guru'] }}</td>
      <td></td><td></td><td></td>
    </tr>
  </table>

  <table class="nilai">
    <thead>
      <tr>
        <th style="width:4%">No</th>
        <th style="width:12%">NISN</th>
        <th style="width:22%">Nama Peserta Didik</th>
        <th style="width:8%">Rerata Sumatif</th>
        <th style="width:7%">SAS</th>
        <th style="width:8%">Nilai Rapor</th>
        <th style="width:11%">Predikat</th>
        <th>Capaian Kompetensi</th>
      </tr>
    </thead>
    <tbody>
      @forelse($d['baris'] as $i => $b)
      <tr>
        <td class="tengah">{{ $i + 1 }}</td>
        <td>{{ $b['nisn'] ?? '-' }}</td>
        <td>{{ $b['nama'] }}</td>
        <td class="tengah">{{ $b['rerata_sumatif'] !== null ? rtrim(rtrim(number_format($b['rerata_sumatif'], 2, ',', '.'), '0'), ',') : '-' }}</td>
        <td class="tengah">{{ $b['nilai_sas'] !== null ? rtrim(rtrim(number_format($b['nilai_sas'], 2, ',', '.'), '0'), ',') : '-' }}</td>
        <td class="tengah"><strong>{{ $b['nilai_rapor'] !== null ? rtrim(rtrim(number_format($b['nilai_rapor'], 2, ',', '.'), '0'), ',') : '-' }}</strong></td>
        <td class="tengah">{{ $b['predikat'] ?? '-' }}</td>
        <td>{{ $b['capaian'] ?? '' }}</td>
      </tr>
      @empty
      <tr><td colspan="8" class="tengah">Belum ada siswa pada kelas ini.</td></tr>
      @endforelse
    </tbody>
  </table>

  <table class="ttd">
    <tr>
      <td></td>
      <td>
        @if($d['tempat'] || $d['tanggal']){{ $d['tempat'] }}@if($d['tempat'] && $d['tanggal']), @endif{{ $d['tanggal'] }}<br>@endif
        Guru Mata Pelajaran,
        <div class="nama-ttd">{{ $d['guru'] }}</div>
        @if($d['nip_guru'])<div>NIP. {{ $d['nip_guru'] }}</div>@endif
      </td>
    </tr>
  </table>
</body>
</html>
