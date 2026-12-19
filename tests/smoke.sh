#!/usr/bin/env bash
# smoke.sh – end-to-end test over HTTP: setup, login, upload, edit, public pages, headers
#
# Usage:
#   VERBOSE=1 bash tests/smoke.sh                      # also prints every passing check
#   bash tests/smoke.sh                                # boots PHP's built-in server on a copy of public/
#   BASE_URL=http://localhost:8081 DOCROOT=/var/www/html bash tests/smoke.sh   # tests a running Apache
#
# With BASE_URL set, DOCROOT names the served folder, so the test can read the setup code
# and check the files Baselayer writes. The .htaccess checks run only against Apache.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
WORK="$(mktemp -d)"
JAR="$WORK/cookies"
BODY="$WORK/body"
HEAD="$WORK/head"
SERVER_PID=""
FAILED=0
APACHE=0
# The fixture theme of "Theme folder", below the served folder.
FIXTURE=(themes/fixture.css themes/fixture themes/script.js assets/script.js assets/stray.js)

cleanup() {
  [[ -n "$SERVER_PID" ]] && kill "$SERVER_PID" 2>/dev/null || true
  # Under Apache the fixture theme lies in the served folder, not in $WORK.
  [[ -z "${DOCROOT:-}" ]] || rm -rf "${FIXTURE[@]/#/$DOCROOT/}"
  rm -rf "${WORK:?}"
}
trap cleanup EXIT

if [[ -n "${BASE_URL:-}" ]]; then
  APACHE=1
  DOCROOT="${DOCROOT:?DOCROOT names the folder BASE_URL serves}"
else
  # The release folders only: a local data/ or media/ must not leak into the test.
  DOCROOT="$WORK/site"
  mkdir "$DOCROOT"
  cp -r "$ROOT"/public/{index.php,.htaccess,.user.ini,app,assets,themes} "$DOCROOT/"
  PORT="${SMOKE_PORT:-8097}"
  BASE_URL="http://127.0.0.1:$PORT"
  # Several workers, so parallel requests really run in parallel.
  PHP_CLI_SERVER_WORKERS=4 php -S "127.0.0.1:$PORT" -t "$DOCROOT" "$DOCROOT/index.php" >"$WORK/server.log" 2>&1 &
  SERVER_PID=$!
  for _ in $(seq 1 50); do
    grep -q ' started$' "$WORK/server.log" && break
    sleep 0.1
  done
  # A taken port fails the bind; the server already listening there must not be tested.
  if ! grep -q ' started$' "$WORK/server.log"; then
    cat "$WORK/server.log"
    echo "smoke: failed, no server on port $PORT"
    exit 1
  fi
fi

# Folder Baselayer is installed in: the path part of BASE_URL, empty in the web root.
PREFIX="$(printf '%s' "$BASE_URL" | sed -E 's|^https?://[^/]+||')"

ok() { [[ -z "${VERBOSE:-}" ]] || printf 'PASS: %s\n' "$1"; }
fail() {
  printf 'FAIL: %s\n' "$1"
  FAILED=1
}

# req <METHOD> <path> [curl args…] – prints the status; body and headers land in $BODY and $HEAD.
req() {
  local method="$1" path="$2"
  shift 2
  curl -s -o "$BODY" -D "$HEAD" -w '%{http_code}' -b "$JAR" -c "$JAR" -X "$method" "$@" "$BASE_URL$path" || echo 000
}
status() {
  local name="$1" want="$2" got="$3"
  if [[ "$got" == "$want" ]]; then ok "$name"; else fail "$name (status $got, want $want)"; fi
}
has() { if grep -qF -- "$2" "$BODY"; then ok "$1"; else fail "$1 (body lacks: $2)"; fi; }
lacks() { if grep -qF -- "$2" "$BODY"; then fail "$1 (body has: $2)"; else ok "$1"; fi; }
header() { if grep -qiF -- "$2" "$HEAD"; then ok "$1"; else fail "$1 (headers lack: $2)"; fi; }
csrf() { grep -o 'name="csrf" value="[a-f0-9]*"' "$BODY" | head -1 | cut -d'"' -f4 || true; }

PASSWORD='correct horse battery staple'
# The whole policy of a site without a theme script.
CSP="Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'self'; font-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'"

# ── The release ──
if [[ -z "$(find "$ROOT/public" -name '*.js')$(find "$ROOT/public/themes" -mindepth 1 -type d)" ]]; then
  ok "the repository ships no script and no theme folder"
else
  fail "the repository ships no script and no theme folder"
fi
# Apache's own mime.types may know .js, so the served type cannot prove this line.
if grep -qxF 'AddType text/javascript .js' "$ROOT/public/.htaccess"; then
  ok "the release names the type of a script"
else
  fail "the release names the type of a script"
fi

# ── Fresh install ──
status "fresh home answers" 200 "$(req GET /)"
has "fresh home links to the admin" '/admin'
header "CSP forbids everything but own images, styles and fonts" "$CSP"
header "nosniff is set" 'X-Content-Type-Options: nosniff'
if grep -qi '^set-cookie' "$HEAD"; then fail "the public site sets no cookie"; else ok "the public site sets no cookie"; fi
status "unknown address is a 404" 404 "$(req GET /nope)"
status "stylesheet is served" 200 "$(req GET /themes/paper.css)"

# ── Nothing but stylesheets and images is served as a file ──
for path in /app/bootstrap.php /app/Store.php /app/templates/layout.php /.htaccess /.user.ini; do
  req GET "$path" >/dev/null
  if grep -q 'namespace Baselayer\|RewriteEngine\|upload_max' "$BODY"; then fail "$path is not served"; else ok "$path is not served"; fi
done

# ── Setup needs the code from data/ ──
status "admin shows the setup form" 200 "$(req GET /admin)"
has "setup form asks for the code" 'name="code"'
lacks "signed-out pages show no admin menu" 'admin/logout'
header "admin is not cached" 'Cache-Control: no-store'
TOKEN="$(csrf)"
status "setup without the code is refused" 422 "$(req POST /admin/setup -d "csrf=$TOKEN" -d 'code=AAAA-AAAA-AAAA' --data-urlencode "password=$PASSWORD" --data-urlencode "repeat=$PASSWORD")"
CODE="$(grep -oE '[A-Z2-9]{4}(-[A-Z2-9]{4}){2}' "$DOCROOT/data/auth.php" || true)"
status "setup with a short password is refused" 422 "$(req POST /admin/setup -d "csrf=$TOKEN" -d "code=$CODE" -d 'password=short' -d 'repeat=short')"
status "setup without a CSRF token is refused" 403 "$(req POST /admin/setup -d "code=$CODE" --data-urlencode "password=$PASSWORD" --data-urlencode "repeat=$PASSWORD")"
status "setup with code and password succeeds" 303 "$(req POST /admin/setup -d "csrf=$TOKEN" -d "code=$CODE" --data-urlencode "password=$PASSWORD" --data-urlencode "repeat=$PASSWORD")"
if grep -qF '"setup"' "$DOCROOT/data/auth.php"; then fail "setup code is deleted after use"; else ok "setup code is deleted after use"; fi
if head -1 "$DOCROOT/data/auth.php" | grep -qF '<?php exit; ?>'; then ok "auth file starts with the exit guard"; else fail "auth file starts with the exit guard"; fi
if grep -qF "$PASSWORD" "$DOCROOT/data/auth.php"; then fail "password is stored hashed"; else ok "password is stored hashed"; fi
header "session cookie is HttpOnly and SameSite=Strict" 'HttpOnly; SameSite=Strict'

# ── Data files are not readable over HTTP ──
for path in /data/auth.php /data/site.php /data/; do
  GOT="$(req GET "$path")"
  if [[ "$GOT" == 403 || "$GOT" == 404 ]]; then ok "$path is not served"; else fail "$path is not served (status $GOT)"; fi
done

# ── Settings ──
status "settings page opens" 200 "$(req GET /admin/settings)"
TOKEN="$(csrf)"
status "settings save" 303 "$(req POST /admin/settings -d "csrf=$TOKEN" --data-urlencode 'title=Ada <Lovelace>' --data-urlencode $'intro=Hello & welcome.\n\nSecond paragraph.' -d 'theme=gallery' -d 'lang=en')"
status "unknown theme is ignored" 303 "$(req POST /admin/settings -d "csrf=$TOKEN" --data-urlencode 'title=Ada <Lovelace>' --data-urlencode 'intro=Hello & welcome.' -d 'theme=../../etc/passwd' -d 'lang=en')"
req GET / >/dev/null
has "title is escaped" 'Ada &lt;Lovelace&gt;'
has "chosen theme is linked" '/themes/gallery.css'
has "language applies" '<html lang="en">'
lacks "no own stylesheet without a font or colours" 'assets/custom.css'

# ── Font and colours ──
SITE=(-d "csrf=$TOKEN" --data-urlencode 'title=Ada <Lovelace>' --data-urlencode 'intro=Hello & welcome.' -d 'theme=gallery' -d 'lang=en')
status "a colour that is none drops the palette" 303 "$(req POST /admin/settings "${SITE[@]}" -d 'font=../evil' -d 'colors=1' --data-urlencode 'bg=red;}x' -d 'fg=%23fafafa' -d 'accent=%23ff0000')"
req GET / >/dev/null
lacks "an unknown font and a bad colour leave the theme alone" 'assets/custom.css'
status "font and colours save" 303 "$(req POST /admin/settings "${SITE[@]}" --data-urlencode 'tagline=Reporter & <writer>' --data-urlencode 'footer=© Ada, https://example.org/me' -d 'font=inter' -d 'colors=1' -d 'bg=%23101010' -d 'fg=%23FAFAFA' -d 'accent=%23ff0000')"
req GET / >/dev/null
has "tagline is escaped" '<p class="site-tagline">Reporter &amp; &lt;writer&gt;</p>'
has "footer text links its address" '© Ada, <a href="https://example.org/me">example.org/me</a>'
has "own colours switch the dark variant off" '<html lang="en" class="fixed">'
has "own stylesheet is linked" '/assets/custom.css?v='
CUSTOM="$(grep -o '/assets/custom\.css?v=[a-f0-9]*' "$BODY" | head -1 || true)"
status "own stylesheet is served" 200 "$(req GET "$CUSTOM")"
header "the linked version is kept for long" 'Cache-Control: public, max-age=31536000, immutable'
has "own stylesheet tells the browser the palette is dark" 'color-scheme: dark;'
status "another version of the own stylesheet answers" 200 "$(req GET '/assets/custom.css?v=00000000')"
header "another version is not kept" 'Cache-Control: no-cache'
if grep -qiF 'immutable' "$HEAD"; then fail "another version is never immutable"; else ok "another version is never immutable"; fi
status "own stylesheet without a version answers" 200 "$(req GET /assets/custom.css)"
header "no version is not kept" 'Cache-Control: no-cache'
header "own stylesheet is CSS" 'text/css'
has "own stylesheet sets the colours" '--bg: #101010; --fg: #fafafa; --accent: #ff0000;'
has "own stylesheet loads the shipped font" 'url("fonts/inter-latin.woff2")'
status "font file is served" 200 "$(req GET /assets/fonts/inter-latin.woff2)"
header "font file is a font" 'font/woff2'
GOT="$(req GET /assets/fonts/inter-LICENSE.txt)"
if [[ "$GOT" == 403 || "$GOT" == 404 ]]; then ok "only .woff2 is served from fonts/"; else fail "only .woff2 is served from fonts/ (status $GOT)"; fi
status "settings without a tick return to the theme" 303 "$(req POST /admin/settings "${SITE[@]}" --data-urlencode 'tagline=Kept line' -d 'bg=%23101010' -d 'fg=%23fafafa' -d 'accent=%23ff0000')"
req GET / >/dev/null
lacks "theme colours are back" 'class="fixed"'
lacks "no own stylesheet is left" 'assets/custom.css'
req GET /admin/settings >/dev/null
has "colour fields start from the theme's background" 'value="#ffffff"'
has "colour fields start from the theme's text colour" 'value="#111111"'

# ── Entry with an image ──
php -r '
  $im = imagecreatetruecolor(2400, 1600);
  imagefilledrectangle($im, 0, 0, 2400, 1600, imagecolorallocate($im, 200, 80, 40));
  imagefilledellipse($im, 1200, 800, 900, 900, imagecolorallocate($im, 250, 240, 220));
  imagejpeg($im, $argv[1], 90);
' "$WORK/photo.jpg"
printf '<?php echo "owned"; ?>' >"$WORK/shell.jpg"

status "entry form opens" 200 "$(req GET /admin/entries/new)"
status "entry without a title is refused" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=')"
status "a PHP file named .jpg is refused" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=Evil' -F "image=@$WORK/shell.jpg;type=image/jpeg")"
status "a javascript: link is refused" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=Evil' -F 'link=javascript:alert(1)')"
status "entry with image saves" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=First Work' -F 'summary=A <b>short</b> line.' -F $'text=# Heading\n\nBody with https://example.org/x.' -F 'link=example.org/story' -F 'label=Read <it>' -F 'info=GEO · June <2025>' -F "image=@$WORK/photo.jpg;type=image/jpeg")"
req GET /admin >/dev/null
ID="$(grep -o 'admin/edit/[a-f0-9]*' "$BODY" | sed -n 1p | cut -d/ -f3 || true)"
status "a refused edit answers 422" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F "id=$ID" -F kind=entries -F 'title=' -F 'alt=Typed alt' -F 'label=Typed label')"
has "a refused edit keeps the typed alt text" 'value="Typed alt"'
has "a refused edit keeps the typed label" 'value="Typed label"'
status "second entry saves" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=First Work')"
status "page saves" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=pages -F 'title=Imprint' -F 'slug=impressum' -F 'footer=1' -F 'text=Responsible: Ada' -F 'info=Hidden')"
req GET / >/dev/null
has "saving entries and pages keeps the site settings" '<p class="site-tagline">Kept line</p>'

FILES="$(find "$DOCROOT/media" -name '*.webp' | wc -l | tr -d ' ')"
if [[ "$FILES" == 3 ]]; then ok "upload became three WebP sizes"; else fail "upload became three WebP sizes (found $FILES)"; fi
if find "$DOCROOT/media" -type f ! -name '*.webp' | grep -q .; then fail "media holds only WebP files"; else ok "media holds only WebP files"; fi
if php -r 'foreach (glob($argv[1] . "/*-1920.webp") as $f) { $i = getimagesize($f); exit($i[0] === 1920 && $i[1] === 1280 && $i[2] === IMAGETYPE_WEBP ? 0 : 1); } exit(1);' "$DOCROOT/media"; then
  ok "largest size is 1920x1280 WebP"
else
  fail "largest size is 1920x1280 WebP"
fi

status "home lists the entries" 200 "$(req GET /)"
has "home names the site in its h1" '<h1><a class="site-title"'
has "entry title shows" 'First Work'
has "summary is escaped" 'A &lt;b&gt;short&lt;/b&gt; line.'
has "image has a srcset" '-480.webp 480w'
has "footer links the page" '/impressum'
has "info line shows on the start page" '<p class="entry-info">GEO · June &lt;2025&gt;</p>'
IMAGE="$(grep -o '/media/[a-f0-9]*-480\.webp' "$BODY" | head -1 || true)"
status "image is served" 200 "$(req GET "$IMAGE")"
header "image is served as WebP" 'image/webp'

status "entry page opens" 200 "$(req GET /first-work)"
has "info line shows on the entry page" '<p class="item-info">GEO · June &lt;2025&gt;</p>'
has "text heading renders" '<h2>Heading</h2>'
has "bare address became a link" '<a href="https://example.org/x">example.org/x</a>'
has "link got https and shows its label" '<a href="https://example.org/story">Read &lt;it&gt;</a>'
status "old WordPress form with a trailing slash opens" 200 "$(req GET /first-work/)"
status "same title got a numbered address" 200 "$(req GET /first-work-2)"
status "page opens" 200 "$(req GET /impressum)"
lacks "a page stores no info line" 'Hidden'

# ── Image on the start page ──
HOME_FORM=(-F "csrf=$TOKEN" -F 'title=Ada' -F 'tagline=Kept line' -F 'intro=Hello.' -F 'theme=gallery' -F 'lang=en')
status "start page image saves" 303 "$(req POST /admin/settings "${HOME_FORM[@]}" -F 'alt=Ada at <work>' -F "image=@$WORK/photo.jpg;type=image/jpeg")"
req GET / >/dev/null
has "start page shows its image" '<figure class="intro-image">'
has "start page image has its alt text" 'alt="Ada at &lt;work&gt;"'
has "start page title carries the tagline" '<title>Ada – Kept line</title>'
status "a PHP file as start page image is refused" 303 "$(req POST /admin/settings "${HOME_FORM[@]}" -F "image=@$WORK/shell.jpg;type=image/jpeg")"
req GET /admin/settings >/dev/null
has "the refusal is reported" 'class="notice error"'
req GET / >/dev/null
has "the refused upload keeps the old image" '<figure class="intro-image">'
BEFORE="$(find "$DOCROOT/media" -name '*.webp' | wc -l | tr -d ' ')"
status "start page image is removed" 303 "$(req POST /admin/settings "${HOME_FORM[@]}" -F 'removeImage=1')"
req GET / >/dev/null
lacks "start page shows no image" 'intro-image'
AFTER="$(find "$DOCROOT/media" -name '*.webp' | wc -l | tr -d ' ')"
if [[ "$((BEFORE - AFTER))" == 3 ]]; then ok "its three files are gone"; else fail "its three files are gone ($BEFORE before, $AFTER after)"; fi
status "sitemap answers" 200 "$(req GET /sitemap.xml)"
has "sitemap lists the entry" '/first-work</loc>'
status "index.php opens the home page" 200 "$(req GET /index.php)"
status "robots.txt answers" 200 "$(req GET /robots.txt)"
has "robots.txt keeps crawlers out of the admin" "Disallow: $PREFIX/admin"
status "POST to the public site is refused" 405 "$(req POST /first-work)"

# ── Reorder, delete ──
req GET /admin >/dev/null
ID="$(grep -o 'admin/edit/[a-f0-9]*' "$BODY" | sed -n 2p | cut -d/ -f3 || true)"
status "move up" 303 "$(req POST /admin/move -d "csrf=$TOKEN" -d "id=$ID" -d 'to=up')"
req GET /admin >/dev/null
if [[ "$(grep -o 'admin/edit/[a-f0-9]*' "$BODY" | sed -n 1p | cut -d/ -f3)" == "$ID" ]]; then ok "moved entry leads"; else fail "moved entry leads"; fi
status "wrong CSRF token is refused" 403 "$(req POST /admin/delete -d 'csrf=0000' -d "id=$ID")"
status "cross-site POST is refused" 403 "$(req POST /admin/delete -H 'Sec-Fetch-Site: cross-site' -d "csrf=$TOKEN" -d "id=$ID")"
status "delete" 303 "$(req POST /admin/delete -d "csrf=$TOKEN" -d "id=$ID")"
if find "$DOCROOT/media" -name '*.webp' | grep -q .; then fail "deleting an entry deletes its images"; else ok "deleting an entry deletes its images"; fi
status "deleted entry is gone" 404 "$(req GET /first-work)"
if [[ -s "$DOCROOT/data/site.bak.php" ]]; then ok "previous version is kept"; else fail "previous version is kept"; fi
MODE="$(php -r 'printf("%o", fileperms($argv[1]) & 0777);' "$DOCROOT/data/auth.bak.php")"
if [[ "$MODE" == 600 ]]; then ok "the backup of auth.php is 0600"; else fail "the backup of auth.php is 0600 (mode $MODE)"; fi

# ── Link-only entry ──
status "link-only entry saves" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=Linked Story' -F 'summary=Told elsewhere.' -F 'link=example.org/linked')"
status "entry with a text saves" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=Third Work' -F 'text=Body of the third.')"
req GET /admin/entries/new >/dev/null
has "the form explains a link-only entry" 'has no page; its card opens the link'
req GET /admin/pages/new >/dev/null
lacks "a page's form leaves the link-only rule out" 'has no page'
req GET / >/dev/null
has "link-only card opens the link" '<a class="entry-card" href="https://example.org/linked">'
status "link-only address redirects" 301 "$(req GET /linked-story)"
if tr -d '\r' <"$HEAD" | grep -qix "location: $PREFIX/"; then ok "the redirect leads to the start page"; else fail "the redirect leads to the start page"; fi
header "the redirect is checked again" 'Cache-Control: no-cache'
req GET /third-work >/dev/null
has "pager skips the link-only entry" "rel=\"next\" href=\"$PREFIX/first-work-2\""
req GET /sitemap.xml >/dev/null
lacks "sitemap omits the link-only entry" '/linked-story</loc>'
has "sitemap dates the start page" "$BASE_URL/</loc><lastmod>"
if grep -Eq '/third-work</loc><lastmod>[0-9]{4}-[0-9]{2}-[0-9]{2}</lastmod>' "$BODY"; then ok "sitemap dates a saved item"; else fail "sitemap dates a saved item"; fi
req GET /nope >/dev/null
header "not found is noindex" 'X-Robots-Tag: noindex'

# ── Theme folder ──
mkdir -p "$DOCROOT/themes/fixture/admin" "$DOCROOT/themes/fixture/sub"
cat >"$DOCROOT/themes/fixture.css" <<'CSS'
:root { --bg: #fefefe; }
CSS
cat >"$DOCROOT/themes/fixture/home.php" <<'PHP'
<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/** @var App $app */
?>
<p id="fixture-home"><?= e($app->data['site']['title']) ?></p>
PHP
sed 's/fixture-home/fixture-404/' "$DOCROOT/themes/fixture/home.php" >"$DOCROOT/themes/fixture/404.php"
cat >"$DOCROOT/themes/fixture/admin/dashboard.php" <<'PHP'
<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;
?>
<p>fixture-admin</p>
PHP
php -r 'imagewebp(imagecreatetruecolor(8, 8), $argv[1]);' "$DOCROOT/themes/fixture/logo.webp"
# The one script and six files the whitelist must not serve.
STRAY=(assets/stray.js themes/script.js assets/script.js themes/fixture/other.js themes/fixture/sub/script.js themes/fixture/notes.txt)
for file in themes/fixture/script.js "${STRAY[@]}"; do
  printf '// fixture\n' >"$DOCROOT/$file"
done
# Under Apache the test runs as root: www-data needs to read the files and enter the folders.
chmod -R a+rX "${FIXTURE[@]/#/$DOCROOT/}"

# The later theme field replaces the one of HOME_FORM.
status "fixture theme is picked" 303 "$(req POST /admin/settings "${HOME_FORM[@]}" -F 'theme=fixture')"
req GET / >/dev/null
has "theme template replaces the shared one" 'id="fixture-home"'
lacks "the shared start page is gone" 'class="entries"'
req GET /third-work >/dev/null
has "a missing theme template falls back" 'class="item'
status "an unknown address still answers 404" 404 "$(req GET /nope)"
has "theme template replaces the not-found page" 'id="fixture-404"'
status "theme template is not served as a file" 404 "$(req GET /themes/fixture/home.php)"
lacks "a theme template prints nothing when requested" 'fixture-home'
req GET /admin >/dev/null
lacks "admin templates are never replaced" 'fixture-admin'
header "the admin never allows a script" "font-src 'self'; form-action 'self'"
status "theme image is served" 200 "$(req GET /themes/fixture/logo.webp)"
header "theme image is WebP" 'image/webp'
status "theme script is served" 200 "$(req GET /themes/fixture/script.js)"
status "a script outside a theme folder is not served" 404 "$(req GET /assets/stray.js)"
status "the script's name in themes/ is not served" 404 "$(req GET /themes/script.js)"
status "the script's name in assets/ is not served" 404 "$(req GET /assets/script.js)"
status "a second script in a theme folder is not served" 404 "$(req GET /themes/fixture/other.js)"
status "a deeper theme file is not served" 404 "$(req GET /themes/fixture/sub/script.js)"
status "another type in a theme folder is not served" 404 "$(req GET /themes/fixture/notes.txt)"
# Apache's mod_dir would answer 301 and so tell which folders exist.
status "a theme folder is not announced" 404 "$(req GET /themes/fixture)"
status "a folder in a theme folder is not announced" 404 "$(req GET /themes/fixture/sub)"
req GET / >/dev/null
header "a theme script opens script-src on public pages" "${CSP/font-src \'self\'; /font-src \'self\'; script-src \'self\'; }"
has "the shared layout loads the theme script" "<script defer src=\"$PREFIX/themes/fixture/script.js?v="
if [[ "$APACHE" == 1 ]]; then
  req GET /themes/fixture/script.js >/dev/null
  header "theme script is JavaScript" 'text/javascript'
  header "theme script is cached for good" 'immutable'
fi
# The other two templates come last: the checks above need the shared layout and entry page.
sed 's/fixture-home/fixture-item/' "$DOCROOT/themes/fixture/home.php" >"$DOCROOT/themes/fixture/item.php"
cat >"$DOCROOT/themes/fixture/layout.php" <<'PHP'
<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/** @var string $content */
?>
<div id="fixture-layout"><?= $content ?></div>
PHP
chmod a+r "$DOCROOT/themes/fixture/item.php" "$DOCROOT/themes/fixture/layout.php"
req GET /third-work >/dev/null
has "theme template replaces the entry page" 'id="fixture-item"'
has "theme template replaces the layout" '<div id="fixture-layout">'
status "theme is reset" 303 "$(req POST /admin/settings "${HOME_FORM[@]}")"
req GET / >/dev/null
has "the shared templates are back" 'class="entries"'
header "a theme without a script keeps the policy" "$CSP"

# ── Logout, throttle ──
status "logout" 303 "$(req POST /admin/logout -d "csrf=$TOKEN")"
status "admin asks for the password again" 200 "$(req GET /admin/settings)"
has "login form shows" 'autocomplete="current-password"'
TOKEN="$(csrf)"
for _ in 1 2 3 4 5; do
  LAST="$(req POST /admin/login -d "csrf=$TOKEN" -d 'password=wrong wrong wrong')"
done
status "wrong password is refused" 401 "$LAST"
status "sixth attempt is locked out, even with the right password" 429 "$(req POST /admin/login -d "csrf=$TOKEN" --data-urlencode "password=$PASSWORD")"
rm -f "$DOCROOT/data/throttle.php"
# Parallel guesses, each with its own session, must not share one failure count.
PIDS=()
for i in 1 2 3 4 5 6 7 8; do
  curl -s -o "$WORK/burst$i" -c "$WORK/jar$i" "$BASE_URL/admin"
done
for i in 1 2 3 4 5 6 7 8; do
  BURST="$(BODY="$WORK/burst$i" csrf)"
  curl -s -o /dev/null -b "$WORK/jar$i" -d "csrf=$BURST" -d 'password=wrong wrong wrong' "$BASE_URL/admin/login" &
  PIDS+=($!)
done
wait "${PIDS[@]}"
status "a parallel burst of guesses locks out too" 429 "$(req POST /admin/login -d "csrf=$TOKEN" --data-urlencode "password=$PASSWORD")"
rm -f "$DOCROOT/data/throttle.php"
status "login works once the lock is gone" 303 "$(req POST /admin/login -d "csrf=$TOKEN" --data-urlencode "password=$PASSWORD")"
status "dashboard opens after login" 200 "$(req GET /admin)"
has "dashboard lists the remaining entry" 'First Work'

# ── Password change ──
cp "$JAR" "$WORK/old-jar"
req GET /admin/settings >/dev/null
TOKEN="$(csrf)"
NEW='a new and longer passphrase'
status "password change needs the current password" 422 "$(req POST /admin/password -d "csrf=$TOKEN" -d 'current=wrong wrong wrong' --data-urlencode "password=$NEW" --data-urlencode "repeat=$NEW")"
status "password change succeeds" 303 "$(req POST /admin/password -d "csrf=$TOKEN" --data-urlencode "current=$PASSWORD" --data-urlencode "password=$NEW" --data-urlencode "repeat=$NEW")"
status "this browser stays signed in" 200 "$(req GET /admin/settings)"
has "this browser sees the settings" 'name="current"'
curl -s -o "$BODY" -b "$WORK/old-jar" "$BASE_URL/admin/settings"
has "a password change ends other sessions" 'autocomplete="current-password"'
lacks "the old session sees no settings" 'name="current"'

# ── HTTPS ──
req GET / -H 'X-Forwarded-Proto: https' >/dev/null
header "HTTPS pages carry HSTS" 'Strict-Transport-Security: max-age='

# ── Apache only: the .htaccess rules ──
if [[ "$APACHE" == 1 ]]; then
  printf 'secret' >"$DOCROOT/notes.txt"
  printf '<?php echo "owned"; ?>' >"$DOCROOT/media/x.php"
  status "stray file in the web root is not served" 404 "$(req GET /notes.txt)"
  req GET /media/x.php >/dev/null
  lacks "PHP in media/ does not run" 'owned'
  rm -f "$DOCROOT/notes.txt" "$DOCROOT/media/x.php"
  req GET /themes/paper.css >/dev/null
  header "static files are cached for good" 'immutable'
  if [[ -n "$PREFIX" ]]; then
    REDIRECT="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$BASE_URL")"
    if [[ "$REDIRECT" == "301 $BASE_URL/" ]]; then ok "the install folder gets its slash"; else fail "the install folder gets its slash (got $REDIRECT)"; fi
  fi
  REDIRECT="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -H 'Host: example.org' "$BASE_URL/admin")"
  if [[ "$REDIRECT" == "301 https://example.org$PREFIX/admin" ]]; then ok "HTTP is redirected to HTTPS"; else fail "HTTP is redirected to HTTPS (got $REDIRECT)"; fi
else
  # Without .htaccess the admin redirects itself, so a password never travels in clear text.
  REDIRECT="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -H 'Host: example.org' "$BASE_URL/admin")"
  if [[ "$REDIRECT" == "302 https://example.org/admin" ]]; then ok "admin redirects to HTTPS"; else fail "admin redirects to HTTPS (got $REDIRECT)"; fi
fi

if [[ "$FAILED" == 0 ]]; then
  echo "smoke: ok"
else
  echo "smoke: failed"
  [[ -f "$WORK/server.log" ]] && grep -v ' \[[0-9]*\]: \(GET\|POST\)\| Accepted$\| Closing$' "$WORK/server.log" | tail -20
fi
exit "$FAILED"
