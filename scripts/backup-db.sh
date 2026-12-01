#!/usr/bin/env bash
# Cadangan database PostgreSQL Rapor Digital SMK (lewat Docker Compose).
# Hasil: backups/rapor-YYYYMMDD-HHMMSS.sql — simpan salinannya di luar server.
set -euo pipefail
cd "$(dirname "$0")/.."

mkdir -p backups
BERKAS="backups/rapor-$(date +%Y%m%d-%H%M%S).sql"

echo "Membuat cadangan ke $BERKAS ..."
docker compose exec -T db sh -c 'PGPASSWORD="$POSTGRES_PASSWORD" pg_dump -h 127.0.0.1 -U postgres -d rapor_digital' > "$BERKAS"
echo "Selesai: $BERKAS ($(du -h "$BERKAS" | cut -f1))"

# Simpan 14 cadangan terakhir saja.
ls -1t backups/rapor-*.sql 2>/dev/null | tail -n +15 | xargs -r rm -f
