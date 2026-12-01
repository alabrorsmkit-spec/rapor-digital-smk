# Prompt Antigravity — Rapor Digital SMK (Fase 0 & 1)

Cara pakai: tempel **satu prompt** ke agen Antigravity, tunggu selesai, cek hasilnya (jalankan aplikasi + tesnya), baru tempel prompt berikutnya. Jangan menggabungkan keduanya.
Sebelum mulai, simpan dokumen rancangan sebagai `docs/rancangan-database-api.pdf` di folder proyek.

---

## Prompt Fase 0 — Fondasi Proyek

```
Baca dulu file docs/rancangan-database-api.pdf (terutama bab Arsitektur dan Roadmap) dan ikuti dokumen itu persis — jangan mengubah stack, nama tabel, atau aturan bisnisnya.

Buatkan fondasi proyek "Rapor Digital SMK" (SMK IT AL-ABROR) dengan struktur monorepo:
rapor-digital-smk/
  backend/    (Laravel 13, PHP 8.5)
  frontend/   (Next.js App Router + TypeScript + Tailwind CSS)
  docs/       (biarkan isinya apa adanya)
  README.md

Backend (Laravel 13, API-only):
- Versi & cara jalan: Laravel 13 dengan PHP 8.5 (PHP terbaru yang didukung Laravel 13 adalah 8.3–8.5). Semua layanan jalan lewat Docker Compose di root repo (docker-compose.yml, backend/Dockerfile, frontend/Dockerfile sudah tersedia) — jalankan perintah php/composer/npm lewat container (docker compose exec backend ... / docker compose exec frontend ...), jangan install PHP/Node/PostgreSQL manual. Catatan: PDF rancangan ditulis saat asumsi Laravel 12/PHP 8.2; keputusan pemilik proyek 2026-12-01 memperbarui versi menjadi Laravel 13 + PHP 8.5 + Docker — ikuti versi ini, aturan lain tetap persis PDF.
- Database PostgreSQL (atur .env.example dengan DB_CONNECTION=pgsql; JANGAN pakai MySQL/SQLite untuk konfigurasi utama).
- Install Laravel Sanctum untuk autentikasi token API.
- Semua API di bawah prefix /api/v1.
- Atur CORS agar frontend http://localhost:3000 bisa mengakses API.
- Buat format respons JSON seragam PERSIS seperti PDF Bab 8 (hal. 14) — sukses: { "data": ..., "meta": { ... } }, error: { "message": "...", "errors": { ... } }. JANGAN menambahkan field "success" (ini koreksi atas versi prompt sebelumnya yang sempat menulis format lain; PDF adalah satu-satunya acuan).
- Buat endpoint cek kesehatan: GET /api/v1/health yang mengembalikan status aplikasi dan status koneksi database.

Frontend (Next.js):
- Buat .env.local.example dengan NEXT_PUBLIC_API_URL=http://localhost:8000/api/v1.
- Buat halaman placeholder untuk rute: /login, /admin, /guru, /wali-kelas (belum ada fitur, hanya kerangka layout).
- Layout mengikuti mockup Rapor Digital SMK: sidebar hijau, topbar dengan nama pengguna dan peran. Halaman /login meniru mockup: panel branding kiri "Sistem Rapor Digital SMK yang Modern", form kanan berisi Username/NUPTK, password (tombol lihat password), dropdown Tahun Ajaran, dropdown Semester (Ganjil/Genap), tombol Login. Form belum perlu berfungsi penuh — cukup siap disambungkan ke API di fase berikutnya.

README.md: tulis cara menjalankan proyek (membuat database PostgreSQL, cp .env, php artisan migrate, php artisan serve, npm install, npm run dev) dan daftar URL lokalnya.

Batasan fase ini: JANGAN buat migration tabel rapor, JANGAN buat endpoint nilai/data master, JANGAN pakai Blade/Inertia untuk UI (semua UI di Next.js).

Di akhir, jalankan dan laporkan hasilnya: php artisan test (atau minimal php artisan about) di backend dan npm run build di frontend. Sebutkan file penting yang dibuat dan hasil perintahnya.
```

---

## Prompt Fase 1 — Migration, Model, Seeder & Login

```
Baca lagi docs/rancangan-database-api.pdf Bab Skema Database, lalu kerjakan Fase 1 di proyek ini (backend Laravel + PostgreSQL). Ikuti nama tabel, nama kolom, tipe data PostgreSQL, foreign key, unique constraint, index, dan enum PERSIS seperti di dokumen — kalau ada yang tidak jelas, tanya saya dulu, jangan mengarang.

1. Migration untuk SEMUA 17 tabel di dokumen, dengan urutan yang menghormati foreign key, dan down() yang bersih. Tabel pusatnya adalah guru_mapel_kelas: di tabel inilah jam mengajar, bobot Sumatif, bobot SAS, dan status kirim (draft/terkirim) disimpan.
2. Model Eloquent untuk semua tabel, lengkap dengan $fillable, $casts, dan relasi antar model (hasMany, belongsTo, belongsToMany bila ada).
3. Factory untuk guru, siswa, kelas, dan mapel.
4. Seeder:
   - DatabaseSeeder: satu akun admin awal (username: admin, password dari .env ADMIN_PASSWORD, jangan hardcode di kode), tahun ajaran 2026/2027 dengan semester Ganjil dan Genap.
   - DevSeeder (terpisah, hanya untuk lokal): jurusan TKJ, kelas X TKJ 1 / XI TKJ 1 / XII TKJ 1, beberapa guru, mapel, dan siswa contoh mengikuti data contoh di mockup.
5. Autentikasi Sanctum:
   - POST /api/v1/auth/login — body: username (boleh NUPTK untuk guru), password, tahun_ajaran_id, semester (Ganjil/Genap). Respons: token, data user, daftar peran user (satu akun BOLEH punya lebih dari satu peran, misal guru sekaligus wali kelas), dan konteks tahun ajaran + semester yang dipilih.
   - POST /api/v1/auth/logout dan GET /api/v1/auth/me (wajib token).
   - Middleware peran untuk admin, guru, wali_kelas.
6. Tes (Feature Test): migration:fresh --seed berhasil di PostgreSQL, login berhasil dengan akun hasil seeder, login gagal dengan password salah, dan /auth/me menolak request tanpa token.

Batasan fase ini: JANGAN buat endpoint data master (CRUD guru/siswa/kelas) dan JANGAN buat endpoint nilai (sumatif, SAS, rapor) — itu fase berikutnya. Fokus hanya: skema database benar, seeder jalan, login jalan.

Di akhir, jalankan php artisan migrate:fresh --seed dan php artisan test, lalu laporkan: daftar migration yang dibuat, hasil seeder, dan hasil tesnya.
```

---

## Klarifikasi untuk agen (jawaban atas 3 pertanyaan agen, 2026-12-01)

Tempel teks berikut ke agen Antigravity setelah PATH PowerShell diperbaiki dan Antigravity di-restart:

```
Terima kasih, ini jawaban atas 3 klarifikasimu:

1. Lokasi root proyek: buat di dalam subfolder rapor-digital-smk/ — jadi strukturnya E-Raport/rapor-digital-smk/backend, E-Raport/rapor-digital-smk/frontend, E-Raport/rapor-digital-smk/docs, dan README.md di dalam rapor-digital-smk/. Folder E-Raport/ adalah folder induk/arsip, bukan root proyek. File PDF rancangan saya simpan manual ke rapor-digital-smk/docs/rancangan-database-api.pdf.

2. Format JSON respons: ikuti PERSIS PDF Bab 8 (hal. 14) — sukses { "data": ..., "meta": { ... } }, error { "message": "...", "errors": { ... } }, TANPA field "success". Bagian di Prompt Fase 0 yang menulis format lain adalah kekeliruan prompt saya dan sudah saya koreksi — PDF adalah satu-satunya acuan untuk seluruh proyek.

3. Urutan kerja: BENAR — kerjakan Fase 0 dulu, lalu BERHENTI dan laporkan hasilnya (termasuk hasil php artisan test/about dan npm run build). Jangan lanjut ke Fase 1 sebelum saya cek dan menyetujui hasil Fase 0.

Sebelum mulai, verifikasi dulu environment dari terminal: powershell bisa dipanggil, php -v (target 8.5; Laravel 13 mendukung PHP 8.3–8.5), composer --version, node -v, npm -v, dan psql --version. Kalau ada yang masih gagal, berhenti dan laporkan yang mana — jangan memaksakan inisialisasi proyek.
```

## Catatan pemakaian

- Setelah Fase 1 selesai, cek manual: `php artisan migrate:fresh --seed` tanpa error, login admin dari frontend/Postman berhasil, dan struktur tabel di PostgreSQL sesuai Bab Skema Database di dokumen rancangan.
- Fase berikutnya (data master admin) dibuatkan prompt terpisah — satu fase satu prompt.
