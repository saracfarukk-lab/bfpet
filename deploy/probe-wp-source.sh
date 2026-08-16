#!/bin/bash
set -euo pipefail

echo "=== uploads size ==="
du -sh /home/admin/domains/kosargrup.com/public_html/wp-content/uploads 2>/dev/null || echo "NO_UPLOADS"
ls /home/admin/domains/kosargrup.com/public_html/wp-content/uploads 2>/dev/null | head -15

echo "=== WP DB name/user/host (no password) ==="
php -r '
$c = file_get_contents("/home/admin/domains/kosargrup.com/public_html/wp-config.php");
foreach (["DB_NAME","DB_USER","DB_HOST","DB_CHARSET"] as $k) {
  if (preg_match("/define\(\s*['\''\"]".$k."['\''\"]\s*,\s*['\''\"]([^'\''\"]+)/", $c, $m)) {
    echo $k."=".$m[1]."\n";
  }
}
if (preg_match("/\\\$table_prefix\s*=\s*['\''\"]([^'\''\"]+)/", $c, $m)) echo "PREFIX=".$m[1]."\n";
'

echo "=== Laravel public wp-content ==="
ls -la /home/admin/repos/kosargrup-laravel/public/wp-content 2>/dev/null || echo "none"
