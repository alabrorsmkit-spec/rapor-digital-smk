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
            <td class="label">Fase</td><td>: {{ $rapor['kelas']['fase'] ?? '-' }}</td></tr>
        <tr><td class="label">Jurusan</td><td>: {{ $rapor['kelas']['jurusan'] }}</td>
            <td class="label">Semester</td><td>: {{ $rapor['semester_label'] }}</td></tr>
    </table>

    <table class="nilai">
        <thead>
            <tr><th style="width:5%">No</th><th style="width:28%">Mata Pelajaran</th><th style="width:12%">Nilai Akhir</th><th style="width:15%">Predikat</th><th>Capaian Kompetensi</th></tr>
        </thead>
        <tbody>
        @php $kelompokAktif = null; $huruf = 0; @endphp
        @foreach ($rapor['nilai'] as $i => $n)
            @if (($n['kelompok'] ?? null) !== $kelompokAktif)
                @php $kelompokAktif = $n['kelompok'] ?? null; $huruf++; @endphp
                <tr><td colspan="5" class="grup">{{ chr(64 + $huruf) }}. Kelompok {{ $kelompokAktif ?? 'Lainnya' }}</td></tr>
            @endif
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

    <div class="seksi">Ekstrakurikuler</div>
    <table class="nilai">
        <thead>
            <tr><th style="width:5%">No</th><th style="width:35%">Kegiatan Ekstrakurikuler</th><th>Keterangan</th></tr>
        </thead>
        <tbody>
        @forelse ($rapor['ekstrakurikuler'] as $i => $e)
            <tr>
                <td class="tengah">{{ $i + 1 }}</td>
                <td>{{ $e['kegiatan'] }}</td>
                <td>{{ $e['keterangan'] ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="tengah">Tidak mengikuti kegiatan ekstrakurikuler</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="seksi">Prestasi</div>
    <table class="nilai">
        <thead>
            <tr><th style="width:5%">No</th><th style="width:35%">Jenis Prestasi</th><th>Keterangan</th></tr>
        </thead>
        <tbody>
        @forelse ($rapor['prestasi'] ?? [] as $i => $p)
            <tr>
                <td class="tengah">{{ $i + 1 }}</td>
                <td>{{ $p['jenis_prestasi'] }}</td>
                <td>{{ $p['keterangan'] ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="tengah">Tidak ada prestasi yang dicapai pada semester ini</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="catatan">
        <div class="label">Deskripsi Capaian Kokurikuler</div>
        <div>{{ $rapor['kokurikuler'] ?? '-' }}</div>
    </div>

    @if (!empty($rapor['pkl']))
    <div class="seksi">Praktik Kerja Lapangan (PKL)</div>
    <table class="identitas">
        <tr><td class="label">Nama DU/DI</td><td>: {{ $rapor['pkl']['nama_dudi'] }}</td>
            <td class="label">Nilai</td><td>: {{ $rapor['pkl']['nilai'] !== null ? rtrim(rtrim(number_format($rapor['pkl']['nilai'], 2, ',', '.'), '0'), ',') : '-' }}</td></tr>
        <tr><td class="label">Lokasi</td><td>: {{ $rapor['pkl']['lokasi'] ?? '-' }}</td>
            <td class="label">Periode</td><td>: @if ($rapor['pkl']['tanggal_mulai']){{ \Carbon\Carbon::parse($rapor['pkl']['tanggal_mulai'])->locale('id')->translatedFormat('d F Y') }}@endif @if ($rapor['pkl']['tanggal_selesai'])&ndash; {{ \Carbon\Carbon::parse($rapor['pkl']['tanggal_selesai'])->locale('id')->translatedFormat('d F Y') }}@endif</td></tr>
        <tr><td class="label">Keterangan</td><td colspan="3">: {{ $rapor['pkl']['keterangan'] ?? '-' }}</td></tr>
    </table>
    @endif

    <table class="kehadiran">
        <tr><td class="label">Sakit</td><td>: {{ $rapor['kehadiran']['sakit'] }} hari</td>
            <td class="label">Izin</td><td>: {{ $rapor['kehadiran']['izin'] }} hari</td>
            <td class="label">Tanpa Keterangan</td><td>: {{ $rapor['kehadiran']['alpa'] }} hari</td></tr>
    </table>

    <div class="catatan">
        <div class="label">Catatan Wali Kelas</div>
        <div>{{ $rapor['catatan_wali_kelas'] ?? '-' }}</div>
    </div>

    @if ($rapor['semester'] === 'genap' && !empty($rapor['keputusan']))
    <div class="catatan">
        <div class="label">Keputusan</div>
        <div>Berdasarkan hasil rapat dewan guru, peserta didik dinyatakan: <strong>{{ $rapor['keputusan']['label'] }}</strong>@if (!empty($rapor['keputusan']['keterangan']))<br>{{ $rapor['keputusan']['keterangan'] }}@endif</div>
    </div>
    @endif

    <div class="catatan">
        <div class="label">Tanggapan Orang Tua/Wali</div>
        <div class="garis-tulis"></div>
        <div class="garis-tulis"></div>
        <div class="garis-tulis"></div>
    </div>

    <table class="ttd">
        <tr>
            <td>Mengetahui,<br>Orang Tua/Wali<br><br><br><br><br>( ______________________ )</td>
            <td>Mengetahui,<br>Kepala Sekolah<br><br><br><br><strong>{{ $rapor['kepala_sekolah'] ?? '______________________' }}</strong>@if (!empty($rapor['nip_kepala_sekolah']))<br>NIP. {{ $rapor['nip_kepala_sekolah'] }}@endif</td>
            <td>@if (!empty($rapor['tempat_tanggal'])){{ $rapor['tempat_tanggal'] }}<br>@endif Wali Kelas<br><br><br><br><br><strong>{{ $rapor['kelas']['wali_kelas'] ?? '______________________' }}</strong></td>
        </tr>
    </table>
</div>
