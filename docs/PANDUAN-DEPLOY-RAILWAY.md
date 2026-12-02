# Panduan Deploy — Railway (Jalur Utama)

Menjalankan Rapor Digital SMK di **Railway** (akun yang sama dengan aplikasi
CBT AL-ABROR), memakai domain sekolah sendiri:

- Aplikasi: **https://rapor.smkitalabror.we.id**
- API: **https://api.smkitalabror.we.id**
- Domain dikelola di **IDWebHost** (DNS diarahkan ke Railway dengan CNAME)
- Biaya: paket Hobby $5/bulan + pemakaian; total riil aplikasi sekecil ini
  biasanya **$9–15/bulan**. Tidak ada pendaftaran baru dan tidak perlu kartu
  untuk memulai masa uji coba.

Satu proyek Railway berisi 3 layanan dari repo GitHub yang sama:
**PostgreSQL**, **backend** (folder `backend/`), **frontend** (folder
`frontend/`). Setiap ada push ke GitHub, Railway men-deploy ulang otomatis.

---

## Langkah 1 — Buat proyek dari GitHub

1. Masuk ke **railway.com** dengan akun yang dipakai aplikasi CBT.
2. **New Project** → **Deploy from GitHub repo** → pilih
   **rapor-digital-smk**. Layanan pertama yang dibuat adalah frontend —
   tidak apa, kita atur setelahnya. Ganti namanya menjadi `frontend`.
3. Di proyek yang sama: **New** → **GitHub Repo** → repo yang sama lagi →
   layanan kedua, ganti namanya menjadi `backend`.
4. **New** → **Database** → **PostgreSQL**. Layanan database selesai dibuat.

## Langkah 2 — Atur layanan backend

Klik layanan **backend** → tab **Settings**:

- **Root Directory**: `/backend`
- **Start Command**:
  ```
  composer install --no-dev --optimize-autoloader --no-interaction && php artisan migrate --force && (php artisan storage:link || true) && php artisan serve --host=0.0.0.0 --port=$PORT
  ```
- **Volumes** (agar foto profil guru tidak hilang setiap deploy):
  tambah volume dengan Mount Path `/var/www/html/storage/app/public`.

Lalu tab **Variables**, tambahkan:

| Nama | Nilai |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://api.smkitalabror.we.id` |
| `FRONTEND_URL` | `https://rapor.smkitalabror.we.id` |
| `ADMIN_PASSWORD` | kata sandi admin yang kuat (Anda yang menentukan) |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | `${{Postgres.PGHOST}}` |
| `DB_PORT` | `${{Postgres.PGPORT}}` |
| `DB_DATABASE` | `${{Postgres.PGDATABASE}}` |
| `DB_USERNAME` | `${{Postgres.PGUSER}}` |
| `DB_PASSWORD` | `${{Postgres.PGPASSWORD}}` |

Terakhir, `APP_KEY`: setelah deploy pertama berjalan, buka layanan backend →
menu **Shell**, jalankan:

```bash
php artisan key:generate --show
```

Salin hasilnya (diawali `base64:`) ke Variables sebagai `APP_KEY`, lalu
biarkan Railway men-deploy ulang.

Isi data awal — **sekali saja**, dari Shell yang sama:

```bash
php artisan db:seed --force
```

## Langkah 3 — Atur layanan frontend

Klik layanan **frontend** → tab **Settings**:

- **Root Directory**: `/frontend`

Tab **Variables**:

| Nama | Nilai |
|---|---|
| `RAILWAY_DOCKERFILE_PATH` | `Dockerfile.prod` |
| `NEXT_PUBLIC_API_URL` | `https://api.smkitalabror.we.id/api/v1` |

`RAILWAY_DOCKERFILE_PATH` membuat Railway memakai `frontend/Dockerfile.prod`
(build produksi Next.js), dan alamat API ditanam saat build — jadi variabel
ini harus terisi **sebelum** deploy frontend yang berhasil.

## Langkah 4 — Tempel domain (Railway → IDWebHost)

Di Railway, untuk masing-masing layanan:

- frontend → **Settings** → **Networking** → **Custom Domain** →
  `rapor.smkitalabror.we.id`
- backend → **Settings** → **Networking** → **Custom Domain** →
  `api.smkitalabror.we.id`

Railway menampilkan **alamat tujuan CNAME** untuk tiap domain. Salin, lalu di
**Member Area IDWebHost** → Domain → `smkitalabror.we.id` → **DNS
Management** → **Add New Record**, buat dua record **CNAME**:

| Host Name | Address |
|---|---|
| `rapor` | alamat CNAME dari layanan frontend |
| `api` | alamat CNAME dari layanan backend |

**Save Changes**, tunggu propagasi (beberapa menit–beberapa jam). Railway
mengaktifkan HTTPS otomatis setelah DNS terbaca. Paket Hobby mengizinkan 2
domain khusus — tepat untuk kebutuhan kita.

## Langkah 5 — Uji

1. Buka **https://api.smkitalabror.we.id/api/v1/health** → harus menjawab
   status sehat.
2. Buka **https://rapor.smkitalabror.we.id** → halaman login tampil.
3. Masuk sebagai admin (`admin` + `ADMIN_PASSWORD` dari Langkah 2), lalu uji
   menu **Profil** → ganti kata sandi dan unggah foto (memastikan volume
   bekerja).

## Perawatan

- **Update aplikasi**: cukup push ke GitHub — Railway men-deploy ulang
  kedua layanan otomatis. Migrasi database ikut berjalan dari Start Command
  backend.
- **Backup database**: Railway → layanan PostgreSQL → tab **Backups**
  (jadwalkan), atau sesekali ekspor dari tab Data. Biasakan sebelum libur
  panjang.
- **Memantau biaya**: Railway → Usage. Bila pemakaian membengkak, layanan
  yang paling banyak memakai memori biasanya database — periksa di sana.

## Pemecahan masalah

| Gejala | Periksa |
|---|---|
| Backend gagal start | Tab Deployments → View Logs; penyebab tersering: variabel `DB_*` belum dirujuk ke layanan Postgres, atau `APP_KEY` belum terisi |
| Frontend tampil tapi login berputar/gagal | `NEXT_PUBLIC_API_URL` salah atau domain `api.` belum terpropagasi; cek Langkah 5.1 |
| Foto profil hilang setelah deploy | Volume belum terpasang di mount path yang benar (Langkah 2) |
| Domain tidak terbaca Railway | Record CNAME di IDWebHost belum tersimpan/terpropagasi; pastikan tidak ada record A lama untuk host `rapor`/`api` yang bentrok |
