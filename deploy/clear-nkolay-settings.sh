#!/bin/bash
set -euo pipefail

# Clear panel-saved overrides that can fight .env
MYSQL_CONF=/usr/local/directadmin/conf/mysql.conf
user=$(awk -F= '/^user=/{print $2}' "$MYSQL_CONF")
pass=$(awk -F= '/^passwd=/{print $2}' "$MYSQL_CONF")
mysql -u"$user" -p"$pass" kosargrup_laravel -e "
DELETE FROM settings WHERE \`group\`='payments' AND \`key\` LIKE 'nkolay%';
SELECT COUNT(*) AS remaining FROM settings WHERE \`group\`='payments' AND \`key\` LIKE 'nkolay%';
" 2>/dev/null || echo "settings_table_skip"

su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan optimize:clear'
su -s /bin/bash admin -c 'cd /home/admin/repos/kosargrup-laravel && php artisan tinker --execute="
echo \"test=\".(config(\"kosar.payments.nkolay.test_mode\")?\"1\":\"0\");
echo \" sx=\".substr((string)config(\"kosar.payments.nkolay.sx\"),0,9);
echo \" vpos=\".app(\\App\\Services\\Payments\\NkolayClient::class)->vposUrl();
"'
echo DONE
