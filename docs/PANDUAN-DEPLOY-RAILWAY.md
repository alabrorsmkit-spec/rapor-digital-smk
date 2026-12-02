# Panduan Deploy — Railway (Satu Layanan, Pola CBT)

Rapor Digital SMK dijalankan di **Railway** sebagai **satu layanan aplikasi**
(backend Laravel + frontend Next.js digabung dalam satu image, ditambah
PostgreSQL sebagai layanan database — persis pola aplikasi CBT AL-ABROR).

- Aplikasi + API satu domain: **https://rapor.smkitalabror.we.id**
  (API berada di jalur yang sama: `https://rapor.smkitalabror.we.id/api/v1`)
- Domain dikelola di **IDWebHost** (satu record CNAME)
- Biaya: paket Hobby $5/bulan + pemakaian sumber daya.

Di dalam image gabungan (Dockerfile di root repo), **Caddy** menjadi gerbang
depan: jalur `/api/*` dan `/storage/*` diteruskan ke Laravel
(127.0.0.1:8000), selebihnya ke Next.js (127.0.0.1:3000). Karena satu domain,
frontend memanggil API dengan alamat relatif `/api/v1` — tidak ada lagi
urusan CORS atau subdomain `api.` terpisah.

## Isi proyek Railway

| Layanan | Asal | Keterangan |
|---|---|---|
| `rapor` | GitHub repo ini, Root Directory `/` | Aplikasi gabungan (Dockerfile root) |
| `Postgres` | Database Railway | Database aplikasi |

## Variabel layanan `rapor`

| Nama | Nilai |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://rapor.smkitalabror.we.id` |
| `FRONTEND_URL` | `https://rapor.smkitalabror.we.id` |
| `ADMIN_PASSWORD` | kata sandi admin awal (ganti setelah login pertama) |
| `APP_KEY` | dibuat lewat Shell: `php artisan key:generate --show`, salin hasilnya |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | `${{Postgres.PGHOST}}` |
| `DB_PORT` | `${{Postgres.PGPORT}}` |
| `DB_DATABASE` | `${{Postgres.PGDATABASE}}` |
| `DB_USERNAME` | `${{Postgres.PGUSER}}` |
| `DB_PASSWORD` | `${{Postgres.PGPASSWORD}}` |

Pengaturan lain layanan `rapor`:

- **Volume**: mount path `/var/www/html/storage/app/public`
  (agar foto profil guru tidak hilang setiap deploy ulang).
- **Start Command**: kosongkan — Dockerfile sudah mengurusnya
  (`start.sh`: migrasi → storage:link → Laravel + Next.js + Caddy).
- Migrasi database berjalan otomatis setiap layanan menyala.

## Langkah ringkas

1. Buat proyek → **Deploy from GitHub repo** → repo ini. Ganti nama layanan
   menjadi `rapor`, Root Directory `/`.
2. Tambah **New → Database → PostgreSQL**.
3. Isi variabel di atas (kecuali `APP_KEY`), pasang volume, deploy.
4. Buka Shell layanan `rapor`: `php artisan key:generate --show` → isi
   `APP_KEY` → deploy ulang. Lalu sekali saja: `php artisan db:seed --force`.
5. Generate Domain sementara → uji `/api/v1/health` dan login admin.
6. **Custom Domain** `rapor.smkitalabror.we.id` → Railway memberi alamat
   CNAME → di IDWebHost (DNS Management) buat record **CNAME** host `rapor`
   ke alamat itu → Save Changes → tunggu propagasi, HTTPS otomatis aktif.

## Perawatan

- **Update**: push ke GitHub → Railway men-deploy ulang otomatis.
- **Backup**: layanan PostgreSQL → tab Backups; biasakan sebelum libur
  panjang.
- **Biaya**: pantau di menu Usage Railway.

## Pemecahan masalah

| Gejala | Periksa |
|---|---|
| Layanan gagal menyala | Deploy Logs; tersering: variabel `DB_*` belum dirujuk ke Postgres, atau `APP_KEY` belum terisi |
| Halaman tampil tapi API error | Buka `/api/v1/health` di domain yang sama; bila gagal, cek log Laravel dari Shell (`tail storage/logs/laravel.log`) |
| Foto profil hilang setelah deploy | Volume belum terpasang pada mount path yang benar |
| Domain tidak terbaca | CNAME di IDWebHost belum tersimpan/terpropagasi; pastikan tidak ada record A lama untuk host `rapor` |
