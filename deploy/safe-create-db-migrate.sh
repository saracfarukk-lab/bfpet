#!/bin/bash
set -euo pipefail

# Create empty Laravel DB + user (does NOT touch WP DB or public_html)
MYSQL_CONF=/usr/local/directadmin/conf/mysql.conf
user=$(awk -F= '/^user=/{print $2}' "$MYSQL_CONF")
pass=$(awk -F= '/^passwd=/{print $2}' "$MYSQL_CONF")

DB_NAME="kosargrup_laravel"
DB_USER="kosargrup_lrv"
# Random password for Laravel-only DB user
DB_PASS=$(openssl rand -base64 24 | tr -d '/+=' | head -c 24)

mysql -u"$user" -p"$pass" <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL

ENV=/home/admin/repos/kosargrup-laravel/.env
# Update DB_* in .env without printing password
python3 - <<PY
from pathlib import Path
p = Path("$ENV")
text = p.read_text()
repls = {
  "DB_DATABASE": "$DB_NAME",
  "DB_USERNAME": "$DB_USER",
  "DB_PASSWORD": "$DB_PASS",
  "DB_HOST": "127.0.0.1",
}
for k,v in repls.items():
  import re
  if re.search(rf"^{k}=.*$", text, re.M):
    text = re.sub(rf"^{k}=.*$", f"{k}={v}", text, flags=re.M)
  else:
    text += f"\n{k}={v}\n"
p.write_text(text)
print("ENV_DB_UPDATED")
PY

chown admin:admin "$ENV"
cd /home/admin/repos/kosargrup-laravel
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan migrate --force --no-interaction'
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan kosar:sync-permissions --no-interaction' 2>/dev/null || \
  su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan kosar:sync-permissions' || true
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan storage:link --no-interaction' || true

# Confirm WP DB still exists and live root still WP
mysql -u"$user" -p"$pass" -N -e "SHOW DATABASES LIKE 'admin_%';" | head -10
test -f /home/admin/domains/kosargrup.com/public_html/wp-config.php && echo WP_STILL_LIVE
echo "DB_AND_MIGRATE_DONE"
# Do not echo DB_PASS
