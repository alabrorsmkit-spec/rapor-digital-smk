#!/bin/sh
# Jalankan Laravel + Next.js, lalu Caddy di depan (proses utama kontainer).
set -e
cd /var/www/html
# Direktori runtime Laravel tidak semuanya ikut di repo (views/sessions
# pernah hilang) — buat di sini agar Blade & session tidak gagal.
mkdir -p storage/framework/views storage/framework/cache/data storage/framework/sessions storage/logs bootstrap/cache
php artisan migrate --force
php artisan storage:link || true
php artisan serve --host=127.0.0.1 --port=8000 &
cd /app
npm run start -- --hostname 127.0.0.1 --port 3000 &
exec caddy run --config /etc/caddy/Caddyfile --adapter caddyfile
