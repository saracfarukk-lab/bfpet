#!/bin/bash
set -euo pipefail
MYSQL_CONF=/usr/local/directadmin/conf/mysql.conf
user=$(awk -F= '/^user=/{print $2}' "$MYSQL_CONF")
pass=$(awk -F= '/^passwd=/{print $2}' "$MYSQL_CONF")

php -r '
$conf = file_get_contents("/usr/local/directadmin/conf/mysql.conf");
preg_match("/^user=(.*)$/m", $conf, $um);
preg_match("/^passwd=(.*)$/m", $conf, $pm);
$db = new mysqli("127.0.0.1", trim($um[1]), trim($pm[1]), "admin_grup");
$res = $db->query("SELECT LENGTH(option_value) len, LEFT(option_value, 200) head FROM wp_options WHERE option_name=\"woocommerce_paynkolay_settings\" LIMIT 1");
$row = $res->fetch_assoc();
echo "LEN=".$row["len"]."\nHEAD=".$row["head"]."\n";
$res = $db->query("SELECT option_value FROM wp_options WHERE option_name=\"woocommerce_paynkolay_settings\" LIMIT 1");
$val = $res->fetch_assoc()["option_value"];
$u = @unserialize($val);
echo "UNSER:".(is_array($u)?"array":gettype($u))."\n";
if ($u === false) {
  // try maybe escaped
  $u2 = @unserialize(stripslashes($val));
  echo "UNSER2:".(is_array($u2)?"array keys=".implode(",", array_keys($u2)):gettype($u2))."\n";
}
// list all option names with nkolay
$res = $db->query("SELECT option_name, LENGTH(option_value) FROM wp_options WHERE option_name LIKE \"%nkolay%\" OR option_name LIKE \"%paynkolay%\"");
while ($r = $res->fetch_row()) echo "OPT {$r[0]} len={$r[1]}\n";
'
echo "=== plugin search ==="
find /home/admin/domains/kosargrup.com/public_html/wp-content/plugins -maxdepth 2 \( -iname '*nkolay*' -o -iname '*paynkolay*' -o -iname '*n-kolay*' \) 2>/dev/null
ls /home/admin/domains/kosargrup.com/public_html/wp-content/plugins 2>/dev/null | grep -iE 'nkolay|payn|kolay' || true
