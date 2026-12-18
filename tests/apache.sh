#!/usr/bin/env bash
# apache.sh – runs tests/smoke.sh against a real Apache with mod_php, where .htaccess is in force
#
# Usage:
#   sudo bash tests/apache.sh            # needs apache2 and libapache2-mod-php; CI's apache job runs it
#
# What it does:
#   1. Copies the release folders of public/ into a fresh web root, once at the top and once in a subfolder.
#   2. Starts Apache on port 8081 with AllowOverride All and runs the smoke test against both.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
WWW="$(mktemp -d)"
PORT="${APACHE_PORT:-8081}"
DEFAULT_SITE=0
[[ -e /etc/apache2/sites-enabled/000-default.conf ]] && DEFAULT_SITE=1
cleanup() {
  apache2ctl -k stop >/dev/null 2>&1 || true
  a2dissite -q baselayer-test >/dev/null 2>&1 || true
  rm -f /etc/apache2/sites-available/baselayer-test.conf
  [[ "$DEFAULT_SITE" == 0 ]] || a2ensite -q 000-default >/dev/null
  rm -rf "${WWW:?}"
}
trap cleanup EXIT

mkdir -p "$WWW/root" "$WWW/sub/portfolio"
for target in "$WWW/root" "$WWW/sub/portfolio"; do
  cp -r "$ROOT"/public/{index.php,.htaccess,.user.ini,app,assets,themes} "$target/"
done
chown -R www-data: "$WWW"
chmod 755 "$WWW"

a2enmod -q rewrite headers >/dev/null
a2dissite -q 000-default >/dev/null || true
cat >/etc/apache2/sites-available/baselayer-test.conf <<CONF
Listen $PORT
Listen $((PORT + 1))
<VirtualHost *:$PORT>
  DocumentRoot $WWW/root
</VirtualHost>
<VirtualHost *:$((PORT + 1))>
  DocumentRoot $WWW/sub
</VirtualHost>
<Directory $WWW>
  AllowOverride All
  Require all granted
</Directory>
CONF
a2ensite -q baselayer-test >/dev/null
# restart starts a stopped Apache too; stop and start in a row race for the port.
apache2ctl -k restart

echo "== web root =="
BASE_URL="http://localhost:$PORT" DOCROOT="$WWW/root" bash "$ROOT/tests/smoke.sh"
echo "== subfolder =="
BASE_URL="http://localhost:$((PORT + 1))/portfolio" DOCROOT="$WWW/sub/portfolio" bash "$ROOT/tests/smoke.sh"
