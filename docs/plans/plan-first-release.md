# Plan: First release and the two pilot sites

> Source PRD: docs/prds/prd-baselayer.md

## Goal

Baselayer runs the painter's and the reporter's site, and 0.1.0 is then published as a release zip.

## Architectural decisions

- A release is the tree `public/`, zipped by `make dist` from a tag `v<version>`.
- The pilot sites install a zip built by `make dist` from `main`. The tag `v0.1.0` follows once both run.
- Both sites live on the maintainer's Webgo package, each staged on a subdomain with its own web root.
- A site's content lives only on its host, in `data/` and `media/`. A backup is a copy of both folders.
- A pilot site is filled through `/admin`, as its owner will do it. No import tool is built.
- The reporter's entries keep their WordPress slugs, entered in the form's address field.
- The old sites' `.htaccess` rules for spam URLs stay with the old repositories and are not ported.

## Inventory

- `Makefile — dist` — builds the zip and its checksum.
- `.github/workflows/release.yml — check, release` — the gate, then version check, zip, attestation, GitHub release.
- `public/app/bootstrap.php — VERSION` — the version a tag must match.
- `tests/apache.sh` — installs a release tree into an Apache web root and a subfolder.
- `public/app/Auth.php — setupCode()` — the code a first install asks for.
- `joshuakocher: content/articles.toml` — the reporter's entries with slug, lead, link and image.
- `bernd-heidt-portfolio: common/data/artworks.json` — the painter's six works with title, year and image.
- `bernd-heidt-portfolio: firebase.json` — the painter's live site runs on Firebase Hosting, without PHP.
- `public/app/templates/admin/settings.php` — tagline, footer text, theme, font and colours of a site.
- `joshuakocher: static/.htaccess` — denies every `.php` file and sends a CSP with `form-action 'none'`.
- `joshuakocher: .github/workflows/deploy.yml` — rsyncs with `--delete` into the reporter's docroot on every push.

## Open questions / Risks

- Webgo's PHP version and whether PHP runs as the account user are unverified until Phase 1.
- Webgo may end TLS at a proxy; the redirect then relies on `X-Forwarded-Proto`.
- The repository setting `sha_pinning_required` cannot be read or set from a cloud session.

## Phase 1: Painter pilot on Webgo

**Depends on**: none

**Files**: none

### What to build

A subdomain with its own web root is created on the Webgo package; Firebase stays live meanwhile.
A zip from `make dist` is uploaded there by FTP. Setup runs with the code from `data/auth.php`.

The six works are entered with the `gallery` theme. Each work's year goes into its summary.

### Acceptance criteria

- [ ] `curl -sI https://<staging>/admin` answers 200 with `Cache-Control: no-store`.
- [ ] `curl -sI http://<staging>/` answers 301 to the `https://` address.
- [ ] `curl -s https://<staging>/data/auth.php` prints no hash.
- [ ] A phone photo uploaded in portrait format shows upright on the entry page.
- [ ] The owner adds one entry alone, with no help beyond the README.

## Phase 2: Reporter site with the old addresses

**Depends on**: none

**Files**: none

### What to build

A second subdomain with its own web root takes the reporter's staging install, with the `paper` theme.
It lies outside the live docroot: the old `.htaccess` there denies PHP, and the deploy deletes unknown files.

The entries from `content/articles.toml` are entered, each with its old slug.
The pages Über, Kontakt and Impressum are created, the last one for the footer.

### Acceptance criteria

- [ ] Every slug in `content/articles.toml` answers 200 on the staging address, with and without a trailing slash.
- [ ] `/das-bin-ich`, `/kontakt` and `/impressum` answer 200.
- [ ] The podcast entry links all three episodes from its text.

## Phase 3: Publish 0.1.0

**Depends on**: 1, 2

**Files**: none

### What to build

The public repository gets private vulnerability reporting and required SHA-pinned actions.
A tag `v0.1.0` runs the release workflow, which attaches the zip, its checksum and an attestation.

### Acceptance criteria

- [ ] `gh api repos/nicograef/baselayer/private-vulnerability-reporting --jq .enabled` prints `true`.
- [ ] The repository's Actions settings show "Require actions to be pinned to a full-length commit SHA" as on.
- [ ] `gh release view v0.1.0 --json assets --jq '.assets[].name'` lists the zip and its `.sha256` file.
- [ ] `gh attestation verify baselayer-0.1.0.zip --repo nicograef/baselayer` exits 0.
- [ ] The CI run of the tagged commit is green on PHP 8.3 to 8.6 and in the `apache` job.

## Phase 4: Switch the two domains

**Depends on**: 1, 2, and the owners' go for each domain

**Files**: none

### What to build

First the reporter's deploy workflow is disabled: its `rsync --delete` would wipe `data/` and `media/`.
Each staging folder's content moves to its domain's web root: the release files, `data/` and `media/`.

The painter's domain then points its DNS from Firebase to Webgo.
The previous site is kept as a downloaded copy until the owner confirms the new one.

### Acceptance criteria

- [ ] `gh workflow view deploy.yml --repo nicograef/joshuakocher` shows the workflow as disabled.
- [ ] `curl -sI https://<domain>/` answers 200 and carries the `Content-Security-Policy` header.
- [ ] A copy of `data/` and `media/`, uploaded to an empty install, shows the same site.
- [ ] `curl -s https://<domain>/sitemap.xml` lists every entry.
