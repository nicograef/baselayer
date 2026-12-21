# Agent instructions — Baselayer

A minimal, file-based portfolio website tool in vanilla PHP. Users install it by uploading `public/` over FTP.
Fewer features is the product: a change that adds an option needs a reason a portfolio owner would give.

## Layout

| Path | Purpose |
| --- | --- |
| `public/` | The folder a user uploads. A release zip is exactly this tree. |
| `public/index.php` | Front controller. Must stay parseable by PHP 7.0, so it can print the version error. |
| `public/.htaccess` | HTTPS redirect and the whitelist of files served directly. |
| `public/app/` | All PHP: `App` (routing, public pages), `Admin`, `Auth`, `Store`, `Images`, `helpers`, `lang`. |
| `public/app/templates/` | HTML only. Variables arrive through `App::view()` and are declared with `@var`. |
| `public/themes/*.css` | One file per theme, on the shared HTML of the templates. |
| `public/themes/<name>/` | A theme folder: a site's own public templates, one script and WebP images. Installed by FTP, never part of a release. |
| `public/assets/admin.css`, `admin.js` | The admin's one stylesheet and one script. |
| `public/assets/fonts/` | Inter and Source Serif 4 from Fontsource 5.3.2, latin and latin-ext, each with its OFL licence. |
| `public/data/`, `public/media/` | Written at runtime, git-ignored, never part of a release. |
| `tests/unit.php` | Pure functions. |
| `tests/smoke.sh` | End to end over HTTP. `tests/apache.sh` runs it on a real Apache. |

## Rules

- No dependency: no Composer, no npm, no CDN, no vendored code. The two fonts in `assets/fonts/` are the only vendored files. `base.css` holds their font faces for public pages.
- Baselayer ships one script, `assets/admin.js`, for the admin only. A theme folder may bring one script, `script.js`.
- Every admin task works without the script; the script only improves a form that already works.
- `admin.js` starts no request, builds no HTML from text and sets no `style` attribute: text through `textContent`, styles through `element.style` and classes. It stores nothing and warns of nothing.
- An admin template has no `style` attribute and no inline script.
- The CSP names `script-src 'self'` in the admin, and on public pages only for a theme with `script.js`.
- The CSP allows `blob:` images in the admin only, for the upload preview.
- A site's own font and colours reach the page through `custom_css()` only: a key of `FONTS` and values that passed `hex_color()`.
- A theme declares `--bg`, `--fg` and `--accent` in `:root` and again in `@media (prefers-color-scheme: dark) { :root { … } }`, plus `--text` and `--page`.
- `base.css` derives `--muted`, `--line` and `--card` from them by `color-mix()`. An own palette replaces the three colours and fixes the scheme.
- Text on the background reaches 7:1, muted text and accent 4.5:1. Each palette line of a shipped theme carries its ratios as a comment.
- Public styles hold no motion but the page cross-fade.
- `base.css` plus the largest theme stay within 9,000 bytes; the smoke test holds both.
- PHP 8.3 is the minimum. Use no language feature newer than 8.3; CI runs 8.3 to 8.6.
- Every PHP file under `public/app/` starts with `defined('BASELAYER') || exit;`.
- All output goes through `e()`. Text, intro and footer are rendered by `render_text()` only.
- A link target passes `safe_url()` before it is stored or printed.
- An image's alternative text is its description or empty, never a title.
- One lead image per page has `fetchpriority="high"`; every other image is lazy. Shared templates print images through `App::figure()`.
- Every state change is a POST that `Admin::handle()` checks for a CSRF token.
- Data files in `data/` are written through `Store`, which adds the exit guard and writes atomically.
- An upload is never stored as sent. `Images::store()` and `Images::storeIcon()` re-encode it and choose the file name.
- `media/` serves WebP images and the icon's two PNG files, nothing else.
- A new file type served directly needs a rule in `.htaccess` and the same rule in `index.php`.
- A new interface string goes into both languages in `lang.php`; a unit test compares the keys.
- A shipped theme is CSS only. A layout need that CSS cannot meet changes the shared templates for all themes.
- Every shipped theme shows every field, the photo credit included, and adds no prefix to it.
- A theme folder may replace `layout`, `home`, `item` and `404`, and no admin template. Its templates follow the rules of shared ones.
- The shared head, `templates/head.php`, is never replaced; an own layout prints it.
- Theme files are whitelisted one folder deep: `script.js` and `.webp` only, addressed through `App::asset()` only.
- The theme interface is the template variables, the head's parameters (`title`, `description`, `canonical`, `image`, `base`) and the public methods of `App`. A change to them is named as breaking in the commit.
- Interface text is German and English. Code, comments and docs are English.
- Deliberately not built: several users, drafts, tags, search, entry galleries, video, embeds, an installer, an updater, plugins, a theme upload.
- Behind a TLS proxy all visitors may share one address and so one login lock. This is accepted.

## Checks

- `make check` is the gate: lint, PHPStan level max, unit tests and the smoke test. Locally with a handbook clone it adds the docs scan.
- `make apache` needs root and Apache with mod_php. Run it after any change to `.htaccess` or routing.
- A security rule gets a check in `tests/smoke.sh`: the request that must fail, and its status.
- Bump `VERSION` in `public/app/bootstrap.php` and tag `v<version>`; the release workflow builds the zip. 0.1.0 is tagged after the pilot sites run, not before.
