#!/bin/bash
set -euo pipefail

# Staging data import — does NOT modify WP files or flip public_html
WP_ROOT=/home/admin/domains/kosargrup.com/public_html
LARAVEL=/home/admin/repos/kosargrup-laravel
ENV_FILE="${LARAVEL}/.env"

echo "=== 1) rsync uploads (WP → Laravel public, read-only source) ==="
mkdir -p "${LARAVEL}/public/wp-content/uploads"
rsync -a --info=stats2 "${WP_ROOT}/wp-content/uploads/" "${LARAVEL}/public/wp-content/uploads/"
chown -R admin:admin "${LARAVEL}/public/wp-content"
du -sh "${LARAVEL}/public/wp-content/uploads"

echo "=== 2) Wire LEGACY_GRUP_* + KOSAR_SOURCE_GRUP_PATH in .env ==="
python3 - <<'PY'
from pathlib import Path
import re

wp = Path("/home/admin/domains/kosargrup.com/public_html/wp-config.php").read_text(errors="ignore")

def wp_define(key):
    m = re.search(r"define\(\s*['\"]"+re.escape(key)+r"['\"]\s*,\s*['\"]([^'\"]*)['\"]", wp)
    if not m:
        raise SystemExit(f"missing {key}")
    return m.group(1)

db_name = wp_define("DB_NAME")
db_user = wp_define("DB_USER")
db_pass = wp_define("DB_PASSWORD")
db_host = wp_define("DB_HOST")
pref = re.search(r"\$table_prefix\s*=\s*['\"]([^'\"]*)['\"]", wp)
prefix = pref.group(1) if pref else "wp_"

env_path = Path("/home/admin/repos/kosargrup-laravel/.env")
text = env_path.read_text()

def setk(text, k, v):
    # escape nothing special for .env values that may contain # — quote if needed
    if re.search(r'[\s#"\'\\]', v) or v == "":
        # use double quotes and escape
        vv = '"' + v.replace('\\', '\\\\').replace('"', '\\"') + '"'
    else:
        vv = v
    if re.search(rf"^{k}=.*$", text, re.M):
        return re.sub(rf"^{k}=.*$", f"{k}={vv}", text, flags=re.M)
    return text + f"\n{k}={vv}\n"

pairs = {
    "LEGACY_GRUP_DB_HOST": "127.0.0.1" if db_host in ("localhost", "127.0.0.1") else db_host,
    "LEGACY_GRUP_DB_PORT": "3306",
    "LEGACY_GRUP_DB_DATABASE": db_name,
    "LEGACY_GRUP_DB_USERNAME": db_user,
    "LEGACY_GRUP_DB_PASSWORD": db_pass,
    "LEGACY_GRUP_DB_PREFIX": prefix,
    "KOSAR_SOURCE_GRUP_PATH": "/home/admin/domains/kosargrup.com/public_html",
    # keep staging URL
    "APP_URL": "https://laravel.kosargrup.com",
    "KOSAR_CANONICAL_HOST": "https://laravel.kosargrup.com",
}
for k, v in pairs.items():
    text = setk(text, k, v)
# ensure live flags stay off
for k in ["KOSAR_ALLOW_LIVE_WRITES","KOSAR_ALLOW_PAYMENT_LIVE","KOSAR_ALLOW_MARKETPLACE_LIVE","KOSAR_ALLOW_COMMON_PANEL_LIVE","KOSAR_ALLOW_NOTIFICATIONS_LIVE","KOSAR_ALLOW_SHIPPING_LIVE"]:
    text = setk(text, k, "false")

env_path.write_text(text)
print("ENV_LEGACY_WIRED")
print(f"LEGACY_DB={db_name} USER={db_user} PREFIX={prefix}")
PY
chown admin:admin "$ENV_FILE"

echo "=== 3) Clear config + dry-run import ==="
su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan config:clear"
su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan kosar:import-wordpress --dry-run" || true

echo "=== 4) Real import ==="
su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan kosar:import-wordpress"

echo "=== 5) Media sync (local source path) ==="
su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan kosar:sync-legacy-media"

echo "=== 6) SEO rules ==="
su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan kosar:sync-seo-rules" || true

echo "=== 7) Counts ==="
su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan tinker --execute=\"
echo 'products='.\\App\\Models\\Product::query()->count();
echo ' pages='.\\App\\Models\\Page::query()->count();
echo ' posts='.(\\App\\Models\\Post::query()->count() ?? 'n/a');
echo ' redirects='.(\\App\\Models\\SeoRedirect::query()->count() ?? 'n/a');
\"" 2>&1 || su -s /bin/bash admin -c "cd ${LARAVEL} && php artisan tinker --execute=\"echo \\App\\Models\\Product::count().' '.\\App\\Models\\Page::count();\""

echo "=== 8) WP still live ==="
test -f "${WP_ROOT}/wp-config.php" && echo WP_STILL_LIVE
echo "IMPORT_DONE"
