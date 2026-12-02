<div class="lembar">
    <div class="kop">
        <div class="sekolah">{{ $rapor['sekolah'] }}</div>
        @if (!empty($rapor['alamat_sekolah']))<div class="sub">{{ $rapor['alamat_sekolah'] }}</div>@endif
        <div class="judul">LAPORAN HASIL BELAJAR (RAPOR)</div>
        <div class="sub">Semester {{ $rapor['semester_label'] }} &mdash; Tahun Ajaran {{ $rapor['tahun_ajaran'] }}</div>
    </div>

    <table class="identitas">
        <tr><td class="label">Nama Peserta Didik</td><td>: {{ $rapor['siswa']['nama'] }}</td>
            <td class="label">Kelas</td><td>: {{ $rapor['kelas']['nama'] }}</td></tr>
        <tr><td class="label">NIS / NISN</td><td>: {{ $rapor['siswa']['nis'] ?? '-' }} / {{ $rapor['siswa']['nisn'] }}</td>
            <td class="label">Jurusan</td><td>: {{ $rapor['kelas']['jurusan'] }}</td></tr>
    </table>

    <table class="nilai">
        <thead>
            <tr><th style="width:5%">No</th><th style="width:28%">Mata Pelajaran</th><th style="width:12%">Nilai Akhir</th><th style="width:15%">Predikat</th><th>Capaian Kompetensi</th></tr>
        </thead>
        <tbody>
        @foreach ($rapor['nilai'] as $i => $n)
            <tr>
                <td class="tengah">{{ $i + 1 }}</td>
                <td>{{ $n['mapel'] }}</td>
                <td class="tengah">{{ $n['nilai_rapor'] !== null ? rtrim(rtrim(number_format($n['nilai_rapor'], 2, ',', '.'), '0'), ',') : '-' }}</td>
                <td class="tengah">{{ $n['predikat'] ?? '-' }}</td>
                <td>{{ $n['capaian'] ?? '-' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="kehadiran">
        <tr><td class="label">Sakit</td><td>: {{ $rapor['kehadiran']['sakit'] }} hari</td>
            <td class="label">Izin</td><td>: {{ $rapor['kehadiran']['izin'] }} hari</td>
            <td class="label">Tanpa Keterangan</td><td>: {{ $rapor['kehadiran']['alpa'] }} hari</td></tr>
    </table>

    <div class="catatan">
        <div class="label">Catatan Wali Kelas</div>
        <div>{{ $rapor['catatan_wali_kelas'] ?? '-' }}</div>
    </div>

    <table class="ttd">
        <tr>
            <td>Mengetahui,<br>Kepala Sekolah<br><br><br><br><strong>{{ $rapor['kepala_sekolah'] ?? '______________________' }}</strong>@if (!empty($rapor['nip_kepala_sekolah']))<br>NIP. {{ $rapor['nip_kepala_sekolah'] }}@endif</td>
            <td>@if (!empty($rapor['tempat_tanggal'])){{ $rapor['tempat_tanggal'] }}<br>@endif Wali Kelas<br><br><br><br><br><strong>{{ $rapor['kelas']['wali_kelas'] ?? '______________________' }}</strong></td>
        </tr>
    </table>
</div>
