#!/bin/bash
set -euo pipefail
LARAVEL=/home/admin/repos/kosargrup-laravel

python3 - <<'PY'
from pathlib import Path
import re
p = Path("/home/admin/repos/kosargrup-laravel/.env")
text = p.read_text()
def setk(text, k, v):
    if re.search(rf"^{k}=.*$", text, re.M):
        return re.sub(rf"^{k}=.*$", f"{k}={v}", text, flags=re.M)
    return text + f"\n{k}={v}\n"
text = setk(text, "KOSAR_ALLOW_LIVE_WRITES", "true")
text = setk(text, "KOSAR_ALLOW_PAYMENT_LIVE", "true")
p.write_text(text)
print("MASTER+PAYMENT ON")
PY

chown admin:admin "$LARAVEL/.env"
su -s /bin/bash admin -c "cd $LARAVEL && php artisan config:clear"
su -s /bin/bash admin -c "cd $LARAVEL && php artisan tinker --execute=\"
\\\$g=app(\\App\\Support\\Safety\\LiveWriteGuard::class);
echo 'allows_payment='.(\\\$g->allows(\\App\\Support\\Safety\\LiveWriteGuard::CHANNEL_PAYMENT)?'1':'0');
echo ' master='.(\\\$g->masterSwitchEnabled()?'1':'0');
\""

echo "=== flags ==="
grep -E '^(KOSAR_ALLOW_LIVE_WRITES|KOSAR_ALLOW_PAYMENT_LIVE|NKOLAY_)' "$LARAVEL/.env" | sed -E 's/(SECRET|SX|PASSWORD)=.*/\1=***/'

php /tmp/staging-nkolay-dryrun.php
