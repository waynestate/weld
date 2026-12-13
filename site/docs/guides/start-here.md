---
title: "The Start here page | WELD docs"
description: "How the Start here page is built, how CI runs every command on it, and how its PEREGRINE PDF stays in step."
url: https://weld.apps.wayne.edu/docs/guides/start-here.html
llms: https://weld.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

# The Start here page [#](https://weld.apps.wayne.edu/docs/guides/start-here.html#the-start-here-page)

This page is for whoever edits [Start here](https://weld.apps.wayne.edu/start/index.html), the four-journey page for people new to the stack. It explains how the page is put together, how CI keeps its commands honest, and how its PDF is made. If you are new and just want to start, the page itself is the place: [Start here](https://weld.apps.wayne.edu/start/index.html).

## What is on it [#](https://weld.apps.wayne.edu/docs/guides/start-here.html#what-is-on-it)

Four journeys, each ending in something real:

1. **Get in**: access to the private repos the journeys need, one Request access per repo, then PHP, Composer, Git with Git LFS, a container engine, Sourdough and Parity.
2. **Your first app**: `sourdough new`, `composer serve` signed in as the fake user, `composer ci`, then Parity: `parity init`, `parity image get --https` (Citadel's image, about 379 MB, once per computer, with the git sign-in from journey 1), `parity up`.
3. **Upgrade an old app**: the Booster PHAR, checked by its sha256, then `detect`, `plan` and `run --dry-run`.
4. **Write it up**: PEREGRINE and Typst, then a Markdown file pressed into a branded PDF.

Each journey names who to ask (roles, never people), links the deeper docs, and ends with a "This did not work" link that opens an issue on [enterprise-apps/weld](https://git.wayne.edu/enterprise-apps/weld/-/issues) with the `first-day` template (`.gitlab/issue_templates/first-day.md`), which labels it `first-day`.

The source is `site/start/index.html`, with its own `site/assets/start.css` and `site/assets/start.js` on WayneUI's tokens. Like the front page, it moves only for people whose system allows motion, and it reads the same without its script: the system switch only hides the other systems' commands.

## CI runs the commands [#](https://weld.apps.wayne.edu/docs/guides/start-here.html#ci-runs-the-commands)

weld-site's `start-here` job reads every command block on the page and runs the Linux ones, in order, in a clean Debian container, on every build. If a command on the page stops working, the site's pipeline goes red before the page ships. Each block says how it is run:

| Attribute | Meaning |
| --- | --- |
| `data-ci="run"` | run as written, stopping on the first failure |
| `data-ci="serve"` | start it in the background, then fetch `data-ci-url` and expect each `data-ci-expect` text (separated by `\|`) |
| `data-ci="file"` | write the block's text to `data-ci-file` |
| `data-ci="hold"` | not run in CI; `data-ci-why` says why (a container engine, a person's own sign-in, another system) |

The system is the nearest `data-os` (`windows`, `macos`, `linux`, or several, space separated); a block with none is for every system. A journey's `data-ci-cd` is where CI starts it, and `data-ci-needs` names a git.wayne.edu repository CI must be able to read for that journey to run (it is held, loudly, when it cannot). Journeys 2 and 3 need Playbook, because an app's `composer install` clones it; journey 4 needs PEREGRINE. CI reads them with its job token, so each of those projects lists weld-site in its job token allowlist (Settings, CI/CD, Job token permissions). A `pre` without `data-ci` fails the job, so a new command cannot slip in unchecked.

The job lives in weld-site (its start-here script and pipeline), because weld-site is what serves the page. WELD's own checks cover the page as a page: the accessibility gate (light and dark, 320 and 1280 px) and the agent-ready Markdown twin.

## The PDF [#](https://weld.apps.wayne.edu/docs/guides/start-here.html#the-pdf)

`site/start/weld-start-here.pdf` is the page rendered by PEREGRINE with its `user-guide` template, from the page's Markdown twin (`site/start/index.md`, written by `composer site:agent-ready`). `bin/start-here-pdf.php` swaps the twin's agent front matter for PEREGRINE's (title, subtitle, template, org), drops the lines that only make sense on the web, and moves the headings up a level, because the cover carries the title.

`resources/start-here-pdf.json` records the twin and the PDF it was rendered from, and `composer start-here:pdf-check` (part of `composer ci`) fails when the page has changed since. After you edit the page:

```bash
composer site:agent-ready
composer start-here:pdf
```

`composer start-here:pdf` needs PEREGRINE and Typst 0.14.2. PEREGRINE lives on git.wayne.edu only, so it is not a WELD dependency: clone it beside WELD (`../peregrine`, then `composer install` in it), or point `PEREGRINE_BIN` at the peregrine command in its bin folder. Journey 4 on the page installs Typst.

## Editing it [#](https://weld.apps.wayne.edu/docs/guides/start-here.html#editing-it)

- Change a command and run it yourself on Linux first; CI will, on the next build.
- Keep every command copyable: no prompts (`$`), no placeholders the reader has to edit, unless the text says so.
- Name roles, never people. No hostnames other than the public sites and git.wayne.edu.
- When a system is walked for real (a clean Windows or Mac), change its line under "How sure we are about each computer".
- Then `composer site:agent-ready`, `composer start-here:pdf`, and sync weld-site.
