# Baselayer

A minimal portfolio website in one folder of PHP files. No database, no dependencies. Baselayer puts no JavaScript on public pages.
The admin loads one small script and works without it.

Baselayer is for sites that change once a month: an image, a title, a short text, a link.
The owner edits in plain forms under `/admin`. Uploaded images become WebP in up to three sizes.

## Requirements

- Shared hosting with Apache, `mod_rewrite` and HTTPS.
- PHP 8.3 or newer with the GD extension and WebP support.
- PHP runs as your hosting account, so it may write into the folder. This is the default on current hosts.

## Install

1. Download `baselayer-<version>.zip` from the releases page and unpack it.
2. Upload the content of the `baselayer` folder to your web root by FTP. A subfolder works too.
3. Open `https://your-domain/admin`. Baselayer now writes `data/auth.php`.
4. Open that file in your FTP program and copy the setup code.
5. Enter the code and choose a password of at least 12 characters.

The setup code proves that you own the hosting. Nobody else can claim a fresh site.
Dot files such as `.htaccess` must be uploaded too; some FTP programs hide them.

## Use

| Task | Where |
| --- | --- |
| Add, edit, reorder or delete entries and pages | `/admin` |
| Site name, tagline, intro, start page image, footer text, language | `/admin/start` |
| Theme, font, colours and the icon of the browser tab | `/admin/design` |
| Change the password, sign out | `/admin/account` |

The text of an entry or page and the intro take plain text. A blank line starts a paragraph, `# ` at the start of a line a heading and `## ` a sub-heading.
A block of lines that each start with `- ` is a list.

`[label](https://example.org)` makes a link. Addresses starting with `https://` and mail addresses become links by themselves.
The footer text takes the same format, on several lines.

Every image takes a description and a photo credit. The credit is shown on the image exactly as typed.

The entry form asks what a click on the entry does. It opens a link, or the entry's own page.
An entry that opens a link has no page. Its card shows the link text, else the name of the linked website.

## Maintain

| Task | How |
| --- | --- |
| Back up | Download the folders `data/` and `media/` by FTP. |
| Restore | Upload both folders again. |
| Update | Upload the new release over the old files. It contains no `data/` or `media/`. |
| Reset the password | Delete `data/auth.php` by FTP, then run the setup again. |
| Undo the last change | Replace `data/site.php` with `data/site.bak.php`. |

## Themes

A theme is a stylesheet in `themes/`, and optionally a theme folder of the same name with its own templates.
Three themes ship. `paper` is a feed in Source Serif 4, and `gallery` an image grid in the device font.
`mono` is an index of titles in Inter. Each is a stylesheet only, styles the same HTML and follows the visitor's light or dark setting.

The Design page can replace a theme's text font and its colours for background, text and accent.
The fonts are those of the device, or Inter and Source Serif 4, which ship with Baselayer.
Your own colours are fixed: they look the same on every device and have no dark variant.

To make your own, copy a theme file under a new name and edit it. It then appears on the Design page.
A theme declares three colours, `--bg`, `--fg` and `--accent`, in `:root` and again for dark in the media query.
It also names its text font `--text` and its page width `--page`.

`assets/base.css` derives the quiet tones `--muted`, `--line` and `--card` from the three colours.
It also holds the page skeleton and the font faces of the two shipped fonts.

An update overwrites the shipped themes, so keep changes in your own file.

A theme folder `themes/<name>/` beside `themes/<name>.css` can hold `layout.php`, `home.php`, `item.php` and `404.php`.
Each replaces the shared template of that name; the admin always uses its own.
A theme folder is code, like `app/`. Only who has FTP access installs one; the Design page only picks among installed themes.

An own template prints an image with `$app->img($image, $sizes, $lead)` or `$app->figure($image, $class, $sizes, $lead)`.
`$lead` is true for the one image of a page that loads first.
An own layout keeps `lang`, the skip link and `<main id="content">`, and prints the shared head inside its `<head>`:

```php
<?= $app->view('head', ['title' => $title, 'description' => $description, 'canonical' => $canonical, 'image' => $image, 'base' => false]) ?>
```

The head prints title, description, canonical address, the icon, the theme stylesheet and the theme script.
`'base' => false` turns off `base.css`, the colour-scheme meta, the stylesheet of own font and colours, and the font preload.
A theme folder cannot replace the head.

The folder can also hold one script, `script.js`, and WebP images; no other file in it is served.
The head loads the script.
A theme stylesheet references no theme image; a template prints its address with `$app->asset()`.

## Security

| Measure | Detail |
| --- | --- |
| No third-party code | Nothing is installed, loaded from a CDN or fetched at runtime. |
| Scripts | The CSP is `default-src 'none'` with own images, styles and fonts only. Public pages allow no script; a theme folder's `script.js` adds `script-src 'self'` there. The admin allows its one script, `assets/admin.js`, and `blob:` images for the upload preview. That script sends no request. |
| Whitelisted files | `.htaccess` serves stylesheets, the shipped fonts, `media/*.webp`, the icon's two `media/*.png`, theme images, the admin script and the theme script. Every other request reaches `index.php`; `app/` and `data/` answer 403. |
| Guarded data | Data files in `data/` are `.php` files that exit on their first line, in a folder that denies access. |
| Re-encoded uploads | An upload is decoded and written as new WebP files, an icon as two new PNG files. The original and its metadata are dropped. |
| Password | Argon2id, or bcrypt where PHP lacks it. Five failed logins lock an address for 15 minutes. |
| Session | Only under `/admin`. The cookie is `Secure`, `HttpOnly` and `SameSite=Strict`. |
| Forms | Every change is a POST with a CSRF token. |
| HTTPS | HTTP is redirected to HTTPS, and HTTPS pages carry HSTS. |
| Releases | Built by CI from a tag, with a SHA-256 file and a build attestation. |

Report a vulnerability through the repository's private "Report a vulnerability" form.

## Develop

`make help` lists every target; `make check` is the gate. It needs PHP with GD, `curl` and `make`, nothing else.

## Licence

[MIT](LICENSE). The fonts in `public/assets/fonts/` are under the SIL Open Font License 1.1.
Each font has its licence file there.
