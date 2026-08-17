#!/bin/bash
set -euo pipefail

# Canlı WP yedeği — public_html KOPYALANIR (taşınmaz / silinmez).
# kosargrup.com document root değişmez.

STAMP="$(date +%Y%m%d-%H%M%S)"
DOMAIN_DIR=/home/admin/domains/kosargrup.com
WP_ROOT="${DOMAIN_DIR}/public_html"
BACKUP_ROOT=/home/admin/backups/wp-${STAMP}
WP_CONFIG="${WP_ROOT}/wp-config.php"

mkdir -p "$BACKUP_ROOT"

php -r '
$c = file_get_contents($argv[1]);
function def($c, $k) {
    if (!preg_match("/define\(\s*[\"\x27]".$k."[\"\x27]\s*,\s*[\"\x27]([^\"\x27]*)[\"\x27]/", $c, $m)) {
        fwrite(STDERR, "missing $k\n");
        exit(1);
    }
    echo $m[1], PHP_EOL;
}
def($c, "DB_NAME");
def($c, "DB_USER");
def($c, "DB_PASSWORD");
def($c, "DB_HOST");
' "$WP_CONFIG" > /tmp/wp-db-creds.txt
chmod 600 /tmp/wp-db-creds.txt

mapfile -t CREDS < /tmp/wp-db-creds.txt
DB_NAME="${CREDS[0]}"
DB_USER="${CREDS[1]}"
DB_PASS="${CREDS[2]}"
DB_HOST="${CREDS[3]}"
rm -f /tmp/wp-db-creds.txt

echo "DUMP_START ${DB_NAME}"
mysqldump --single-transaction --quick --routines --triggers \
  -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" \
  | gzip -1 > "${BACKUP_ROOT}/wordpress-${DB_NAME}.sql.gz"
echo "DUMP_OK $(du -sh "${BACKUP_ROOT}/wordpress-${DB_NAME}.sql.gz" | awk '{print $1}')"

echo "FILES_START"
rsync -a --delete \
  --exclude='wp-content/cache/' \
  --exclude='wp-content/uploads/wc-logs/' \
  "$WP_ROOT/" "${BACKUP_ROOT}/public_html/"
echo "FILES_OK $(du -sh "${BACKUP_ROOT}/public_html" | awk '{print $1}')"

chown -R admin:admin /home/admin/backups
echo "BACKUP_DONE ${BACKUP_ROOT}"
ls -lh "${BACKUP_ROOT}/wordpress-${DB_NAME}.sql.gz"
du -sh "${BACKUP_ROOT}"
