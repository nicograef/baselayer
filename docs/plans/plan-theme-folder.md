# Plan: Theme folder, info line and search-engine files

> Source PRD: docs/prds/prd-theme-folder.md

## Goal

An entry carries an info line, and a link-only entry has no page.
The sitemap dates its addresses, and the "not found" page is `noindex`.
A theme may bring a folder with its own public templates, one script and WebP images.

## Architectural decisions

- **Schema**: `Item` gains `info` (string, one line, 120 characters) and `updated` (int, Unix time, 0 = unknown). Stored data without them reads as `''` and `0`.
- **Page rule**: `has_page(array $item, string $kind): bool` in `helpers.php` is the one test. It is true for a page, and for an entry with text or without a link.
- **Redirect**: a link-only entry's address answers 301 with `Location: App::url()` and `Cache-Control: no-cache`. The body is empty.
- **Dates**: `<lastmod>` is `gmdate('Y-m-d', $time)` and follows `</loc>` on the same line. A time of 0 prints no `<lastmod>`.
- **Start page date**: its time is `filemtime()` of `data/site.php`. Theme files do not count: a deploy renews their times without a change of content.
- **Template override**: `App::view()` checks `themes/<theme()>/<name>.php` for `layout`, `home`, `item` and `404` only. Any other name loads from `app/templates/`.
- **Theme files**: `^themes/[\w-]+/(script\.js|[\w-]+\.webp)$` is served as a file, by the same rule in `.htaccess` and `index.php`.
- **Theme file addresses**: a theme file is cached for good, so its address comes from `App::asset()` only. A stylesheet references no theme image.
- **Script**: `App::themeScript(): string` returns `asset('themes/<theme()>/script.js')` when that file exists, else `''`. Layout and headers both use it.
- **CSP**: `App::headers(bool $admin)` inserts `script-src 'self'; ` after `font-src 'self'; ` when `$admin` is false and `themeScript()` is not `''`.
- **Theme interface**: the template variables and the public methods of `App`. `themeScript()` joins them.
- **Fixture theme**: `tests/smoke.sh` writes it into `$DOCROOT` with heredocs, and `cleanup()` removes it. The repository holds no fixture files.
- **Smoke check names**: the names quoted in this plan are binding, one assertion per name. The criteria count them in the output of `VERBOSE=1`.

## Inventory

- `public/app/helpers.php — Types` — the `Item` shape that gains `info` and `updated`.
- `public/app/helpers.php — field()` — cuts `info` to one line and 120 characters.
- `public/app/Store.php — item()` — normalises every stored and submitted item.
- `public/app/Admin.php — save()` — builds the item from the form; sets `info` and `updated`.
- `public/app/templates/admin/edit.php` — the form; its `@var` repeats the item shape.
- `public/app/lang.php — STRINGS` — both languages; a unit test compares the keys. `f_link_help` is the help of the link field.
- `public/app/templates/home.php` — the shared card with `<a class="entry-card">` and `<h2>`.
- `public/app/templates/item.php` — the entry's page and its pager; its `@var` repeats the item shape.
- `public/app/templates/layout.php` — the shared `<head>`, where the script tag goes.
- `public/app/App.php — view()` — the one place a template file is chosen. It calls `extract()`, so it gains no local variable.
- `public/app/App.php — headers()` — sends the CSP; `run()` calls it once, before it routes.
- `public/app/App.php — item()` — routes a slug, renders the 404 page, picks `previous` and `next`.
- `public/app/App.php — sitemap()` — lists the start page and every item.
- `public/app/App.php — asset()` — already gives any file's address with its change time.
- `public/app/App.php — theme()` — falls back to `paper` when the stylesheet is missing.
- `public/.htaccess` — the file whitelist, the cache `FilesMatch`, DEFLATE and the `AddType` lines.
- `public/index.php` — the same whitelist for the built-in server; parseable by PHP 7.0.
- `public/themes/paper.css`, `gallery.css`, `mono.css` — each styles `.entry p` small and muted, which also matches `p.entry-info`.
- `tests/unit.php` — prints only failures. A criterion proves a case exists by its name in the file.
- `tests/smoke.sh — req()`, `status()`, `has()`, `lacks()`, `header()` — the smoke helpers. Each prints one `PASS:` line, with `VERBOSE` only.
- `tests/smoke.sh — cleanup()` — the exit trap; it runs after an aborted run too.
- `tests/smoke.sh — HOME_FORM` — a settings form with `-F`; a settings POST without `title` blanks the title.
- `tests/apache.sh` — runs `tests/smoke.sh` as root against Apache, in the web root and a subfolder.
- `.github/workflows/ci.yml — apache` — installs Apache with mod_php and runs `sudo make apache`.
- `Makefile — check-docs` — applies the prose caps to `README.md`, `AGENTS.md` and `docs/`; `HANDBOOK` names the clone.

## Open questions / Risks

- The PRD fails the docs scan today, on the prose caps only. Phase 1 rewraps it, so every later phase can run the scan.
- Without a handbook clone `make check-docs` prints `skipped` and exits 0. The criteria pass `HANDBOOK=<clone>`, the clone's path.
- Where Apache is missing, install it as `.github/workflows/ci.yml — apache` does. Phase 4 is done when its Apache criterion passes there.
- If Apache cannot be installed, Phase 4 stays open until CI's `apache` job passes on the pushed commit.
- `make apache VERBOSE=1` hands `VERBOSE` to the test through `sudo`; a plain environment variable would be dropped.
- New entries lead the list. The new smoke sections sit after "Reorder, delete", so the index-based checks before them keep their order.
- Under Apache the test runs as root. The fixture files need mode 644 and folders 755, or `www-data` cannot read them.
- PHP's built-in server picks its own type for `.js`. The type check runs under Apache only.
- A sitemap check with today's date would fail at midnight. The checks match the tag and the date format, not the day.
- A site that used link-only entries as pages loses those pages. No site is live, so nothing is migrated.

## Phase 1: Item fields

**Depends on**: none

**Files**: public/app/helpers.php, public/app/Store.php, public/app/Admin.php, public/app/lang.php, public/app/templates/admin/edit.php, public/app/templates/home.php, public/app/templates/item.php, public/themes/paper.css, public/themes/gallery.css, public/themes/mono.css, tests/unit.php, tests/smoke.sh, docs/prds/prd-theme-folder.md

### What to build

`Types` adds `info: string` and `updated: int` to `Item`. `Store::item()` reads `info` with `field($raw['info'] ?? '', 120)`.
It keeps `updated` when it is an integer above 0, else 0.
`Admin::save()` passes `self::post('info', 120)` for an entry and `''` for a page, and `'updated' => time()`. `Admin::move()` stays as it is.

The edit form shows the info field for entries only, directly below the title, with `maxlength="120"` and a help line.
`lang.php` gains `f_info` and `f_info_help` in German and English.
The help names two examples: a publication with a date, and a technique with a year.

The shared card prints `<p class="entry-info">` before its `<h2>`. The entry's page prints `<p class="item-info">` before its `<h1>`.
Both go through `e()`, and an empty info line prints nothing.
The `@var` shapes in `item.php` and `edit.php` gain `info` and `updated`. No template prints `updated`.

Each shipped theme styles `.item-info` as a small muted line. Its `.entry p` rule already styles `.entry-info`.
`paper.css` and `mono.css` also set `.entry-info { margin-top: 0 }`; `gallery.css` needs no reset.

Unit, by name:

- "item cuts the info line to one line and 120 characters".
- "item has no info line by default".
- "item keeps a change time".
- "item has no change time by default": one assertion covers a missing, a negative and a non-integer value.

Smoke: "entry with image saves" also sends `info=GEO · June <2025>`. "page saves" also sends `info=Hidden`. The new checks:

- "info line shows on the start page": `/` has `<p class="entry-info">GEO · June &lt;2025&gt;</p>`.
- "info line shows on the entry page": `/first-work` has `<p class="item-info">GEO`.
- "a page stores no info line": `/impressum` lacks `Hidden`.

`docs/prds/prd-theme-folder.md`: split sentences and paragraphs to the prose caps. The content does not change.

### Acceptance criteria

- [x] `make lint stan unit` exits 0.
- [x] `grep -cF -e 'item cuts the info line to one line and 120 characters' -e 'item has no info line by default' -e 'item keeps a change time' -e 'item has no change time by default' tests/unit.php` prints 4.
- [x] `VERBOSE=1 bash tests/smoke.sh | grep -cF -e 'PASS: info line shows on the start page' -e 'PASS: info line shows on the entry page' -e 'PASS: a page stores no info line' -e 'smoke: ok'` prints 4.
- [x] `grep -c 'item-info' public/themes/paper.css public/themes/gallery.css public/themes/mono.css` prints no `:0`.
- [x] `make check-docs HANDBOOK=<clone>` exits 0 and prints nothing.

## Phase 2: Link-only entry and search-engine files

**Depends on**: 1

**Files**: public/app/helpers.php, public/app/App.php, public/app/lang.php, public/app/templates/home.php, tests/unit.php, tests/smoke.sh, README.md

### What to build

`has_page()` joins `helpers.php` with the parameter shape `array{text: string, link: string}`.

`App::item()` answers an entry without a page with the redirect of the architectural decisions, before it renders anything.
`previous` and `next` become the nearest entries in each direction for which `has_page()` is true.
`App::item()` sends `X-Robots-Tag: noindex` with the "not found" page.

`App::sitemap()` lists the start page and only items for which `has_page()` is true, each with its `<lastmod>`.
The start page reads `@filemtime($this->store->dir . '/site.php')`; an item reads its `updated`.

The shared card links to `$entry['link']` when the entry has no page, in the same tab. It shows no label.
`f_link_help` gains a second sentence in both languages.
In English: `An entry with a link and no text has no page; its card opens the link.`

`README.md` says the same in "Use".

Unit, by name:

- "has_page is true for a page".
- "has_page is true for an entry with text and link".
- "has_page is true for an entry with neither".
- "has_page is false for a link-only entry".

Smoke: a new section "Link-only entry" follows "Reorder, delete". It saves "Linked Story" with a summary and `link=example.org/linked`.
It then saves "Third Work" with a text. The entries are then `third-work`, `linked-story`, `first-work-2`. The checks:

- "the form explains a link-only entry": `/admin/entries/new` has `has no page; its card opens the link`.
- "link-only card opens the link": `/` has `<a class="entry-card" href="https://example.org/linked">`.
- "link-only address redirects": `/linked-story` answers 301.
- "the redirect leads to the start page": `tr -d '\r' <"$HEAD" | grep -qix "location: $PREFIX/"`. The whole line must match.
- "the redirect is checked again": the header is `Cache-Control: no-cache`.
- "pager skips the link-only entry": `/third-work` has `rel="next" href="$PREFIX/first-work-2"`.
- "sitemap omits the link-only entry": `/sitemap.xml` lacks `/linked-story</loc>`.
- "sitemap dates the start page": it has `$BASE_URL/</loc><lastmod>`.
- "sitemap dates a saved item": `grep -Eq '/third-work</loc><lastmod>[0-9]{4}-[0-9]{2}-[0-9]{2}</lastmod>' "$BODY"`.
- "not found is noindex": `/nope` carries `X-Robots-Tag: noindex`.

### Acceptance criteria

- [x] `make lint stan unit` exits 0.
- [x] `grep -cF -e 'has_page is true for a page' -e 'has_page is true for an entry with text and link' -e 'has_page is true for an entry with neither' -e 'has_page is false for a link-only entry' tests/unit.php` prints 4.
- [x] `VERBOSE=1 bash tests/smoke.sh | grep -cF -e 'PASS: the form explains a link-only entry' -e 'PASS: link-only card opens the link' -e 'PASS: link-only address redirects' -e 'PASS: the redirect leads to the start page' -e 'PASS: the redirect is checked again' -e 'PASS: pager skips the link-only entry' -e 'PASS: sitemap omits the link-only entry' -e 'PASS: sitemap dates the start page' -e 'PASS: sitemap dates a saved item' -e 'PASS: not found is noindex' -e 'smoke: ok'` prints 11.
- [x] `make check-docs HANDBOOK=<clone>` exits 0 and prints nothing.

## Phase 3: Theme templates

**Depends on**: 2

**Files**: public/app/App.php, tests/smoke.sh, AGENTS.md, README.md, docs/prds/prd-baselayer.md

### What to build

`App::view()` keeps its body and requires `$this->templateFile($template)`.
The private `templateFile(string $template): string` returns the theme's file for the four names when it exists, else the shared one.

Smoke: a new section "Theme folder" follows "Link-only entry". It writes `themes/fixture.css` with a `--bg` colour.
It writes `themes/fixture/home.php`: namespace, exit guard, and `<p id="fixture-home">` with the site title through `e()`.
It writes `themes/fixture/admin/dashboard.php` that prints `fixture-admin`.

It picks the theme with a settings POST that repeats the fields of `HOME_FORM` with `theme=fixture`.
At its end it posts the same form with `theme=gallery`. The files stay.
`cleanup()` removes `themes/fixture.css` and `themes/fixture/` from `$DOCROOT` when `DOCROOT` is set. The checks:

- "theme template replaces the shared one": `/` has `id="fixture-home"`.
- "the shared start page is gone": `/` lacks `class="entries"`.
- "a missing theme template falls back": `/third-work` has `class="item`.
- "theme template is not served as a file": `/themes/fixture/home.php` answers 404.
- "a theme template prints nothing when requested": that body lacks `fixture-home`.
- "admin templates are never replaced": `/admin` lacks `fixture-admin`.
- "the shared templates are back": after the reset `/` has `class="entries"`.

`AGENTS.md`: the rule "A theme is CSS only" narrows to the shipped themes.
A new rule says a theme folder may replace `layout`, `home`, `item` and `404`. Its templates follow the rules of shared ones.

A second new rule names the theme interface: the template variables and the public methods of `App`.
A change to them is named as breaking in the commit.
The layout table gains a row for `themes/<name>/`: installed by FTP, never part of a release.

`README.md`: "Themes" says a theme is a stylesheet and optionally a theme folder of the same name with its own templates.
It says a theme folder is code, like `app/`, and only who has FTP access installs one.
It lists what an own layout keeps: `lang`, the viewport, title, description and canonical address, the skip link and `<main id="content">`.

`docs/prds/prd-baselayer.md` gets one line below its title that points to `prd-theme-folder.md` for themes and scripts.

### Acceptance criteria

- [x] `make lint stan` exits 0.
- [x] `VERBOSE=1 bash tests/smoke.sh | grep -cF -e 'PASS: theme template replaces the shared one' -e 'PASS: the shared start page is gone' -e 'PASS: a missing theme template falls back' -e 'PASS: theme template is not served as a file' -e 'PASS: a theme template prints nothing when requested' -e 'PASS: admin templates are never replaced' -e 'PASS: the shared templates are back' -e 'smoke: ok'` prints 8.
- [x] `grep -c 'theme folder' AGENTS.md README.md` prints no `:0`, and `grep -c 'skip link' README.md` prints 1.
- [x] `grep -c 'prd-theme-folder.md' docs/prds/prd-baselayer.md` prints 1.
- [x] `make check-docs HANDBOOK=<clone>` exits 0 and prints nothing.

## Phase 4: Theme script and files

**Depends on**: 3

**Files**: public/.htaccess, public/index.php, public/app/App.php, public/app/templates/layout.php, tests/smoke.sh, AGENTS.md, README.md

### What to build

`.htaccess` gains the theme-file rule beside the other file rules, with its `-f` condition.
`js` joins the cache `FilesMatch`, `text/javascript` joins DEFLATE, and `AddType text/javascript .js` is set.
The header comment and the cache comment name theme images and the theme script. The cache comment says their addresses come from `asset()`.

`index.php` adds the same pattern to its whitelist and stays parseable by PHP 7.0.
The docblock of `App::asset()` names any whitelisted file, not only a shipped stylesheet.

`App::themeScript()` joins `App`. `App::run()` passes to `headers()` whether the path is `admin` or below it.
`headers()` builds the CSP as the architectural decisions say. Its comment says Baselayer ships no JavaScript and a theme folder may bring one script.
The shared layout prints `<script defer src="…"></script>` after the stylesheets when `themeScript()` is not `''`.

Smoke: the "Theme folder" section also writes `themes/fixture/logo.webp` with GD and `themes/fixture/script.js` with one comment line.
It writes four stray files: `assets/stray.js`, `themes/fixture/other.js`, `themes/fixture/sub/script.js` and `themes/fixture/notes.txt`.
`cleanup()` also removes `assets/stray.js`. The checks, with the fixture theme picked:

- "theme image is served": `/themes/fixture/logo.webp` answers 200.
- "theme image is WebP": its header has `image/webp`.
- "theme script is served": `/themes/fixture/script.js` answers 200.
- "a script outside a theme folder is not served": `/assets/stray.js` answers 404.
- "a second script in a theme folder is not served": `/themes/fixture/other.js` answers 404.
- "a deeper theme file is not served": `/themes/fixture/sub/script.js` answers 404.
- "another type in a theme folder is not served": `/themes/fixture/notes.txt` answers 404.
- "a theme script opens script-src on public pages": the header on `/` is the whole policy of "Fresh install", with `script-src 'self'; ` after `font-src 'self'; `.
- "the shared layout loads the theme script": `/` has `<script defer src="$PREFIX/themes/fixture/script.js?v=`.
- "the admin never allows a script": the header on `/admin` has `font-src 'self'; form-action 'self'`.

Still inside the section, an `if [[ "$APACHE" == 1 ]]` block requests `/themes/fixture/script.js`:

- "theme script is JavaScript": the header has `text/javascript`.
- "theme script is cached for good": the header has `immutable`.

After the reset to `gallery`:

- "a theme without a script keeps the policy": the header on `/` is the whole policy of "Fresh install".

Near the top of the file, on `$ROOT/public`, not `$DOCROOT`:

- "the repository ships no script and no theme folder": it holds no `.js` and no folder under `themes/`.

`AGENTS.md`: "No dependency" narrows to: Baselayer ships no JavaScript; a theme folder may bring one script, `script.js`.
A rule says the CSP names `script-src 'self'` only on public pages of a theme with that file.
A rule names the theme-file whitelist: one folder deep, `script.js` and `.webp` only, addressed through `asset()` only.

`README.md`: the first line says Baselayer ships no JavaScript. The "No scripts" row names the one exception and its `script-src 'self'`.
The "Whitelisted files" row names theme images and the theme script.
"Themes" says a theme stylesheet references no theme image; a template prints its address with `$app->asset()`.

### Acceptance criteria

- [ ] `VERBOSE=1 bash tests/smoke.sh | grep -cF -e 'PASS: theme image is served' -e 'PASS: theme image is WebP' -e 'PASS: theme script is served' -e 'PASS: a script outside a theme folder is not served' -e 'PASS: a second script in a theme folder is not served' -e 'PASS: a deeper theme file is not served' -e 'PASS: another type in a theme folder is not served' -e 'PASS: a theme script opens script-src on public pages' -e 'PASS: the shared layout loads the theme script' -e 'PASS: the admin never allows a script' -e 'PASS: a theme without a script keeps the policy' -e 'PASS: the repository ships no script and no theme folder' -e 'smoke: ok'` prints 13.
- [ ] `sudo make apache VERBOSE=1 | grep -cF -e 'PASS: theme script is JavaScript' -e 'PASS: theme script is cached for good' -e 'smoke: ok'` prints 6: both installs pass.
- [ ] `grep -c 'ships no JavaScript' README.md AGENTS.md` and `grep -c "script-src 'self'" README.md AGENTS.md` print no `:0`.
- [ ] `php -l public/index.php` exits 0.
- [ ] `make check HANDBOOK=<clone>` exits 0 and its output lacks `skipped`.
