# Rapor Digital SMK

Sistem rapor digital untuk **SMK IT AL-ABROR** (tingkat SMK, Kelas X/XI/XII), meniru alur Rapor Digital Madrasah (RDM): guru mengisi nilai Kurikulum Merdeka, wali kelas memantau kelengkapan upload nilai dan mencetak rapor.

## Peran pengguna

- **Admin** — mengatur semua data master: data guru, data siswa, data kelas, mata pelajaran, tahun ajaran/semester, dan menetapkan wali kelas.
- **Guru** — mengisi nilai per mata pelajaran yang diampu (menu mapel → dropdown kelas): bobot Sumatif/SAS, nilai Sumatif per TP (input manual atau upload Excel), nilai SAS, lalu **Kirim** (nilai terkunci; hanya admin yang bisa membuka kembali, dengan alasan).
- **Wali Kelas** — memantau guru/mapel yang belum upload nilai di kelasnya dan melihat rekap nilai semua mapel. **Cetak Rapor terkunci sampai semua mapel kelas itu sudah upload nilai.**

## Stack

| Bagian | Teknologi |
|---|---|
| Backend / API | **Laravel 13** di **PHP 8.5** (Laravel 13 mendukung PHP 8.3–8.5), API-only, Laravel Sanctum (token) |
| Database | PostgreSQL 17 |
| Frontend | Next.js (App Router) + TypeScript + Tailwind CSS, Node 24 |
| Editor teks | Quill.js — untuk Capaian Kompetensi & catatan (bukan tabel) |
| Lingkungan jalan | **Docker Compose** — satu perintah menjalankan backend, frontend, dan database |

Catatan versi: dokumen rancangan (PDF) ditulis dengan asumsi Laravel 12 / PHP 8.2; keputusan pemilik proyek 2026-12-01 memperbaruinya menjadi **Laravel 13 + PHP terbaru (8.5) + Docker**. Skema database, format API, dan aturan bisnis di PDF tidak berubah.

Semua API di bawah prefix `/api/v1`. Format respons mengikuti dokumen rancangan Bab 8: sukses `{ "data": ..., "meta": { ... } }`, error `{ "message": "...", "errors": { ... } }` (tanpa field `success`).

## Struktur repo

```
rapor-digital-smk/
  backend/     Laravel (dibuat pada Fase 0)
  frontend/    Next.js (dibuat pada Fase 0)
  docs/        dokumen rancangan & prompt per fase
  .devcontainer/  konfigurasi GitHub Codespaces
```

## Acuan utama

- `docs/rancangan-database-api.pdf` — **Rancangan Database & API Rapor Digital SMK** (17 tabel PostgreSQL, skema API, rumus nilai, roadmap 6 fase). File PDF ini diupload manual lewat web GitHub ke folder `docs/` — lihat `docs/README.md`.
- `docs/prompt-fase-0-1.md` — prompt siap tempel untuk agen AI per fase.
- Mockup tampilan (login + dashboard Admin/Guru/Wali Kelas) dibuat di Muse dan menjadi acuan layout frontend.

## Cara kerja di repo ini (Codespaces + Docker)

Repo ini dikembangkan langsung di GitHub lewat **GitHub Codespaces** (editor VS Code di browser + terminal Linux), supaya tidak perlu install PHP/Composer/Node/PostgreSQL di Windows. Semua layanan jalan lewat **Docker Compose**. Langkah lengkapnya ada di **PANDUAN-CODESPACES.md**.

Ringkasnya:

1. Buka repo → tombol **Code** → tab **Codespaces** → **Create codespace on main**.
2. Buat proyek Laravel 13 dan Next.js (perintah satu kali, ada di panduan).
3. Jalankan semua dengan satu perintah: `docker compose up --build` — backend di http://localhost:8000, frontend di http://localhost:3000, PostgreSQL di port 5432.
4. Kerjakan **Fase 0** (fondasi), berhenti dan cek hasilnya, baru lanjut **Fase 1** (migration 17 tabel, model, seeder, login Sanctum).

## Roadmap

1. **Fase 0 — SELESAI (kode sudah di repo ini).** Fondasi monorepo Laravel 13 + Next.js, konfigurasi PostgreSQL, Sanctum terpasang, CORS, endpoint `GET /api/v1/health`, format respons Bab 8 (`app/Support/ApiResponse.php`), halaman placeholder `/login` `/admin` `/guru` `/wali-kelas`. Teruji: `php artisan test` 3 lolos, `npm run build` sukses.
2. **Fase 1 — SELESAI (kode sudah di repo ini).** Migration semua tabel rancangan (dokumen menyebut 17 tabel inti; daftar namanya berisi 18 termasuk pengingat & audit_log — kedelapan belasnya dibuat), model & relasi, factory, DatabaseSeeder (admin dari .env ADMIN_PASSWORD + tahun ajaran 2026/2027 aktif) & DevSeeder (data contoh TKJ mockup), login Sanctum dengan konteks Tahun Ajaran + Semester, endpoint publik GET /konteks-login, middleware peran (multi-peran per akun). Teruji: migrate:fresh --seed di PostgreSQL asli, 13 tes lolos, login langsung terbukti (token + roles + konteks).
3. **CRUD Admin — SELESAI (kode sudah di repo ini).** Semua endpoint Bab 8.2 di bawah `/admin` (khusus peran admin): dashboard ringkasan konteks, monitoring semua kelas (turunan Bab 6.2 lewat `MonitoringService`), CRUD tahun ajaran (+aktifkan), jurusan, mapel, siswa, guru (sekaligus membuat akun login + peran guru; reset password), kelas (nama dihasilkan aplikasi; penetapan wali kelas sekaligus memberi peran wali_kelas; kelola anggota rombel), pengampu (reopen nilai terkirim dengan alasan wajib + audit_log; kirim pengingat). Teruji: 22 tes lolos termasuk alur lengkap CRUD Admin.
4. **Fase 2 Penilaian Guru — SELESAI (kode sudah di repo ini).** Semua endpoint guru Bab 8 di bawah `/guru` (peran guru; pengampu guru lain dijawab 404): kelas-anda terkelompok per mapel untuk sidebar, beranda kelas, bobot (persentase turunan, hitung ulang otomatis, 423 bila terkirim), CRUD TP dengan sanitasi Quill di server (`SanitasiHtml`: hanya p/br/strong/em/u/ol/ul/li, script dibuang beserta isinya), nilai Sumatif per TP & SAS simpan massal, halaman penilaian, capaian otomatis/manual/regenerasi lewat service `HitungNilaiRapor` (satu-satunya tempat rumus Bab 5), dan Kirim dengan daftar siswa belum lengkap (422) + audit_log. Teruji: 28 tes lolos dan alur langsung di PostgreSQL terbukti.
5. **Fase 3 Excel — SELESAI (kode sudah di repo ini).** Paket maatwebsite/excel 4 (PhpSpreadsheet) lewat pembungkus `app/Support/ExcelWorkbook.php`. Guru: unduh template Sumatif (satu kolom per TP) & SAS terisi siswa kelas + nilai yang sudah ada; unggah dengan pencocokan NISN — sel kosong tidak mengubah nilai, baris gagal tidak menggagalkan baris lain, laporan `{total_baris, berhasil, diperbarui, gagal[], ganda[]}`; export nilai lengkap (per TP + SAS + rerata + nilai rapor + capaian) dan rekap. Admin: template siswa, impor siswa (NISN yang sudah ada diperbarui, "Perempuan" diterima selain P), export siswa. Teruji: 35 tes lolos dan alur langsung di PostgreSQL terbukti (template terunduh, unggah 3/3 berhasil, rekap memuat nilai).
6. **Fase 4 Wali Kelas — SELESAI (kode sudah di repo ini).** Semua endpoint wali kelas Bab 8 di bawah `/wali-kelas` (peran wali_kelas; kelas bukan walian dijawab 404): kelas-saya, pantauan upload per pengampu (angka sama dengan monitoring admin), kirim pengingat, rekap nilai lintas mapel, catatan wali kelas (Quill tersanitasi) & kehadiran per siswa, pratinjau rapor JSON, dan cetak PDF per siswa maupun satu kelas (dompdf) — cetak DITOLAK 422 selama masih ada pengampu belum terkirim, sesuai aturan kunci Bab 6.3. Format lembar rapor mengikuti tata letak umum SMK; bila contoh resmi sekolah sudah ada, tinggal ganti view `resources/views/rapor*`. Teruji: 41 tes lolos termasuk kunci cetak dan PDF yang benar-benar terbit.
7. **Fase 5 Frontend — SELESAI (kode sudah di repo ini).** Semua halaman Next.js kini terhubung ke API: login beneran (dropdown Tahun Ajaran dari API, konteks tersimpan & dikirim sebagai header), pemilih peran untuk akun multi-peran, dan penjaga rute per peran. Admin: dashboard, monitoring, CRUD semua data master, penetapan wali kelas & anggota kelas, reset password, impor/export siswa, buka-kembali nilai terkirim + pengingat. Guru: sidebar mapel → kelas, tab Beranda/Bobot/TP (editor Quill)/Sumatif/SAS (termasuk unggah & export Excel)/Penilaian (capaian Quill, buat ulang, kirim & kunci). Wali Kelas: pantau upload + pengingat, rekap, catatan (Quill) & kehadiran, pratinjau rapor dan unduh PDF per siswa/satu kelas dengan kunci cetak. Terverifikasi: `npm run build` lolos (18 rute) dan uji asap terhadap backend+PostgreSQL (CORS, login, kelas-anda).
8. **Fase Penguat — SELESAI (sudah di repo ini).** `docs/PANDUAN-PENGGUNAAN.md` berisi panduan lengkap admin/guru/wali kelas (urutan penyiapan data, pengisian nilai, pantau & cetak rapor, pemecahan masalah) dan `scripts/backup-db.sh` + `scripts/restore-db.sh` untuk cadangan PostgreSQL lewat Docker (jadwalkan dengan cron bila perlu). Dengan ini seluruh roadmap rancangan selesai; pekerjaan berikutnya adalah penyesuaian dari pemakaian nyata (format rapor resmi sekolah, interval predikat final).

9. **Fase Pelengkap — SELESAI (sudah di repo ini).** Dari audit menyeluruh terhadap rancangan: ganti password sendiri (`PUT /auth/password`), profil & foto pengguna (`/profil`, Bab 8.1), kotak masuk pengingat untuk guru (`GET /guru/pengingat` + panel di beranda guru), navigasi mobile pada DashboardShell, halaman **Audit Log** admin (`GET /admin/audit-log` — riwayat kirim & buka-kembali nilai beserta alasannya), dan favicon aplikasi (`frontend/app/icon.svg`). Teruji: 47 tes backend lolos.

10. **Deploy produksi — SIAP DIJALANKAN.** Rencana akhir: **Railway** (2 Des 2026: Oracle dicoba lebih dulu sesuai pilihan, tetapi pendaftarannya dinilai terlalu sulit oleh pengguna, sehingga pindah ke Railway sesuai rencana cadangan — panduan: **docs/PANDUAN-DEPLOY-RAILWAY.md**). Berkas khusus Oracle dan prompt lama Antigravity sudah dihapus dari repo (2 Des 2026) agar bersih; masih tersimpan di riwayat commit bila suatu hari dibutuhkan. Berkas produksi: `docker-compose.prod.yml` (backend + frontend build produksi + Caddy HTTPS otomatis + PostgreSQL, semua `restart: unless-stopped`), `Caddyfile` (rapor.smkitalabror.we.id → frontend, api.smkitalabror.we.id → backend), `frontend/Dockerfile.prod` (build Next.js dengan `NEXT_PUBLIC_API_URL` produksi). Panduan langkah demi langkah: **docs/PANDUAN-DEPLOY-ORACLE.md** — daftar Oracle (home region Singapore, ARM 2 OCPU/12 GB), buka port, Docker, DNS A record di IDWebHost, sampai uji login.
