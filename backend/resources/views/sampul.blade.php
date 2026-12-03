<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 18mm 16mm; }
  body { font-family: DejaVu Sans, sans-serif; color: #111; }
  .halaman { page-break-after: always; }
  .halaman:last-child { page-break-after: auto; }
  .bingkai { border: 3px double #111; padding: 26mm 12mm 20mm; text-align: center; min-height: 215mm; }
  .sekolah { font-size: 20pt; font-weight: bold; text-transform: uppercase; }
  .alamat { font-size: 10pt; margin-top: 2mm; }
  .judul { margin-top: 26mm; font-size: 17pt; font-weight: bold; letter-spacing: 1px; }
  .judul-besar { font-size: 30pt; font-weight: bold; letter-spacing: 6px; margin-top: 4mm; }
  .kotak { margin: 24mm auto 0; width: 78%; border: 1px solid #111; padding: 8mm 6mm; text-align: left; }
  table { width: 100%; border-collapse: collapse; font-size: 12pt; }
  td { padding: 2.2mm 1mm; vertical-align: top; }
  td.label { width: 42%; }
  td.titik { width: 4%; }
  .bawah { margin-top: 22mm; font-size: 12pt; }
</style>
</head>
<body>
@foreach($daftar as $d)
<div class="halaman">
  <div class="bingkai">
    <div class="sekolah">{{ $d['sekolah'] }}</div>
    @if($d['alamat_sekolah'])<div class="alamat">{{ $d['alamat_sekolah'] }}</div>@endif
    <div class="judul">LAPORAN HASIL BELAJAR</div>
    <div class="judul-besar">RAPOR</div>
    <div class="kotak">
      <table>
        <tr><td class="label">Nama Peserta Didik</td><td class="titik">:</td><td><strong>{{ $d['siswa']['nama'] }}</strong></td></tr>
        <tr><td class="label">NIS</td><td class="titik">:</td><td>{{ $d['siswa']['nis'] ?? '-' }}</td></tr>
        <tr><td class="label">NISN</td><td class="titik">:</td><td>{{ $d['siswa']['nisn'] ?? '-' }}</td></tr>
        <tr><td class="label">Kelas</td><td class="titik">:</td><td>{{ $d['kelas']['nama'] }}</td></tr>
        <tr><td class="label">Program Keahlian</td><td class="titik">:</td><td>{{ $d['kelas']['jurusan'] ?? '-' }}</td></tr>
        <tr><td class="label">Fase</td><td class="titik">:</td><td>{{ $d['kelas']['fase'] }}</td></tr>
      </table>
    </div>
    <div class="bawah">
      Tahun Ajaran {{ $d['tahun_ajaran'] }}<br>
      Semester {{ $d['semester_label'] }}
    </div>
  </div>
</div>
@endforeach
</body>
</html>
