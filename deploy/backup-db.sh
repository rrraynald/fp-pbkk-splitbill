#!/usr/bin/env bash
# Backup database SplitBill ke backups/*.sql.gz (simpan 14 berkas terakhir).
# Jalankan dari mana saja di VM:  ./deploy/backup-db.sh
# Otomatis tiap hari pukul 02.00:  crontab -e  lalu tambahkan baris
#   0 2 * * * /home/USER/fp-pbkk-splitbill/deploy/backup-db.sh >> /home/USER/fp-pbkk-splitbill/backups/backup.log 2>&1
# Pulihkan:  gunzip -c backups/NAMA.sql.gz | docker compose exec -T db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"'
set -euo pipefail

cd "$(dirname "$0")/.."
mkdir -p backups
file="backups/splitbill-$(date +%F-%H%M).sql.gz"

docker compose exec -T db sh -c 'mysqldump -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" --single-transaction --no-tablespaces "$MYSQL_DATABASE"' | gzip > "$file"

# Berkas kosong berarti dump gagal.
if [ ! -s "$file" ]; then
    rm -f "$file"
    echo "Backup gagal." >&2
    exit 1
fi

ls -1t backups/splitbill-*.sql.gz | tail -n +15 | xargs -r rm --
echo "Backup tersimpan: $file"
