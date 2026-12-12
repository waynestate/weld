---
title: "Install | WELD docs"
description: "How to get WELD: composer create-project or clone, then run it locally with Parity on Docker with the Compose v2 plugin."
url: https://weld.apps.wayne.edu/docs/install.html
llms: https://weld.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

# Install [#](https://weld.apps.wayne.edu/docs/install.html#install)

This page gets you a working copy of WELD: what it needs, the two ways to get it, and how to verify the result.

## Requirements [#](https://weld.apps.wayne.edu/docs/install.html#requirements)

- PHP `^8.3`
- Laravel `^13.29`
- Node 22 or newer, for `npm ci` (`.nvmrc` says 22; `engines` in `package.json` says `>=22`)
- Docker, for the local stack: Docker Engine with the Compose v2 plugin (Docker Desktop includes it). Check it with `docker compose version`; Parity runs that exact command. On a Linux host with Docker 27 or older and no plugin, that command fails: install the `docker-compose-plugin` package. Parity works with Docker or Podman. The commands here say `docker compose`; with Podman, run the same command as `podman compose` (or turn on Podman Desktop's Docker compatibility, which makes `docker` work).
- [Parity](https://parity.apps.wayne.edu/), which runs the app locally on Citadel's own PHP image

Note

To run WELD locally, Docker and Parity are the only prerequisites: PHP and Node run in containers, so the host needs neither.

## Get it [#](https://weld.apps.wayne.edu/docs/install.html#get-it)

WELD is an app you start from, not a library you require. The Megazord ships in a repo, not a box. Composer makes you a fresh copy, writes `.env`, generates the app key and runs the first migration:

```sh
composer create-project waynestate/weld my-app
cd my-app
npm ci
```

Note

`create-project` installs the newest tagged release, and `main` can be ahead of it: the [Changelog](https://weld.apps.wayne.edu/docs/changelog.html) lists what is unreleased. 0.1.3 (2026-11-06) is the first tag where WayneUI draws the app; 0.1.2 was from before it (see [Proof](https://weld.apps.wayne.edu/docs/reference/proof.html)). Clone when you want `main`.

Or clone it, if you want the history too, and it is yours to rename:

```sh
git clone https://github.com/waynestate/weld.git my-app
cd my-app
composer install
php vendor/bin/advisor install --client=claude --write
npm ci
# Windows (PowerShell):
Copy-Item .env.example .env
# Linux/macOS:
cp .env.example .env
php artisan key:generate
```

The copy ships safe for a server (production, no fake sign-in). To sign in on your own computer, set `APP_ENV=local`, `SESAME_DRIVER=fake` and `SESAME_FAKE_ALLOWED=true` in the `.env` you just made; "Run it locally" in the README lists them.

Note

The `advisor install` line writes `.mcp.json`, the MCP config that points Claude Code at ADVISOR's server; the file is git-ignored, because a committed `.mcp.json` would run a program on whoever opens the project. WELD has a `compose.yaml`, so ADVISOR writes the Docker form: Claude Code starts the server with `docker compose run --rm -T -e ADVISOR_ENABLED=1 app php vendor/bin/advisor mcp`, inside the app service's Composer image, and your computer needs no PHP of its own. With PHP 8.3 or later on your PATH, `--runner=php` writes the host form instead (`--force` replaces an entry already written). Either form sets `ADVISOR_ENABLED=1` for the server, so `.env` needs nothing for it.

No PHP or Node on your computer? Step 2 of the [Quick start](https://weld.apps.wayne.edu/docs/guides/quick-start.html#run-it-like-citadel) runs the same install in the stock Composer and Node containers, and the ADVISOR line runs there too, writing the same Docker form: `docker compose run --rm app php vendor/bin/advisor install --client=claude --write`.

## Verify [#](https://weld.apps.wayne.edu/docs/install.html#verify)

Run the checks the way CI does. `composer ci` is the CI contract: it runs validate, tests, Pint, PHPStan level 8, the agent-ready check and audit, the same command on GitLab and GitHub. The `test` subcommand runs it in the app container: `.\bin\weld.ps1 test` on Windows (PowerShell), `bin/weld.sh test` on macOS / Linux.

The doctor strikes an arc across the local setup: `.\bin\weld.ps1 doctor` on Windows (PowerShell), `bin/weld.sh doctor` on macOS / Linux. It reports one line per check, PASS or WARN or FAIL, and exits with code 1 when anything FAILs, so it works as a gate. A good bead is a quiet one: all PASS and nothing to say.

## Next steps [#](https://weld.apps.wayne.edu/docs/install.html#next-steps)

- [Quick start](https://weld.apps.wayne.edu/docs/guides/quick-start.html): run the app with Parity on Citadel's own image and open it.
- [What is welded in](https://weld.apps.wayne.edu/docs/guides/whats-welded-in.html): the parts already hooked up in your copy.
- [Check your setup](https://weld.apps.wayne.edu/docs/guides/check-your-setup.html): what the doctor reports, joint by joint.

## Related [#](https://weld.apps.wayne.edu/docs/install.html#related)

- [Overview](https://weld.apps.wayne.edu/docs/index.html)
- [Quick start](https://weld.apps.wayne.edu/docs/guides/quick-start.html)
- [What is welded in](https://weld.apps.wayne.edu/docs/guides/whats-welded-in.html)
- [Check your setup](https://weld.apps.wayne.edu/docs/guides/check-your-setup.html)
