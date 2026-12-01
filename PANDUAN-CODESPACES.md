# Panduan Mulai — Codespaces + Docker

Seluruh proyek jalan dengan **Docker**: Laravel 13 (PHP 8.5), Next.js (Node 24), dan PostgreSQL 17 masing-masing di container-nya, diatur oleh `docker-compose.yml` di root repo. Tidak ada install PHP/Node/PostgreSQL manual — di laptop Windows maupun di Codespaces.

## 1. Buka Codespace

1. Buka repo ini di github.com.
2. Klik tombol hijau **Code** → tab **Codespaces** → **Create codespace on main**.
3. Tunggu sampai editor terbuka dan terminal siap (pertama kali bisa beberapa menit). Konfigurasi `.devcontainer/` menyiapkan PHP 8.5, Composer, Node 24, dan Docker di dalam Codespace.

## 2. Buat proyek Laravel 13 & Next.js (satu kali, Fase 0)

Folder `backend/` dan `frontend/` awalnya hanya berisi penanda + Dockerfile. Buat proyeknya memakai container sekali jalan (tidak perlu PHP/Node di mesin Codespace itu sendiri):

```
rm backend/.gitkeep frontend/.gitkeep

docker run --rm -v "$PWD":/work -w /work composer:latest \
  composer create-project laravel/laravel backend "^13.0"

docker run --rm -v "$PWD":/work -w /work node:24 \
  npx --yes create-next-app@latest frontend --typescript --tailwind --app --use-npm
```

Perintah pertama menghasilkan **Laravel 13** (otomatis memakai PHP terbaru yang didukungnya, 8.3–8.5). Setelah itu lanjutkan konfigurasi Fase 0 mengikuti `docs/prompt-fase-0-1.md`: `.env` PostgreSQL, Sanctum, CORS, format respons Bab 8, endpoint `GET /api/v1/health`, halaman placeholder frontend.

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

1. Fase 0 selesai → cek: `docker compose exec backend php artisan test` (atau `php artisan about`) dan `docker compose exec frontend npm run build` tanpa error.
2. Commit & push dari Codespace (panel Source Control).
3. Baru lanjut **Fase 1** dengan prompt berikutnya di `docs/prompt-fase-0-1.md`.

## Catatan

- Codespace gratis (kuota akun personal) tidur setelah ±30 menit tidak dipakai; pekerjaan tetap tersimpan selama codespace-nya tidak dihapus. Container Docker berhenti ikut tidur — nyalakan lagi dengan `docker compose up`.
- Jangan commit file `.env` — sudah dicegah `.gitignore`. Nilai di `docker-compose.yml` (password `rapor_secret` dsb.) hanya untuk pengembangan lokal/Codespace, bukan produksi.
