#!/usr/bin/env bash
# Pulihkan database dari berkas cadangan. MENIMPA database saat ini.
# Pakai: ./scripts/restore-db.sh backups/rapor-YYYYMMDD-HHMMSS.sql
set -euo pipefail
cd "$(dirname "$0")/.."

BERKAS="${1:?Pakai: ./scripts/restore-db.sh <berkas-cadangan.sql>}"
[ -f "$BERKAS" ] || { echo "Berkas tidak ditemukan: $BERKAS"; exit 1; }

read -r -p "Pemulihan akan MENIMPA database saat ini dengan isi $BERKAS. Lanjutkan? (ketik ya) " JAWAB
[ "$JAWAB" = "ya" ] || { echo "Dibatalkan."; exit 0; }

echo "Memulihkan dari $BERKAS ..."
docker compose exec -T db sh -c 'PGPASSWORD="$POSTGRES_PASSWORD" psql -h 127.0.0.1 -U postgres -d rapor_digital' < "$BERKAS"
echo "Pemulihan selesai. Jalankan ulang backend bila perlu: docker compose restart backend"
