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
# Tek kart seçeneği: N Kolay (etiket: Kredi kartı)
text = setk(text, "NKOLAY_ENABLED", "true")
text = setk(text, "NKOLAY_TITLE", '"Kredi kartı"')
text = setk(text, "KOSAR_PAYTR_ENABLED", "false")
text = setk(text, "KOSAR_PAYTR_EFT_ENABLED", "false")
p.write_text(text)
print("PAYMENT_METHODS_UPDATED")
PY

chown admin:admin "$LARAVEL/.env"
su -s /bin/bash admin -c "cd $LARAVEL && php artisan config:clear && php artisan route:clear && php artisan view:clear"
su -s /bin/bash admin -c "cd $LARAVEL && php artisan tinker --execute=\"
foreach (\\App\\Enums\\PaymentMethod::enabled() as \\\$m) echo \\\$m->value.'='.\\\$m->title().PHP_EOL;
\""
echo DONE
