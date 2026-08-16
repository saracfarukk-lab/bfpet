#!/bin/bash
set -euo pipefail

MYSQL_CONF=/usr/local/directadmin/conf/mysql.conf
user=$(awk -F= '/^user=/{print $2}' "$MYSQL_CONF")
pass=$(awk -F= '/^passwd=/{print $2}' "$MYSQL_CONF")
LARAVEL=/home/admin/repos/kosargrup-laravel

echo "=== Extract WP Nkolay settings into staging .env (no echo of secrets) ==="
php -r '
$mysqli = null;
$conf = file_get_contents("/usr/local/directadmin/conf/mysql.conf");
preg_match("/^user=(.*)$/m", $conf, $um);
preg_match("/^passwd=(.*)$/m", $conf, $pm);
$db = new mysqli("127.0.0.1", trim($um[1]), trim($pm[1]), "admin_grup");
if ($db->connect_error) { fwrite(STDERR, "db fail\n"); exit(1); }
$res = $db->query("SELECT option_value FROM wp_options WHERE option_name=\"woocommerce_paynkolay_settings\" LIMIT 1");
$row = $res->fetch_assoc();
if (!$row) { fwrite(STDERR, "no settings\n"); exit(1); }
$settings = @unserialize($row["option_value"]);
if (!is_array($settings)) { fwrite(STDERR, "bad serialize\n"); exit(1); }
file_put_contents("/tmp/nkolay_keys.json", json_encode([
  "keys" => array_keys($settings),
  "enabled" => $settings["enabled"] ?? null,
  "testmode" => $settings["testmode"] ?? null,
  "has_token" => !empty($settings["token"]),
  "token_len" => strlen((string)($settings["token"] ?? "")),
  "other" => array_diff_key($settings, array_flip(["token","password","secret","client_password"])),
], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
// Persist raw for mapper only on server tmp
file_put_contents("/tmp/nkolay_wp_raw.json", json_encode($settings));
chmod("/tmp/nkolay_wp_raw.json", 0600);
echo "EXTRACTED\n";
'
cat /tmp/nkolay_keys.json

# Also check plugin for field mapping
echo "=== plugin files ==="
find /home/admin/domains/kosargrup.com/public_html/wp-content/plugins -iname '*nkolay*' -o -iname '*paynkolay*' 2>/dev/null | head -30
