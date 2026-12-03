<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px 24px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
    .kop { text-align: center; border-bottom: 3px double #111; padding-bottom: 6px; margin-bottom: 10px; }
    .kop .sekolah { font-size: 15px; font-weight: bold; letter-spacing: 1px; }
    .kop .judul { font-size: 12px; font-weight: bold; margin-top: 4px; }
    .kop .sub { font-size: 10px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    .leger th, .leger td { border: 1px solid #333; padding: 3px 4px; }
    .leger th { background: #e8e8e8; }
    .tengah { text-align: center; }
    .ttd td { width: 33.33%; text-align: center; padding-top: 8px; vertical-align: top; }
</style>
</head>
<body>
    <div class="kop">
        <div class="sekolah">{{ $leger['sekolah'] }}</div>
        @if (!empty($leger['alamat_sekolah']))<div class="sub">{{ $leger['alamat_sekolah'] }}</div>@endif
        <div class="judul">LEGER NILAI RAPOR</div>
        <div class="sub">Kelas {{ $leger['kelas']['nama'] }} ({{ $leger['kelas']['fase'] }}) &mdash; Semester {{ $leger['semester_label'] }} &mdash; Tahun Ajaran {{ $leger['tahun_ajaran'] }}</div>
    </div>

    <table class="leger">
        <thead>
            <tr>
                <th style="width:3%">No</th>
                <th style="width:16%">Nama Peserta Didik</th>
                @foreach ($leger['mapel'] as $m)
                    <th>{{ $m['kode'] }}</th>
                @endforeach
                <th style="width:6%">Jumlah</th>
                <th style="width:6%">Rata-rata</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($leger['baris'] as $i => $b)
            <tr>
                <td class="tengah">{{ $i + 1 }}</td>
                <td>{{ $b['nama'] }}</td>
                @foreach ($b['nilai'] as $n)
                    <td class="tengah">{{ $n !== null ? rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',') : '-' }}</td>
                @endforeach
                <td class="tengah">{{ $b['jumlah'] !== null ? rtrim(rtrim(number_format($b['jumlah'], 2, ',', '.'), '0'), ',') : '-' }}</td>
                <td class="tengah">{{ $b['rata_rata'] !== null ? rtrim(rtrim(number_format($b['rata_rata'], 2, ',', '.'), '0'), ',') : '-' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td>Mengetahui,<br>Kepala Sekolah<br><br><br><br><strong>{{ $leger['kepala_sekolah'] ?? '______________________' }}</strong>@if (!empty($leger['nip_kepala_sekolah']))<br>NIP. {{ $leger['nip_kepala_sekolah'] }}@endif</td>
            <td></td>
            <td>@if (!empty($leger['tempat_tanggal'])){{ $leger['tempat_tanggal'] }}<br>@endif Wali Kelas<br><br><br><br><strong>{{ $leger['kelas']['wali_kelas'] ?? '______________________' }}</strong></td>
        </tr>
    </table>
</body>
</html>
