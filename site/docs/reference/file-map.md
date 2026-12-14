---
title: "File map | WELD docs"
description: "Every file a new WELD app gets, who owns it and what it is for, generated from the files git tracks so it cannot drift."
url: https://weld.apps.wayne.edu/docs/reference/file-map.html
llms: https://weld.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

# File map [#](https://weld.apps.wayne.edu/docs/reference/file-map.html#file-map)

Every file a new WELD app gets, who owns it and what it is for. Think of it as the weld inspector's sheet: every joint labeled, nothing left to guess.

The tables are generated. `bin/file-map.php` matches every file git tracks against `docs/file-map.json`, and `composer docs:check` fails when a file has no entry, when an entry covers no file, or when this page is stale. A folder row (it ends in `/`) covers every file under it that has no row of its own. "Clone only" marks what `composer create-project` leaves out: Packagist's archive drops every path that `.gitattributes` marks `export-ignore`, so those files come only with `git clone`.

## Sourdough: the app's shape [#](https://weld.apps.wayne.edu/docs/reference/file-map.html#sourdough-the-app-s-shape)

Sourdough's Laravel and Inertia/Vue shape: Laravel's skeleton plus the stack's overlay. WELD's regen gate compares these files with a fresh `sourdough new --inertia` bake; WELD has changed some of them, and `.sourdough/regen-baseline.json` lists which. In your app they are yours to change. After `sourdough adopt`, the ones still identical to the template take Sourdough's updates through `sourdough feed` ([Making WELD yours](https://weld.apps.wayne.edu/docs/guides/making-weld-yours.html#adopt-with-sourdough-so-feed-keeps-working)).

| Path | What it is for |
| --- | --- |
| `.ai/guidelines/wayne-state.md` | Wayne State's conventions, which Laravel Boost folds into every coding agent's instructions. |
| `.ai/rules/` | Project rules for coding agents: Boost's index, migrations and routes. Commit them, and add your own here. |
| `.editorconfig` | Editor settings from Laravel's skeleton: indentation, line endings, final newlines. |
| `.env.example` | Every environment variable the app reads, with safe server defaults. Copy it to `.env`, which git never takes. |
| `.gitattributes` | LF line endings everywhere, diff drivers, and the `export-ignore` lines that decide what `composer create-project` leaves out. |
| `.gitignore` | What git never takes: `vendor/`, `node_modules/`, `.env`, and what Boost and ADVISOR write, `.mcp.json` included. |
| `.gitlab-ci.yml` | The GitLab pipeline: Preflight's components plus WELD's own jobs (composer ci, PROCTOR, Ziggy, the regen gate, the front end). |
| `.nvmrc` | The Node version the front-end build expects. |
| `.prettierignore` | What Prettier leaves alone: the generated Ziggy files, the Blade page and the cache. |
| `app/Console/Commands/OracleCheck.php` | `php artisan oracle:check`: runs Squire's plain-language Oracle connection check and passes its exit code through. |
| `app/Health/` | HELMET's readiness checks behind `/ready`: the database, the cache and the scheduler heartbeat. |
| `app/Http/Controllers/Controller.php` | The base controller from Laravel's skeleton. |
| `app/Http/Middleware/HandleInertiaRequests.php` | What every Inertia page gets: the app name and SESAME's signed-in user. |
| `app/Models/User.php` | The user model that SESAME's resolver finds or creates at sign-in. |
| `app/Providers/AppServiceProvider.php` | Boot-time guards: no test key and no debug page in production, and 191-character string columns for Citadel's MySQL 5.6. |
| `app/Sesame/UserResolver.php` | The app's side of a SESAME sign-in: turns a verified identity into a user. |
| `app/Support/DummyAppKey.php` | Refuses the tests' throwaway `APP_KEY` in production. |
| `app/Support/OracleErrors.php` | Plain sentences for the Oracle errors that trip new developers, safe to write to the log. |
| `app/Support/ProductionDebug.php` | Refuses `APP_DEBUG` in production. |
| `artisan` | Laravel's command line: `php artisan`. |
| `bootstrap/app.php` | Builds the app: routes, `/up` and HELMET's `/ready`, the middleware, and the trusted proxies. |
| `bootstrap/cache/.gitignore` | Keeps Laravel's cache folder in git, empty. |
| `bootstrap/providers.php` | The service providers the app registers. |
| `composer.json` | The PHP dependencies and the Composer scripts, `composer ci` among them. Rename the package here when you make it yours. |
| `config/` | Laravel's configuration plus the stack's (`helmet.php`, `sesame.php`, `home.php`, `worker.php`, `ziggy.php`). Values come from `.env`. |
| `database/` | The migrations (users, cache, jobs, usernames), the user factory and the seeder. |
| `eslint.config.js` | ESLint for the Vue and TypeScript code on Pinstripe's preset; it bans a second component library beside WayneUI. |
| `package.json` | The front-end dependencies (WayneUI, Inertia, Vue, Vite) and the npm scripts. |
| `phpstan.neon` | PHPStan at level 8 through Pinstripe's preset, over `app/`, `bootstrap/`, `routes/` and `database/`. |
| `phpunit.xml` | The test suite's settings: the throwaway test key and the deprecation gate. |
| `pint.json` | Pint's code style (the Laravel preset) and what it skips. |
| `public/.htaccess` | Apache's rewrite of every request to the front controller. |
| `public/favicon.ico` | The browser tab icon. Replace it with your app's. |
| `public/index.php` | The front controller every request enters through. |
| `public/robots.txt` | What crawlers may index. |
| `resources/css/app.css` | The stylesheet: WayneUI's CSS, then the app's own few rules. |
| `resources/js/app.ts` | The front end's entry: starts Inertia and Vue with WayneUI. |
| `resources/js/components/` | The app shell's parts: header, sidebar, footer and the account menu. |
| `resources/js/composables/` | Small Vue helpers: light and dark appearance, initials for the avatar. |
| `resources/js/env.d.ts` | TypeScript types for Vite's environment variables. |
| `resources/js/layouts/app/AppSidebarLayout.vue` | The sidebar layout: WayneUI's app shell with the navigation down the side. |
| `resources/js/layouts/AppLayout.vue` | The layout every signed-in page sits in; it picks the sidebar shell. |
| `resources/js/navigation.ts` | The sidebar's links. Add your pages here. |
| `resources/js/pages/Dashboard.vue` | The signed-in landing page. |
| `resources/js/types/` | Shared TypeScript types: the signed-in user, navigation items, the shared page props and Ziggy's route types. |
| `resources/js/ziggy-value.d.ts` | Types the Ziggy value that `resources/js/ziggy-value.js` hands over. |
| `resources/js/ziggy-value.js` | A one-line re-export of the generated Ziggy route list, which `resources/js/app.ts` imports. |
| `resources/js/ziggy.d.ts` | The route names as TypeScript types, generated by `composer ziggy`. Commit it after a route change. |
| `resources/js/ziggy.js` | The route list the front end's `route()` reads, generated by `composer ziggy`. Commit it after a route change. |
| `resources/views/app.blade.php` | The one HTML page Inertia renders into, titled from `APP_NAME`. |
| `routes/console.php` | The schedule: the scheduler's heartbeat each minute, and a short queue worker run where there is no worker process (Citadel). |
| `routes/web.php` | The app's pages, signed in behind SESAME's `auth.sesame` middleware. |
| `storage/` | The folders Laravel writes to (logs, cache, sessions, compiled views), kept in git, empty, by their `.gitignore` files. |
| `stubs/` | The job stubs `php artisan make:job` uses, with the stack's timeout and retry defaults. |
| `tests/Pest.php` | Pest's setup: which tests boot the framework. |
| `tests/Support/` | Test helpers: read `.env.example` when there is no `.env`, and hand deprecations back to PHPUnit so the gate sees them. |
| `tests/TestCase.php` | The base class for the tests that boot Laravel. |
| `tsconfig.json` | TypeScript settings for the front end. |
| `vite.config.ts` | Vite: the Laravel and Vue plugins and the build. |

## Your app: what WELD adds [#](https://weld.apps.wayne.edu/docs/reference/file-map.html#your-app-what-weld-adds)

WELD's own app code beyond the shape: the settings pages, the doctor, the lock files and the tests. Yours from the first commit; Sourdough's feed never touches a file its template does not ship.

| Path | What it is for |
| --- | --- |
| `app/Console/Commands/DoctorCommand.php` | `php artisan weld:doctor`: one line each for the app key, storage, the database and migrations. |
| `app/Http/Controllers/Settings/ProfileController.php` | The profile settings page: show it, save it, delete the account. |
| `app/Http/Requests/Settings/ProfileUpdateRequest.php` | Validation for the profile form. |
| `composer.lock` | The exact PHP package versions every install gets. Commit it. |
| `package-lock.json` | The exact npm package versions, with their integrity hashes. Commit it. |
| `public/logo.svg` | Laravel's logo, left from the Vue starter kit; no page uses it. Replace it or delete it. |
| `renovate.json` | Renovate's settings for dependency update merge requests. |
| `resources/js/components/DeleteUser.vue` | The delete-account section of the profile page, with its confirmation dialog. |
| `resources/js/layouts/app/AppHeaderLayout.vue` | The header-only shell: links in the app bar, no sidebar. Point `resources/js/layouts/AppLayout.vue` at it to switch. |
| `resources/js/layouts/settings/Layout.vue` | The settings pages' layout, with their own side navigation. |
| `resources/js/pages/settings/` | The settings pages: profile and appearance. |
| `resources/js/pages/Welcome.vue` | The public home page, before sign-in. |
| `routes/settings.php` | The settings routes, signed in: profile and appearance. |
| `tests/Feature/` | Feature tests: routes, sign-in, headers, health checks and the stack's wiring. A few guard WELD's own files and go when you strip them; Making WELD yours lists them. |
| `tests/Unit/` | Unit tests, many of them for WELD's own tooling and CI wiring, which go with that tooling when you strip it. |

## Squire: the deploy kit and the docs tools [#](https://weld.apps.wayne.edu/docs/reference/file-map.html#squire-the-deploy-kit-and-the-docs-tools)

Squire writes these, and `deploy/.squire.json` pins the kit's files by hash so `squire init --check` can report drift. Take changes by updating the kit, not by hand. In WELD, `deploy/` serves the front page in `site/` on Citadel through HELMET's front controller.

| Path | What it is for |
| --- | --- |
| `.npmrc` | npm settings from Squire's Vue kit: no install scripts, an audit on every install, and a minimum release age. |
| `bin/agent-ready.php` | Squire's agent-ready kit: the Markdown twins, `llms.txt`, `llms-full.txt`, `robots.txt` and `sitemap.xml` in `site/` (`composer site:agent-ready`). |
| `bin/docs-site.php` | Squire's docs builder, the same bytes in every stack repo: builds `site/docs/` from `docs/` (`composer docs`) and fills this page's tables. |
| `deploy/.gitattributes` | LF for every file Citadel runs, CRLF for PowerShell and batch files, Windows checkouts included. |
| `deploy/.gitignore` | What the deploy layer keeps out of git. |
| `deploy/.squire.json` | The kit version that wrote `deploy/` and a hash for each file it pins; `squire init --check` reads it to report drift. |
| `deploy/.squire/` | The kit's image files: the Citadel and portable Dockerfiles, Apache and PHP settings, and the fallback base. |
| `deploy/build.sh` | Image-level tools, run once while Citadel builds the image, before the code is there. |
| `deploy/composer.json` | The front page deploy layer's own PHP dependencies (HELMET, CREED, PROCTOR). |
| `deploy/composer.lock` | The deploy layer's exact package versions. |
| `deploy/deployments/` | One-time steps Citadel runs once per file name when the container starts; the first runs the release script. |
| `deploy/health.php` | Citadel's health check, with no framework boot and no artisan. |
| `deploy/oracle-check.php` | The plain-language Oracle connection check that `php artisan oracle:check` runs. |
| `deploy/parity.json` | Parity's settings for running the deploy layer on your computer, on Citadel's own image. |
| `deploy/public/` | The front page's web root: HELMET's front controller, the `/up` health endpoint and the rewrite rules. |
| `deploy/scripts/` | The release script: safe to run twice, run by the first-release hook and by a Quick Update. |

## Preflight: the accessibility checker [#](https://weld.apps.wayne.edu/docs/reference/file-map.html#preflight-the-accessibility-checker)

A copy of Preflight's checker, so the local `scripts/a11y.sh` and `scripts/a11y.ps1` run what CI runs. It moves with each Preflight release, never by hand.

| Path | What it is for |
| --- | --- |
| `tools/a11y/` | Preflight's accessibility checker (axe in a real Chromium), copied in and pinned byte for byte by `tests/Unit/A11yCheckerPinTest.php`. |

## WELD itself: the product files [#](https://weld.apps.wayne.edu/docs/reference/file-map.html#weld-itself-the-product-files)

WELD's own front page, docs, tooling and repository files. A derived app strips most of them and keeps a few (`compose.yaml`, and the license if it suits you); [Making WELD yours](https://weld.apps.wayne.edu/docs/guides/making-weld-yours.html#strip-weld-s-product-files) says which, and which checks and tests have to go with them.

| Path | What it is for |
| --- | --- |
| `.git-blame-ignore-revs` | Whole-file reformat commits that `git blame` looks past. |
| `.github/` | The GitHub mirror's CI: Preflight's reusable workflow running `composer ci`, the regen gate and the front end. |
| `.gitlab/` | The `first-day` issue template, where every "This did not work" link on Start here lands. |
| `.sourdough/` | The regen gate's data: WELD's product file list, the drift already accepted, and a dated report. |
| `agent-ready.json` | Settings for Squire's agent-ready kit: which folder is the site and which README it reads. |
| `app/Support/FileMap.php` | The logic behind this page: matches every tracked file to one entry of `docs/file-map.json`. |
| `app/Support/PracticesSync.php` | The logic behind `composer docs:practices`: copies each practice's lines from `BEST_PRACTICES.md` into the guides. |
| `app/Support/RegenCheck.php` | The logic behind the regen gate: compares WELD with a fresh Sourdough bake by SHA-256. |
| `BEST_PRACTICES.md` | WELD's numbered practices (W1 and on), each tagged with how the stack holds it; the guides repeat them. |
| `bin/cast-versions.php` | Refreshes the cast's version labels on the front page and in the README from each part's latest tag (`composer cast`). |
| `bin/file-map.php` | Builds this page's tables from the files git tracks and `docs/file-map.json`, and fails when the two disagree. |
| `bin/getting-access.php` | Keeps the README's Getting access block in step with its docs page (`composer getting-access`). |
| `bin/regen-check.php` | The regen gate: is WELD still Sourdough's Inertia shape? Fails only on new drift. |
| `bin/site-highlight.php` | Colors the code blocks on the front page and Start here with the docs builder's token spans, and cuts their CSS from the docs kit (`composer site:highlight`). |
| `bin/start-here-pdf.php` | Renders the Start here page as a PDF with PEREGRINE, and checks the PDF is current. |
| `bin/sync-practices.php` | Rewrites the practice lines in the guides from `BEST_PRACTICES.md` (`composer docs:practices`). |
| `bin/weld.ps1` | Windows: `test` and `doctor` in the app container; `up`, `down` and `logs` print the Parity commands that replaced them. |
| `bin/weld.sh` | macOS and Linux: `test` and `doctor` in the app container; `up`, `down` and `logs` print the Parity commands that replaced them. |
| `CHANGELOG.md` | WELD's changes, newest first. Clone only: `composer create-project` leaves it out. |
| `compose.oracle.yaml` | An overlay that runs the app in an image with the Oracle driver (oci8). |
| `compose.yaml` | The local stack: the app service (PHP and Composer, in the pinned Composer image) and Vite. Keep it: `bin/weld` and the Docker form of `.mcp.json` run through its app service. |
| `docs/` | The docs site's source: pages, nav, theme and screenshots. `composer docs` builds it into `site/docs/`. |
| `docs/file-map.json` | This page's source: one entry per file or folder, with its owner and one line. |
| `docs/readme/` | The README's art: hero, journey, badges and cast tiles, made by `scripts/readme-art/`. Clone only: `composer create-project` leaves them out. |
| `LICENSE` | The MIT license. Keep it or choose your own. |
| `MAINTAINING.md` | How WELD is built, tested, kept current and released. |
| `README.md` | WELD's front door on GitHub and git.wayne.edu. Write your app's own. Clone only: `composer create-project` leaves it out. |
| `resources/start-here-pdf.json` | What the Start here PDF was rendered from, by SHA-256, so `composer start-here:pdf-check` can tell it is current. |
| `scripts/a11y.ps1` | Windows: the front page's accessibility gate in Docker, the way CI runs it. |
| `scripts/a11y.sh` | macOS and Linux: the front page's accessibility gate in Docker, the way CI runs it. |
| `scripts/readme-art/` | The generator for the README's art. Clone only: `composer create-project` leaves them out. |
| `SECURITY.md` | How to report a vulnerability privately. |
| `site/` | The front page at weld.apps.wayne.edu: the page, Start here, brand files, screenshots and the agent-ready files. |
| `site/docs/` | The built docs site. Never edit it by hand: `composer docs` writes it from `docs/`. |
| `tests/fixtures/` | Saved tag lists for the cast-versions tests. |

## What the map leaves out [#](https://weld.apps.wayne.edu/docs/reference/file-map.html#what-the-map-leaves-out)

Files git ignores never ship, so they are not here: `vendor/`, `node_modules/`, `.env`, the front-end build, and what Laravel Boost and ADVISOR write for each developer (`.mcp.json`, `boost.json`, `CLAUDE.md`, `AGENTS.md`). `composer install`, `npm ci`, `php artisan boost:install` and `advisor install` make them in each checkout.

## Keep it current [#](https://weld.apps.wayne.edu/docs/reference/file-map.html#keep-it-current)

Add a file and `composer docs:check` names it until it has a row. Give it an entry in `docs/file-map.json` (the file, or a folder above it ending in `/`, with an owner and one line), then run `composer docs` and then `composer site:agent-ready`, in that order. `php bin/file-map.php` checks the map on its own and lists every gap.

## Related [#](https://weld.apps.wayne.edu/docs/reference/file-map.html#related)

- [Making WELD yours](https://weld.apps.wayne.edu/docs/guides/making-weld-yours.html)
- [App structure](https://weld.apps.wayne.edu/docs/guides/app-structure.html)
- [WELD and Sourdough](https://weld.apps.wayne.edu/docs/guides/sourdough.html)
