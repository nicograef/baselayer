# PRD: UI rework for 0.1.0

One PRD covers admin, shared templates and themes: the entry card, the previews and the palette depend on each other.
The admin rebuild by task is landed (`f2bd622`); this file covers what follows it.

## Problem Statement

The owner edits once a month and is no developer. A large phone photo can still cost the whole typed form.
An error names no field, and a move loses the row. The label typed under "Opens a link" shows nowhere.

Visitors get three themes that differ in colour more than in layout and look generic.
An image without a description takes the title as its text. A site has no icon in the browser tab.
A photographer has a right to be named, and the owner has no place to type the name.

The first real site needed a full custom theme folder. Part of that need is general.
It covers a start page statement, lists in text, a longer footer, and a head that own layouts share.

## Solution

The admin points an error at its field, returns to a moved row and shrinks a photo before upload.
Public pages ship no script. Three themes are redrawn as three layouts: a feed, an image grid and an index of titles.

Shared templates print a clickable card with its link line, honest alternative texts and one lead image per page.
The text format gains lists and a second heading level. Every image can carry a photo credit.
A site gets an icon without doing anything, or uploads its own.

## User Stories

- As an owner, I want a phone photo to upload on any host, so I never lose a typed entry.
- As an owner, I want an error to point at its field, so that I fix it without searching.
- As an owner, I want to land on the row I moved, so that I can move it again.
- As an owner, I want a link's label to show on the card, so that the field means something.
- As an owner, I want lists, a sub-heading and a footer of several lines. Imprint and CV then need no custom layout.
- As an owner, I want to name the photographer of an image, so that the credit shows on it.
- As an owner, I want my own icon in the browser tab, and a sensible one before I upload any.
- As a visitor, I want a page that reads well on a phone. It loads one font at most and runs no script.
- As a visitor using a screen reader, I want a card named by its title and images described or silent.
- As a theme author, I want the shared head and a three-colour palette.

## Implementation Decisions

Admin

- On a refused render (422, 401, 429) the page title starts with an error prefix.
- The entry form's notice links to the title, link or image field and marks it invalid. A flashed error is an alert.
- A move answers 303 to the moved row's button; the row is marked by `:target`.
- A new entry starts with the click choice of the first entry in the list, else "page".
- Saved as "link", the text is stored empty. The help beside the choice says so.
- The slug block hides while "link" is chosen.
- The character counter goes: element, uses, string and rules.
- The entry preview shows what the public card prints: info, title, summary, and for a link the label or host.
- Field and button borders reach 3:1 contrast; text the owner reads is 14 px or more.
- Motion is 120 and 200 ms and off under reduced motion. Page changes cross-fade where the browser supports it.
- Each theme card on the design screen draws its layout: a feed, a grid, a list.
- The script elements are `sort-list`, `image-preview`, `entry-preview` and `design-preview`. No unsaved-changes warning.
- `image-preview` redraws a JPEG over 2 MB at most 2560 px on the long edge, quality 0.9, orientation applied.
- The result replaces the chosen file only if it is smaller. Save is never blocked: an early submit sends the original.

Shared templates

- A shared head template, not replaceable by a theme folder, prints metadata, icon, theme stylesheet and theme script.
- It prints `base.css`, the colour-scheme meta, the custom stylesheet and the font preload only for the shared layout. An own layout opts out.
- The entry card links through its title, stretched over the card. A link-only card prints its label, else its host.
- `App::img(image, sizes, lead = false)` returns the image element. The alternative text is the description or empty.
- `App::figure(image, class, sizes, lead = false)` returns the figure with image and credit. Shared templates use it only.
- One lead image per page gets high fetch priority; every other image loads lazily. The start and item `sizes` values stay. The entry hint grows to 40rem, the width of the feed.
- Text format: a block whose every line starts with `- ` is a list; a mixed block stays a paragraph.
- `# ` stays a second-level heading; `## ` and deeper become third-level. Shipped themes style both and lists.
- The footer takes 600 characters and several lines, rendered like text. A stored one-line footer reads as today.

Photo credit

- An image carries an optional `credit` beside its description: one line, 120 characters, on entry, page and start images.
- The field holds the whole line as shown, such as "Foto: A / Agentur B". No theme adds a prefix; label and help say so.
- The admin shows it in the image panel under the description. It follows the description on a refused form, an upload and a kept image.
- The figure prints it as a caption, and nothing when empty. Inside a card it is plain text, no second link.
- A theme draws it as one small line over a corner of the image. The line sits on a fixed dark scrim and is cut with an ellipsis.
- Where the image is a thumbnail, as in `mono` rows, it prints as a muted line under the summary.
- Data without the field reads as empty.

Icon

- `site.icon` is an image id or empty. An upload is cropped to a centred square, keeps transparency and is stored as PNG in 32 and 180 px.
- The head links the 32 px file as icon and the 180 px file as touch icon. The admin layout links the same icon.
- Without an upload the head links a generated SVG. It shows the first grapheme of the site title, else "P", in the site colours.
- The design form takes the upload and a remove tick. Replace or remove deletes the old files.
- A refused icon saves the other fields and reports the error.
- PNG in `media/` joins the file whitelist and the cache rule.

Themes

- `base.css` holds the skeleton, the shipped font faces, type rules and the tones derived from three colours by `color-mix()`.
- A theme declares background, text and accent, light and dark by media query. Own colours stay fixed. The `fixed` class goes.
- `paper` is a feed in Source Serif 4. `gallery` is an image grid in reading order in the device font. `mono` is an index of titles in Inter.
- Names stay; looks change at the update. Every shipped theme shows every field.
- Text on background reaches 7:1; muted text and accent reach 4.5:1. Each palette line carries its ratios as a comment.
- The head preloads the latin file of the font in effect. That is the chosen one, else the theme's shipped one, else none.
- Public page changes cross-fade where the browser supports it and motion is allowed. No other motion.
- Budget: `base.css` plus the largest theme at most 9,000 bytes, held by the smoke test. No public script.

Breaking for theme folders and own stylesheets: `App::img()`, the card markup, the palette interface.
The pilot's stylesheet uses none of `.fixed`, `--muted`, `--line` and `--card`.

Release

1. Baselayer: every plan phase green, landed on `main` and pushed.
2. Pilot branch: the pin moves to that commit and its gate passes. Screenshots show the seeded build at 375 and 1440 px.
3. The owner approves the screenshots.
4. The pilot branch lands on its `main`; the workflow deploys.
5. Check live: start page, imprint, one old address (301), one spam address (410), the admin.
6. The owner types the portrait credit in the admin; the live start page shows it.
7. Tag `v0.1.0` on the pinned commit. A fix after step 2 means a new commit and a new pin.

## Testing Decisions

- Smoke: error markup on a refused form, the move target, the default click choice, no counter element.
- Smoke: card and image markup, one lead image per page, the link line, the head of an own layout.
- Smoke: a saved credit shows escaped on the start page and the entry page. An image without one prints no caption.
- Smoke: both icon forms, the PNG whitelist with its refused neighbours, the public byte budget.
- Unit: text format cases, the credit's length, default and normalisation, language keys in both languages.
- By hand in a browser: script on and off, phone and desktop, light and dark. Also a 12 MB JPEG, and each theme with and without images.
- Prior art: `tests/smoke.sh` and `tests/unit.php`. No new test level.

## Out of Scope

- Unsaved-changes warning, character counter, autosave, drafts, revisions, local drafts.
- Requests from script, toasts, dialogs, popover menus, a dashboard, search, a media library, bulk actions.
- Any public script: lightbox, carousel, dark-mode toggle, menu button, scroll effects.
- A fourth theme, theme options, per-entry layout, tags, a focal-point picker.
- A body class per page kind, `sizes="auto"`, a contrast test in code, byte caps for the admin files.
- Fonts in a theme folder. The pilot's fonts stay where its build puts them.
- A stored click choice that keeps the text of a link entry.
- AVIF, a fourth image width, speculation rules, a feed, structured data, redirects from an old slug.
- Hiding fields a custom theme does not use.

## Further Notes

The pilot's update, in its own repository:

- Its build reads the token from the start page form and posts start fields and theme to the split routes.
- Its checks follow the new head. Its layout calls the shared head without `base.css` and the custom stylesheet.
- So the design screen's font and colours stay without effect there, as today.
- Its image calls take the new signature; the lead image is the portrait.
- The hard-coded portrait credit becomes the start image's credit, as the overlay it is today.
- A story photo's credit prints as a small line at the foot of its text page. An overlay there waits for real credits.
- The seed sends the portrait credit. The live server has content, so the seed does not reach it; release step 6 covers that.
- Its imprint styles gain third-level headings and lists.
