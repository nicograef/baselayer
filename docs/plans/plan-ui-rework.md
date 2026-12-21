# Plan: UI rework for 0.1.0

> Source PRD: docs/prds/prd-ui-rework.md

## Goal

The admin points an error at its field, returns to a moved row and shrinks a photo before upload.
Shared templates print a clickable card, honest image texts, a photo credit, an icon and one shared head.
Three themes become three layouts on a three-colour palette. The pilot site updates, then `v0.1.0` is tagged.

## Architectural decisions

- The PRD wins every conflict with this plan. Its Out of Scope list is binding.
- The phases run in number order: every Baselayer phase edits `tests/smoke.sh`.
- The gate of phases 1 to 11 is `make check HANDBOOK=/home/user/handbook`, run in the Baselayer checkout.
- Docs change in the phase that changes the rule: `AGENTS.md`, `README.md`, `docs/UBIQUITOUS_LANGUAGE.md`.
- A commit that changes the theme interface carries `!` and names the change as breaking.
- A criterion ``Smoke `name` `` is met when `VERBOSE=1 bash tests/smoke.sh | grep -cF "PASS: name"` prints 1 or more.
- A criterion ``Unit `name` `` is met when `grep -cF "name" tests/unit.php` prints 1 or more and `php tests/unit.php` prints `unit: ok`.
- The check carries exactly that name. A placeholder in it (`$path`, THEME, FILE-SUBSET, SUBSET) is left out of the grep.

| Decision | Value |
| --- | --- |
| Theme interface, images | `App::img(array $image, string $sizes, bool $lead = false): string` and `App::figure(array $image, string $class, string $sizes, bool $lead = false): string`. The four-argument `img()` goes. |
| Theme interface, head | `templates/head.php`, printed by `$app->view('head', [...])` with `title`, `description`, `canonical`, `image`, `base`. `App::templateFile()` never looks for it in a theme folder. |
| Theme interface, other | `App::iconLinks(): string`, `App::iconUrl(): string` and `App::fontFile(): string` are public. `iconUrl()` is the 180 px file's address with an uploaded icon, else `favicon.svg?v=HASH`. The card markup of phase 3 is what a theme stylesheet styles. |
| Palette interface | A theme declares `--bg`, `--fg`, `--accent` in `:root` and again in `@media (prefers-color-scheme: dark) { :root { … } }`, plus `--text` and `--page`. `base.css` derives `--muted`, `--line`, `--card`. |
| Own colours | `custom_css()` emits `--text`, the three colours and `color-scheme`, nothing else. It comes last in the head, so it wins in light and dark. The class `fixed` goes. |
| Image data | An image is `array{id: string, w: int, h: int, widths: list<int>, alt: string, credit: string}`. Stored data without `credit` reads as `''`. |
| Icon storage | `site.icon` is `''` or a 16-digit hex id. Its files are `media/<id>-32.png` and `media/<id>-180.png`. The letter icon is never stored: the route `favicon.svg` prints it. |
| File whitelist | One addition: `media/*.png`, in `.htaccess`, in its cache rule and in `index.php`. Phase 7 holds the patterns. |
| CSP | Unchanged for public pages and for the admin. The icon is an own image, the preload an own font. The letter SVG carries attributes only, no `<style>`. |
| Script | No public script. `admin.js` defines `sort-list`, `image-preview`, `entry-preview`, `design-preview`, starts no request, stores nothing and warns of nothing. |
| Motion | Admin: 120 ms and 200 ms, off under reduced motion. Public: the page cross-fade only. |
| Per-request cost | `iconLinks()` and `fontFile()` read the theme stylesheet through `themeColors()` on every public page. Accepted: one small file. |
| Head, own layout | `'base' => false` also drops the font preload. Without `base.css` no `@font-face` names the shipped file, so the preload would fetch an unused font. The PRD lists the preload among the opt-outs. |
| Theme shots | A demo site is a copy of Baselayer's `public/` without `data/` and `media/`, plus `data/` and `media/` of `/home/user/joshuakocher/seed-out`. In its `data/site.php`, `"theme": "joshua"` is replaced by the theme's name. It is served by `php -S 127.0.0.1:8098 -t COPY COPY/index.php`. A shot is `google-chrome --headless=new --no-sandbox --hide-scrollbars --window-size=W,4000 --screenshot=FILE URL`. `SHOTS` is a folder outside both repositories. In a file name, `home` is `/`, `item` is `/sommer-sonne-sorgen`, `page` is `/impressum`, and the number is W. `make -C /home/user/joshuakocher check` writes `seed-out/` when it is missing. |
| Pilot | The pilot's work is committed on the branch its checkout `/home/user/joshuakocher` stands on. Its `main` moves only on the owner's go. |

## Inventory

| Reference | Why relevant |
| --- | --- |
| `public/app/Admin.php — render()` | Passes template variables to `admin/layout.php`; gains `failed`. |
| `public/app/Admin.php — form()`, `save()` | Entry form and its refusal: error key, click choice, alt, credit. |
| `public/app/Admin.php — move()`, `redirect()` | The move answers 303; `redirect()` gains a fragment. |
| `public/app/Admin.php — start()`, `startForm()`, `design()`, `saveSite()` | Start page fields, footer, start image credit, icon upload. |
| `public/app/App.php — run()` | Public routes; gains `favicon.svg`. |
| `public/app/App.php — img()`, `imagePath()` | The image element; signature changes in phase 3. |
| `public/app/App.php — view()`, `templateFile()` | Template lookup; `head` is not in the replaceable list. |
| `public/app/App.php — themeColors()`, `customCssUrl()`, `customCss()` | Light palette and `--text` of a theme; the pattern for a versioned, cached route. |
| `public/app/helpers.php — Types` | The `Image` and `Site` shapes PHPStan checks. Template `@var` lines repeat the image shape. |
| `public/app/helpers.php — render_text()`, `inline()` | The text format. |
| `public/app/helpers.php — custom_css()`, `mix()`, `FONTS`, `FONT_SUBSETS` | Own font and colours; `mix()` and the font-face output go in phase 8. |
| `public/app/helpers.php — has_page()`, `link_host()` | Decide the link line of a card. |
| `public/app/Store.php — normalize()`, `image()` | Read stored and submitted data; gain `credit`, `icon`, the longer footer. |
| `public/app/Images.php — store()`, `delete()`, `orientation()`, `upright()` | Upload validation and re-encoding; the icon reuses the validation. |
| `public/app/lang.php — STRINGS` | Both languages; a unit test compares the keys. |
| `public/app/templates/layout.php`, `home.php`, `item.php` | Shared public templates. |
| `public/app/templates/admin/layout.php`, `content.php`, `edit.php`, `start.php`, `design.php` | Admin templates: no `style` attribute, no inline script. |
| `public/assets/admin.js — ImagePreview`, `EntryPreview`, `CharCount` | Elements that change or go. |
| `public/assets/admin.css` | Tokens `--border`, `--accent-bg`, `--danger`; the `:has()` rules of the click choice. |
| `public/assets/base.css`, `public/themes/*.css` | 1,287 bytes and 3,284 to 3,734 bytes at `f2bd622`. |
| `public/.htaccess`, `public/index.php` | The two copies of the file whitelist. `index.php` stays parseable by PHP 7.0. |
| `tests/smoke.sh — req()`, `status()`, `has()`, `lacks()`, `header_is()`, `clean()` | The helpers every new smoke check uses. Its blocks are named by `# ── … ──` comments. |
| `tests/smoke.sh` — block `The release` | Greps `admin.js` for forbidden words, comments included. |
| `tests/unit.php — $same()` | Loads `helpers`, `lang`, `Store`, `Images` only. `App` and `Admin` are tested by smoke. |
| `/home/user/joshuakocher/build.py — HOME_IMAGE`, `seed()`, `check()` | The pilot's build posts to `/admin/start` and `/admin/design`. Its gate passes on `f2bd622`. |
| `/home/user/joshuakocher/Makefile — BASELAYER_REF` | Pins `f2bd622` on the branch and on `origin/main`. The local `main` is behind `origin/main`. |
| `/home/user/joshuakocher/theme/joshua/layout.php`, `home.php`, `item.php` | Own head, three `img()` calls, the hard-coded credit. |
| `/home/user/joshuakocher/theme/joshua.css — .credit`, `.imp` | The portrait overlay and the imprint styles. |

Holds at `f2bd622` and stays: an entry saved as "link" stores an empty text, and `click_link_help` says so.

## Open questions / Risks

- Apache with mod_php cannot be installed here: `apt-get -s install apache2 libapache2-mod-php` answers "Unable to locate package". No phase names `make apache`.
- CI's `apache` job runs on `main`, pull requests and dispatch only; it never ran on `f2bd622`. Phase 7 dispatches it on the branch. Phase 13 runs it again on `main`.
- No gate runs a browser. Phases 9 to 11 take shots of each shipped theme; phase 13 takes the pilot's.
- The hand checks below reach the owner with those shots in phase 13.
- The pilot's local `main` is behind `origin/main`. Phase 13 lands the branch on `origin/main`, after a fetch.
- A theme folder's old four-argument `img()` call fails loudly only under `strict_types`. The one known theme folder declares it.
- The 9,000-byte budget holds four font faces and three layouts. A theme over budget loses rules, never the budget.

Decided by the owner's go to carry the plan through:

- The entry hint in `home.php` becomes `(min-width: 40em) 40rem, 100vw`. `paper` is sharp on a desktop.
- `mono` on a phone fetches oversized thumbnails. That cost is accepted for 0.1.0.
- The pilot deploys on the go. The owner types the portrait credit at the next visit to the admin.
- The imprint names the photographer meanwhile. The tag waits for the credit on the live start page.

Hand checks, from the PRD and two from the research:

| Check | Phases | By |
| --- | --- | --- |
| Admin with script on and off, phone and desktop width, light and dark | 1 to 7 | The owner, in a browser, before the go of phase 13 |
| A 12 MB JPEG from a phone saves, is upright and arrives under 2 MB | 2 | The owner, in a browser, before the go of phase 13 |
| After a move in Safari, Tab goes on from the pressed button | 1 | The owner, in a browser, before the go of phase 13 |
| Each shipped theme with and without images, start image and credit, at 375 and 1440 px, light and dark | 8 to 11 | The owner, in a browser, before the go of phase 13 |
| The page cross-fade in a current Chrome; no motion under reduced motion | 1, 8 | The owner, in a browser, before the go of phase 13 |

## Phase 1: Admin corrections

**Depends on**: none

**Files**: public/app/Admin.php, public/app/lang.php, public/app/templates/admin/layout.php, public/app/templates/admin/content.php, public/app/templates/admin/edit.php, public/app/templates/admin/start.php, public/assets/admin.css, public/assets/admin.js, tests/smoke.sh, AGENTS.md

### What to build

An owner who makes a mistake sees it at the field. A move returns to the moved row.

| Part | Build |
| --- | --- |
| Title prefix | `Admin::render()` passes `failed`: `in_array(http_response_code(), [401, 422, 429], true)`. `admin/layout.php` prints `<title>` as `err_prefix` + `admin` + ` – Baselayer` when `$failed`, else as today. |
| Flash | The flash in `admin/layout.php` has `role="alert"` when `$flash['error']`, else `role="status"`. |
| Error at the field | `Admin::form()` takes the error key, not the text. It passes `error` (the text, or null) and `invalid` (`''`, `title`, `link` or `image`) to `edit.php`. Markup below. |
| Move anchor | `Admin::redirect(string $path = '', string $fragment = '')` appends `#` + fragment after the address. `move()` passes `up-<id>` or `down-<id>` when the id matches `/^[a-f0-9]{16}$/`. The two buttons in `content.php` carry `id="up-<id>"` and `id="down-<id>"`. |
| Row mark | `admin.css`: `.rows li:has(:target) { background: var(--accent-bg); }` and `.move button { scroll-margin-block: 40vh; }`. |
| Default click | The route `GET entries/new` passes `click`: `link` when the first stored entry exists and `has_page()` is false for it, else `page`. |
| Hidden slug | The slug `<details>` in `edit.php` gets the class `slug`: `<details class="panel slug">`. `admin.css`: `form:has(.click [value=link]:checked) .slug { display: none; }`. |
| No counter | The class `CharCount` and its `customElements.define` line go from `admin.js`. The three `<char-count class="field">` wrappers in `edit.php` and `start.php` become `<div class="field">`; their `<small class="count">` lines go. The key `count` goes from both languages. In `admin.css` the name leaves the `display: block` list, and the two `char-count.field` rules and `.count` go. |
| Borders | `--border: #85858b` in the light tokens: 3.67:1 on `--card`, 3.33:1 on `--bg`. `--border: #7a7a84` in the dark tokens: 4.04:1 on `--card`, 4.44:1 on `--bg`. |
| Type | `font-size: .875rem` for `.chip`, `.card-info`, `.side h2`, `.fonts .choice span` and the phone rule of `.name small`. The `.mini` preview keeps its sizes: it is a picture of the site. |
| Motion | The rules below, at the end of `admin.css`. |
| Script words | The first forbidden-word list in `tests/smoke.sh` gains `beforeunload`, `localStorage` and `sessionStorage`. |

The error-to-field map:

| Error key | `invalid` | Field id |
| --- | --- | --- |
| `err_title` | `title` | `title` |
| `err_link`, `err_link_missing` | `link` | `link` |
| `err_image_size`, `err_image_type`, `err_image_pixels`, `err_image_upload`, `err_image_write`, `err_image_gd` | `image` | `image` |

The notice and the three fields, each shown in its invalid state:

```html
<p class="notice error" role="alert" id="error"><a href="#title">Please enter a title.</a></p>
<input id="title" name="title" required maxlength="200" value="" aria-invalid="true" aria-describedby="error">
<input id="link" name="link" inputmode="url" maxlength="2000" value="…" aria-invalid="true" aria-describedby="link-help error">
<input id="image" name="image" type="file" accept="…" aria-label="…" aria-invalid="true" aria-describedby="image-help error">
```

A field that is not invalid prints as today. `edit.php` holds the link input twice, for entries and for pages.

```css
:root { --fast: 120ms; --enter: 200ms; }
a, button, .button, .choice, input, textarea, select { transition: color var(--fast) ease-out, background-color var(--fast) ease-out, border-color var(--fast) ease-out; }
.notice { animation: enter var(--enter) ease-out; }
@keyframes enter { from { opacity: 0; transform: translateY(-.25rem); } }
[aria-invalid=true], [aria-invalid=true]::file-selector-button { border-color: var(--danger); }
@media (prefers-reduced-motion: no-preference) { @view-transition { navigation: auto; } }
::view-transition-group(root) { animation-duration: var(--enter); }
@media (prefers-reduced-motion: reduce) { *, *::before, *::after { transition: none !important; animation: none !important; } }
```

| Key | German | English | Change |
| --- | --- | --- | --- |
| `err_prefix` | `Fehler: ` | `Error: ` | new, with the trailing space |
| `count` | | | removed |

`AGENTS.md`: the script rule on `admin.js` gains "It stores nothing and warns of nothing."

### Acceptance criteria

- [x] Smoke `a refused setup names the error in its title`: the first 422 has `<title>Fehler: Verwaltung – Baselayer</title>`.
- [x] Smoke `a refused entry names the error in its title`: `entry without a title is refused` has `<title>Error: Admin – Baselayer</title>`.
- [x] Smoke `a wrong password names the error in its title` on the 401, and `GET /admin` lacks `<title>Error`.
- [x] Smoke `the notice links the title field`: that 422 has `id="error"><a href="#title">` and `aria-invalid="true" aria-describedby="error"`.
- [x] Smoke `the notice links the link field` on the `javascript:` refusal: `<a href="#link">` and `aria-describedby="link-help error"`.
- [x] Smoke `the notice links the image field` on the `.jpg` refusal: `<a href="#image">` and `aria-describedby="image-help error"`.
- [x] Smoke `a flashed error is an alert`: `the refusal is reported` checks `class="notice error" role="alert"`; a saved start page has `role="status"`.
- [x] Smoke `a move returns to the moved row`: `move up` answers `Location: $PREFIX/admin#up-$ID`, and the list has `id="up-$ID"`.
- [x] Smoke `a new entry starts as a page` with no entry, and `a new entry starts as a link` after `Dropped` leads.
- [x] Smoke `a new entry starts as a page again` after `Kept` leads.
- [x] `grep -c 'details class="panel slug" open' tests/smoke.sh` prints 1: `a refused new entry shows the typed address` checks it.
- [x] Smoke `$path has no counter element`, in the loop over the admin pages: the body lacks `char-count`.
- [x] `grep -rliE 'char-count|CharCount' public` prints nothing, and `grep -c "'count' =>" public/app/lang.php` prints 0.
- [x] Smoke `the admin script defines four elements`: `grep -c 'customElements.define' public/assets/admin.js` is 4.
- [x] `grep -E 'font-size: \.(75|8125)rem' public/assets/admin.css | grep -vc '^\.mini'` prints 0.
- [x] `grep -cE -- '--border: #(85858b|7a7a84)' public/assets/admin.css` prints 2.
- [x] `grep -cE 'prefers-reduced-motion: reduce|@view-transition|--fast: 120ms; --enter: 200ms' public/assets/admin.css` prints 3.
- [x] `grep -c 'stores nothing and warns of nothing' AGENTS.md` prints 1.
- [x] `make check HANDBOOK=/home/user/handbook` passes.

## Phase 2: Upload shrink in image-preview

**Depends on**: 1

**Files**: public/assets/admin.js, tests/smoke.sh

### What to build

A phone photo over the host's upload limit arrives small enough, without a step for the owner.
`ImagePreview` does this after it has shown the preview:

1. It goes on only for `file.type === 'image/jpeg'` and `file.size > 2 * 1024 * 1024`.
2. It decodes with `createImageBitmap(file, { imageOrientation: 'from-image' })`.
3. The scale is `Math.min(1, 2560 / Math.max(width, height))`; the canvas has the rounded scaled size.
4. It encodes with `canvas.toBlob(callback, 'image/jpeg', 0.9)` and closes the bitmap.
5. It replaces the file only if the blob is smaller and `input.files[0]` is still that file.
6. The new file is `new File([blob], file.name, { type: 'image/jpeg', lastModified: file.lastModified })`.
7. It reaches the input through `new DataTransfer()`, `items.add()` and `input.files = data.files`.

A rejected promise or a null blob leaves the input untouched. The element adds no `submit` listener and disables nothing.
So an early Save sends the original, and the server answers as today.
Write no forbidden word into the file: the smoke test also reads comments.

### Acceptance criteria

- [x] Smoke `the admin script shrinks a large JPEG`: `admin.js` holds `createImageBitmap`, `imageOrientation: 'from-image'`, `2560`, `0.9` and `DataTransfer`.
- [x] Smoke `the admin script never blocks a save`: `grep -cE "'submit'|\.disabled" public/assets/admin.js` is 0.
- [x] Smoke `the admin script parses` and `the admin script starts no request and writes no HTML` pass.
- [x] `make check HANDBOOK=/home/user/handbook` passes.

## Phase 3: Image helpers, clickable card, lead image

**Depends on**: 2

**Files**: public/app/App.php, public/app/lang.php, public/app/templates/home.php, public/app/templates/item.php, public/app/templates/admin/edit.php, public/assets/base.css, public/assets/admin.js, public/assets/admin.css, tests/smoke.sh, AGENTS.md, README.md, docs/UBIQUITOUS_LANGUAGE.md

### What to build

A visitor clicks a card through its title and sees where a link leads. A screen reader hears honest image texts.

| Part | Build |
| --- | --- |
| `App::img()` | `img(array $image, string $sizes, bool $lead = false): string`. `alt` is `e($image['alt'])`, empty when there is no description. `$lead` prints `fetchpriority="high"` and no `loading`; else `loading="lazy"`. `decoding="async"` always. The other attributes and their order stay. |
| `App::figure()` | `figure(array $image, string $class, string $sizes, bool $lead = false): string` returns `<figure class="CLASS">` + `img()` + `</figure>`. Shared templates print every image through it. |
| Lead image | One per page. Start page: the start image; without one, the first entry image the page prints. Entry or page: its own image. |
| `sizes` | As today: start image `(min-width: 60em) 50vw, 100vw`, entry `(min-width: 40em) 40rem, 100vw`, item `(min-width: 70em) 64em, 100vw`. |
| Classes | `intro-image` on the start page, `entry-image` in a card, `item-image` on an entry or page. |
| Card | The markup below replaces the `<a class="entry-card">` of `home.php`. |
| Link line | Printed only when `has_page($entry, 'entries')` is false. Its text is the label, else `link_host($entry['link'])`. |
| Entry preview | `edit.php`: `<p class="card-link" data-link hidden></p>` after the summary line of the preview card. `EntryPreview` fills it. |
| Preview rule | The line shows while the link field is filled and either "link" is chosen or the text is empty. Its text is the label, else the host, then ` →`. |
| Preview host | The typed address without scheme, `www.` and path; for `mailto:` and `tel:` what follows the colon. A failed parse shows the typed address. |
| Preview styles | `admin.css`: `.card-link { color: var(--muted); font-size: .875rem; }`. `.card img` loses `aspect-ratio` and `object-fit`. |

```html
<li class="entry[ entry-plain]">
  <div class="entry-card">
    [<figure class="entry-image"><img …></figure>]
    <div class="entry-body">
      [<p class="entry-info">INFO</p>]
      <h2><a href="PAGE ADDRESS OR LINK">TITLE</a></h2>
      [<p class="entry-summary">SUMMARY</p>]
      [<p class="entry-link">LABEL OR HOST <span aria-hidden="true">→</span></p>]
    </div>
  </div>
</li>
```

`entry-plain` marks an entry without image, as today. The summary keeps `nl2br(e(…), false)`.
In `base.css` these rules replace `.entry-card { display: block; text-decoration: none; }` and `.entry-card img { width: 100%; }`:

```css
.entry-card { position: relative; }
.entry-image img { width: 100%; }
.entry h2 a { text-decoration: none; }
.entry h2 a::after { content: ""; position: absolute; inset: 0; }
.entry h2 a:focus-visible { outline: none; }
.entry h2 a:focus-visible::after { outline: 2px solid currentColor; outline-offset: 3px; }
```

The three theme files need no change: their `.entry-card`, `.entry p` and `.entry-card img` rules still match.

| Key | German | English | Change |
| --- | --- | --- | --- |
| `s_alt_help` | `Für Menschen, die das Bild nicht sehen. Beschreibt das Foto.` | `For people who cannot see the image. Describes the photo.` | changed |

Docs:

- `AGENTS.md` gains: "An image's alternative text is its description or empty, never a title."
- `AGENTS.md` gains: "One lead image per page has `fetchpriority="high"`; every other image is lazy. Shared templates print images through `App::figure()`."
- `README.md`, Use: a link-only card shows the link text, else the name of the linked website.
- `README.md`, Themes: an own template prints an image with `$app->img($image, $sizes, $lead)` or `$app->figure()`.
- Glossary row: "Lead image", the one image of a page that loads first; avoid "hero" and "LCP image".

Commit: `feat(templates)!`. Its body holds this line.
`BREAKING: App::img() takes image, sizes and lead; the entry card is a div whose title holds the link.`

### Acceptance criteria

- [x] Smoke `link-only card links through its title`: `/` has `<h2><a href="https://example.org/linked">Linked Story</a></h2>` and lacks `<a class="entry-card"`.
- [x] Smoke `a link-only card prints its host`: `<p class="entry-link">example.org <span aria-hidden="true">→</span></p>`.
- [x] Smoke `a link-only card prints its label`: `Dropped` is saved with `label=Read <it>`; `/` has `Read &lt;it&gt; <span aria-hidden="true">→</span>`.
- [x] Smoke `a card with a page prints no link line`: `/` holds `class="entry-link"` once per link-only entry.
- [x] Smoke `an image without a description is silent`: after `entry with image saves`, `/` has `alt=""` and lacks `alt="First Work"`.
- [x] Smoke `one lead image on the start page`, with and without a start image: `fetchpriority="high"` occurs once.
- [x] Smoke `one lead image on an entry page`: `/first-work` has `<figure class="item-image"><img` and one `fetchpriority="high"`.
- [x] Smoke `every other image is lazy`: on a start page with images, `<img` occurs once more than `loading="lazy"`.
- [x] Smoke `the entry preview has a link line`: the entry form has `class="card-link" data-link`, and `admin.js` holds `data-link`.
- [x] `grep -rc 'fallbackAlt' public/app | grep -vc ':0$'` prints 0.
- [x] `grep -c 'never a title' AGENTS.md` and `grep -c 'Lead image' docs/UBIQUITOUS_LANGUAGE.md` each print 1.
- [x] `make check HANDBOOK=/home/user/handbook` passes.

## Phase 4: Photo credit

**Depends on**: 3

**Files**: public/app/helpers.php, public/app/Store.php, public/app/Images.php, public/app/Admin.php, public/app/App.php, public/app/templates/layout.php, public/app/templates/item.php, public/app/templates/admin/edit.php, public/app/templates/admin/start.php, public/app/lang.php, public/assets/base.css, public/themes/gallery.css, tests/unit.php, tests/smoke.sh, AGENTS.md, README.md, docs/UBIQUITOUS_LANGUAGE.md

### What to build

The owner types who made an image, and the line shows on the image.

| Part | Build |
| --- | --- |
| Shape | `Types` — `Image` gains `credit: string`. The `@var` image shapes in `layout.php`, `item.php` and `admin/edit.php` gain it too. |
| Read | `Store::image()` returns `'credit' => field($raw['credit'] ?? '', 120)`: one line, 120 characters, `''` when missing. |
| Upload | `Images::store()` returns `'credit' => ''` beside `'alt' => ''`. |
| Entry and page | `Admin::save()` reads `credit` with `self::post('credit', 120)`. It follows `alt` everywhere: onto a kept image, onto an upload, into a refused form. |
| Refused form | `Admin::form()` gains `?string $credit = null`, default the stored credit, and passes `credit` to `edit.php`. |
| Start image | `Admin::start()` sets `$image['credit']` like `alt`. A refused first image keeps the typed credit once in `$_SESSION['credit']`; `startForm()` passes `credit`. |
| Field | The markup below, directly under the description field in the image panel of `edit.php` and `start.php`. |
| Figure | `App::figure()` adds `<figcaption class="credit">` + `e($image['credit'])` + `</figcaption>` after the image when the credit is not empty. Nothing else prints. |
| Card | The caption inside a card is plain text. The stretched title link covers it. |
| Theme rule | `base.css` draws the line for every theme, below. No theme adds a prefix. |
| `gallery` | `gallery.css` gains `.item-image { width: fit-content; margin-inline: auto; }`, so the line sits on the centred image. |

```html
<div class="field">
  <label for="credit">LABEL</label>
  <input id="credit" name="credit" maxlength="120" value="CREDIT" aria-describedby="credit-help">
  <p class="help" id="credit-help">HELP</p>
</div>
```

```css
figure { position: relative; }
.credit { position: absolute; left: 0; bottom: 0; max-width: 100%; padding: .125rem .5rem; overflow: hidden; background: rgb(0 0 0 / .6); color: #fff; font-size: .75rem; line-height: 1.5; text-overflow: ellipsis; white-space: nowrap; }
```

White on that scrim reaches 5.74:1 over a white image, its worst case. The figure with a credit:

```html
<figure class="entry-image"><img …><figcaption class="credit">CREDIT</figcaption></figure>
```

| Key | German | English | Change |
| --- | --- | --- | --- |
| `f_credit` | `Bildnachweis (die ganze Zeile)` | `Photo credit (the whole line)` | new |
| `f_credit_help` | `Erscheint beim Bild genau wie eingegeben, zum Beispiel „Foto: Ada Lovelace / Agentur“. Nichts wird davorgesetzt.` | `Shown with the image exactly as typed, for example “Photo: Ada Lovelace / Agency”. Nothing is put in front.` | new |

Docs:

- `AGENTS.md` gains: "Every shipped theme shows every field, the photo credit included, and adds no prefix to it."
- `README.md`, Use: every image takes a description and a photo credit, shown exactly as typed.
- Glossary row: "Photo credit", the one line naming who made an image; avoid "byline", "copyright" and "caption".

### Acceptance criteria

- [x] Unit `normalize cuts a credit to 120 characters`, `normalize reads a missing credit as empty`, `normalize keeps a credit on one line`.
- [x] Smoke `an image without a credit prints no caption`: after `start page image saves`, `/` lacks `<figcaption`.
- [x] Smoke `a kept image takes a credit`: a start page save with `credit=Foto: <Ada> / Agentur` and no file answers 303.
- [x] Smoke `the credit shows escaped on the start page`: `/` has `<figcaption class="credit">Foto: &lt;Ada&gt; / Agentur</figcaption>`.
- [x] Smoke `the credit shows escaped on the entry page`: an entry saved with image, text and `credit=By <Grace>` shows `By &lt;Grace&gt;` in its figure.
- [x] Smoke `a refused edit keeps the typed credit`: the 422 has `value="Typed credit"`.
- [x] Smoke `the refused first image keeps its typed credit`, once, as the alt text does.
- [x] Smoke `the entry form has the credit field` and `the start form has the credit field`: each has `name="credit" maxlength="120"`.
- [x] `grep -c 'shows every field' AGENTS.md` and `grep -c 'Photo credit' docs/UBIQUITOUS_LANGUAGE.md` each print 1.
- [x] `make check HANDBOOK=/home/user/handbook` passes.

## Phase 5: Text format and multi-line footer

**Depends on**: 4

**Files**: public/app/helpers.php, public/app/Store.php, public/app/Admin.php, public/app/templates/layout.php, public/app/templates/admin/start.php, public/app/lang.php, public/assets/base.css, public/themes/paper.css, public/themes/gallery.css, public/themes/mono.css, tests/unit.php, tests/smoke.sh, README.md, AGENTS.md

### What to build

Imprint, awards and a CV fit the text field. The footer holds an address of several lines.
`render_text()` keeps its two first steps: a heading line becomes its own block, and blank lines split blocks.
Each block is then one of these, tested in this order:

| Block | Test | Output |
| --- | --- | --- |
| Heading | One line `# TEXT` | `<h2>` + `inline(TEXT)` + `</h2>` and a newline |
| Sub-heading | One line `## TEXT`, or more `#` | `<h3>` + `inline(TEXT)` + `</h3>` and a newline |
| List | Every line of the block matches `/^- +\S/` | `<ul>`, a newline, per line `<li>` + `inline(line without its "- ")` + `</li>` and a newline, then `</ul>` and a newline |
| Paragraph | Anything else, a block with only some `- ` lines included | As today: lines joined by `<br>` and a newline inside `<p>` |

| Part | Build |
| --- | --- |
| Footer data | `Store::normalize()` reads `footer` as `field(…, 600, true)`. `Admin::start()` posts it as `self::post('footer', 600, true)`. |
| Footer form | `start.php`: `<textarea id="footer" name="footer" rows="3" maxlength="600" aria-describedby="footer-help">`. |
| Footer page | `layout.php`: `<div class="site-footer-text">` + `render_text($site['footer'])` + `</div>` replaces the `<p>` with `inline()`. A stored one-line footer gives one `<p>`. |
| `base.css` | `h3` joins the margin reset. `:is(.item-text, .intro-text) :is(p, ul, h2, h3) + :is(p, ul) { margin-top: 1em; }` replaces the `.item-text` margin rule. `.item-text ul, .intro-text ul, .site-footer-text ul { padding-left: 1.25em; }`. `.site-footer-text p + p { margin-top: .5em; }`. `.site-brand, .site-footer-text { min-width: 0; }` replaces the rule on `.site-footer p`. |
| Themes | Each theme file gains one rule for `.item-text h3`: `margin-top: 1.5em` and a size between its `h2` and its body text. |

| Key | German | English | Change |
| --- | --- | --- | --- |
| `f_text_help` | `Leerzeile = neuer Absatz. „# “ am Zeilenanfang = Überschrift, „## “ = Zwischenüberschrift. „- “ am Zeilenanfang = Liste. Link: [Linktext](https://…). Adressen mit https:// werden von selbst zu Links.` | `Blank line = new paragraph. “# ” at the start of a line = heading, “## ” = sub-heading. “- ” at the start of a line = list. Link: [link text](https://…). Addresses with https:// become links by themselves.` | changed |
| `s_footer_help` | `Zum Beispiel „© Ada Lovelace“. Mehrere Zeilen und Links wie im Text.` | `For example “© Ada Lovelace”. Several lines and links work as in the text.` | changed |

`README.md`, Use: the text format names the sub-heading and the list, and the footer takes the same format.
`AGENTS.md`: the rule reads "Text, intro and footer are rendered by `render_text()` only."

Commit: `feat(text)!`. Its body holds this line.
`BREAKING: "## " renders as h3; the footer text is div.site-footer-text with paragraphs.`

### Acceptance criteria

- [x] Unit `render_text builds a list`: `"- one\n- two [x](https://example.org)"` gives `"<ul>\n<li>one</li>\n<li>two <a href=\"https://example.org\">x</a></li>\n</ul>\n"`.
- [x] Unit `render_text keeps a mixed block a paragraph`: `"- one\ntwo"` gives `"<p>- one<br>\ntwo</p>\n"`.
- [x] Unit `render_text builds a sub-heading`: `"## Sub\n\n### Deep"` gives `"<h3>Sub</h3>\n<h3>Deep</h3>\n"`; the two existing cases still pass.
- [x] Unit `normalize keeps a footer of several lines` and `normalize cuts a footer to 600 characters`.
- [x] Smoke `a text renders a sub-heading and a list`: an entry page has `<h3>Sub</h3>` and `<li>one</li>`.
- [x] Smoke `a footer of two paragraphs prints two`: `/` has `<div class="site-footer-text">` and `<p>Second line</p>`.
- [x] Smoke `footer text links its address` still passes on the stored one-line footer.
- [x] Smoke `the footer field takes several lines`: the start form has `<textarea id="footer" name="footer" rows="3" maxlength="600"`.
- [x] `grep -c 'intro and footer are rendered' AGENTS.md` prints 1.
- [x] `grep -c 'intro-text) h3' public/themes/paper.css public/themes/gallery.css public/themes/mono.css` prints 1 for each file.
- [x] `make check HANDBOOK=/home/user/handbook` passes.

## Phase 6: Shared head, letter icon, font preload

**Depends on**: 5

**Files**: public/app/templates/head.php, public/app/templates/layout.php, public/app/templates/admin/layout.php, public/app/App.php, tests/smoke.sh, README.md, AGENTS.md

### What to build

Every site has an icon in the browser tab. An own layout prints the same head as the shared one.
`templates/head.php` is new and holds the whole content of `<head>`. The shared layout prints it:

```php
<?= $app->view('head', ['title' => $title, 'description' => $description, 'canonical' => $canonical, 'image' => $image, 'base' => true]) ?>
```

| Parameter | Type | Meaning |
| --- | --- | --- |
| `title` | string | `''` on the start page; the title logic of today's layout moves into the head. |
| `description` | string | Meta and Open Graph description; nothing when empty. |
| `canonical` | string | Canonical address and `og:url`; nothing when empty. |
| `image` | image or null | `og:image` and the Twitter card. |
| `base` | bool | `true` in the shared layout. `false` turns off `base.css`, the colour-scheme meta, the custom stylesheet and the font preload. |

The head prints, in this order:

1. Charset and viewport.
2. `<meta name="color-scheme" content="light dark">`, only with `base` and without own colours.
3. Title, description, Open Graph lines, canonical address, `og:image`: the markup of today's layout.
4. `$app->iconLinks()`.
5. `<link rel="preload" as="font" type="font/woff2" crossorigin href="FONT">`, only with `base` and a font file.
6. `base.css`, only with `base`.
7. The theme stylesheet, through `$app->asset()`.
8. The custom stylesheet, only with `base` and when `customCssUrl()` is not empty.
9. `<script defer src="…"></script>`, when `themeScript()` is not empty.

| Part | Build |
| --- | --- |
| `App::iconUrl()` | Returns `$this->url('favicon.svg') . '?v=' . HASH`. `HASH` is `hash('crc32b', $svg)`. |
| `App::iconLinks()` | Returns `<link rel="icon" type="image/svg+xml" href="BASE/favicon.svg?v=HASH">` and a newline. It links `iconUrl()`. |
| Letter SVG | The string below. `LETTER` is the first grapheme of the site title: `preg_match('/^\X/u', $title, $m)`, else `P`. It passes `e()`. |
| Colours | `FG` and `BG` are the own text and background colour when the site has own colours, else those of `themeColors()`. |
| Route | `App::run()` answers `favicon.svg` with the SVG as `image/svg+xml`. Its `Cache-Control` follows `customCss()`: immutable for the linked version, else `no-cache`. |
| Admin | `admin/layout.php` prints `$app->iconLinks()` after its `<title>`. |
| `App::fontFile()` | Returns `$this->url('assets/fonts/' . FILE . '-latin.woff2')` for a chosen shipped font, without `?v=`. It returns `''` for a device font and for no choice. |

```html
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="6" fill="FG"/><text x="16" y="23" text-anchor="middle" font-family="system-ui, sans-serif" font-size="20" font-weight="700" fill="BG">LETTER</text></svg>
```

The preload address must equal the address a `@font-face` rule resolves to, so it carries no version.
The smoke fixture's own layout prints the head with `'base' => false`. The fixture folder also gets a `head.php` that must never load.

Docs:

- `AGENTS.md`: the theme-folder rule gains "The shared head, `templates/head.php`, is never replaced; an own layout prints it."
- `AGENTS.md`: the theme-interface rule names the head's parameters beside the template variables.
- `README.md`, Themes: an own layout prints the head call above with `'base' => false`, and what the flag turns off.
- `README.md`, Themes: the head loads the theme script; the sentence on `$app->themeScript()` goes.

### Acceptance criteria

- [x] Smoke `a fresh site has the letter P as its icon`: `/favicon.svg` is 200, `Content-Type` has `image/svg+xml`, the body has `>P</text>`.
- [x] Smoke `the icon shows the title's first letter`: with the title `Ada <Lovelace>`, the body has `>A</text>`.
- [x] Smoke `the icon is linked`: `/` and `/admin` have `<link rel="icon" type="image/svg+xml" href="$PREFIX/favicon.svg?v=`.
- [x] Smoke `the linked icon is kept for long` has `immutable`; `another version of the icon is not kept` has `no-cache`.
- [x] Smoke `a chosen shipped font is preloaded`: with `font=inter`, `/` has one `rel="preload"` naming `/assets/fonts/inter-latin.woff2"`.
- [x] Smoke `a device font is not preloaded`: with `font=serif`, `/` lacks `rel="preload"`.
- [x] Smoke `an own layout prints the shared head`: the fixture page has `rel="icon"`, `/themes/fixture.css` and the theme script.
- [x] Smoke `an own layout opts out of the base styles`: with `font=inter` it lacks `assets/base.css`, `assets/custom.css`, `rel="preload"` and `name="color-scheme"`.
- [x] Smoke `a theme folder never replaces the head`: the fixture page lacks the marker of `themes/fixture/head.php`.
- [x] Smoke: every earlier check on title, description, stylesheet and script lines of public pages still passes.
- [x] `make check HANDBOOK=/home/user/handbook` passes.

## Phase 7: Icon upload with the PNG whitelist

**Depends on**: 6

**Files**: public/.htaccess, public/index.php, public/app/helpers.php, public/app/Store.php, public/app/Images.php, public/app/Admin.php, public/app/App.php, public/app/templates/admin/design.php, public/app/lang.php, tests/unit.php, tests/smoke.sh, README.md, AGENTS.md, docs/UBIQUITOUS_LANGUAGE.md

### What to build

The owner uploads an own icon on the design screen, or removes it and gets the letter back.

| Part | Build |
| --- | --- |
| Data | `Types` — `Site` gains `icon: string`. `Store::normalize()` keeps it when it matches `/^[a-f0-9]{16}$/`, else `''`. |
| `Images::storeIcon()` | `storeIcon(mixed $file)` returns `array{id: string}`, an error key as string, or null without a file. It shares every check of `store()` up to the upright GD image. |
| Icon files | `ICON_SIZES = [32, 180]`. Per size: a true-colour canvas with alpha blending off and alpha saving on, `imagecopyresampled()` from the centred square of the source, `imagepng()` at level 9, written as `.tmp` and renamed. |
| Square | Side `min(width, height)`; offset `intdiv(width - side, 2)` and `intdiv(height - side, 2)`. A small source is scaled up. |
| Failure | Without `imagepng()` the key is `err_image_gd`. A failed write removes both files and returns `err_image_write`. |
| `Images::deleteIcon()` | `deleteIcon(string $id): void` unlinks both files. |
| `Admin::design()` | New icon id: the upload's, else `''` when `removeIcon` is posted, else the stored one. The other fields save as today. |
| Clean-up | After the save, a stored id that differs from the new one is deleted. |
| Refusal | An error key from `storeIcon()` is flashed in place of `ok_design`; the other fields are saved. |
| `App::iconLinks()` | With an icon it returns the two lines below; the letter route still answers. |
| `App::iconUrl()` | With an icon it returns `$this->url('media/' . ID . '-180.png')`. |
| Design form | The form gets `enctype="multipart/form-data"`. A new `<fieldset class="panel">` follows the colours, markup below. |
| Whitelist | The lines below in `.htaccess`, and its header comment. The same media pattern in `index.php`. |
| Fixture | `assets/stray.png` joins `FIXTURE` in `tests/smoke.sh`. The whitelist check removes `media/stray.gif` and `media/sub/` itself. |

```apache
AddType image/png .png
RewriteRule ^media/[\w-]+\.(webp|png)$ - [L]
<FilesMatch "\.(css|js|webp|png|woff2)$">
```

In the one pattern of `index.php`, `media/[\w-]+\.webp` becomes `media/[\w-]+\.(webp|png)`.

```html
<link rel="icon" type="image/png" sizes="32x32" href="BASE/media/ID-32.png">
<link rel="apple-touch-icon" href="BASE/media/ID-180.png">
```

```html
<fieldset class="panel">
  <legend>S_ICON</legend>
  <image-preview>
    <img class="preview" src="<?= e($app->iconUrl()) ?>" alt="" width="64" height="64">
    <input id="icon" name="icon" type="file" accept="image/jpeg,image/png,image/webp" aria-label="S_ICON" aria-describedby="icon-help">
  </image-preview>
  <p class="help" id="icon-help">S_ICON_HELP</p>
  [<label class="check"><input type="checkbox" name="removeIcon" value="1"> S_ICON_REMOVE</label>]
</fieldset>
```

The remove tick prints only while an icon is stored.

The `.htaccess` change and the new route meet Apache in CI's `apache` job, dispatched on the pushed branch.
A refused dispatch is reported to the owner as open; its two boxes stay unticked.

| Key | German | English | Change |
| --- | --- | --- | --- |
| `s_icon` | `Icon im Browser-Tab` | `Icon in the browser tab` | new |
| `s_icon_help` | `Zum Beispiel ein Logo: JPEG, PNG oder WebP bis %s MB. Es wird mittig quadratisch zugeschnitten. Ohne eigenes Icon zeigt der Tab den ersten Buchstaben des Namens.` | `For example a logo: JPEG, PNG or WebP up to %s MB. It is cropped to a centred square. Without one, the tab shows the first letter of the site name.` | new |
| `s_icon_remove` | `Icon entfernen` | `Remove the icon` | new |

Docs:

- `AGENTS.md`: the upload rule names `Images::storeIcon()` beside `Images::store()`.
- `AGENTS.md` gains: "`media/` serves WebP images and the icon's two PNG files, nothing else."
- `README.md`: the Use row of `/admin/design` names the icon; the Security rows on whitelisted files and re-encoded uploads name the PNG.
- Glossary row: "Icon", the square image of the browser tab and home screen; avoid "favicon" and "logo".
- Glossary row Media becomes: "The WebP files Baselayer derives from an upload, and the icon's two PNG files."

### Acceptance criteria

- [x] Unit `normalize keeps an icon id` and `normalize drops an icon that is no id`, with `'../x'`.
- [x] Smoke `an icon upload stores two PNG files`: `media/` holds one `*-32.png` and one `*-180.png`, the second 180 by 180 pixels.
- [x] Smoke `the head links the uploaded icon`: `/` and `/admin` have `sizes="32x32" href="$PREFIX/media/` and `rel="apple-touch-icon"`, and lack `favicon.svg`.
- [x] Smoke `the icon is served as PNG`: the 32 px address is 200 with `image/png`; under Apache it is `immutable`.
- [x] Smoke `a transparent icon stays transparent`: the corner pixel of the stored 32 px file has alpha 127.
- [x] Smoke `a new icon deletes the old files`: after a second upload `media/` holds two PNG files.
- [x] Smoke `a refused icon saves the other fields`: a PHP file as icon answers 303, flashes an alert, and the posted theme is linked.
- [x] Smoke `the remove tick brings the letter back`: `media/` holds no PNG and `/` links `favicon.svg`.
- [x] Smoke `only the icon's type joins the whitelist`: `/media/stray.gif`, `/assets/stray.png`, `/themes/fixture/logo.png` and `/media/sub/icon.png` are 404.
- [x] Smoke `media holds only WebP files` still passes where it runs, before the first icon upload.
- [x] Smoke `the design form shows the icon in effect`: `/admin/design` has `class="preview" src="$PREFIX/favicon.svg?v=` before an upload.
- [x] `grep -c 'storeIcon' AGENTS.md` and `grep -c '| Icon |' docs/UBIQUITOUS_LANGUAGE.md` each print 1.
- [x] `grep -c "the icon's two PNG files" docs/UBIQUITOUS_LANGUAGE.md` prints 1.
- [x] `make check HANDBOOK=/home/user/handbook` passes.
- [x] The branch is pushed. `gh workflow run ci.yml --ref "$(git branch --show-current)"` starts CI.
- [x] Once that run ends, `gh run list --workflow ci.yml --commit "$(git rev-parse HEAD)" --json conclusion --jq 'any(.[]; .conclusion == "success")'` prints `true`.

## Phase 8: base.css foundation and three-colour palette

**Depends on**: 7

**Files**: public/assets/base.css, public/themes/paper.css, public/themes/gallery.css, public/themes/mono.css, public/app/helpers.php, public/app/templates/layout.php, tests/unit.php, tests/smoke.sh, AGENTS.md, README.md

### What to build

A theme author declares three colours, a font and a page width. `base.css` does the rest.
Each theme keeps its layout rules until its own phase, and takes its final palette now.

| Part of `base.css` | Rule |
| --- | --- |
| Tones | `:root { --muted: color-mix(in srgb, var(--fg) 72%, var(--bg)); --line: color-mix(in srgb, var(--fg) 15%, var(--bg)); --card: color-mix(in srgb, var(--fg) 4%, var(--bg)); }` |
| Fonts | Four `@font-face` rules: Inter `100 900` and Source Serif 4 `200 900`, each `latin` and `latin-ext`, `font-display: swap`, `src: url("fonts/FILE-SUBSET.woff2") format("woff2")`, and the `unicode-range` of `admin.css`. |
| Body | `body { background: var(--bg); color: var(--fg); font-family: var(--text); }` beside the rules it has. |
| Skeleton | `.site-header, main, .site-footer { width: min(100% - 2.5rem, var(--page, 40rem)); margin-inline: auto; }` |
| Header | `.site-header` is a wrapping flex row of `.site-brand` and `.site-nav`: `align-items: baseline`, `justify-content: space-between`, `gap: .5rem 2rem`. `.site-brand` is a wrapping flex row of name and tagline: `align-items: baseline`, `gap: 0 1rem`, `min-width: 0`. |
| Menus | `.site-nav, .site-footer nav` are wrapping flex rows with `gap: 0 1.5rem`. Their links have `padding-block: .5rem` and no underline. |
| Footer | `.site-footer` is a wrapping flex row, `justify-content: space-between`, `gap: .5rem 2rem`. |
| Text column | `.item-text, .intro-text { max-width: 34rem; }` |
| Type | `hyphens: auto` on `.item-text`, `.intro-text` and `.entry-summary`. `text-wrap: balance` on `h1`, `h2` and `.intro-text > p:first-child`. `text-wrap: pretty` on `.item-text p`. |
| Statement | `.intro-text > p:first-child` is the statement. Each theme sizes it in its own phase. |
| Opening | `@media (min-width: 60em) { .intro:has(.intro-image) { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: end; } .intro-image { order: 1; } }`. `paper.css` opts out with `display: block`. |
| Cross-fade | `@media (prefers-reduced-motion: no-preference) { @view-transition { navigation: auto; } }` |
| No other motion | The `scroll-behavior` line goes. No public stylesheet holds `transition:`, `animation` or `scroll-behavior`. |
| Kept | Reset, card, credit, list, pager, skip-link and focus rules of the earlier phases. |

Each theme file changes in four ways and keeps its paddings, rules and sizes:

- It loses what `base.css` now holds: the width rule, body colours, and the flex rows of header, menus and footer.
- It loses every transition, and `--muted`, `--line` and `--card`.
- It sets `--page` to its width of today: `paper` 46rem, `gallery` 88rem, `mono` 70rem. `--text` stays.
- Its two palette lines become those below, each with its ratios as a trailing comment.

| Theme | Mode | `--bg` | `--fg` | `--accent` | Comment |
| --- | --- | --- | --- | --- | --- |
| `paper` | light | `#fbfaf7` | `#1c1b19` | `#1c1b19` | `/* text 16.49:1, muted 6.70:1, accent 16.49:1 */` |
| `paper` | dark | `#161513` | `#e9e5dd` | `#e9e5dd` | `/* text 14.53:1, muted 7.96:1, accent 14.53:1 */` |
| `gallery` | light | `#ffffff` | `#111111` | `#111111` | `/* text 18.88:1, muted 7.57:1, accent 18.88:1 */` |
| `gallery` | dark | `#0e0e0e` | `#f2f2f2` | `#f2f2f2` | `/* text 17.24:1, muted 9.10:1, accent 17.24:1 */` |
| `mono` | light | `#f6f6f3` | `#0b0b0b` | `#2f4bff` | `/* text 18.18:1, muted 7.82:1, accent 5.43:1 */` |
| `mono` | dark | `#0c0c0d` | `#f1f1ee` | `#8c9cff` | `/* text 17.28:1, muted 9.10:1, accent 7.74:1 */` |

The floors are 7:1 for text and 4.5:1 for muted text and accent, each on the background.
The light line stands in `:root` and comes first in the file: `App::themeColors()` reads the first match.
The dark line stands in `@media (prefers-color-scheme: dark) { :root { … } }`, without `:not(.fixed)`.

| Part | Build |
| --- | --- |
| `custom_css()` | Emits `:root { --text: STACK; --bg: …; --fg: …; --accent: …; color-scheme: light or dark; }` with only the parts the site chose. No `@font-face`, no derived tone. |
| Removed | `mix()` and its unit case. `FONT_SUBSETS` and the `weight` key of `FONTS` leave `helpers.php`; the two ranges move into `tests/unit.php`. |
| `layout.php` | `<html lang="…">` without the class `fixed`. |

Docs:

- `AGENTS.md`: the rule on `--text` and `:root:not(.fixed)` is replaced by the palette interface of the header table.
- `AGENTS.md` gains the contrast floors and "each palette line of a shipped theme carries its ratios as a comment".
- `AGENTS.md`: the font rule names `base.css` as the place of the shipped font faces.
- `AGENTS.md` gains: "Public styles hold no motion but the page cross-fade."
- `AGENTS.md` gains: "`base.css` plus the largest theme stay within 9,000 bytes; the smoke test holds both."
- `README.md`, Themes: what a theme declares, and that `base.css` derives the quiet tones.

Commit: `feat(themes)!`. Its body holds these lines.
`BREAKING: a theme declares --bg, --fg, --accent, --text and --page; its dark palette is a plain :root in the media query.`
`BREAKING: the class fixed and the tones in custom.css are gone.`

### Acceptance criteria

- [x] Unit `custom_css sets the three colours and the scheme`: `":root { --bg: #ffffff; --fg: #000000; --accent: #ff0000; color-scheme: light; }\n"`.
- [x] Unit `custom_css loads no font file`: with `inter` the result holds no `@font-face` and names `--text: Inter, system-ui, sans-serif;`.
- [x] Unit `base.css loads FILE-SUBSET` for the four files and `base.css has the range of SUBSET` for both, as for `admin.css`.
- [x] Unit `THEME declares its palette twice`: each shipped theme matches `/--bg:\s*#[0-9a-f]{6}/` twice and holds two ratio comments.
- [x] Unit `THEME leaves the tones to base.css`: no shipped theme holds `.fixed`, `--muted:`, `--line:` or `--card:`.
- [x] Unit `THEME hides nothing`: no shipped theme holds `display: none` or `visibility: hidden`.
- [x] Smoke `public styles stay within 9,000 bytes`: `base.css` plus the largest theme file.
- [x] Smoke `public styles hold no motion but the page fade`: `grep -cE 'transition:|animation|scroll-behavior'` is 0 for `base.css` and each theme.
- [x] Smoke `own colours switch the dark variant off`: `/` lacks `name="color-scheme"` and `class="fixed"`; the own stylesheet has `color-scheme: dark;` and no `--muted`.
- [x] Smoke `theme colours are back`: `/` has `<meta name="color-scheme" content="light dark">`.
- [x] Smoke `base.css loads the shipped font`: `/assets/base.css` has `url("fonts/inter-latin.woff2")`.
- [x] `grep -c 'not(.fixed)' AGENTS.md` prints 0 and `grep -c 'color-mix' AGENTS.md` prints 1.
- [x] `grep -cE 'no motion but the page cross-fade|within 9,000 bytes' AGENTS.md` prints 2.
- [x] `make check HANDBOOK=/home/user/handbook` passes.

## Phase 9: paper redrawn

**Depends on**: 8

**Files**: public/themes/paper.css, public/app/App.php, public/app/templates/admin/design.php, public/app/lang.php, tests/smoke.sh, README.md

### What to build

`paper` is a feed: one piece below the other, in Source Serif 4. The palette of phase 8 stays.

| Part | `paper.css` |
| --- | --- |
| Variables | `--text: "Source Serif 4", Georgia, serif; --page: 40rem;` |
| Body | 1.125rem, line-height 1.6. Links underlined in the text colour, `text-underline-offset: .15em`. |
| Header | Padding 2.5rem 0 1.5rem, a 1px bottom rule in `--line`. Name 1.25rem, weight 600. Tagline and menu .875rem in `--muted`; hover and current page in `--fg`. |
| Opening | One column: `.intro:has(.intro-image) { display: block; }`. The start image at column width, then the text. Padding 3rem 0 1rem. |
| Statement | Weight 400, `clamp(1.6rem, 1.2rem + 1.8vw, 2.4rem)`, line-height 1.25. Later paragraphs at body size, 1em apart. |
| Entries | Blocks 3.5rem apart, no rule between them. Padding 2rem 0 3rem. |
| Entry | The image at column width in its own ratio, .75rem above the text. Info line .875rem in `--muted`. Title 1.6rem, weight 600, line-height 1.2. Summary 1.125rem in `--fg`. Link line .875rem in `--muted`. |
| Entry page | Info .875rem in `--muted`. Title `clamp(2rem, 1.4rem + 2.5vw, 2.75rem)`, line-height 1.1. Summary 1.25rem in `--muted`. Image at column width, 2rem above and below. Then the text. |
| Text | `h2` 1.35rem, `h3` 1.125rem, each 1.5em above. The item link is an underlined line with ` →` after it. |
| Pager and footer | Each has a 1px top rule in `--line`. Pager labels and footer .875rem in `--muted`. Footer padding 2rem 0 3rem. |
| Chrome | No radius, no shadow, no card, no rule but the three named. |

| Part | Build |
| --- | --- |
| Preload | `App::fontFile()`: with no chosen font it takes the first family of `themeColors()['text']`, without quotes. A `FONTS` entry with that `family` gives its `latin` file. |
| Design card | `design.php` holds `$drawings`, keyed by theme name. A theme with a drawing prints it inside the swatch `<svg viewBox="0 0 120 72">`; any other keeps today's swatch. |
| Drawing | First the background `<rect width="120" height="72" fill="BG"/>`, then per row `<rect x y width height fill="FG" opacity>`. |

| `paper` rect | x | y | width | height | opacity |
| --- | --- | --- | --- | --- | --- |
| Image | 30 | 8 | 60 | 34 | .25 |
| Title | 30 | 48 | 44 | 5 | 1 |
| Text | 30 | 58 | 60 | 3 | .35 |

| Key | German | English | Change |
| --- | --- | --- | --- |
| `theme_paper` | `Ein Beitrag unter dem anderen, große Bilder` | `One piece below the other, large images` | changed |
| `d_preview_help` | `Die Vorschau zeigt Farben und Schrift sofort. Das Layout siehst du nach dem Speichern unter „Ansehen“.` | `The preview shows colours and font at once. You see the layout after saving, under “View”.` | changed |

`README.md`, Themes: `paper` is named a feed in Source Serif 4.

### Acceptance criteria

- [x] Smoke `paper preloads its font`: with `paper` and no chosen font, `/` has one `rel="preload"` naming `source-serif-4-latin.woff2`.
- [x] Smoke `a chosen device font wins over the theme's`: with `paper` and `font=sans`, `/` lacks `rel="preload"`.
- [x] Smoke `gallery preloads nothing`: with `gallery` and no chosen font, `/` lacks `rel="preload"`.
- [x] Smoke `the paper card draws a feed`: `/admin/design` has `<rect x="30" y="8" width="60" height="34"`.
- [x] Smoke `a theme without a drawing keeps the swatch`: with the fixture theme installed, `/admin/design` has `<rect x="12" y="51" width="34" height="9"`.
- [x] `grep -c -- '--page: 40rem' public/themes/paper.css` prints 1.
- [x] Unit and smoke checks of phase 8 on palette, tones, hidden fields, motion and bytes pass for `paper.css`.
- [x] `ls $SHOTS/paper-home-375.png $SHOTS/paper-home-1440.png $SHOTS/paper-item-375.png $SHOTS/paper-item-1440.png $SHOTS/paper-page-1440.png` lists five files.
- [x] They show `/`, `/sommer-sonne-sorgen` and `/impressum` of the `paper` demo site. `php -r 'echo getimagesize($argv[1])[0];' $SHOTS/paper-home-375.png` prints 375.
- [x] No shot shows overlapping text or content cut off at the right edge.
- [x] `make check HANDBOOK=/home/user/handbook` passes.

## Phase 10: gallery redrawn

**Depends on**: 9

**Files**: public/themes/gallery.css, public/app/templates/admin/design.php, tests/smoke.sh

### What to build

`gallery` is an image grid in reading order, in the device font. The palette of phase 8 stays.

| Part | `gallery.css` |
| --- | --- |
| Variables | `--text: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; --page: 90rem;` |
| Body | 1rem, line-height 1.55. Links in text underlined. No uppercase and no letter-spacing anywhere. |
| Header | Padding 1.5rem 0, no rule. Name, tagline and menu at .9375rem. Name weight 500. Tagline and menu in `--muted`; hover and current page in `--fg`. |
| Opening | The two columns of `base.css`. Padding 2rem 0 3rem. |
| Statement | 1.25rem, line-height 1.4. Later paragraphs 1rem in `--muted`. |
| Entries | `display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 18rem), 1fr)); gap: 2.5rem 2rem; align-items: end;`. Padding-bottom 3rem. |
| Entry | The image in its own ratio. One caption, .9375rem, .625rem below the image: `.entry-body` is a flex column and the title has `order: -1`. Title weight 500. Info, summary and link line in `--muted`. |
| Entry without image | The caption alone, at the bottom of its grid row. No border. |
| Entry page | `.item` is a flex column and `.item-image` has `order: -1`. The image keeps `width: fit-content; margin-inline: auto`; its `img` has `width: auto; max-height: 85dvh`. |
| Entry page text | `.item-header`, `.item-text` and `.item-link` are `min(100%, 34rem)` wide and centred. Title 1.5rem, weight 500, then info, then summary, both in `--muted`. |
| Text | `h2` 1.25rem, `h3` 1.0625rem, each 1.5em above. The item link is an underlined line in `--fg` with ` →` after it, 1.5rem above. |
| Pager and footer | No rule. .9375rem in `--muted`. Footer padding 2rem 0. |
| Chrome | None: no border, no rule, no radius, no shadow. |

| `gallery` rect | x | y | width | height | opacity |
| --- | --- | --- | --- | --- | --- |
| Six blocks | 10, 45, 80 | 10, 40 | 30 | 22 | .25 |

### Acceptance criteria

- [x] Smoke `the gallery card draws a grid`: `/admin/design` has `<rect x="80" y="40" width="30" height="22"`.
- [x] `grep -c 'repeat(auto-fill, minmax(min(100%, 18rem), 1fr))' public/themes/gallery.css` prints 1.
- [x] `grep -cE '[ {;]columns:|text-transform|letter-spacing' public/themes/gallery.css` prints 0.
- [x] `grep -c -- '--page: 90rem' public/themes/gallery.css` prints 1.
- [x] Unit and smoke checks of phase 8 on palette, tones, hidden fields, motion and bytes pass for `gallery.css`.
- [x] `ls $SHOTS/gallery-home-375.png $SHOTS/gallery-home-1440.png $SHOTS/gallery-item-375.png $SHOTS/gallery-item-1440.png $SHOTS/gallery-page-1440.png` lists five files.
- [x] They show `/`, `/sommer-sonne-sorgen` and `/impressum` of the `gallery` demo site. `php -r 'echo getimagesize($argv[1])[0];' $SHOTS/gallery-home-375.png` prints 375.
- [x] No shot shows overlapping text or content cut off at the right edge.
- [x] `make check HANDBOOK=/home/user/handbook` passes.

## Phase 11: mono redrawn

**Depends on**: 10

**Files**: public/themes/mono.css, public/app/templates/admin/design.php, public/app/templates/admin/start.php, public/app/lang.php, tests/smoke.sh, README.md

### What to build

`mono` is an index: a list of titles in Inter. The palette of phase 8 stays.

| Part | `mono.css` |
| --- | --- |
| Variables | `--text: Inter, system-ui, sans-serif; --page: 64rem; --mono: ui-monospace, "SF Mono", "Cascadia Mono", Menlo, Consolas, monospace;` |
| Body | 1rem, line-height 1.55. Links in text in `--accent`, underlined. |
| Header | Padding 1.5rem 0, no rule. Name weight 600. Tagline and menu in `--mono` at .8125rem; hover and current page in `--accent`. |
| Opening | The two columns of `base.css`. Padding 3.5rem 0 3rem. |
| Statement | `.intro-text { max-width: none; }`. `.intro-text > p:first-child`: weight 600, letter-spacing -.02em, `clamp(1.75rem, 1.2rem + 2.5vw, 3rem)`, line-height 1.1, `max-width: 22em`. Every later child of `.intro-text`: 1.0625rem in `--muted`, `max-width: 34rem`. |
| Entries | Rows. Each row has a 1px top rule in `--line`; the last also a bottom rule. Row padding 1rem 0. Padding-bottom 3rem. |
| Row grid | `.entry-card` is a grid: `grid-template-columns: 1fr 6rem; gap: 0 1.5rem;` with the areas `"body thumb"` and `"credit thumb"`. A row without image has one column. |
| Row text | `.entry-body` is a grid `1fr auto`, `gap: .25rem 1.5rem`. Title in column 1, row 1: 1.125rem, weight 500. Info in column 2, row 1, right-aligned. Summary and link line in column 1, .9375rem in `--muted`. |
| Info line | `--mono`, .8125rem, `font-variant-numeric: tabular-nums`, in `--muted`. Below 40em `.entry-body` has one column and the info stands under the title. |
| Thumbnail | `.entry-image { display: contents; }`. Its `img` takes the area `thumb`: 6rem wide, its own ratio, aligned to the row's top. |
| Row credit | `.entry .credit` takes the area `credit`: `position: static`, no background, no padding, `--muted`, .8125rem, wrapping. It reads as a line under the summary. |
| Hover | Inside `@media (hover: hover)` the title of a hovered row takes `--accent`. No transition. |
| Entry page | Info as in a row. Title `clamp(2rem, 1.3rem + 3vw, 3.25rem)`, weight 700, letter-spacing -.02em, line-height 1.05. Summary 1.25rem in `--muted`. Image at most 48rem wide, 2rem above and below. Then the text. |
| Text | `h2` 1.25rem, `h3` 1.0625rem, weight 600, each 1.5em above. The item link is a line in `--accent` with ` →` after it. |
| Pager and footer | The pager has a 1px top rule; its labels are in `--mono`. The footer has no rule: `--mono`, .8125rem, `--muted`, padding 1.5rem 0 2.5rem. |
| Chrome | Row rules and the pager rule only. No card, no 2px border, no shadow, no radius. |

The start image and the image of an entry page keep the credit overlay of `base.css`.

| `mono` rect | x | y | width | height | opacity |
| --- | --- | --- | --- | --- | --- |
| Four titles | 10 | 10, 26, 42, 58 | 52, 68, 44, 60 | 5 | 1 |
| Four rules | 10 | 20, 36, 52, 68 | 100 | 1 | .35 |

| Key | German | English | Change |
| --- | --- | --- | --- |
| `theme_mono` | `Eine Liste aus Titeln` | `A list of titles` | changed |
| `s_intro_help` | `Der erste Absatz steht groß oben auf der Startseite. Danach gilt dasselbe wie im Text.` | `The first paragraph is shown large at the top of the start page. After it, the rules of the text apply.` | new |

`start.php` prints `s_intro_help` under the intro field, then `f_text_help`, both inside `#intro-help`.
`README.md`, Themes: `mono` is named an index of titles in Inter; `gallery` an image grid in the device font.

### Acceptance criteria

- [x] Smoke `mono preloads its font`: with `mono` and no chosen font, `/` has one `rel="preload"` naming `inter-latin.woff2`.
- [x] Smoke `the mono card draws a list`: `/admin/design` has `<rect x="10" y="20" width="100" height="1"`.
- [x] Smoke `the start form explains the statement`: `/admin/start` has `The first paragraph is shown large`.
- [x] `grep -c 'display: contents' public/themes/mono.css` prints 1, and `grep -c -- '--page: 64rem' public/themes/mono.css` prints 1.
- [x] `grep -cE 'box-shadow|border: 2px|border-radius' public/themes/mono.css` prints 0.
- [x] Unit and smoke checks of phase 8 on palette, tones, hidden fields, motion and bytes pass for `mono.css`.
- [x] `ls $SHOTS/mono-home-375.png $SHOTS/mono-home-1440.png $SHOTS/mono-item-375.png $SHOTS/mono-item-1440.png $SHOTS/mono-page-1440.png` lists five files.
- [x] They show `/`, `/sommer-sonne-sorgen` and `/impressum` of the `mono` demo site. `php -r 'echo getimagesize($argv[1])[0];' $SHOTS/mono-home-375.png` prints 375.
- [x] No shot shows overlapping text or content cut off at the right edge.
- [x] `grep -c 'bold cards' README.md` prints 0.
- [x] `make check HANDBOOK=/home/user/handbook` passes.

## Phase 12: The pilot's update

**Depends on**: 11

**Files**: /home/user/joshuakocher/build.py, /home/user/joshuakocher/theme/joshua/layout.php, /home/user/joshuakocher/theme/joshua/home.php, /home/user/joshuakocher/theme/joshua/item.php, /home/user/joshuakocher/theme/joshua.css, /home/user/joshuakocher/AGENTS.md

### What to build

The pilot builds and passes its gate on the Baselayer of phases 1 to 11.
The work is committed on the checked-out branch of the pilot repository. `BASELAYER_REF` stays until phase 13.

Until then `make check` without `BASELAYER` fails on this commit: the pinned Baselayer has the old `img()`.
That is expected. The pin never moves to an unpushed commit, which `make baselayer` cannot fetch.
The branch is not pushed to `main` in this state. A push would stop at `deploy: check`, before any upload.

| File | Change |
| --- | --- |
| `build.py — HOME_IMAGE` | Gains a third item: `"Foto: Sophia Aigner"`. |
| `build.py — seed()` | The post to `/admin/start` gains the field `f"credit={HOME_IMAGE[2]}"`. The post to `/admin/design` stays. |
| `build.py — check()`, start page has | `<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=` and `f'<span class="credit">{HOME_IMAGE[2]}</span>'`. The second replaces the needle `"Foto: Sophia Aigner"`; every other needle stays. |
| `build.py — check()`, start page lacks | `rel="preload"`, `name="color-scheme"`, `<figcaption`, `class="story-credit"`, beside `assets/base.css` and `assets/custom.css`. |
| `build.py — check()`, counts | `fetchpriority="high"` once on `/`. `/favicon.svg` answers 200 and holds `>J</text>`. |
| `layout.php` | Everything between `<head>` and `</head>` becomes the head call with `'base' => false`. `$siteTitle` goes. The `@var` image shape gains `credit: string`. |
| `home.php`, portrait | `$app->img($site['image'], '(min-width: 840px) max(54vw, 160vh), max(108vw, 700px)', true)`. |
| `home.php`, portrait credit | `<span class="credit">` + `e($site['image']['credit'])` + `</span>`, only when the credit is not empty. The hard-coded line goes. |
| `home.php`, story photo | `$app->img($entry['image'], '(min-width: 860px) 60vw, 100vw')`: lazy, the portrait is the lead image. |
| `home.php`, story credit | Inside `.foot`, after the link: `<span class="story-credit">` + the escaped credit + `</span>`, only when the story's image has one. |
| `item.php` | `$app->img($item['image'], '(min-width: 720px) 640px, 100vw', true)`. The `@var` image shape gains `credit: string`. |
| `joshua.css`, story credit | `.story-credit { display: block; margin-top: .5em; color: #444; font: 500 11px var(--label); letter-spacing: .08em; }` |
| `joshua.css`, imprint | `.imp h3 { margin: 24px 0 6px; color: var(--strong); font-size: 19px; font-weight: 600; line-height: 1.25; }` and `.imp ul { margin: 0 0 12px; padding-left: 1.2em; }` |

The script moves each `.pg` into the newspaper as a whole. So the story credit stays at the foot of its text page.
The portrait overlay keeps its `.credit` rule. No seeded story has a credit.

`AGENTS.md` of the pilot:

- The intro names logos, awards and footer as fixed in the templates; the photo credit is typed in the admin.
- The portrait rule reads: a new portrait needs `object-position` in `joshua.css` changed, and its credit typed at `/admin/start`.
- New rule: the layout prints Baselayer's head with `'base' => false`, so the Design page's font and colours have no effect.
- New rule: the portrait's credit is an overlay. A story photo's credit is a line at the foot of its text page.
- New rule: the lead image is the portrait; every story photo is lazy.

### Acceptance criteria

- [x] `make -C /home/user/joshuakocher check BASELAYER="$PWD"` exits 0, run in the Baselayer checkout of phase 11. Its output holds "every address, image and link of the seeded site answers".
- [x] `grep -c 'credit={HOME_IMAGE\[2\]}' /home/user/joshuakocher/build.py` prints 1.
- [x] `grep -c "'base' => false" /home/user/joshuakocher/theme/joshua/layout.php` prints 1, and `grep -c '<meta' /home/user/joshuakocher/theme/joshua/layout.php` prints 0.
- [x] `grep -rl 'Sophia Aigner' /home/user/joshuakocher/theme` prints nothing; `grep -c 'Foto: Sophia Aigner' /home/user/joshuakocher/build.py` prints 1.
- [x] `grep -cE '\.imp (h3|ul) ' /home/user/joshuakocher/theme/joshua.css` prints 2.
- [x] `grep -c "'base' => false" /home/user/joshuakocher/AGENTS.md` prints 1.
- [x] `git -C /home/user/joshuakocher diff --stat origin/main -- Makefile` prints nothing: the pin is untouched.

## Phase 13: Release

**Depends on**: 12

**Files**: /home/user/joshuakocher/Makefile

### What to build

The release steps of the PRD, in order. A fix after the pin means a new Baselayer commit and a new pin.

1. Phases 1 to 11 land on Baselayer's `main` and are pushed. CI runs there, the `apache` job included.
2. On the pilot branch `BASELAYER_REF` becomes that commit. `make baselayer check` passes without `BASELAYER` set.
3. The seeded build is served: `seed-out/data` and `seed-out/media` copied into `public/`, then PHP's built-in server.
4. Headless Chrome takes four shots into `$SHOTS`: start page and imprint, each at 375 and 1440 px width.
5. The owner sees the pilot shots, the fifteen theme shots of phases 9 to 11 and the hand-check table. The owner then gives the go.
6. The pilot branch lands on its `main` and is pushed; the workflow deploys.
7. The live site is checked. The owner types the portrait credit at `/admin/start`.
8. A lightweight tag is set with `git tag v0.1.0 PINNED` and pushed. `VERSION` already reads 0.1.0; no bump commit follows the pin.

The shot command of step 4:

```sh
google-chrome --headless=new --no-sandbox --hide-scrollbars --virtual-time-budget=8000 --window-size=W,H --screenshot=FILE URL
```

W is 375 or 1440. H is 9000 for the start page and 5000 for the imprint, so the whole page is in the window.
`curl -s URL/favicon.svg -o icon.svg` puts the letter icon into the same folder.

### Acceptance criteria

State on 2026-12-21: Baselayer `6fa6878` is pinned and live; `main` has moved on by plan ticks only, so the pin criterion held at the release.
Open: the portrait credit is not typed at the live `/admin/start`, and the tag `v0.1.0` on `6fa6878` is not pushed.
The cloud session could not push a tag; the owner runs `git tag v0.1.0 6fa6878b001d1ae89d2365d282434f947026e97f && git push origin v0.1.0`.
The owner decided to tag without waiting for the credit. The hand checks of the table above are still the owner's.

- [x] `git ls-remote origin main` in Baselayer prints the commit that holds phases 1 to 11.
- [x] `gh run list --workflow ci.yml --commit "$(git rev-parse origin/main)" --json conclusion --jq 'any(.[]; .conclusion == "success")'`, run in Baselayer, prints `true`.
- [x] `grep -c "BASELAYER_REF := $(git rev-parse origin/main)" /home/user/joshuakocher/Makefile`, run in Baselayer, prints 1.
- [x] `make -C /home/user/joshuakocher baselayer check` passes with no `BASELAYER` in the environment.
- [x] `$SHOTS` holds `start-375.png`, `start-1440.png`, `impressum-375.png`, `impressum-1440.png` and `icon.svg`.
- [x] `php -r 'echo getimagesize($argv[1])[0];'` prints 375 for `start-375.png` and 1440 for `start-1440.png`. `grep -c '>J</text>' icon.svg` prints 1.
- [x] `curl -s https://joshuakocher.de/impressum | grep -c 'Sophia Aigner'` prints 1 or more. At 0 the owner adds the line to the imprint first.
- [x] The owner's go covers the pilot shots, the theme shots and the hand-check table. It is on record before any push to the pilot's `main`.
- [x] With that go: `git -C /home/user/joshuakocher ls-remote origin main` prints the pilot commit.
- [x] Run in `/home/user/joshuakocher`, `gh run list --workflow deploy.yml --commit "$(git rev-parse origin/main)" --json conclusion --jq '.[0].conclusion'` prints `success`.
- [x] `curl -s -o /dev/null -w '%{http_code}' https://joshuakocher.de/` and the same for `/impressum` and `/admin` each print 200.
- [x] The same command prints 301 for `/kontakt` and 410 for `/casino`.
- [ ] The owner has typed the portrait credit at the live `/admin/start`: `curl -s https://joshuakocher.de/ | grep -c 'class="credit"'` prints 1.
- [ ] With the owner's go on the tag: `git ls-remote --tags origin v0.1.0` in Baselayer prints the pinned commit. The tag is lightweight.

## Cuts considered

Left out of this plan, each with its reason:

| Cut | Why |
| --- | --- |
| An admin page title that names the screen | The PRD asks for the error prefix only. The research added the screen name. |
| A dark variant of the letter icon | It needs a `<style>` inside the SVG, which the response's own CSP forbids. The light palette draws it. |
| A second legend and label for "replace the icon" | One legend serves; the remove tick shows that an icon is stored. |
| Refusing an icon under 180 px | It is scaled up. A refusal would need a new error string for a rare case. |
| Colour transitions on public hover states | The PRD allows the page cross-fade and no other motion. |
| Font faces inside `custom_css()` | `base.css` holds all four. A page without `base.css` gets no custom stylesheet either. |
| `FONT_SUBSETS` and `weight` in `helpers.php` | After that cut only the unit test reads them, so they move there. |
| A unit test of the shrink arithmetic | It would need the element split into pure functions. The hand check covers it. |
| The theme half of the font preload in phase 6 | No theme ships a font before phase 9, so it is built and tested there. |
| A credit under a page image in the pilot | No page of the pilot has an image. The PRD names portrait and story credits only. |
| A lead story photo when the pilot has no portrait | The pilot always has one. |
| `make apache` in phases 6 and 7 | Apache cannot be installed here. Phase 7 dispatches CI's `apache` job on the branch. |
| A docs phase | Each rule changes in the phase that makes it true. |

Proposed to the owner, not taken:

| Proposal | Saving |
| --- | --- |
| Drop the drawn theme cards and keep the generic swatch | Three drawings, one array and three smoke checks. The hint line already names each layout. |
| Store the icon in one size, 180 px, and link it twice | One file per icon and one size constant. The browser scales the tab icon. |
| Drop `s_intro_help` | One string and one template line. The statement then stays undocumented in the admin. |
