# Plan: First release and the two pilot sites

> Source PRD: docs/prds/prd-baselayer.md

## Goal

Baselayer runs the painter's and the reporter's site, and 0.1.0 is then published as a release zip.

## Architectural decisions

- A release is the tree `public/`, zipped by `make dist` from a tag `v<version>`.
- The pilot sites install a zip built by `make dist` from `main`. The tag `v0.1.0` follows once both run.
- Both sites live on the maintainer's Webgo package, each staged on a subdomain with its own web root.
- A site's content lives only on its host, in `data/` and `media/`. A backup is a copy of both folders.
- The painter's site is filled through `/admin`, as its owner will do it. No import tool is built.
- The reporter's repository deploys Baselayer with its own theme and seeds its first content once.
- The reporter's entries keep their WordPress slugs, entered in the form's address field.
- The old sites' `.htaccess` rules for spam URLs stay with the old repositories and are not ported.

## Inventory

- `Makefile — dist` — builds the zip and its checksum.
- `.github/workflows/release.yml — check, release` — the gate, then version check, zip, attestation, GitHub release.
- `public/app/bootstrap.php — VERSION` — the version a tag must match.
- `tests/apache.sh` — installs a release tree into an Apache web root and a subfolder.
- `public/app/Auth.php — setupCode()` — the code a first install asks for.
- `joshuakocher: seed/articles.toml` — the reporter's entries with slug, lead, link and image.
- `joshuakocher: build.py` — assembles the install, enters `seed/` through `/admin` and checks every address.
- `bernd-heidt-portfolio: common/data/artworks.json` — the painter's six works with title, year and image.
- `bernd-heidt-portfolio: firebase.json` — the painter's live site runs on Firebase Hosting, without PHP.
- `public/app/templates/admin/settings.php` — tagline, footer text, theme, font and colours of a site.
- `joshuakocher: .github/workflows/deploy.yml` — rsyncs the install into its web root, leaving `data/` and `media/`.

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

The subdomain `neu.joshuakocher.de` has its own web root beside the live one.
The reporter's deploy key is confined to that folder, and his repository's workflow deploys into it.

The first deploy seeds the entries, each with its old slug, and the pages Über, Kontakt and Impressum.
The reporter then sets his password with the setup code and edits at `/admin`.

### Acceptance criteria

- [ ] The run of `deploy.yml` on `main` of `nicograef/joshuakocher` is green.
- [ ] Every slug in `seed/articles.toml` answers 200 on `https://neu.joshuakocher.de`, with and without a trailing slash.
- [ ] `/das-bin-ich`, `/kontakt` and `/impressum` answer 200.
- [ ] The podcast entry links all three episodes from its text.
- [ ] A second deploy leaves an entry changed at `/admin` as it is.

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

The reporter's domain is pointed at the folder of `neu.joshuakocher.de` in the Webgo panel; no file moves.
The painter's staging content moves to his domain's web root: the release files, `data/` and `media/`.

The painter's domain then points its DNS from Firebase to Webgo.
The previous sites are kept as downloaded copies until the owners confirm the new ones.

### Acceptance criteria

- [ ] `curl -sI https://<domain>/` answers 200 and carries the `Content-Security-Policy` header.
- [ ] A copy of `data/` and `media/`, uploaded to an empty install, shows the same site.
- [ ] `curl -s https://<domain>/sitemap.xml` lists every entry.
