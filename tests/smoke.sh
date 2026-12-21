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
# The fixture theme of "Theme folder" below the served folder, then three scripts and a PNG outside it.
FIXTURE=(themes/fixture.css themes/fixture themes/script.js assets/script.js assets/stray.js assets/stray.png)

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
# header_is <name> <line> – the whole header line, whatever its case.
header_is() { if tr -d '\r' <"$HEAD" | grep -qixF -- "$2"; then ok "$1"; else fail "$1 (headers lack the line: $2)"; fi; }
# clean <page> – an admin page carries no inline style, no event attribute and no script but the admin's one file.
clean() {
  if grep -Eq 'style="|<style| on[a-z]+="' "$BODY" || [[ "$(grep -o '<script' "$BODY" | wc -l)" != 1 ]] \
    || ! grep -qF "<script type=\"module\" src=\"$PREFIX/assets/admin.js?v=" "$BODY"; then
    fail "$1 has no inline style or script"
  else
    ok "$1 has no inline style or script"
  fi
}
# count <name> <text> <times> – how often the body holds the text.
count() {
  local got
  got="$(grep -oF -- "$2" "$BODY" | wc -l | tr -d ' ')"
  if [[ "$got" == "$3" ]]; then ok "$1"; else fail "$1 (body holds $got times, want $3: $2)"; fi
}
csrf() { grep -o 'name="csrf" value="[a-f0-9]*"' "$BODY" | head -1 | cut -d'"' -f4 || true; }

PASSWORD='correct horse battery staple'
# The whole policy of a site without a theme script.
CSP="Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'self'; font-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'"
# The whole policy of the admin: its one script, and blob: images for the upload preview.
ADMIN_CSP="Content-Security-Policy: default-src 'none'; img-src 'self' blob:; style-src 'self'; font-src 'self'; script-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'"

# ── The release ──
if [[ "$(find "$ROOT/public" -name '*.js')$(find "$ROOT/public/themes" -mindepth 1 -type d)" == "$ROOT/public/assets/admin.js" ]]; then
  ok "the repository ships the admin script only and no theme folder"
else
  fail "the repository ships the admin script only and no theme folder"
fi
if grep -Eqw "fetch|XMLHttpRequest|sendBeacon|WebSocket|EventSource|import|innerHTML|outerHTML|insertAdjacentHTML|setHTMLUnsafe|createContextualFragment|DOMParser|srcdoc|location|open|action|formAction|eval|cssText|beforeunload|localStorage|sessionStorage" "$ROOT/public/assets/admin.js" \
  || grep -Eq "document\.write|new (Function|Image|Audio)|setAttribute\(['\"](style|on|src|href)|(confirm|alert|prompt)\(" "$ROOT/public/assets/admin.js"; then
  fail "the admin script starts no request and writes no HTML"
else
  ok "the admin script starts no request and writes no HTML"
fi
shrinks=1
for part in 'createImageBitmap' "imageOrientation: 'from-image'" '2560' '0.9' 'DataTransfer'; do
  grep -qF "$part" "$ROOT/public/assets/admin.js" || shrinks=0
done
if [[ "$shrinks" == 1 ]]; then ok "the admin script shrinks a large JPEG"; else fail "the admin script shrinks a large JPEG"; fi
if grep -qE "'submit'|\.disabled" "$ROOT/public/assets/admin.js"; then
  fail "the admin script never blocks a save"
else
  ok "the admin script never blocks a save"
fi
largest=0
for file in "$ROOT"/public/themes/*.css; do
  size="$(wc -c <"$file")"
  if ((size > largest)); then largest="$size"; fi
done
if (($(wc -c <"$ROOT/public/assets/base.css") + largest <= 9000)); then
  ok "public styles stay within 9,000 bytes"
else
  fail "public styles stay within 9,000 bytes"
fi
if grep -qE 'transition:|animation|scroll-behavior' "$ROOT/public/assets/base.css" "$ROOT"/public/themes/*.css; then
  fail "public styles hold no motion but the page fade"
else
  ok "public styles hold no motion but the page fade"
fi
if grep -qF '@view-transition { navigation: auto; }' "$ROOT/public/assets/base.css"; then
  ok "base.css fades from page to page"
else
  fail "base.css fades from page to page"
fi
if [[ "$(grep -c 'customElements.define' "$ROOT/public/assets/admin.js")" == 4 ]]; then
  ok "the admin script defines four elements"
else
  fail "the admin script defines four elements"
fi
if command -v node >/dev/null; then
  if node --check "$ROOT/public/assets/admin.js" 2>/dev/null; then ok "the admin script parses"; else fail "the admin script parses"; fi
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
header_is "CSP forbids everything but own images, styles and fonts" "$CSP"
lacks "a public page loads no admin script" 'admin.js'
header "nosniff is set" 'X-Content-Type-Options: nosniff'
if grep -qi '^set-cookie' "$HEAD"; then fail "the public site sets no cookie"; else ok "the public site sets no cookie"; fi
status "a fresh site has the letter P as its icon" 200 "$(req GET /favicon.svg)"
header "a fresh site has the letter P as its icon" 'Content-Type: image/svg+xml'
has "a fresh site has the letter P as its icon" '>P</text>'
status "unknown address is a 404" 404 "$(req GET /nope)"
header_is "a not-found page never gets the admin policy" "$CSP"
status "stylesheet is served" 200 "$(req GET /themes/paper.css)"
status "the admin script is served" 200 "$(req GET /assets/admin.js)"
header "the admin script is JavaScript" 'javascript'
if [[ "$APACHE" == 1 ]]; then
  header "the admin script is text/javascript" 'text/javascript'
  header "the admin script is cached for good" 'immutable'
fi

# ── Code and dot files are not served ──
for path in /app/bootstrap.php /app/Store.php /app/templates/layout.php /.htaccess /.user.ini; do
  req GET "$path" >/dev/null
  if grep -q 'namespace Baselayer\|RewriteEngine\|upload_max' "$BODY"; then fail "$path is not served"; else ok "$path is not served"; fi
done

# ── Setup needs the code from data/ ──
status "admin shows the setup form" 200 "$(req GET /admin)"
has "setup form asks for the code" 'name="code"'
lacks "signed-out pages show no admin menu" 'admin/logout'
clean "the signed-out admin"
header_is "the signed-out admin allows its script and blob: images only" "$ADMIN_CSP"
header "admin is not cached" 'Cache-Control: no-store'
TOKEN="$(csrf)"
status "setup without the code is refused" 422 "$(req POST /admin/setup -d "csrf=$TOKEN" -d 'code=AAAA-AAAA-AAAA' --data-urlencode "password=$PASSWORD" --data-urlencode "repeat=$PASSWORD")"
has "a refused setup names the error in its title" '<title>Fehler: Verwaltung – Baselayer</title>'
CODE="$(grep -oE '[A-Z2-9]{4}(-[A-Z2-9]{4}){2}' "$DOCROOT/data/auth.php" || true)"
status "setup with a short password is refused" 422 "$(req POST /admin/setup -d "csrf=$TOKEN" -d "code=$CODE" -d 'password=short' -d 'repeat=short')"
status "setup without a CSRF token is refused" 403 "$(req POST /admin/setup -d "code=$CODE" --data-urlencode "password=$PASSWORD" --data-urlencode "repeat=$PASSWORD")"
status "setup with code and password succeeds" 303 "$(req POST /admin/setup -d "csrf=$TOKEN" -d "code=$CODE" --data-urlencode "password=$PASSWORD" --data-urlencode "repeat=$PASSWORD")"
header_is "setup leads to the start page form" "Location: $PREFIX/admin/start"
if grep -qF '"setup"' "$DOCROOT/data/auth.php"; then fail "setup code is deleted after use"; else ok "setup code is deleted after use"; fi
if head -1 "$DOCROOT/data/auth.php" | grep -qF '<?php exit; ?>'; then ok "auth file starts with the exit guard"; else fail "auth file starts with the exit guard"; fi
if grep -qF "$PASSWORD" "$DOCROOT/data/auth.php"; then fail "password is stored hashed"; else ok "password is stored hashed"; fi
header "session cookie is HttpOnly and SameSite=Strict" 'HttpOnly; SameSite=Strict'

# ── Data files are not readable over HTTP ──
for path in /data/auth.php /data/site.php /data/; do
  GOT="$(req GET "$path")"
  if [[ "$GOT" == 403 || "$GOT" == 404 ]]; then ok "$path is not served"; else fail "$path is not served (status $GOT)"; fi
done

# ── Start page and design ──
status "start page form opens" 200 "$(req GET /admin/start)"
TOKEN="$(csrf)"
status "the old settings address is redirected" 303 "$(req GET /admin/settings)"
header_is "the old settings address leads to the start page form" "Location: $PREFIX/admin/start"
status "start page saves" 303 "$(req POST /admin/start -d "csrf=$TOKEN" --data-urlencode 'title=Ada <Lovelace>' --data-urlencode $'intro=Hello & welcome.\n\nSecond paragraph.' -d 'lang=en')"
status "design saves" 303 "$(req POST /admin/design -d "csrf=$TOKEN" -d 'theme=gallery')"
status "unknown theme is ignored" 303 "$(req POST /admin/design -d "csrf=$TOKEN" -d 'theme=../../etc/passwd')"
req GET / >/dev/null
has "title is escaped" 'Ada &lt;Lovelace&gt;'
has "chosen theme is linked" '/themes/gallery.css'
has "language applies" '<html lang="en">'
lacks "no own stylesheet without a font or colours" 'assets/custom.css'
has "the icon is linked" "<link rel=\"icon\" type=\"image/svg+xml\" href=\"$PREFIX/favicon.svg?v="
ICON="$(grep -o '/favicon\.svg?v=[a-f0-9]*' "$BODY" | head -1 || true)"
req GET /admin >/dev/null
has "the icon is linked" "<link rel=\"icon\" type=\"image/svg+xml\" href=\"$PREFIX/favicon.svg?v="
status "the icon shows the title's first letter" 200 "$(req GET "$ICON")"
has "the icon shows the title's first letter" '>A</text>'
header "the linked icon is kept for long" 'Cache-Control: public, max-age=31536000, immutable'
status "another version of the icon answers" 200 "$(req GET '/favicon.svg?v=00000000')"
header "another version of the icon is not kept" 'Cache-Control: no-cache'
status "a title that starts with invisible signs saves" 303 "$(req POST /admin/start -d "csrf=$TOKEN" --data-urlencode $'title=\xef\xbf\xbf\xe2\x80\xae\xe2\x80\x8b\xc2\xbfqu\xc3\xa9?' -d 'lang=en')"
req GET /favicon.svg >/dev/null
has "the icon skips what draws nothing" '>q</text>'
status "a title without a letter saves" 303 "$(req POST /admin/start -d "csrf=$TOKEN" --data-urlencode $'title=\xef\xbf\xbf \xe2\x80\x8b...' -d 'lang=en')"
req GET /favicon.svg >/dev/null
has "a title without a letter falls back to P" '>P</text>'
status "the title is restored" 303 "$(req POST /admin/start -d "csrf=$TOKEN" --data-urlencode 'title=Ada <Lovelace>' --data-urlencode $'intro=Hello & welcome.\n\nSecond paragraph.' -d 'lang=en')"
if grep -qiF 'immutable' "$HEAD"; then fail "another version of the icon is never immutable"; else ok "another version of the icon is never immutable"; fi
status "the old settings form answers with a redirect" 303 "$(req POST /admin/settings -d "csrf=$TOKEN" -d 'title=Changed' -d 'theme=mono')"
req GET / >/dev/null
lacks "the old settings form changes nothing" 'Changed'
has "the old settings form leaves the theme" '/themes/gallery.css'
status "a start page save needs the token" 403 "$(req POST /admin/start -d 'csrf=0000' -d 'title=Forged')"
status "a design save needs the token" 403 "$(req POST /admin/design -d 'csrf=0000' -d 'theme=mono')"
req GET / >/dev/null
lacks "a refused start page save changes nothing" 'Forged'
has "a refused design save changes nothing" '/themes/gallery.css'

# ── Font and colours ──
START=(-d "csrf=$TOKEN" --data-urlencode 'title=Ada <Lovelace>' --data-urlencode 'intro=Hello & welcome.' -d 'lang=en')
DESIGN=(-d "csrf=$TOKEN" -d 'theme=gallery')
status "a colour that is none drops the palette" 303 "$(req POST /admin/design "${DESIGN[@]}" -d 'font=../evil' -d 'colors=own' --data-urlencode 'bg=red;}x' -d 'fg=%23fafafa' -d 'accent=%23ff0000')"
req GET / >/dev/null
lacks "an unknown font and a bad colour leave the theme alone" 'assets/custom.css'
status "a footer of several lines saves" 303 "$(req POST /admin/start "${START[@]}" --data-urlencode $'footer=© Ada\n\nSecond line')"
req GET / >/dev/null
has "a footer of two paragraphs prints two" '<div class="site-footer-text"><p>© Ada</p>'
has "a footer of two paragraphs prints two" '<p>Second line</p>'
status "tagline and footer save" 303 "$(req POST /admin/start "${START[@]}" --data-urlencode 'tagline=Reporter & <writer>' --data-urlencode 'footer=© Ada, https://example.org/me')"
status "font and colours save" 303 "$(req POST /admin/design "${DESIGN[@]}" -d 'font=inter' -d 'colors=own' -d 'bg=%23101010' -d 'fg=%23FAFAFA' -d 'accent=%23ff0000')"
req GET / >/dev/null
has "a design save keeps the start page" '<p class="site-tagline">Reporter &amp; &lt;writer&gt;</p>'
has "footer text links its address" '© Ada, <a href="https://example.org/me">example.org/me</a>'
lacks "own colours switch the dark variant off" 'name="color-scheme"'
lacks "own colours switch the dark variant off" 'class="fixed"'
has "own stylesheet is linked" '/assets/custom.css?v='
count "a chosen shipped font is preloaded" 'rel="preload"' 1
has "a chosen shipped font is preloaded" "<link rel=\"preload\" as=\"font\" type=\"font/woff2\" crossorigin href=\"$PREFIX/assets/fonts/inter-latin.woff2\">"
CUSTOM="$(grep -o '/assets/custom\.css?v=[a-f0-9]*' "$BODY" | head -1 || true)"
status "own stylesheet is served" 200 "$(req GET "$CUSTOM")"
header "the linked version is kept for long" 'Cache-Control: public, max-age=31536000, immutable'
has "own colours switch the dark variant off" 'color-scheme: dark;'
lacks "own colours switch the dark variant off" '--muted'
status "another version of the own stylesheet answers" 200 "$(req GET '/assets/custom.css?v=00000000')"
header "another version is not kept" 'Cache-Control: no-cache'
if grep -qiF 'immutable' "$HEAD"; then fail "another version is never immutable"; else ok "another version is never immutable"; fi
status "own stylesheet without a version answers" 200 "$(req GET /assets/custom.css)"
header "no version is not kept" 'Cache-Control: no-cache'
header "own stylesheet is CSS" 'text/css'
has "own stylesheet sets the colours" '--bg: #101010; --fg: #fafafa; --accent: #ff0000;'
has "own stylesheet names the shipped font" '--text: Inter, system-ui, sans-serif;'
lacks "own stylesheet loads no font file" '@font-face'
status "base.css is served" 200 "$(req GET /assets/base.css)"
has "base.css loads the shipped font" 'url("fonts/inter-latin.woff2")'
status "font file is served" 200 "$(req GET /assets/fonts/inter-latin.woff2)"
header "font file is a font" 'font/woff2'
GOT="$(req GET /assets/fonts/inter-LICENSE.txt)"
if [[ "$GOT" == 403 || "$GOT" == 404 ]]; then ok "only .woff2 is served from fonts/"; else fail "only .woff2 is served from fonts/ (status $GOT)"; fi
req GET /admin/design >/dev/null
has "the design form shows the own colours" 'value="#101010"'
has "the design form has own colours chosen" 'value="own" checked'
status "a start page save leaves the design alone" 303 "$(req POST /admin/start "${START[@]}" --data-urlencode 'tagline=Kept line')"
req GET / >/dev/null
has "a start page save keeps the theme" '/themes/gallery.css'
has "a start page save keeps font and colours" '/assets/custom.css?v='
status "a device font saves" 303 "$(req POST /admin/design "${DESIGN[@]}" -d 'font=serif')"
req GET / >/dev/null
has "a device font is linked" '/assets/custom.css?v='
lacks "a device font is not preloaded" 'rel="preload"'
status "theme colours return to the theme" 303 "$(req POST /admin/design "${DESIGN[@]}" -d 'colors=theme' -d 'bg=%23101010' -d 'fg=%23fafafa' -d 'accent=%23ff0000')"
req GET / >/dev/null
has "theme colours are back" '<meta name="color-scheme" content="light dark">'
lacks "no own stylesheet is left" 'assets/custom.css'
lacks "gallery preloads nothing" 'rel="preload"'
status "paper is picked without a font" 303 "$(req POST /admin/design -d "csrf=$TOKEN" -d 'theme=paper')"
req GET / >/dev/null
count "paper preloads its font" 'rel="preload"' 1
has "paper preloads its font" "<link rel=\"preload\" as=\"font\" type=\"font/woff2\" crossorigin href=\"$PREFIX/assets/fonts/source-serif-4-latin.woff2\">"
status "paper takes a device font" 303 "$(req POST /admin/design -d "csrf=$TOKEN" -d 'theme=paper' -d 'font=sans')"
req GET / >/dev/null
lacks "a chosen device font wins over the theme's" 'rel="preload"'
req GET /admin/design >/dev/null
has "the paper card draws a feed" '<rect x="30" y="8" width="60" height="34"'
status "the theme is gallery again" 303 "$(req POST /admin/design "${DESIGN[@]}")"
req GET /admin/design >/dev/null
has "the gallery card draws a grid" '<rect x="80" y="40" width="30" height="22"'
status "mono is picked without a font" 303 "$(req POST /admin/design -d "csrf=$TOKEN" -d 'theme=mono')"
req GET / >/dev/null
count "mono preloads its font" 'rel="preload"' 1
has "mono preloads its font" "<link rel=\"preload\" as=\"font\" type=\"font/woff2\" crossorigin href=\"$PREFIX/assets/fonts/inter-latin.woff2\">"
req GET /admin/design >/dev/null
has "the mono card draws a list" '<rect x="10" y="20" width="100" height="1"'
req GET /admin/start >/dev/null
has "the start form explains the statement" 'The first paragraph is shown large'
status "the theme is gallery again" 303 "$(req POST /admin/design "${DESIGN[@]}")"
req GET /admin/design >/dev/null
has "colour fields start from the theme's background" 'value="#ffffff"'
has "colour fields start from the theme's text colour" 'value="#111111"'
has "the design form has theme colours chosen" 'value="theme" checked'

# ── Entry with an image ──
php -r '
  $im = imagecreatetruecolor(2400, 1600);
  imagefilledrectangle($im, 0, 0, 2400, 1600, imagecolorallocate($im, 200, 80, 40));
  imagefilledellipse($im, 1200, 800, 900, 900, imagecolorallocate($im, 250, 240, 220));
  imagejpeg($im, $argv[1], 90);
' "$WORK/photo.jpg"
printf '<?php echo "owned"; ?>' >"$WORK/shell.jpg"

status "entry form opens" 200 "$(req GET /admin/entries/new)"
has "a new entry starts as a page" 'value="page" checked'
has "the entry form has the credit field" 'name="credit" maxlength="120"'
status "entry without a title is refused" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=')"
has "a refused entry names the error in its title" '<title>Error: Admin – Baselayer</title>'
has "the notice links the title field" 'id="error"><a href="#title">'
has "the title field is marked invalid" 'aria-invalid="true" aria-describedby="error"'
status "a PHP file named .jpg is refused" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=Evil' -F "image=@$WORK/shell.jpg;type=image/jpeg")"
has "the notice links the image field" '<a href="#image">'
has "the image field is marked invalid" 'aria-invalid="true" aria-describedby="image-help error"'
status "a javascript: link is refused" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=Evil' -F 'link=javascript:alert(1)')"
has "the notice links the link field" '<a href="#link">'
has "the link field is marked invalid" 'aria-invalid="true" aria-describedby="link-help error"'
status "entry with image saves" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=First Work' -F 'summary=A <b>short</b> line.' -F $'text=# Heading\n\nBody with https://example.org/x.' -F 'link=example.org/story' -F 'label=Read <it>' -F 'info=GEO · June <2025>' -F "image=@$WORK/photo.jpg;type=image/jpeg")"
req GET /admin >/dev/null
has "the new entry is named in the notice" 'now comes first'
has "the notice links the new entry" "<a href=\"$PREFIX/first-work\">"
ID="$(grep -o 'admin/edit/[a-f0-9]*' "$BODY" | sed -n 1p | cut -d/ -f3 || true)"
status "a refused edit answers 422" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F "id=$ID" -F kind=entries -F 'title=' -F 'alt=Typed alt' -F 'credit=Typed credit' -F 'label=Typed label')"
has "a refused edit keeps the typed alt text" 'value="Typed alt"'
has "a refused edit keeps the typed credit" 'value="Typed credit"'
has "a refused edit keeps the typed label" 'value="Typed label"'
status "a refused edit with the image tick answers 422" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F "id=$ID" -F kind=entries -F 'title=' -F removeImage=1)"
has "a refused edit keeps the tick that removes the image" 'name="removeImage" value="1" checked'
status "a refused new entry answers 422" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=' -F 'alt=Typed new alt' -F 'slug=typed-slug')"
has "a refused new entry keeps the typed alt text" 'value="Typed new alt"'
has "a refused new entry keeps the typed address" 'value="typed-slug"'
has "a refused new entry shows the typed address" '<details class="panel slug" open>'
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
has "an image without a description is silent" 'alt=""'
lacks "an image without a description takes no title" 'alt="First Work"'
count "one lead image on the start page without a start image" 'fetchpriority="high"' 1
has "footer links the page" '/impressum'
has "info line shows on the start page" '<p class="entry-info">GEO · June &lt;2025&gt;</p>'
IMAGE="$(grep -o '/media/[a-f0-9]*-480\.webp' "$BODY" | head -1 || true)"
status "image is served" 200 "$(req GET "$IMAGE")"
header "image is served as WebP" 'image/webp'

status "entry page opens" 200 "$(req GET /first-work)"
has "an entry page prints its image in a figure" '<figure class="item-image"><img'
count "one lead image on an entry page" 'fetchpriority="high"' 1
has "info line shows on the entry page" '<p class="item-info">GEO · June &lt;2025&gt;</p>'
has "text heading renders" '<h2>Heading</h2>'
has "bare address became a link" '<a href="https://example.org/x">example.org/x</a>'
has "link got https and shows its label" '<a href="https://example.org/story">Read &lt;it&gt;</a>'
status "old WordPress form with a trailing slash opens" 200 "$(req GET /first-work/)"
status "same title got a numbered address" 200 "$(req GET /first-work-2)"
status "page opens" 200 "$(req GET /impressum)"
lacks "a page stores no info line" 'Hidden'

# ── Image on the start page ──
HOME_FORM=(-F "csrf=$TOKEN" -F 'title=Ada' -F 'tagline=Kept line' -F 'intro=Hello.' -F 'lang=en')
status "start page image saves" 303 "$(req POST /admin/start "${HOME_FORM[@]}" -F 'alt=Ada at <work>' -F "image=@$WORK/photo.jpg;type=image/jpeg")"
req GET / >/dev/null
has "start page shows its image" '<figure class="intro-image">'
count "one lead image on the start page with a start image" 'fetchpriority="high"' 1
if [[ "$(grep -o '<img' "$BODY" | wc -l)" == "$(($(grep -o 'loading="lazy"' "$BODY" | wc -l) + 1))" ]]; then ok "every other image is lazy"; else fail "every other image is lazy"; fi
has "start page image has its alt text" 'alt="Ada at &lt;work&gt;"'
lacks "an image without a credit prints no caption" '<figcaption'
has "start page title carries the tagline" '<title>Ada – Kept line</title>'
has "a start page save keeps the theme beside an image" '/themes/gallery.css'
status "a kept image takes a credit" 303 "$(req POST /admin/start "${HOME_FORM[@]}" -F 'alt=Ada at <work>' -F 'credit=Foto: <Ada> / Agentur')"
req GET / >/dev/null
has "the credit shows escaped on the start page" '<figcaption class="credit">Foto: &lt;Ada&gt; / Agentur</figcaption>'
count "only the image with a credit prints a caption" '<figcaption' 1
status "an entry with image and text takes a credit" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=Credited Work' -F $'text=Body.\n\n## Sub\n\n- one\n- two' -F 'credit=By <Grace>' -F "image=@$WORK/photo.jpg;type=image/jpeg")"
req GET /credited-work >/dev/null
has "the credit shows escaped on the entry page" '<figcaption class="credit">By &lt;Grace&gt;</figcaption></figure>'
has "a text renders a sub-heading and a list" '<h3>Sub</h3>'
has "a text renders a sub-heading and a list" '<li>one</li>'
req GET / >/dev/null
if grep -Eq '<figure class="entry-image"><img [^>]*><figcaption class="credit">By &lt;Grace&gt;</figcaption></figure>' "$BODY"; then ok "the credit shows on the entry's card"; else fail "the credit shows on the entry's card"; fi
count "a card's credit adds one caption" '<figcaption' 2
# With an entry image, a page and the start page image in place.
for path in /admin /admin/entries/new /admin/pages/new "/admin/edit/$ID" /admin/start /admin/design /admin/account; do
  status "$path opens" 200 "$(req GET "$path")"
  clean "$path"
  lacks "$path has no counter element" 'char-count'
  if [[ "$path" == /admin/start ]]; then
    has "the start form has the credit field" 'name="credit" maxlength="120"'
    has "the footer field takes several lines" '<textarea id="footer" name="footer" rows="3" maxlength="600"'
  fi
  header_is "$path allows the admin script and blob: images only" "$ADMIN_CSP"
done
status "a PHP file as start page image is refused" 303 "$(req POST /admin/start "${HOME_FORM[@]}" -F "image=@$WORK/shell.jpg;type=image/jpeg")"
req GET /admin/start >/dev/null
has "the refusal is reported" 'class="notice error" role="alert"'
lacks "a flashed error is an alert" 'role="status"'
req GET / >/dev/null
has "the refused upload keeps the old image" '<figure class="intro-image">'
BEFORE="$(find "$DOCROOT/media" -name '*.webp' | wc -l | tr -d ' ')"
status "start page image is removed" 303 "$(req POST /admin/start "${HOME_FORM[@]}" -F 'removeImage=1')"
req GET / >/dev/null
lacks "start page shows no image" 'intro-image'
AFTER="$(find "$DOCROOT/media" -name '*.webp' | wc -l | tr -d ' ')"
if [[ "$((BEFORE - AFTER))" == 3 ]]; then ok "its three files are gone"; else fail "its three files are gone ($BEFORE before, $AFTER after)"; fi
count "two entry images without a start image" '<figure class="entry-image">' 2
count "the first of two entry images is the lead image" 'fetchpriority="high"' 1
count "the second entry image is lazy" 'loading="lazy"' 1
req GET /admin >/dev/null
CREDITED="$(grep -o 'admin/edit/[a-f0-9]*' "$BODY" | sed -n 1p | cut -d/ -f3 || true)"
status "the credited entry is deleted" 303 "$(req POST /admin/delete -d "csrf=$TOKEN" -d "id=$CREDITED" -d kind=entries)"
status "a refused first start page image answers" 303 "$(req POST /admin/start "${HOME_FORM[@]}" -F 'alt=Typed start alt' -F 'credit=Typed start credit' -F "image=@$WORK/shell.jpg;type=image/jpeg")"
req GET /admin/start >/dev/null
has "the refused first image keeps its typed alt text" 'value="Typed start alt"'
has "the refused first image keeps its typed credit" 'value="Typed start credit"'
req GET /admin/start >/dev/null
lacks "the typed alt text is shown once" 'Typed start alt'
lacks "the typed credit is shown once" 'Typed start credit'
status "the language changes" 303 "$(req POST /admin/start "${HOME_FORM[@]}" -F 'lang=de')"
req GET /admin/start >/dev/null
has "the notice is in the new language" '<span>Startseite gespeichert.</span>'
has "a saved start page is a status" 'class="notice" role="status"'
has "its link is in the new language" '>Ansehen</a>'
status "the language changes back" 303 "$(req POST /admin/start "${HOME_FORM[@]}")"
req GET /admin/start >/dev/null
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
header_is "a move returns to the moved row" "Location: $PREFIX/admin#up-$ID"
req GET /admin >/dev/null
has "the moved row carries the button the address names" "id=\"up-$ID\""
if [[ "$(grep -o 'admin/edit/[a-f0-9]*' "$BODY" | sed -n 1p | cut -d/ -f3)" == "$ID" ]]; then ok "moved entry leads"; else fail "moved entry leads"; fi
status "wrong CSRF token is refused" 403 "$(req POST /admin/delete -d 'csrf=0000' -d "id=$ID")"
status "cross-site POST is refused" 403 "$(req POST /admin/delete -H 'Sec-Fetch-Site: cross-site' -d "csrf=$TOKEN" -d "id=$ID")"
status "delete" 303 "$(req POST /admin/delete -d "csrf=$TOKEN" -d "id=$ID")"
req GET /admin >/dev/null
has "the deleted entry is named in the notice" '“First Work” is deleted.'
if find "$DOCROOT/media" -name '*.webp' | grep -q .; then fail "deleting an entry deletes its images"; else ok "deleting an entry deletes its images"; fi
status "deleted entry is gone" 404 "$(req GET /first-work)"
if [[ -s "$DOCROOT/data/site.bak.php" ]]; then ok "previous version is kept"; else fail "previous version is kept"; fi
MODE="$(php -r 'printf("%o", fileperms($argv[1]) & 0777);' "$DOCROOT/data/auth.bak.php")"
if [[ "$MODE" == 600 ]]; then ok "the backup of auth.php is 0600"; else fail "the backup of auth.php is 0600 (mode $MODE)"; fi

# ── Link-only entry ──
status "link-only entry saves" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=Linked Story' -F 'summary=Told elsewhere.' -F 'link=example.org/linked')"
status "entry with a text saves" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F 'title=Third Work' -F 'text=Body of the third.')"
req GET /admin >/dev/null
if grep -q 'class="chip host">.*example\.org' "$BODY"; then ok "the list shows a link's host"; else fail "the list shows a link's host"; fi
TEXT="$(grep -o 'admin/edit/[a-f0-9]*' "$BODY" | sed -n 1p | cut -d/ -f3 || true)"
LINKED="$(grep -o 'admin/edit/[a-f0-9]*' "$BODY" | sed -n 2p | cut -d/ -f3 || true)"
req GET "/admin/edit/$LINKED" >/dev/null
has "the edit form derives the link choice" 'value="link" checked'
req GET "/admin/edit/$TEXT" >/dev/null
has "the edit form derives the page choice" 'value="page" checked'
req GET /admin/entries/new >/dev/null
has "the form explains a link-only entry" 'has no page; its card opens the link'
req GET /admin/pages/new >/dev/null
lacks "a page's form leaves the link-only rule out" 'has no page'
req GET / >/dev/null
has "link-only card links through its title" '<h2><a href="https://example.org/linked">Linked Story</a></h2>'
lacks "the card is no link itself" '<a class="entry-card"'
has "a link-only card prints its host" '<p class="entry-link">example.org <span aria-hidden="true">→</span></p>'
count "a card with a page prints no link line" 'class="entry-link"' 1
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

# ── What a click on an entry does ──
status "a link choice needs a link" 422 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F click=link -F 'title=No link' -F 'text=Typed body')"
has "a refused link choice stays chosen" 'value="link" checked'
has "a refused link choice keeps the typed text" 'Typed body'
status "a link choice saves" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F click=link -F 'title=Dropped' -F 'text=Secret body' -F 'link=example.org/d' -F 'label=Read <it>')"
req GET / >/dev/null
has "a link-only card prints its label" 'Read &lt;it&gt; <span aria-hidden="true">→</span>'
count "a second link-only card adds one link line" 'class="entry-link"' 2
status "a link choice has no page" 301 "$(req GET /dropped)"
req GET /admin >/dev/null
has "the notice of a link entry leads to the start page" "<a href=\"$PREFIX/\">"
req GET "/admin/edit/$(grep -o 'admin/edit/[a-f0-9]*' "$BODY" | sed -n 1p | cut -d/ -f3)" >/dev/null
lacks "a link choice drops the text" 'Secret body'
req GET /admin/entries/new >/dev/null
has "a new entry starts as a link" 'value="link" checked'
if grep -qF 'class="card-link" data-link' "$BODY" && grep -qF 'data-link' "$DOCROOT/assets/admin.js"; then ok "the entry preview has a link line"; else fail "the entry preview has a link line"; fi
status "a page choice saves" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=entries -F click=page -F 'title=Kept' -F 'text=Shown body' -F 'link=example.org/k')"
status "a page choice has a page" 200 "$(req GET /kept)"
has "a page choice keeps the text" 'Shown body'
req GET / >/dev/null
has "a card with a page and a link opens the page" "<h2><a href=\"$PREFIX/kept\">Kept</a></h2>"
count "a card with a page and a link prints no link line" 'class="entry-link"' 2
req GET /admin/entries/new >/dev/null
has "a new entry starts as a page again" 'value="page" checked'
status "a page ignores the link choice" 303 "$(req POST /admin/save -F "csrf=$TOKEN" -F kind=pages -F click=link -F 'title=About' -F 'text=About body')"
req GET /about >/dev/null
has "a page keeps its text" 'About body'

# ── Order by drag ──
first_row() {
  req GET /admin >/dev/null
  grep -o 'admin/edit/[a-f0-9]*' "$BODY" | sed -n 1p | cut -d/ -f3
}
# order <kind> <id…> – posts the ids in the given order and prints the status.
order() {
  local kind="$1" id args=()
  shift
  for id in "$@"; do args+=(-d "ids[]=$id"); done
  req POST /admin/order -d "csrf=$TOKEN" -d "kind=$kind" "${args[@]}"
}
req GET /admin >/dev/null
mapfile -t IDS < <(grep -o 'value="[a-f0-9]*" form="order-entries"' "$BODY" | cut -d'"' -f2)
mapfile -t REVERSED < <(printf '%s\n' "${IDS[@]}" | tac)
LEAD="${IDS[0]:-}"
LAST="${REVERSED[0]:-}"
if [[ "${#IDS[@]}" -ge 3 && "$LEAD" != "$LAST" ]]; then ok "the list names its ids in order"; else fail "the list names its ids in order (found ${#IDS[@]})"; fi
status "an order without the token is refused" 403 "$(req POST /admin/order -d 'csrf=0000' -d 'kind=entries' -d "ids[]=$LAST")"
status "a partial order answers" 303 "$(order entries "${REVERSED[@]:0:${#REVERSED[@]}-1}")"
if [[ "$(first_row)" == "$LEAD" ]]; then ok "a partial order is ignored"; else fail "a partial order is ignored"; fi
status "an order with a repeated id answers" 303 "$(order entries "${REVERSED[@]:0:${#REVERSED[@]}-1}" "$LAST")"
if [[ "$(first_row)" == "$LEAD" ]]; then ok "a repeated id is ignored"; else fail "a repeated id is ignored"; fi
status "an order with an unknown id answers" 303 "$(order entries "${REVERSED[@]}" 0123456789abcdef)"
if [[ "$(first_row)" == "$LEAD" ]]; then ok "an unknown id is ignored"; else fail "an unknown id is ignored"; fi
status "an order of the other kind answers" 303 "$(order pages "${REVERSED[@]}")"
if [[ "$(first_row)" == "$LEAD" ]]; then ok "an id of the other kind is ignored"; else fail "an id of the other kind is ignored"; fi
lacks "an ignored order is not confirmed" 'Order saved.'
status "a full order answers" 303 "$(order entries "${REVERSED[@]}")"
if [[ "$(first_row)" == "$LAST" ]]; then ok "a full order is stored"; else fail "a full order is stored"; fi
has "a stored order is confirmed" 'Order saved.'
req GET / >/dev/null
has "the start page still lists the entries" 'Third Work'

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
# The head is never a theme's: this one must not load.
sed 's/fixture-home/fixture-head/' "$DOCROOT/themes/fixture/home.php" >"$DOCROOT/themes/fixture/head.php"
sed 's/fixture-home/fixture-404/' "$DOCROOT/themes/fixture/home.php" >"$DOCROOT/themes/fixture/404.php"
cat >"$DOCROOT/themes/fixture/admin/content.php" <<'PHP'
<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;
?>
<p>fixture-admin</p>
PHP
php -r 'imagewebp(imagecreatetruecolor(8, 8), $argv[1]);' "$DOCROOT/themes/fixture/logo.webp"
# The one script and seven files the whitelist must not serve.
for file in themes/fixture/{script.js,other.js,sub/script.js,notes.txt} "${FIXTURE[@]:2}"; do
  printf '// fixture\n' >"$DOCROOT/$file"
done
# Under Apache the test runs as root: www-data needs to read the files and enter the folders.
chmod -R a+rX "${FIXTURE[@]/#/$DOCROOT/}"

status "fixture theme is picked" 303 "$(req POST /admin/design -d "csrf=$TOKEN" -d 'theme=fixture')"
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
req GET /admin/design >/dev/null
has "a theme without a drawing keeps the swatch" '<rect x="12" y="51" width="34" height="9"'
header_is "the admin keeps its own policy beside a theme script" "$ADMIN_CSP"
lacks "the admin loads no theme script" 'themes/fixture/script.js'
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
header_is "a theme script opens script-src on public pages" "${CSP/font-src \'self\'; /font-src \'self\'; script-src \'self\'; }"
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

/**
 * @var App $app
 * @var string $title
 * @var string $description
 * @var string $canonical
 * @var array{id: string, w: int, h: int, widths: list<int>, alt: string, credit: string}|null $image
 * @var string $content
 */
?>
<head>
<?= $app->view('head', ['title' => $title, 'description' => $description, 'canonical' => $canonical, 'image' => $image, 'base' => false]) ?>
</head>
<div id="fixture-layout"><?= $content ?></div>
PHP
chmod a+r "$DOCROOT/themes/fixture/item.php" "$DOCROOT/themes/fixture/layout.php"
req GET /third-work >/dev/null
has "theme template replaces the entry page" 'id="fixture-item"'
has "theme template replaces the layout" '<div id="fixture-layout">'
status "a shipped font is chosen beside the fixture theme" 303 "$(req POST /admin/design -d "csrf=$TOKEN" -d 'theme=fixture' -d 'font=inter')"
req GET /third-work >/dev/null
has "an own layout prints the shared head" 'rel="icon"'
has "an own layout prints the shared head" "<link rel=\"stylesheet\" href=\"$PREFIX/themes/fixture.css?v="
has "an own layout prints the shared head" "<script defer src=\"$PREFIX/themes/fixture/script.js?v="
has "an own layout prints the shared head" '<title>Third Work – '
for part in 'assets/base.css' 'assets/custom.css' 'rel="preload"' 'name="color-scheme"'; do
  lacks "an own layout opts out of the base styles" "$part"
done
lacks "a theme folder never replaces the head" 'fixture-head'
status "the head is not served as a file" 404 "$(req GET /themes/fixture/head.php)"
status "theme is reset" 303 "$(req POST /admin/design -d "csrf=$TOKEN" -d 'theme=gallery')"
req GET / >/dev/null
has "the shared templates are back" 'class="entries"'
header_is "a theme without a script keeps the policy" "$CSP"
lacks "a public page of a signed-in owner loads no admin script" 'admin.js'

# ── Icon ──
pngs() { find "$DOCROOT/media" -name "*${1:-}.png" 2>/dev/null | wc -l | tr -d ' '; }
ICON_FORM=(-F "csrf=$TOKEN" -F 'theme=gallery')
req GET /admin/design >/dev/null
has "the design form shows the icon in effect" "class=\"preview\" src=\"$PREFIX/favicon.svg?v="
lacks "the remove tick shows only with an icon" 'name="removeIcon"'
status "an icon upload answers" 303 "$(req POST /admin/design "${ICON_FORM[@]}" -F "icon=@$WORK/photo.jpg;type=image/jpeg")"
if [[ "$(pngs -32)" == 1 && "$(pngs -180)" == 1 ]] \
  && php -r 'foreach (glob($argv[1] . "/*-180.png") as $f) { $i = getimagesize($f); exit($i[0] === 180 && $i[1] === 180 && $i[2] === IMAGETYPE_PNG ? 0 : 1); } exit(1);' "$DOCROOT/media"; then
  ok "an icon upload stores two PNG files"
else
  fail "an icon upload stores two PNG files"
fi
for path in / /admin; do
  req GET "$path" >/dev/null
  has "the head links the uploaded icon" "<link rel=\"icon\" type=\"image/png\" sizes=\"32x32\" href=\"$PREFIX/media/"
  has "the head links the uploaded icon" "<link rel=\"apple-touch-icon\" href=\"$PREFIX/media/"
  lacks "the head links the uploaded icon" 'favicon.svg'
done
req GET / >/dev/null
ICON="$(grep -o '/media/[a-f0-9]*-32\.png' "$BODY" | head -1 || true)"
status "the icon is served as PNG" 200 "$(req GET "$ICON")"
header "the icon is served as PNG" 'Content-Type: image/png'
[[ "$APACHE" == 0 ]] || header "the icon is served as PNG" 'immutable'
status "the letter still answers beside an icon" 200 "$(req GET /favicon.svg)"
req GET /admin/design >/dev/null
has "the design form shows the uploaded icon" "class=\"preview\" src=\"$PREFIX/media/"
has "the design form offers to remove the icon" 'name="removeIcon" value="1"'
php -r '
  $im = imagecreatetruecolor(300, 200);
  imagealphablending($im, false);
  imagesavealpha($im, true);
  imagefilledrectangle($im, 0, 0, 299, 199, imagecolorallocatealpha($im, 0, 0, 0, 127));
  imagefilledellipse($im, 150, 100, 120, 120, imagecolorallocatealpha($im, 200, 80, 40, 0));
  imagepng($im, $argv[1]);
' "$WORK/logo.png"
status "a second icon upload answers" 303 "$(req POST /admin/design "${ICON_FORM[@]}" -F "icon=@$WORK/logo.png;type=image/png")"
if [[ "$(pngs)" == 2 ]] && ! find "$DOCROOT/media" -name "${ICON##*/}" | grep -q .; then ok "a new icon deletes the old files"; else fail "a new icon deletes the old files (found $(pngs))"; fi
# The centred square of the 300 by 200 source: its corner is clear, its middle is not.
if php -r 'foreach (glob($argv[1] . "/*-32.png") as $f) { $im = imagecreatefrompng($f); exit(imagecolorat($im, 0, 0) >> 24 === 127 && imagecolorat($im, 16, 16) >> 24 === 0 ? 0 : 1); } exit(1);' "$DOCROOT/media"; then
  ok "a transparent icon stays transparent"
else
  fail "a transparent icon stays transparent"
fi
status "a refused icon saves the other fields" 303 "$(req POST /admin/design -F "csrf=$TOKEN" -F 'theme=mono' -F "icon=@$WORK/shell.jpg;type=image/jpeg")"
req GET /admin/design >/dev/null
has "a refused icon saves the other fields" 'class="notice error" role="alert"'
req GET / >/dev/null
has "a refused icon saves the other fields" '/themes/mono.css'
has "a refused icon keeps the stored one" "sizes=\"32x32\" href=\"$PREFIX/media/"
status "a design save without a file keeps the icon" 303 "$(req POST /admin/design "${ICON_FORM[@]}")"
if [[ "$(pngs)" == 2 ]]; then ok "a design save without a file keeps the icon"; else fail "a design save without a file keeps the icon (found $(pngs))"; fi
status "the remove tick answers" 303 "$(req POST /admin/design "${ICON_FORM[@]}" -F 'removeIcon=1')"
req GET / >/dev/null
if [[ "$(pngs)" == 0 ]]; then ok "the remove tick brings the letter back"; else fail "the remove tick brings the letter back (found $(pngs) PNG files)"; fi
has "the remove tick brings the letter back" "<link rel=\"icon\" type=\"image/svg+xml\" href=\"$PREFIX/favicon.svg?v="
lacks "the remove tick brings the letter back" 'apple-touch-icon'
# Real images in the places the whitelist leaves out: another type in media/, a PNG elsewhere, a PNG one folder deeper.
mkdir -p "$DOCROOT/media/sub"
for file in media/stray.gif themes/fixture/logo.png media/sub/icon.png assets/stray.png; do
  cp "$WORK/logo.png" "$DOCROOT/$file"
done
chmod -R a+rX "$DOCROOT/media/stray.gif" "$DOCROOT/media/sub" "$DOCROOT/themes/fixture/logo.png" "$DOCROOT/assets/stray.png"
for path in /media/stray.gif /assets/stray.png /themes/fixture/logo.png /media/sub/icon.png; do
  status "only the icon's type joins the whitelist" 404 "$(req GET "$path")"
done
rm -rf "$DOCROOT/media/stray.gif" "$DOCROOT/media/sub"

# ── Logout, throttle ──
status "logout" 303 "$(req POST /admin/logout -d "csrf=$TOKEN")"
status "admin asks for the password again" 200 "$(req GET /admin/settings)"
has "login form shows" 'autocomplete="current-password"'
TOKEN="$(csrf)"
status "signed out, a POST shows the login form" 200 "$(req POST /admin/design -d "csrf=$TOKEN" -d 'theme=mono')"
has "signed out, a POST is answered by the login form" 'autocomplete="current-password"'
req GET / >/dev/null
has "signed out, a POST changes nothing" '/themes/gallery.css'
for _ in 1 2 3 4 5; do
  LAST="$(req POST /admin/login -d "csrf=$TOKEN" -d 'password=wrong wrong wrong')"
done
status "wrong password is refused" 401 "$LAST"
has "a wrong password names the error in its title" '<title>Error: Admin – Baselayer</title>'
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
status "content list opens after login" 200 "$(req GET /admin)"
lacks "a page that is not refused has no error in its title" '<title>Error'
has "content list shows the remaining entry" 'First Work'

# ── Password change ──
cp "$JAR" "$WORK/old-jar"
req GET /admin/account >/dev/null
TOKEN="$(csrf)"
NEW='a new and longer passphrase'
status "password change needs the current password" 422 "$(req POST /admin/password -d "csrf=$TOKEN" -d 'current=wrong wrong wrong' --data-urlencode "password=$NEW" --data-urlencode "repeat=$NEW")"
status "password change succeeds" 303 "$(req POST /admin/password -d "csrf=$TOKEN" --data-urlencode "current=$PASSWORD" --data-urlencode "password=$NEW" --data-urlencode "repeat=$NEW")"
header_is "a password change leads back to the account page" "Location: $PREFIX/admin/account"
status "this browser stays signed in" 200 "$(req GET /admin/account)"
has "this browser sees the account form" 'name="current"'
curl -s -o "$BODY" -b "$WORK/old-jar" "$BASE_URL/admin/account"
has "a password change ends other sessions" 'autocomplete="current-password"'
lacks "the old session sees no account form" 'name="current"'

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
