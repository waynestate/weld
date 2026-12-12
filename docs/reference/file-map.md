---
title: File map
description: Every file a new WELD app gets, who owns it and what it is for, generated from the files git tracks so it cannot drift.
---

# File map

Every file a new WELD app gets, who owns it and what it is for. Think of it as the weld inspector's sheet: every joint
labeled, nothing left to guess.

The tables are generated. `bin/file-map.php` matches every file git tracks against `docs/file-map.json`, and
`composer docs:check` fails when a file has no entry, when an entry covers no file, or when this page is stale. A
folder row (it ends in `/`) covers every file under it that has no row of its own, and says how many. "Clone only"
marks what `composer create-project` leaves out: Packagist's archive drops every path that `.gitattributes` marks
`export-ignore`, so those files come only with `git clone`.

## Sourdough: the app's shape

Sourdough's Laravel and Inertia/Vue shape: Laravel's skeleton plus the stack's overlay. WELD's regen gate compares
these files with a fresh `sourdough new --inertia` bake; WELD has changed some of them, and
`.sourdough/regen-baseline.json` lists which. In your app they are yours to change. After `sourdough adopt`, the ones
still identical to the template take Sourdough's updates through `sourdough feed`
([Making WELD yours](../guides/making-weld-yours.md#adopt-with-sourdough-so-feed-keeps-working)).

<!-- generated:file-map-sourdough -->
<!-- /generated -->

## Your app: what WELD adds

WELD's own app code beyond the shape: the settings pages, the doctor, the lock files and the tests. Yours from the
first commit; Sourdough's feed never touches a file its template does not ship.

<!-- generated:file-map-app -->
<!-- /generated -->

## Squire: the deploy kit and the docs tools

Squire writes these, and `deploy/.squire.json` pins the kit's files by hash so `squire init --check` can report
drift. Take changes by updating the kit, not by hand. In WELD, `deploy/` serves the front page in `site/` on Citadel
through HELMET's front controller.

<!-- generated:file-map-squire -->
<!-- /generated -->

## Preflight: the accessibility checker

A copy of Preflight's checker, so the local `scripts/a11y.sh` and `scripts/a11y.ps1` run what CI runs. It moves with
each Preflight release, never by hand.

<!-- generated:file-map-preflight -->
<!-- /generated -->

## WELD itself: the product files

WELD's own front page, docs, tooling and repository files. A derived app strips most of them and keeps a few
(`compose.yaml`, and the license if it suits you); [Making WELD yours](../guides/making-weld-yours.md#strip-welds-product-files)
says which, and which checks and tests have to go with them.

<!-- generated:file-map-weld -->
<!-- /generated -->

## What the map leaves out

Files git ignores never ship, so they are not here: `vendor/`, `node_modules/`, `.env`, the front-end build, and
what Laravel Boost and ADVISOR write for each developer (`.mcp.json`, `boost.json`, `CLAUDE.md`, `AGENTS.md`).
`composer install`, `npm ci`, `php artisan boost:install` and `advisor install` make them in each checkout.

## Keep it current

Add a file and `composer docs:check` names it until it has a row. Give it an entry in `docs/file-map.json` (the file,
or a folder above it ending in `/`, with an owner and one line), then run `composer docs` and then
`composer site:agent-ready`, in that order. `php bin/file-map.php` checks the map on its own and lists every gap.

## Related

- [Making WELD yours](../guides/making-weld-yours.md)
- [App structure](../guides/app-structure.md)
- [WELD and Sourdough](../guides/sourdough.md)
