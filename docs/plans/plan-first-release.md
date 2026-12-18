# Plan: First release and the two pilot sites

> Source PRD: docs/prds/prd-baselayer.md

## Goal

Baselayer 0.1.0 is public, installable from a release zip, and runs the painter's and the reporter's site.

## Architectural decisions

- A release is the tree `public/`, zipped by `make dist` from a tag `v<version>`.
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
- `joshuakocher: static/.htaccess` — denies every `.php` file and sends a CSP with `form-action 'none'`.
- `joshuakocher: .github/workflows/deploy.yml` — rsyncs with `--delete` into the reporter's docroot on every push.

## Open questions / Risks

- The attestation step needs a public repository, or a paid plan on a private one.
- The hosts' PHP versions and whether PHP runs as the account user are unverified.
- Webgo may end TLS at a proxy; the redirect then relies on `X-Forwarded-Proto`.
- The reporter's site lists a podcast with three episode links; one entry holds one link.
- The painter has no PHP host yet. The owner picks a shared host before Phase 2.

## Phase 1: Publish 0.1.0

**Depends on**: the owner's go to make the repository public

**Files**: none

### What to build

The repository becomes public with private vulnerability reporting and required SHA-pinned actions.
A tag `v0.1.0` runs the release workflow, which attaches the zip, its checksum and an attestation.

### Acceptance criteria

- [ ] `gh api repos/nicograef/baselayer --jq .visibility` prints `public`.
- [ ] `gh api repos/nicograef/baselayer/actions/permissions --jq .sha_pinning_required` prints `true`.
- [ ] `gh release view v0.1.0 --json assets --jq '.assets[].name'` lists the zip and its `.sha256` file.
- [ ] `gh attestation verify baselayer-0.1.0.zip --repo nicograef/baselayer` exits 0.
- [ ] The CI run of the tagged commit is green on PHP 8.3 to 8.6 and in the `apache` job.

## Phase 2: Painter pilot on a new PHP host

**Depends on**: 1

**Files**: none

### What to build

The release zip is uploaded by FTP into a subfolder of a PHP shared host; Firebase stays live meanwhile.
Setup runs with the code from `data/auth.php`. The six works are entered with the `gallery` theme.
Each work's year goes into its summary; an entry has no year field.

### Acceptance criteria

- [ ] `curl -sI https://<host>/<folder>/admin` answers 200 with `Cache-Control: no-store`.
- [ ] `curl -sI http://<host>/<folder>/` answers 301 to the `https://` address.
- [ ] `curl -s https://<host>/<folder>/data/auth.php` prints no hash.
- [ ] A phone photo uploaded in portrait format shows upright on the entry page.
- [ ] The owner adds one entry alone, with no help beyond the README.

## Phase 3: Reporter site with the old addresses

**Depends on**: 1

**Files**: none

### What to build

The reporter's entries from `content/articles.toml` are entered on a staging install with the `paper` theme.
Staging lives outside the live docroot: the old `.htaccess` there denies PHP and blocks every form.
Each keeps its slug. The pages Über, Kontakt and Impressum are created, the last one for the footer.

### Acceptance criteria

- [ ] Every slug in `content/articles.toml` answers 200 on the staging address, with and without a trailing slash.
- [ ] `/das-bin-ich`, `/kontakt` and `/impressum` answer 200.
- [ ] The podcast entry links all three episodes from its text.

## Phase 4: Switch the two domains

**Depends on**: 2, 3, and the owners' go for each domain

**Files**: none

### What to build

First the reporter's deploy workflow is disabled: its `rsync --delete` would wipe `data/` and `media/`.
Each staging folder's content moves to its web root: the release files, `data/` and `media/`.

The painter's domain then points its DNS from Firebase to the new host.
The previous site is kept as a downloaded copy until the owner confirms the new one.

### Acceptance criteria

- [ ] `gh workflow view deploy.yml --repo nicograef/joshuakocher` shows the workflow as disabled.
- [ ] `curl -sI https://<domain>/` answers 200 and carries the `Content-Security-Policy` header.
- [ ] A copy of `data/` and `media/`, uploaded to an empty install, shows the same site.
- [ ] `curl -s https://<domain>/sitemap.xml` lists every entry.
