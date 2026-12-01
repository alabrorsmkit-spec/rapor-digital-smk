# Panduan Mulai — Codespaces + Docker

Seluruh proyek jalan dengan **Docker**: Laravel 13 (PHP 8.5), Next.js (Node 24), dan PostgreSQL 17 masing-masing di container-nya, diatur oleh `docker-compose.yml` di root repo. Tidak ada install PHP/Node/PostgreSQL manual — di laptop Windows maupun di Codespaces.

## 1. Buka Codespace

1. Buka repo ini di github.com.
2. Klik tombol hijau **Code** → tab **Codespaces** → **Create codespace on main**.
3. Tunggu sampai editor terbuka dan terminal siap (pertama kali bisa beberapa menit). Konfigurasi `.devcontainer/` menyiapkan PHP 8.5, Composer, Node 24, dan Docker di dalam Codespace.

## 2. Status proyek — Fase 0 sudah dibuat

Proyek Laravel 13 dan Next.js **sudah dibuat dan ada di repo ini** (backend/ dan frontend/), lengkap dengan Sanctum, konfigurasi PostgreSQL, CORS, endpoint `GET /api/v1/health`, format respons Bab 8, dan halaman placeholder `/login`, `/admin`, `/guru`, `/wali-kelas`. Tidak perlu menjalankan `create-project` lagi.

Persiapan satu kali sebelum pertama kali menjalankan:

```
cp backend/.env.example backend/.env
```

Lalu jalankan Docker (langkah 3) dan buat kunci aplikasi + tabel awal lewat container:

```
docker compose exec backend php artisan key:generate
docker compose exec backend php artisan migrate
```

Catatan: `docs/prompt-fase-0-1.md` tetap disimpan sebagai acuan isi Fase 0 dan prompt Fase 1.

## 3. Jalankan semua dengan Docker

```
docker compose up --build
```

- Backend (Laravel): http://localhost:8000 — cek `http://localhost:8000/api/v1/health`
- Frontend (Next.js): http://localhost:3000
- PostgreSQL: localhost:5432 (database `rapor_digital`, user `postgres`, password `rapor_secret` — hanya untuk pengembangan)

Di Codespaces, port 3000/8000/5432 diteruskan otomatis; klik notifikasi port atau tab **Ports** untuk membuka tampilannya.

Berhenti: `Ctrl+C`, lalu `docker compose down`. Data database tersimpan di volume Docker `db-data`, tidak hilang saat container berhenti.

Perintah Artisan/Composer/npm dijalankan lewat container, contoh:

```
docker compose exec backend php artisan migrate
docker compose exec backend php artisan test
docker compose exec frontend npm run build
```

## 4. Upload dokumen rancangan (satu kali)

File `docs/rancangan-database-api.pdf` belum ada di repo. Upload manual: buka folder `docs/` di web GitHub → **Add file → Upload files** → pastikan nama file persis `rancangan-database-api.pdf` → **Commit changes**.

## 5. Urutan kerja

1. Cek Fase 0: `docker compose exec backend php artisan test` dan `docker compose exec frontend npm run build` harus tanpa error (keduanya sudah lolos uji sebelum kode ini di-commit).
2. **Fase 1 sudah selesai** (migration semua tabel, model, seeder, login Sanctum — cek dengan `docker compose exec backend php artisan test`). Untuk data contoh lokal, jalankan juga `docker compose exec backend php artisan db:seed --class=DevSeeder`. CRUD data master admin juga sudah selesai (endpoint `/admin/*`, khusus peran admin). Fase 2 Penilaian Guru juga sudah selesai (endpoint `/guru/*`, khusus peran guru). Fase 3 Excel juga sudah selesai (template/upload/export guru + impor/export siswa admin). Fase 4 Wali Kelas dan Fase 5 Frontend juga sudah selesai — aplikasi kini utuh: API lengkap (Bab 8) dan semua halaman terhubung (login, admin, guru, wali kelas). Sisa hanya penguat opsional (panduan penggunaan, cadangan data).

## Catatan

- Codespace gratis (kuota akun personal) tidur setelah ±30 menit tidak dipakai; pekerjaan tetap tersimpan selama codespace-nya tidak dihapus. Container Docker berhenti ikut tidur — nyalakan lagi dengan `docker compose up`.
- Jangan commit file `.env` — sudah dicegah `.gitignore`. Nilai di `docker-compose.yml` (password `rapor_secret` dsb.) hanya untuk pengembangan lokal/Codespace, bukan produksi.
