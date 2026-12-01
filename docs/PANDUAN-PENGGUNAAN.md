# Panduan Penggunaan Rapor Digital SMK — SMK IT AL-ABROR

Panduan ini untuk tiga peran pengguna: **Admin**, **Guru**, dan **Wali Kelas**.
Aplikasi dijalankan dengan Docker (`docker compose up --build`), lalu dibuka di
browser pada alamat frontend (bawaan `http://localhost:3000`).

## 1. Masuk (Login)

1. Buka halaman login.
2. Isi **Username / NUPTK** dan **password**.
3. Pilih **Tahun Ajaran** dan **Semester** — pilihan ini menjadi *konteks*:
   semua data yang tampil dan diisi berlaku untuk tahun ajaran + semester itu.
   Untuk mengerjakan semester lain, keluar lalu masuk lagi dengan konteks baru.
4. Klik **Login**. Anda diarahkan ke beranda sesuai peran.
5. Akun yang memegang lebih dari satu peran (mis. guru yang juga wali kelas)
   dapat berpindah peran lewat pemilih peran di kanan atas.

Akun awal:

| Peran | Username | Password |
|---|---|---|
| Admin | `admin` | sesuai `ADMIN_PASSWORD` di `backend/.env` |
| Guru | NUPTK guru | NUPTK guru (bawaan saat guru dibuat admin) |
| Wali Kelas | NUPTK guru | sama — peran wali kelas menempel pada akun guru yang ditetapkan sebagai wali |

**Ganti password & profil:** setiap pengguna dapat mengganti passwordnya
sendiri dan melengkapi profil (NIP, tempat/tanggal lahir, pendidikan, foto)
lewat menu **Profil** di kanan atas. Password awal guru adalah NUPTK —
sebaiknya segera diganti setelah pertama kali masuk.

**Lupa password?** Guru menghubungi admin; admin mereset dari menu
Data Guru → Reset Password. Password baru berlaku segera dan sesi lama guru
tersebut otomatis dicabut.

## 2. Admin

Urutan penyiapan data di awal tahun ajaran/semester:

1. **Tahun Ajaran** — tambah tahun ajaran baru bila belum ada, lalu klik
   **Aktifkan** (hanya satu tahun ajaran aktif; yang aktif menjadi pilihan
   bawaan di halaman login).
2. **Jurusan** dan **Mata Pelajaran** — isi data master.
3. **Data Guru** — tambah guru. Akun login guru otomatis dibuat:
   username = NUPTK, password awal = NUPTK. Sampaikan ke guru agar segera
   diganti lewat admin (belum ada menu ganti password mandiri).
4. **Data Siswa** — tambah satu per satu, atau **Impor Excel**:
   unduh template, isi (kolom NIS, NISN, Nama, Jenis Kelamin), lalu unggah.
   NISN yang sudah ada akan *diperbarui*, bukan digandakan. Hasil impor
   menampilkan laporan baris berhasil / diperbarui / gagal / ganda.
   **Export Excel** mengunduh seluruh data siswa.
5. **Data Kelas** — tambah kelas (nama terbentuk otomatis, mis. "XI TKJ 1"),
   lalu:
   - **Anggota**: masukkan siswa ke kelasnya.
   - **Wali Kelas**: tetapkan guru wali kelas. Akun guru tersebut otomatis
     mendapat peran Wali Kelas.
6. **Pengampu (Guru–Mapel–Kelas)** — tetapkan siapa mengajar mapel apa di
   kelas mana untuk semester berjalan, termasuk bobot awal. Tanpa baris
   pengampu, guru tidak melihat kelas apa pun di menunya.

Selama semester berjalan:

- **Beranda** menampilkan jumlah data master dan persentase pengampu yang
  sudah mengirim nilai.
- **Monitoring Nilai** menampilkan status per kelas dan per pengampu:
  *Belum Upload*, *Sebagian*, *Lengkap — Belum Dikirim*, *Sudah Upload*,
  lengkap dengan daftar siswa yang belum lengkap beserta alasannya
  (TP mana yang kosong, SAS kosong, dsb). Tombol **Ingatkan** pada menu
  Pengampu mengirim pengingat ke guru.
- **Buka Kembali** (menu Pengampu, hanya untuk nilai terkirim): membuka kunci
  nilai agar guru dapat memperbaiki. **Alasan wajib diisi** dan tercatat di
  audit log. Setelah guru selesai, guru mengirim ulang dari halamannya.
- **Audit Log**: riwayat semua pengiriman nilai dan pembukaan kembali
  (siapa, kapan, dan alasan pembukaan) — untuk menelusuri perubahan nilai.

## 3. Guru

Menu kiri tersusun **per mata pelajaran**, dengan kelas-kelasnya di bawahnya
(di HP, menu tampil sebagai deretan tautan di bawah bilah atas). Pilih kelas
untuk membuka halaman pengampu. Pengingat dari admin/wali kelas tampil di
beranda guru. Langkah pengisian nilai:

1. **Bobot** — tentukan bobot Sumatif dan SAS (mis. `1 : 1` untuk 50:50,
   atau `2 : 1`). Bobot 0 pada SAS berarti nilai rapor = rerata Sumatif saja.
   Menyimpan bobot menghitung ulang nilai rapor semua siswa.
2. **TP / Lingkup Materi** — tambah setiap TP/Lingkup Materi beserta urutan
   dan batas ketercapaian (bawaan 75). Ringkasan TP ditulis dengan editor
   teks kaya; ringkasan inilah yang menjadi bahan kalimat Capaian Kompetensi
   otomatis.
3. **Sumatif** — pilih TP, isi nilai semua siswa di tabel, **Simpan**.
   Sel yang dikosongkan menghapus nilai siswa itu.
   Alternatif: **Unduh Template** Excel → isi di luar aplikasi →
   **Unggah Excel**. Laporan unggah menunjukkan baris berhasil/diperbarui/
   gagal/ganda. **Export Nilai** mengunduh seluruh nilai + capaian.
4. **SAS** — sama seperti Sumatif, satu nilai per siswa.
5. **Penilaian & Kirim** — periksa hasil otomatis:
   - *Rerata Sumatif* = rata-rata TP yang terisi.
   - *Nilai Rapor* = gabungan berbobot Rerata Sumatif dan SAS.
   - *Capaian Kompetensi* dibuat otomatis dari TP tertinggi yang tercapai
     dan TP terendah yang belum tercapai. Klik **Edit Capaian** untuk
     menulis sendiri (menjadi *manual* dan tidak ditimpa hitung ulang),
     atau **Buat Ulang** untuk kembali ke hasil otomatis.
   - Bila semua siswa lengkap, klik **Kirim Nilai (Kunci)**.
     Bila ada siswa belum lengkap, pengiriman ditolak dan daftar siswa +
     alasannya ditampilkan.

Setelah terkirim, semua isian **terkunci**. Bila ada kesalahan, hubungi admin
untuk membuka kembali dengan alasan; setelah diperbaiki, kirim ulang.

## 4. Wali Kelas

Beranda menampilkan setiap kelas walian beserta kemajuan pengiriman nilai
dan status rapor (terkunci / siap cetak). Di halaman kelas:

1. **Pantau Upload** — daftar semua pengampu kelas: status, jumlah siswa
   lengkap, dan siapa saja yang belum beserta alasannya. Tombol
   **Kirim Pengingat** mengirim pengingat ke guru yang belum selesai.
2. **Rekap Nilai** — tabel nilai rapor seluruh siswa × semua mata pelajaran.
3. **Siswa & Rapor** — klik siswa untuk:
   - menulis **Catatan Wali Kelas** (editor teks kaya),
   - mengisi **kehadiran** (sakit/izin/alpa),
   - melihat **pratinjau rapor** (nilai, predikat, capaian per mapel),
   - **Unduh PDF** rapor siswa itu — hanya aktif bila rapor tidak terkunci.
   Tombol **Unduh Rapor Satu Kelas (PDF)** mengunduh rapor semua siswa
   sekaligus.

**Aturan kunci cetak:** rapor hanya dapat dicetak bila **semua** pengampu
kelas sudah mengirim nilai. Selama masih ada satu mapel belum terkirim,
pratinjau tetap bisa dilihat tetapi unduh PDF ditolak, dengan daftar mapel
yang belum terkirim.

Predikat nilai rapor: ≥90 *Sangat Baik*, ≥80 *Baik*, ≥70 *Cukup*,
di bawahnya *Perlu Bimbingan*.

## 5. Pemecahan Masalah

| Gejala | Penyebab & tindakan |
|---|---|
| Guru tidak melihat kelas di menunya | Belum ada baris **Pengampu** untuk guru/mapel/kelas/semester itu, atau konteks login (TA/semester) berbeda. Admin memeriksa menu Pengampu; guru keluar dan masuk lagi dengan konteks yang benar. |
| Tombol Kirim ditolak | Ada siswa belum lengkap — daftar dan alasannya tampil di halaman Penilaian. Lengkapi TP/SAS yang kosong. |
| Nilai tidak bisa diubah | Sudah terkirim (terkunci). Minta admin **Buka Kembali** dengan alasan. |
| Rapor tidak bisa diunduh | Masih ada pengampu kelas belum terkirim. Lihat tab Pantau Upload, kirim pengingat, tunggu guru mengirim. |
| Login gagal "akun nonaktif" | Akun dinonaktifkan admin (mis. guru terhapus). Hubungi admin. |
| Halaman menampilkan data semester yang salah | Konteks mengikuti pilihan saat login. Keluar, lalu masuk lagi memilih TA/semester yang benar. |
| Unggah Excel: baris gagal | Periksa NISN pada baris itu (harus siswa anggota kelas), nilai harus angka 0–100, dan berkas memakai template dari aplikasi. |

## 6. Cadangan Data (Backup)

Cadangkan database secara berkala, terutama sebelum dan sesudah masa
pengisian nilai:

```bash
./scripts/backup-db.sh
```

Hasilnya berkas `backups/rapor-YYYYMMDD-HHMMSS.sql`. Simpan salinannya di
luar server (mis. Google Drive). Pemulihan:

```bash
./scripts/restore-db.sh backups/rapor-YYYYMMDD-HHMMSS.sql
```

Pemulihan menimpa database saat ini — skrip meminta konfirmasi terlebih dulu.
Di Linux/macOS, cadangan otomatis dapat dijadwalkan dengan cron, mis.
setiap hari pukul 23:00: `0 23 * * * cd /path/rapor-digital-smk && ./scripts/backup-db.sh`.
