# Makefile — Baselayer (vanilla PHP, no build step). Run `make help` for the list.

VERSION := $(shell sed -n "s/^const VERSION = '\(.*\)';/\1/p" public/app/bootstrap.php)

# ── Local development ──

.PHONY: dev

dev:           ## Serve public/ on http://localhost:8080 (writes public/data and public/media)
	php -S localhost:8080 -t public public/index.php

# ── Quality gate (CI runs `make check`) ──

PHPSTAN_VERSION := 2.4.1
PHPSTAN_SHA256 := cffaef13a39181cf196706da6540a9a987430306716044860cb04677d5406690
PHPSTAN := tmp/phpstan-$(PHPSTAN_VERSION).phar
ACTIONLINT_IMAGE := rhysd/actionlint:1.7.12@sha256:b1934ee5f1c509618f2508e6eb47ee0d3520686341fec936f3b79331f9315667

.PHONY: lint stan unit smoke apache check check-ci check-docs

lint:          ## Syntax-check every PHP file
	find public tests -name '*.php' -print0 | xargs -0 -n1 -P4 php -l >/dev/null

# The checksum pins the one tool this repository downloads.
$(PHPSTAN):
	mkdir -p $(@D)
	curl -fsSL -o $@.part https://github.com/phpstan/phpstan/releases/download/$(PHPSTAN_VERSION)/phpstan.phar
	echo "$(PHPSTAN_SHA256)  $@.part" | sha256sum -c -
	mv $@.part $@

stan: $(PHPSTAN)  ## PHPStan at level max
	php $(PHPSTAN) analyse --no-progress --memory-limit=1G

unit:          ## Unit tests of the pure functions
	php tests/unit.php

smoke:         ## End-to-end test over HTTP on PHP's built-in server
	bash tests/smoke.sh

apache:        ## The same test on a real Apache, in the web root and a subfolder (root, apache2, mod_php)
	bash tests/apache.sh

# A green run on a clean tree stamps the HEAD it started on; scripts/pre-push.sh then skips the gate for that commit.
CLEAN_HEAD = [ -n "$$(git status --porcelain 2>&1)" ] || git rev-parse HEAD
START_HEAD := $(shell $(CLEAN_HEAD))
check: lint stan unit smoke check-docs  ## The full gate: lint, PHPStan, unit, smoke, docs
	@[ -z "$(START_HEAD)" ] || [ "$(START_HEAD)" != "$$($(CLEAN_HEAD))" ] || echo "$(START_HEAD)" > "$$(git rev-parse --git-path check-stamp)"

check-ci:      ## actionlint over .github/workflows (needs Docker)
	docker run --rm --network none --user "$$(id -u):$$(id -g)" -v "$(CURDIR):/repo:ro" -w /repo $(ACTIONLINT_IMAGE) -color

DOCS := README.md AGENTS.md $(wildcard docs/*.md)
HANDBOOK ?= $(HOME)/r/handbook

check-docs:    ## Prose caps of the docs (needs a handbook clone at HANDBOOK; skipped without one)
	@if [ -x "$(HANDBOOK)/plugin/scripts/check-docs.sh" ]; then \
	  "$(HANDBOOK)/plugin/scripts/check-docs.sh" $(DOCS); \
	else echo "check-docs: no handbook clone at $(HANDBOOK); skipped"; fi

# ── Release ──

.PHONY: dist

# git archive packs tracked files only, so data/ and media/ can never slip into a release.
dist:          ## Build dist/baselayer-<version>.zip: the folder a user uploads
	mkdir -p dist
	git archive --format=zip --prefix=baselayer/ -o dist/baselayer-$(VERSION).zip HEAD:public
	cd dist && sha256sum baselayer-$(VERSION).zip > baselayer-$(VERSION).zip.sha256

# ── Git hooks ──

.PHONY: hooks

# --git-path resolves core.hooksPath and a linked worktree's shared hooks dir. Run it from the
# main checkout: the link is absolute, and a removed worktree would leave it dangling.
# A dangling link of ours, say into a removed worktree, is re-linked.
hooks:         ## Install the pre-push hook; refuses to replace a foreign one
	@hook="$$(git rev-parse --path-format=absolute --git-path hooks)/pre-push"; \
	src="$$(git rev-parse --show-toplevel)/scripts/pre-push.sh"; \
	case "$$(readlink "$$hook")" in \
	  */scripts/pre-push.sh) if [ -e "$$hook" ]; then \
	       echo "hooks: $$hook already links to $$(readlink "$$hook")"; \
	     else \
	       ln -sfn "$$src" "$$hook" && echo "hooks: $$hook dangled; now -> $$src"; \
	     fi ;; \
	  *) if [ -e "$$hook" ] || [ -L "$$hook" ]; then \
	       echo "hooks: $$hook is not ours; move it aside first" >&2; exit 1; \
	     fi; \
	     mkdir -p "$$(dirname "$$hook")" && ln -s "$$src" "$$hook" && echo "hooks: $$hook -> $$src" ;; \
	esac

.PHONY: help

help:          ## Show this help
	@grep -hE '^[a-zA-Z_-]+:.*##' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*## "} {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'

.DEFAULT_GOAL := help
