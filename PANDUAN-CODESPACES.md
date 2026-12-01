# Panduan Mulai — GitHub Codespaces

Codespaces = editor seperti VS Code yang berjalan di browser, dengan terminal Linux. PHP, Composer, Node, dan PostgreSQL disiapkan di sana, jadi laptop Windows tidak perlu diinstall apa-apa dan tidak ada urusan PATH.

## 1. Buka Codespace

1. Buka repo ini di github.com.
2. Klik tombol hijau **Code** → tab **Codespaces** → **Create codespace on main**.
3. Tunggu sampai editor terbuka dan terminal siap (pertama kali bisa beberapa menit).

## 2. Cek alat di terminal Codespace

Di terminal (menu Terminal → New Terminal), jalankan:

```
php -v
composer --version
node -v
npm -v
```

Semua harus menampilkan nomor versi (PHP >= 8.2). Konfigurasi `.devcontainer/devcontainer.json` di repo ini yang menyiapkannya.

## 3. Jalankan PostgreSQL (lewat Docker di dalam Codespace)

```
docker run --name rapor-db -e POSTGRES_PASSWORD=rapor_secret -e POSTGRES_DB=rapor_digital -p 5432:5432 -d postgres:16
```

Cek dengan `docker ps` — container `rapor-db` harus berstatus Up. Password dan nama database ini yang nanti ditulis di `backend/.env` (DB_DATABASE=rapor_digital, DB_USERNAME=postgres, DB_PASSWORD=rapor_secret). Ini hanya untuk pengembangan lokal di Codespace, bukan untuk produksi.

## 4. Upload dokumen rancangan (satu kali)

File `docs/rancangan-database-api.pdf` belum ada di repo (PDF tidak ikut ter-commit dari chat). Upload manual:

1. Di halaman repo, buka folder `docs/`.
2. **Add file → Upload files**, pilih PDF rancangan dari laptop.
3. Pastikan nama file-nya persis `rancangan-database-api.pdf`, lalu **Commit changes**.

## 5. Kerjakan Fase 0

Folder `backend/` dan `frontend/` saat ini hanya berisi file penanda `.gitkeep`. Hapus dulu penandanya, lalu buat proyeknya:

```
rm backend/.gitkeep frontend/.gitkeep
composer create-project laravel/laravel backend
npx create-next-app@latest frontend --typescript --tailwind --app --use-npm
```

Setelah itu ikuti **Prompt Fase 0** di `docs/prompt-fase-0-1.md` untuk konfigurasi PostgreSQL, Sanctum, CORS, format respons Bab 8, endpoint `GET /api/v1/health`, dan halaman placeholder frontend. Prompt itu bisa ditempel ke asisten AI di dalam editor (mis. Copilot Chat) atau dikerjakan manual langkah demi langkah.

**Berhenti setelah Fase 0.** Cek hasilnya:

```
cd backend && php artisan about && cd ..
cd frontend && npm run build && cd ..
```

Kalau keduanya tanpa error, commit & push dari Codespace (panel Source Control), lalu lanjut Fase 1 dengan prompt berikutnya di file yang sama.

## Catatan

- Codespace gratis (kuota akun personal) akan tidur setelah tidak dipakai ±30 menit; buka lagi dari tombol **Code → Codespaces** dan pekerjaanmu tetap ada selama codespace-nya tidak dihapus.
- Container PostgreSQL ikut berhenti saat codespace tidur; jalankan lagi dengan `docker start rapor-db`.
- Jangan commit file `.env` — sudah dicegah oleh `.gitignore`.
