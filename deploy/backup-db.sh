#!/usr/bin/env bash
set -euo pipefail

# Backup harian MySQL SiGAP-PDP (retensi 7 hari)
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"
BACKUP_DIR="${PROJECT_DIR}/backups"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
BACKUP_FILE="${BACKUP_DIR}/sigap_pdp_${TIMESTAMP}.sql.gz"

mkdir -p "$BACKUP_DIR"

# Baca kredensial DB dari .env
set -a
# shellcheck disable=SC1091
source "${PROJECT_DIR}/.env"
set +a

docker compose -f "${PROJECT_DIR}/docker-compose.prod.yml" exec -T mysql \
    mysqldump --single-transaction --quick \
    -u"${DB_USERNAME:-sigap_user}" -p"${DB_PASSWORD}" "${DB_DATABASE:-sigap_pdp}" \
    | gzip > "$BACKUP_FILE"

# Hapus backup yang lebih lama dari 7 hari
find "$BACKUP_DIR" -type f -name "sigap_pdp_*.sql.gz" -mtime +7 -delete

echo "Backup created: ${BACKUP_FILE}"
