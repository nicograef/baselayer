# PRD: Theme folder, info line and search-engine files

## Problem Statement

The first pilot site, a reporter's portfolio, was designed as a one-pager: a portrait with an intro,
a strip of publication logos, and the stories as an open newspaper whose pages turn.
Baselayer cannot carry it. A theme is one CSS file on the shared HTML, no script is served, and a theme has no place for its own images.
Each story shows a line such as "GEO · June 2025" above its title, and an entry has no field for it.

A story there is a teaser for an article on the publisher's site. Its own page repeats the card and adds one more click.
The sitemap lists every address without a date, and the "not found" page does not tell a search engine to stay away.

## Solution

An entry gets an info line: one short line shown above its title, for the place and date of publication or the technique and year.

A theme may bring a folder next to its stylesheet. The folder can hold its own versions of the public templates,
one script and images. I upload the folder by FTP like the stylesheet. The owner picks the theme in the settings as before.
Baselayer itself still ships no script and no theme folder.

An entry that has a link and no text has no page of its own: its card opens the link, and its address leads to the start page.
The sitemap lists only addresses that show a page, each with the day it last changed. The "not found" page is marked `noindex`, as the admin already is.

## User Stories

- As a site owner, I want an info line on an entry, so that visitors see where and when the work appeared.
- As a site owner, I want the card of a link-only entry to open the article directly, so that visitors need one click, not two.
- As a maintainer, I want a theme to bring its own HTML, so that a site with its own layout still runs on Baselayer.
- As a maintainer, I want a theme to bring one script and its own images, so that a designed interaction and logos need no fork.
- As a maintainer, I want the script allowed only where a theme ships one, so that every other site keeps the policy without scripts.
- As a maintainer, I want the old address of a link-only entry to redirect, so that existing links and search results stay valid.
- As a visitor of a search engine, I want results that lead to real pages, so that I never land on an empty address.

## Implementation Decisions

- **Info line**: a new item field `info`, plain single-line text, at most 120 characters. The edit form shows it for entries only, below the title;
  `Admin::save()` stores `''` for a page. New strings `f_info` and `f_info_help` in both languages.
  The shared card prints `<p class="entry-info">` before its `<h2>`, the entry's page `<p class="item-info">` before its `<h1>`. Empty prints nothing.
  The three shipped themes style both.
- **Theme folder**: `themes/<name>/` beside `themes/<name>.css`. The stylesheet stays required and still defines that the theme exists; the folder is optional.
- **Template override**: `App::view()` looks in `themes/<theme()>/` only for the exact names `layout`, `home`, `item` and `404`; a file there replaces the shared one.
  Admin templates are never replaced. A theme template follows the rules of a shared one: `namespace Baselayer;`, the exit guard, output through `e()`, text through `render_text()`.
  It gets the same variables as the shared one. Those variables and the public methods of `App` are the theme interface; a change to them is named as breaking in the commit.
  A theme that replaces `layout` decides what it links: stylesheets, `custom.css` and its script, each through `$app->asset()` or `$app->customCssUrl()`.
- **Trust**: a theme folder is code, like `app/`. Only who has FTP access can install one; the admin can only pick among installed themes.
  A theme template is never served as a file: every request for a `.php` below `themes/` reaches the front controller and answers 404.
- **Theme files**: the rule `^themes/[\w-]+/(script\.js|[\w-]+\.webp)$` serves them as files, in `.htaccess` and in `index.php`. One folder deep, one script; WebP is the one image type, as in `media/`.
  In `.htaccess`, `js` joins the cache `FilesMatch`, `text/javascript` joins DEFLATE, and `AddType text/javascript .js` is set, because `nosniff` blocks a script with a wrong type.
  The file's header comment names the new types. `App::asset()` gives a theme file's address with its change time.
  A theme file is cached for good, so it is addressed through `asset()` only. A stylesheet references no theme image.
- **Script**: a theme's script is `themes/<name>/script.js`. The shared layout loads it with `defer` when the file exists.
  `App::headers()` adds `script-src 'self'` only when the path is not under `admin` and `themes/<theme()>/script.js` is a file; the header does not depend on the tag.
  It uses `theme()`, so the fallback to `paper` holds. Without the file no CSP changes. Inline scripts, inline styles and other hosts stay forbidden.
- **Entry without a page**: one helper `has_page(array $item, string $kind): bool`: a page always; an entry when it has text or no link.
  Routing, the sitemap, the shared home template and theme templates use it. The card of an entry without a page links to its link, in the same tab, as `item.php` does; the card does not show the label.
  The help of the link field says so in both languages.
  `App::item()` answers its address with 301 and `Cache-Control: no-cache` to the start page. Previous and next are the nearest entries that have a page.
- **Change time**: `Admin::save()` sets an item's `updated` to the Unix time; `Store::item()` keeps an integer above 0, else 0. A move does not change it.
  The site stores no time: the start page's is the change time of `data/site.php`, which every content change rewrites. `updated` and `info` join the `Item` type.
  Neither time is shown in the admin or on a page.
- **Sitemap**: the start page and every item that has a page, each with `<lastmod>` as a W3C date when its time is known.
- **robots.txt**: unchanged: everything allowed but the admin, and the sitemap's absolute address.
- **noindex**: the "not found" page sends `X-Robots-Tag: noindex`. The admin already sends `noindex, nofollow` and keeps it.
- **Glossary**: Theme becomes "a stylesheet and optionally a folder of the same name with templates, one script and images". New terms: info line, theme folder, link-only entry.
- **Version**: stays 0.1.0; nothing is tagged yet.

Considered and dropped: a setting "entries have no pages" (an option the owner must understand; the data already says it),
a redirect written in a theme template (the sitemap would not know), a redirect to `/#<slug>` (every theme would owe an anchor per entry),
a stored change time for the site (a settings save rebuilds the site and would lose it), SVG for theme images (a second image type, and a script carrier),
and a fork per site (two code bases to patch after a security fix).

## Testing Decisions

- Unit: `info` is normalised to one line and 120 characters; `updated` survives normalisation and defaults to 0; `has_page()` for the four cases; the language keys still match.
- Smoke: an entry saved with an info line shows it on the start page; a link-only entry's card points to the link, its address answers 301 with `no-cache`,
  the sitemap omits it, and its neighbour's previous/next link skips it.
- Smoke: the sitemap carries `<lastmod>` for the start page and a saved item; an unknown address carries `X-Robots-Tag: noindex`.
- Smoke, with a fixture theme: the test writes `$DOCROOT/themes/fixture.css` and `$DOCROOT/themes/fixture/`, picks it through the settings form and removes it with the theme reset.
  Its `home.php` replaces the shared one; its `script.js` and a `.webp` are served; the public CSP then contains `script-src 'self'` and the admin's does not;
  with a theme without a script no page's CSP names `script-src`.
- Smoke, security: `themes/fixture/home.php` requested directly answers 404 and prints no template output; a `.js` outside a theme folder is not served, nor a second script in one.
- Smoke: the repository's `public/` holds no `.js` and no folder under `themes/`.
- Apache: the same requests pass on a real Apache in the web root and in a subfolder, since the built-in server does not run `.htaccess`.

## Out of Scope

- A theme upload or editor in the admin, and theme settings.
- More than one script per theme, modules, source maps, a build step.
- Other file types in a theme folder: SVG, PNG, JPEG, fonts (fonts stay in `assets/fonts/`).
- Structured data, a feed, `llms.txt`, per-crawler rules in `robots.txt`.
- A field for the photo credit, a date field with its own format, or sorting by date.
- In-page links (`#…`) in text; `safe_url()` stays as it is.

## Further Notes

- The rule "no JavaScript" narrows to "Baselayer ships no JavaScript; a theme folder may bring one script".
  The rule "a theme is CSS only" narrows to the shipped themes. A new `AGENTS.md` rule names the theme-file whitelist.
- Updated in the same change: those `AGENTS.md` rules and its layout table, `README.md` (the first line and the "No scripts" row), and the comment in `App::headers()`.
  `prd-baselayer.md` stays as the record of the first decision and gets a pointer to this PRD.
- The three shipped themes get no folder. They show the info line and link a link-only entry's card to its link.
- A site that used link-only entries as pages loses those pages. No pilot site is live yet, so nothing is migrated.
