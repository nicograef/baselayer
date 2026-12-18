# PRD: Baselayer

## Problem Statement

I maintain a few very small portfolio sites for friends and family: a reporter, a hobby painter.
Each changes about once a month: one image, a title, a short text, a link.

WordPress was hacked twice and needs constant plugin updates. A hand-built Firebase app was overkill.
A static site is safe, but its owner cannot edit it without me.

## Solution

Baselayer is one folder of PHP files. I upload it by FTP to standard shared hosting and it runs.
There is no installer, no database and no dependency.

The owner opens `/admin`, sets a password with a setup code read by FTP, and edits in plain forms.
Uploaded images are scaled and converted to WebP. The design is one of a few CSS themes.

## User Stories

- As a site owner, I want to add an entry with image, text and link, so my portfolio stays current.
- As a site owner, I want to reorder, edit and delete entries, so that the best work leads.
- As a site owner, I want simple pages such as About, Contact and Imprint, so that the legal basics exist.
- As a site owner, I want to upload a phone photo unchanged, so that I need no image editor.
- As a site owner, I want to pick a design, so that the site fits my work.
- As a maintainer, I want to install by uploading one folder, so that a non-technical person can do it.
- As a maintainer, I want to update by uploading the folder again, so that content and images survive.
- As a maintainer, I want to back up by downloading two folders, so that no tool is needed.
- As a maintainer, I want no third-party code at runtime, so that there is no supply chain to watch.
- As a visitor, I want a fast page without scripts, cookies or trackers, so that I just see the work.

## Implementation Decisions

- **Runtime**: PHP 8.3 or newer with GD (WebP), on Apache with `mod_rewrite`. CI runs 8.3 to 8.6.
- **No dependencies**: no Composer, no npm, no JavaScript, no web fonts, no CDN.
- **Layout**: the uploaded folder is the web root or a subfolder of it. Code sits in `app/`.
- **Request path**: `.htaccess` serves only theme and asset stylesheets and `media/*.webp` as files. Everything else reaches one front controller; `app/` and `data/` answer 403.
- **Persistence**: one JSON document for the site, written atomically under a lock, with the previous version kept. JSON was chosen over SQLite: it needs no extension, and it is readable and restorable by FTP.
- **Data at rest**: data files are `.php` files that start with an exit guard, in a folder that denies web access. A server that ignores `.htaccess` still prints nothing.
- **Content model**: a site (title, intro, language, theme), ordered entries and ordered pages. Entry and page share one shape: slug, title, summary, text, link, image, footer flag.
- **URLs**: every entry and page has its own address `/<slug>`. Slugs are editable, so old WordPress addresses stay valid.
- **Text format**: plain text. A blank line starts a paragraph, `# ` a heading, `[label](url)` a link. Bare addresses become links. No HTML input.
- **Images**: JPEG, PNG or WebP in. WebP out at 480, 960 and 1920 px wide, or the image's own width below 1920. Never upscaled. The original is not kept, which drops metadata. File names are random.
- **Themes**: all themes share one HTML. A theme is one CSS file, so a theme holds no executable code. Three ship: paper, gallery, mono. Light and dark follow the system.
- **Auth**: one password, hashed with Argon2id (bcrypt where missing). The first visit to `/admin` sets it with a setup code read from the auth file by FTP. Deleting the auth file resets it.
- **Sessions**: only under `/admin`; cookie `Secure`, `HttpOnly`, `SameSite=Strict`; stored in the data folder; idle and absolute timeouts. A password change ends other sessions.
- **Abuse limits**: five failed logins per address lock that address for 15 minutes. Every change is a POST with a CSRF token.
- **Transport**: `.htaccess` redirects HTTP to HTTPS, except on localhost. HTTPS pages carry HSTS.
- **Headers**: a CSP without `script-src`, `nosniff`, frame denial, a referrer policy and a permissions policy on every page PHP renders.
- **Language**: German or English interface text, one setting for the public site and the admin.
- **Delivery**: MIT licence. A tagged release attaches a zip of the folder. An update never contains `data/` or `media/`.

## Testing Decisions

- Unit tests cover the pure functions a caller relies on: slugs, link validation, the text format, data normalisation.
- One end-to-end test drives the built-in server over HTTP: setup, login, upload, save, reorder, delete, public pages, headers.
- The same test asserts that `app/` and `data/` are not served and that a wrong CSRF token is refused.
- PHPStan at level max and `php -l` gate every push to main and every pull request. actionlint and zizmor gate the workflows.
- The `.htaccess` rules are checked once against a real Apache; the built-in server cannot run them.

## Out of Scope

- Multiple users, roles, drafts, scheduling, comments, tags, search, timestamps in the interface.
- Entry galleries with several images, video or audio upload, embeds.
- A web installer, an updater, plugins, themes with PHP.
- nginx configuration, and Apache without `mod_rewrite`.
- Migrating the existing sites' content into Baselayer.

## Further Notes

- The setup code closes the window between upload and setup: only who can read `data/` by FTP sets the password.
- PHP must run as the FTP account and write into the folder. The admin explains this when it fails.
