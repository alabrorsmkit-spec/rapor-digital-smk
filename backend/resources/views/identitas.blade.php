<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
    .kop { text-align: center; border-bottom: 3px double #111; padding-bottom: 8px; margin-bottom: 12px; }
    .kop .sekolah { font-size: 17px; font-weight: bold; letter-spacing: 1px; }
    .kop .judul { font-size: 13px; font-weight: bold; margin-top: 6px; }
    .kop .sub { font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    .identitas td { padding: 4px; vertical-align: top; }
    .label { font-weight: bold; width: 32%; }
    .foto { width: 3cm; height: 4cm; border: 1px solid #333; text-align: center; }
    .foto span { display: block; margin-top: 1.6cm; color: #666; font-size: 10px; }
    .ttd td { width: 50%; text-align: center; padding-top: 10px; vertical-align: top; }
    .seksi { font-weight: bold; margin: 10px 0 4px; }
</style>
</head>
<body>
@php $s = $rapor['siswa']; @endphp
    <div class="kop">
        <div class="sekolah">{{ $rapor['sekolah'] }}</div>
        @if (!empty($rapor['alamat_sekolah']))<div class="sub">{{ $rapor['alamat_sekolah'] }}</div>@endif
        <div class="judul">KETERANGAN DIRI PESERTA DIDIK</div>
    </div>

    <table class="identitas">
        <tr>
            <td style="width:78%">
                <table class="identitas">
                    <tr><td class="label">Nama Peserta Didik</td><td>: {{ $s['nama'] }}</td></tr>
                    <tr><td class="label">NIS / NISN</td><td>: {{ $s['nis'] ?? '-' }} / {{ $s['nisn'] }}</td></tr>
                    <tr><td class="label">Tempat, Tanggal Lahir</td><td>: {{ $s['tempat_lahir'] ?? '-' }}@if (!empty($s['tanggal_lahir'])), {{ \Carbon\Carbon::parse($s['tanggal_lahir'])->locale('id')->translatedFormat('d F Y') }}@endif</td></tr>
                    <tr><td class="label">Jenis Kelamin</td><td>: {{ $s['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                    <tr><td class="label">Agama</td><td>: {{ $s['agama'] ?? '-' }}</td></tr>
                    <tr><td class="label">Kelas / Jurusan</td><td>: {{ $rapor['kelas']['nama'] }} / {{ $rapor['kelas']['jurusan'] }}</td></tr>
                    <tr><td class="label">Alamat Peserta Didik</td><td>: {{ $s['alamat'] ?? '-' }}</td></tr>
                </table>
            </td>
            <td><div class="foto"><span>Foto 3 &times; 4</span></div></td>
        </tr>
    </table>

    <div class="seksi">Keterangan Orang Tua / Wali</div>
    <table class="identitas">
        <tr><td class="label">Nama Ayah</td><td>: {{ $s['nama_ayah'] ?? '-' }}</td>
            <td class="label">Pekerjaan Ayah</td><td>: {{ $s['pekerjaan_ayah'] ?? '-' }}</td></tr>
        <tr><td class="label">Nama Ibu</td><td>: {{ $s['nama_ibu'] ?? '-' }}</td>
            <td class="label">Pekerjaan Ibu</td><td>: {{ $s['pekerjaan_ibu'] ?? '-' }}</td></tr>
        <tr><td class="label">Nama Wali</td><td>: {{ $s['nama_wali'] ?? '-' }}</td>
            <td class="label">Pekerjaan Wali</td><td>: {{ $s['pekerjaan_wali'] ?? '-' }}</td></tr>
        <tr><td class="label">No. Telepon Orang Tua/Wali</td><td colspan="3">: {{ $s['telepon_ortu'] ?? '-' }}</td></tr>
    </table>

    <table class="ttd">
        <tr>
            <td></td>
            <td>@if (!empty($rapor['tempat_tanggal'])){{ $rapor['tempat_tanggal'] }}<br>@endif Kepala Sekolah<br><br><br><br><strong>{{ $rapor['kepala_sekolah'] ?? '______________________' }}</strong>@if (!empty($rapor['nip_kepala_sekolah']))<br>NIP. {{ $rapor['nip_kepala_sekolah'] }}@endif</td>
        </tr>
    </table>
</body>
</html>
