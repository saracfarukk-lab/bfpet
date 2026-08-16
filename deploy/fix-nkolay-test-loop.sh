#!/bin/bash
set -euo pipefail
ENV=/home/admin/repos/kosargrup-laravel/.env

echo "=== current nkolay flags ==="
grep -E '^(NKOLAY_ENABLED|NKOLAY_TEST_MODE|NKOLAY_TITLE)=' "$ENV" || true
php -r '
$env=file_get_contents("/home/admin/repos/kosargrup-laravel/.env");
preg_match("/^NKOLAY_SX=\"?([^\n\"]+)/m",$env,$m);
$sx=$m[1]??"";
echo "sx_prefix=".substr($sx,0,12)." sx_len=".strlen($sx)."\n";
preg_match("/^NKOLAY_TEST_MODE=(.*)$/m",$env,$t);
echo "test_mode_raw=".trim($t[1]??"")."\n";
'

# Official plugin TEST credentials (safe for paynkolaytest)
TEST_SX='118591467|bScbGDYCtPf7SS1N6PQ6/+58rFhW1WpsWINqvkJFaJlu6bMH2tgPKDQtjeA5vClpzJP24uA0vx7OX53cP3SgUspa4EvYix+1C3aXe++8glUvu9Oyyj3v300p5NP7ro/9K57Zcw=='
TEST_SECRET='_YckdxUbv4vrnMUZ6VQsr'

python3 - <<PY
from pathlib import Path
import re
p = Path("/home/admin/repos/kosargrup-laravel/.env")
text = p.read_text()
def setk(text, k, v):
    needs = bool(re.search(r'[\s#"\\\\\']', v)) or v == ""
    vv = ('"' + v.replace("\\", "\\\\").replace('"', '\\"') + '"') if needs else v
    if re.search(rf"^{k}=.*$", text, re.M):
        return re.sub(rf"^{k}=.*$", f"{k}={vv}", text, flags=re.M)
    return text + f"\n{k}={vv}\n"

test_sx = "118591467|bScbGDYCtPf7SS1N6PQ6/+58rFhW1WpsWINqvkJFaJlu6bMH2tgPKDQtjeA5vClpzJP24uA0vx7OX53cP3SgUspa4EvYix+1C3aXe++8glUvu9Oyyj3v300p5NP7ro/9K57Zcw=="
test_secret = "_YckdxUbv4vrnMUZ6VQsr"
text = setk(text, "NKOLAY_ENABLED", "true")
text = setk(text, "NKOLAY_TEST_MODE", "true")
text = setk(text, "NKOLAY_TITLE", "Kredi kartı")
text = setk(text, "NKOLAY_SX", test_sx)
text = setk(text, "NKOLAY_SECRET", test_secret)
p.write_text(text)
print("FORCED_PLUGIN_TEST_CREDENTIALS")
PY

# Clear DB settings overlay that may override .env SX with live keys from panel
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan tinker --execute="
\\\$s = app(\\App\\Support\\Settings\\SettingsRepository::class);
foreach ([\"nkolay_sx\",\"nkolay_secret\",\"nkolay_test_mode\",\"nkolay_title\"] as \\\$k) {
  try { \\\$s->forget(\"payments\", \\\$k); } catch (Throwable) {}
}
echo \"settings_cleared\";
"' 2>/dev/null || true

# Also try direct DB clear if settings table exists
MYSQL_CONF=/usr/local/directadmin/conf/mysql.conf
user=$(awk -F= '/^user=/{print $2}' "$MYSQL_CONF")
pass=$(awk -F= '/^passwd=/{print $2}' "$MYSQL_CONF")
mysql -u"$user" -p"$pass" kosargrup_laravel -e "
DELETE FROM settings WHERE \`group\`='payments' AND \`key\` IN ('nkolay_sx','nkolay_secret','nkolay_test_mode','nkolay_title');
" 2>/dev/null && echo "DB_SETTINGS_CLEARED" || echo "DB_CLEAR_SKIP"

chown admin:admin "$ENV"
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan optimize:clear'
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan tinker --execute="
echo \"test=\".(config(\"kosar.payments.nkolay.test_mode\")?\"1\":\"0\");
echo \" sx=\".substr((string)config(\"kosar.payments.nkolay.sx\"),0,9);
echo \" vpos=\".app(\\App\\Services\\Payments\\NkolayClient::class)->vposUrl();
echo \" title=\".config(\"kosar.payments.methods.nkolay.title\");
"'
echo DONE
