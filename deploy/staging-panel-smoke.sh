#!/bin/bash
# Staging panel smoke: login + GET every Navigation sidebar URL.
# Usage (on server): bash /tmp/staging-panel-smoke.sh
# Or from laptop via scp + ssh.
set -euo pipefail

LARAVEL="${LARAVEL:-/home/admin/repos/kosargrup-laravel}"
BASE="${BASE:-https://laravel.kosargrup.com}"
COOKIE="${COOKIE:-/tmp/stg_panel_cookies.txt}"
REPORT="${REPORT:-/tmp/stg_panel_smoke_report.txt}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@kosargrup.com}"
ADMIN_PASS="${ADMIN_PASS:-KosarStaging!2026}"

rm -f "$COOKIE" "$REPORT"
exec > >(tee "$REPORT") 2>&1

echo "=== panel smoke $(date -u +%Y-%m-%dT%H:%M:%SZ) ==="
echo "BASE=$BASE LARAVEL=$LARAVEL"

echo "=== env flags (redacted) ==="
grep -E '^(PAYTR_|KOSAR_PAYTR_|KOSAR_ALLOW_|NKOLAY_|MAIL_|APP_)' "$LARAVEL/.env" 2>/dev/null \
  | sed -E 's/(KEY|SALT|PASSWORD|SECRET|TOKEN)=.*/\1=***/' || true

echo "=== cutover-check ==="
su -s /bin/bash admin -c "cd $LARAVEL && php artisan kosar:cutover-check" || echo "CUTOVER_CHECK_EXIT=$?"

echo "=== doctor ==="
su -s /bin/bash admin -c "cd $LARAVEL && php artisan kosar:doctor" || echo "DOCTOR_EXIT=$?"

echo "=== panel login ==="
curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/login.html -w "LOGIN_GET:%{http_code}\n" "$BASE/yonetim/giris"
TOKEN=$(php -r '
$html=file_get_contents("/tmp/login.html");
if (preg_match("/name=\"_token\"\s+value=\"([^\"]+)\"/", $html, $m)) echo $m[1];
elseif (preg_match("/csrf-token\"\s+content=\"([^\"]+)\"/", $html, $m)) echo $m[1];
')
echo "TOKEN_LEN=${#TOKEN}"
if [ -z "$TOKEN" ]; then
  echo "LOGIN_FAIL: no csrf token"
  exit 1
fi

curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/login_post.html -w "LOGIN_POST:%{http_code}\n" \
  -X POST "$BASE/yonetim/giris" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  --data-urlencode "_token=${TOKEN}" \
  --data-urlencode "email=${ADMIN_EMAIL}" \
  --data-urlencode "password=${ADMIN_PASS}" \
  -e "$BASE/yonetim/giris" \
  -L --max-redirs 5

# Confirm session (dashboard should not redirect to login)
dash=$(curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/dash.html -w "%{http_code}" -L --max-redirs 5 "$BASE/yonetim/")
echo "DASHBOARD:$dash"
if grep -q 'yonetim/giris' /tmp/dash.html && ! grep -qi 'Özet\|Dashboard\|Sipariş\|Ürün' /tmp/dash.html; then
  echo "LOGIN_FAIL: still on login after POST"
  exit 1
fi

echo "=== resolve Navigation URLs via artisan ==="
URL_LIST=/tmp/panel_nav_urls.txt
su -s /bin/bash admin -c "cd $LARAVEL && php -r '
require \"vendor/autoload.php\";
\$app = require \"bootstrap/app.php\";
\$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
\$nav = new App\\Support\\Admin\\Navigation();
\$lines = [];
foreach (\$nav->all() as \$group => \$items) {
  foreach (\$items as \$item) {
    \$ready = \$item->isReady() ? \"1\" : \"0\";
    \$url = \$item->url() ?? \"\";
    \$lines[] = \$group.\"\t\".\$item->label.\"\t\".(\$item->routeName ?? \"null\").\"\t\".\$ready.\"\t\".\$url;
  }
}
echo implode(\"\\n\", \$lines), \"\\n\";
'" > "$URL_LIST"

echo "NAV_ITEMS=$(wc -l < "$URL_LIST")"

ok=0
fail=0
skip=0
declare -a FAIL_ROWS=()

echo "=== GET every nav URL ==="
while IFS=$'\t' read -r group label route ready url; do
  [ -z "${group:-}" ] && continue
  if [ "$ready" != "1" ] || [ -z "$url" ]; then
    echo "SKIP  [$group] $label route=$route ready=$ready"
    skip=$((skip + 1))
    continue
  fi

  # Prefer path-only request against BASE (absolute URLs may point to wrong host in config)
  path=$(php -r 'echo parse_url($argv[1], PHP_URL_PATH) ?: "/";' "$url")
  query=$(php -r 'echo parse_url($argv[1], PHP_URL_QUERY) ?: "";' "$url")
  target="$BASE$path"
  if [ -n "$query" ]; then
    target="$target?$query"
  fi

  code=$(curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/panel_page.html -w "%{http_code}" \
    -L --max-redirs 5 "$target" || echo ERR)
  title=$(grep -oE '<title>[^<]+</title>' /tmp/panel_page.html 2>/dev/null | head -1 | sed 's/<[^>]*>//g' || true)
  body_hint=""
  if grep -qi 'whoops\|server error\|exception\|SQLSTATE' /tmp/panel_page.html 2>/dev/null; then
    body_hint=" ERR_BODY"
  fi
  if grep -q 'yonetim/giris' /tmp/panel_page.html && grep -qi 'şifre\|password\|Giriş' /tmp/panel_page.html; then
    body_hint="${body_hint} LOGIN_REDIRECT"
  fi

  status="OK"
  if [ "$code" != "200" ] || [ -n "$body_hint" ]; then
    status="FAIL"
    fail=$((fail + 1))
    FAIL_ROWS+=("$code $path | $group | $label | $route$body_hint")
  else
    ok=$((ok + 1))
  fi
  echo "$status $code $path | $group | $label | $title$body_hint"
done < "$URL_LIST"

echo "=== summary ==="
echo "OK=$ok FAIL=$fail SKIP=$skip"
if [ "$fail" -gt 0 ]; then
  echo "=== failures ==="
  for row in "${FAIL_ROWS[@]}"; do
    echo "$row"
  done
fi

echo "=== ops probe (read-only) ==="
# Sample deep links that need an existing record when possible
su -s /bin/bash admin -c "cd $LARAVEL && php -r '
require \"vendor/autoload.php\";
\$app = require \"bootstrap/app.php\";
\$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
\$p = App\\Models\\Product::query()->orderByDesc(\"id\")->value(\"id\");
\$o = App\\Models\\Order::query()->orderByDesc(\"id\")->value(\"id\");
\$post = class_exists(App\\Models\\Post::class) ? App\\Models\\Post::query()->orderByDesc(\"id\")->value(\"id\") : null;
echo \"product_id=\".(\$p ?: \"0\").\"\\n\";
echo \"order_id=\".(\$o ?: \"0\").\"\\n\";
echo \"post_id=\".(\$post ?: \"0\").\"\\n\";
'" > /tmp/panel_ids.txt
cat /tmp/panel_ids.txt
PID=$(grep product_id /tmp/panel_ids.txt | cut -d= -f2)
OID=$(grep order_id /tmp/panel_ids.txt | cut -d= -f2)

for path in \
  "/yonetim/bannerlar/duzenleyici" \
  "/yonetim/entegrasyonlar/odeme" \
  "/yonetim/entegrasyonlar/odeme/nkolay" \
  "/yonetim/entegrasyonlar/odeme/paytr" \
  "/yonetim/entegrasyonlar/bildirimler/telegram" \
  "/yonetim/entegrasyonlar/kargo" \
  "/yonetim/urunler/toplu-guncelleme" \
  "/yonetim/siparisler/yeni"
do
  code=$(curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/ops.html -w "%{http_code}" -L --max-redirs 5 "$BASE$path" || echo ERR)
  echo "OPS $path -> $code"
done

if [ "${PID:-0}" != "0" ] && [ -n "$PID" ]; then
  code=$(curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/ops.html -w "%{http_code}" -L --max-redirs 5 "$BASE/yonetim/urunler/${PID}/duzenle" || echo ERR)
  echo "OPS /yonetim/urunler/${PID}/duzenle -> $code"
fi
if [ "${OID:-0}" != "0" ] && [ -n "$OID" ]; then
  code=$(curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/ops.html -w "%{http_code}" -L --max-redirs 5 "$BASE/yonetim/siparisler/${OID}" || echo ERR)
  echo "OPS /yonetim/siparisler/${OID} -> $code"
  code=$(curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/ops.html -w "%{http_code}" -L --max-redirs 5 "$BASE/yonetim/siparisler/${OID}/duzenle" || echo ERR)
  echo "OPS /yonetim/siparisler/${OID}/duzenle -> $code"
  code=$(curl -sS -c "$COOKIE" -b "$COOKIE" -o /tmp/ops.html -w "%{http_code}" -L --max-redirs 5 "$BASE/yonetim/siparisler/${OID}/kargo-etiketi" || echo ERR)
  echo "OPS /yonetim/siparisler/${OID}/kargo-etiketi -> $code"
fi

echo "REPORT=$REPORT"
echo "DONE_PANEL_SMOKE"
if [ "$fail" -gt 0 ]; then
  exit 2
fi
