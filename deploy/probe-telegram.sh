#!/bin/bash
set -euo pipefail
ENV=/home/admin/repos/kosargrup-laravel/.env
echo "=== staging .env ==="
grep -E '^(TELEGRAM_|KOSAR_TELEGRAM_|KOSAR_ALLOW_NOTIFICATIONS|KOSAR_ALLOW_LIVE_WRITES)=' "$ENV" | sed -E 's/(TOKEN)=.*/\1=***/'

echo "=== config ==="
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan tinker --execute="
echo \"tg_enabled=\".(config(\"kosar.notifications.telegram.enabled\")?\"1\":\"0\");
echo \" bot=\".(filled(config(\"kosar.notifications.telegram.bot_token\"))?\"set\":\"empty\");
echo \" chat=\".(filled(config(\"kosar.notifications.telegram.chat_id\"))?\"set\":\"empty\");
echo \" allow_notif=\".(config(\"kosar.safety.channels.notifications\")?\"1\":\"0\");
echo \" master=\".(config(\"kosar.safety.allow_live_writes\")?\"1\":\"0\");
"'

echo "=== WP telegram options (names only) ==="
MYSQL_CONF=/usr/local/directadmin/conf/mysql.conf
user=$(awk -F= '/^user=/{print $2}' "$MYSQL_CONF")
pass=$(awk -F= '/^passwd=/{print $2}' "$MYSQL_CONF")
mysql -u"$user" -p"$pass" admin_grup -N -e "
SELECT option_name FROM wp_options
WHERE option_name LIKE '%telegram%' OR option_name LIKE '%Telegram%'
LIMIT 20;
" 2>/dev/null || echo "none"
