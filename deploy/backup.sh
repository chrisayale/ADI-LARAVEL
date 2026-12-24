#!/usr/bin/env bash
# Saves the database and the uploaded files in deploy/backups. Keeps 14 days.
set -euo pipefail
cd "$(dirname "$0")"
umask 077
mkdir -p backups
stamp=$(date +%Y%m%d-%H%M%S)

# Written under a temporary name: an interrupted backup never looks complete.
docker compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc' > "backups/.db.tmp"
docker compose exec -T app tar -C /var/www/storage/app -czf - . > "backups/.files.tmp"
[ -s backups/.db.tmp ] && [ -s backups/.files.tmp ]
mv backups/.db.tmp "backups/db-$stamp.dump"
mv backups/.files.tmp "backups/files-$stamp.tar.gz"

find backups -maxdepth 1 -type f \( -name 'db-*.dump' -o -name 'files-*.tar.gz' \) -mtime +14 -delete
echo "Sauvegarde : deploy/backups/db-$stamp.dump et files-$stamp.tar.gz"
