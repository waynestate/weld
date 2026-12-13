---
title: "Start here: WELD"
description: "Start here: four short journeys through the Wayne State app stack. Get access and set up your computer, bake your first app with Sourdough, plan an upgrade with Booster, and turn Markdown into a branded PDF with PEREGRINE."
url: https://weld.apps.wayne.edu/start/
llms: https://weld.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

New to the stack

# Start here.

Four short journeys. Each one ends in something real: you're in, an app runs on your computer, an old app has an upgrade plan, and a branded PDF is on your desk. Do them in order the first time; after that, come back for the one you need.

[This page as a PDF (made with PEREGRINE)](https://weld.apps.wayne.edu/start/weld-start-here.pdf)

## How sure we are about each computer

- Linux: Checked on every build. CI runs every Linux command on this page in a clean Debian 13 container, except the ones that need a container engine or your own sign-in, which are marked.
- Windows: Not walked yet. A clean Windows 11 walk is next. If a step here fails for you, the link at the end of each journey reaches us.
- macOS: Unproven. Nobody has walked this page on a Mac yet. The commands are the usual Homebrew ones; tell us how it went.

## Get in

Journey 1 · about 20 minutes, once

Ends with: git.wayne.edu answering you, and `php`, `composer`, `sourdough` and `parity` all on your computer.

### 1. Ask for access

The stack's repos on git.wayne.edu are private, and access is per repo: you ask for the ones you need, a maintainer approves, and you get access to those repos only. This journey's is [Playbook](https://git.wayne.edu/enterprise-apps/playbook), the shared Wayne State settings every new app reads. Open its page and click **Request access**; journeys 2 and 4 name theirs at the step that needs them. One time per repo.

Off campus? HTTPS to git.wayne.edu, which every command here uses, works without the VPN. Only SSH (`git@git.wayne.edu:...`) needs GlobalProtect.

### 2. Install PHP, Composer, Git and a container engine

PHP 8.3 or newer. The container engine is for Parity, which runs your app the way Citadel does; Podman is free and is what Parity recommends. Git LFS comes along too, because Citadel's image is a large file Parity downloads with it: Git for Windows has it built in, and on a Mac or Linux it is the `git-lfs` package.

**Windows, in PowerShell**

```powershell
winget install --id Git.Git -e
winget install --id PHP.PHP.8.4 -e
winget install --id RedHat.Podman-Desktop -e
Invoke-WebRequest https://getcomposer.org/Composer-Setup.exe -OutFile Composer-Setup.exe
.\Composer-Setup.exe
```

Composer's installer finds the PHP you just installed and puts `composer` on your PATH. Open a new PowerShell after it. If `php -m` is missing `curl`, `fileinfo`, `mbstring`, `openssl` or `zip`, open the `php.ini` that `php --ini` names and take the `;` off the front of each `extension=` line you need.

**macOS, with Homebrew**

```bash
brew install php composer git git-lfs
brew install --cask podman-desktop
```

**Linux: Debian 13, Ubuntu 24.04 or newer**

```bash
sudo apt-get update
sudo apt-get install -y php-cli php-mbstring php-xml php-curl php-zip php-sqlite3 php-intl git git-lfs unzip curl xz-utils
```

Composer comes from getcomposer.org, not apt: the distributions ship an older Composer than the stack's checks accept (2.11 or newer). The checksum line must say `OK`.

```bash
curl -fsSLO https://getcomposer.org/download/latest-stable/composer.phar
curl -fsSLO https://getcomposer.org/download/latest-stable/composer.phar.sha256sum
sha256sum -c composer.phar.sha256sum
sudo install -m 755 composer.phar /usr/local/bin/composer
rm composer.phar composer.phar.sha256sum
```

Podman and Compose do come from apt, but Compose's package has a different name on each. Run the line for yours.

**Debian 13:**

```bash
sudo apt-get install -y podman docker-compose
```

**Ubuntu 24.04 or newer:**

```bash
sudo apt-get install -y podman docker-compose-v2
```

**Then, on both,** turn on Podman's socket, which Parity talks to:

```bash
systemctl --user enable --now podman.socket
```

Older releases ship a PHP older than 8.3. On Fedora, use `dnf` with Debian 13's names, but `xz` for `xz-utils`. On RHEL, get Compose from Docker's own repository, where it is `docker-compose-plugin`.

Git also needs a name and an email before your first commit. Set them once, on every system:

```bash
git config --global user.name "Your Name"
git config --global user.email "you@wayne.edu"
```

### 3. Sign in to git.wayne.edu once

Composer fetches Playbook with your own git sign-in, so this is the proof that access worked. A list of refs means you're in; "not found" means the request hasn't been approved yet.

**Linux**

```bash
git config --global credential.helper 'cache --timeout=28800'
git ls-remote https://git.wayne.edu/enterprise-apps/playbook.git HEAD
```

**Windows and macOS**

```bash
git ls-remote https://git.wayne.edu/enterprise-apps/playbook.git HEAD
```

If git asks for a password, give it a personal access token instead: on git.wayne.edu, your avatar, Preferences, Access tokens, with the `read_repository` scope. On Windows, Git Credential Manager remembers it; on macOS the keychain does; on Linux the line above keeps it for a working day.

### 4. Install Sourdough and Parity

Sourdough bakes new apps. Parity runs them on Citadel's own PHP image. Parity's installer is downloaded, read, then run: it checks the release's sha256 before it installs anything, and needs no administrator.

**macOS and Linux**

```bash
composer global require waynestate/sourdough
export PATH="$(composer global config bin-dir --absolute 2>/dev/null):$HOME/.local/bin:$PATH"
curl -fsSLO https://parity.apps.wayne.edu/install.sh
cat install.sh
sh install.sh
```

Put the `export` line in `~/.bashrc` (or `~/.zshrc` on a Mac) so new terminals have it too.

**Windows, in PowerShell**

```powershell
composer global require waynestate/sourdough
Invoke-WebRequest https://parity.apps.wayne.edu/install.ps1 -OutFile install.ps1
Get-Content install.ps1
.\install.ps1
```

If PowerShell says running scripts is disabled, run `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned` once; it changes nothing for anyone else. Then open a new PowerShell.

### 5. Check it

Every line should print a version. The same on every computer.

```shell
php -v
composer -V
git lfs version
sourdough --version
parity version
```

Read more: [Getting access](https://weld.apps.wayne.edu/docs/getting-access.html), including what you need when your app goes live; [Installing Parity](https://parity.apps.wayne.edu/docs/install.html); [Installing Sourdough](https://sourdough.apps.wayne.edu/docs/install.html).

Who to ask: Enterprise Applications, for anything on this page.

[This did not work (journey 1, Get in)](https://git.wayne.edu/enterprise-apps/weld/-/issues/new?issuable_template=first-day)

## Your first app

Journey 2 · about 20 minutes

Ends with: a Wayne State app in your browser, signed in, with its checks green, and the same app running on Citadel's own image.

### 1. Bake it

Sourdough makes a raw PHP app with sign-in, security headers, the standards check, CI and the deploy kit already in. The last line, `composer install`, clones [Playbook](https://git.wayne.edu/enterprise-apps/playbook) from git.wayne.edu, so the access from journey 1 covers it. The second-to-last line fetches WayneUI's file, the first step in the app's own README.

**macOS and Linux**

```bash
sourdough new my-app
cd my-app
curl -fsSL -o public/wayne-ui.php https://wayneui.apps.wayne.edu/v2/releases/2.0.8/wayne-ui.php
composer install
```

**Windows, in PowerShell**

```powershell
sourdough new my-app
cd my-app
curl.exe -fsSL -o public/wayne-ui.php https://wayneui.apps.wayne.edu/v2/releases/2.0.8/wayne-ui.php
composer install
```

A new app is not under git yet. Put it there now, because Booster and the deploy both need it. `vendor/` and `.env` stay out of the commit.

```bash
git init -b main
git add .
git commit -m "Start the app"
```

Want Laravel? `sourdough new my-app --laravel` for Blade, `--inertia` for Vue with Inertia, or start from [WELD](https://weld.apps.wayne.edu/index.html#start), the Inertia shape ready-made.

### 2. Run it and sign in

Open `http://localhost:8000`. You are signed in already, as `jdoe`: locally, SESAME's fake driver stands in for CAS, so there is nothing to register yet. Stop the server with Ctrl+C.

```shell
composer serve
```

### 3. Run the checks

Tests, code style, PHPStan, the standards check and a security audit, in the one command CI runs on every push.

```shell
composer ci
```

On a new app, one `WARN php-floor` line (PHP 8.3 gets security fixes only, until 2027-12-31) and a few `INFO raw-oci` lines are expected; the checks are still green.

### 4. Run it like Citadel

Parity runs the same folder on Citadel's PHP image, behind Citadel's proxy: the build, the deploy steps and the health check, as a deploy would. `parity init` asks nothing and writes `parity.json`; commit it.

```shell
parity init
```

Then fetch Citadel's image, once per computer. It lives in the private [images](https://git.wayne.edu/enterprise-apps/images) repo, so open its page and click **Request access** first; a maintainer approves it. Nothing is pulled from a registry: Parity downloads Citadel's own copy from that repo with your sign-in, about 379 MB, checks its sha256 and loads it into your container engine. `parity check` goes first, to be sure the engine is running; it warns that the image is not here yet, which the last line puts right.

```shell
parity check
git lfs install
git ls-remote https://git.wayne.edu/enterprise-apps/images.git HEAD
parity image get --https
```

`--https` signs in with what git kept in journey 1, step 3, and the `git ls-remote` line makes sure git still has it: on Linux it lasts a working day, so git may ask for the token again.

Or hand Parity the token itself, the same kind as in journey 1, step 3. Run the lines for your system and paste the token when asked: they run `parity image get` without `--https`. The token is set for that one command only, not left in your shell, because other tools can copy a shell's environment to disk. [Citadel's images](https://parity.apps.wayne.edu/docs/guides/images.html), in Parity's docs, has a third way, through your browser.

**Windows, in PowerShell**

```powershell
$env:PARITY_GITLAB_TOKEN = Read-Host "Token"
parity image get
Remove-Item Env:PARITY_GITLAB_TOKEN
```

**macOS and Linux**

```bash
read -rs T && PARITY_GITLAB_TOKEN="$T" parity image get; unset T
```

Nothing shows while you paste; that is on purpose.

Then run it. After `parity up` the app answers at `http://127.0.0.1:8080`; `parity down` stops it.

```shell
parity up
parity test
parity down
```

Citadel boots every app as production, and so does Parity, so the page there wants your CAS settings and shows nothing without them. That's expected: `parity test` proves the build and `/up`, and `composer serve` is where you click around signed in.

Read more: [Sourdough's quick start](https://sourdough.apps.wayne.edu/docs/guides/quick-start.html) and its five shapes; [SESAME](https://sesame.apps.wayne.edu/docs/) for sign-in; [Parity](https://parity.apps.wayne.edu/docs/); your app's own `README.md`.

Who to ask: Enterprise Applications. For a deployed app, the CAS administrators register its address and the Citadel administrators create its Citadel app.

[This did not work (journey 2, Your first app)](https://git.wayne.edu/enterprise-apps/weld/-/issues/new?issuable_template=first-day)

## Upgrade an old app

Journey 3 · 10 minutes

Ends with: Booster's plan for your app: every hop from the PHP and Laravel it runs now to versions that are still supported, previewed, with nothing changed.

### 1. Fetch Booster and check it

Booster is one file. From your app's folder, this puts it one folder up, outside your app's git, and checks its sha256.

**Linux**

```bash
curl -fsSL -o ../booster.phar https://github.com/waynestate/booster/releases/latest/download/booster.phar
curl -fsSL -o ../booster.phar.sha256 https://github.com/waynestate/booster/releases/latest/download/booster.phar.sha256
(cd .. && sha256sum -c booster.phar.sha256)
```

**macOS**

```bash
curl -fsSL -o ../booster.phar https://github.com/waynestate/booster/releases/latest/download/booster.phar
curl -fsSL -o ../booster.phar.sha256 https://github.com/waynestate/booster/releases/latest/download/booster.phar.sha256
(cd .. && shasum -a 256 -c booster.phar.sha256)
```

**Windows, in PowerShell**

```powershell
curl.exe -fsSL -o ..\booster.phar https://github.com/waynestate/booster/releases/latest/download/booster.phar
curl.exe -fsSL -o ..\booster.phar.sha256 https://github.com/waynestate/booster/releases/latest/download/booster.phar.sha256
(Get-FileHash ..\booster.phar -Algorithm SHA256).Hash.ToLower()
Get-Content ..\booster.phar.sha256
```

The two hashes must match.

### 2. Read the plan

Install the app's packages first, so Booster can see them. If the app's `composer.json` names [Playbook](https://git.wayne.edu/enterprise-apps/playbook), `composer install` clones it from git.wayne.edu, and journey 1's access covers it. These three change nothing: what Booster found, the hops it would make, and a preview of every edit.

```shell
composer install
php ../booster.phar detect
php ../booster.phar plan
php ../booster.phar run --dry-run
```

### 3. When the plan looks right

The real run edits your working copy one hop at a time and runs your tests on the target PHP after each. It needs git, a clean working copy and a container engine, and it never commits: you read the diff and merge it. Booster only changes an app that is under git with nothing uncommitted.

Is your old app not under git yet? Do this first. It keeps `.env`, `vendor/` and `node_modules/` out of git before anything is added, and leaves the lines a `.gitignore` already has as they are.

**macOS and Linux**

```bash
git init -b main
touch .gitignore
[ -n "$(tail -c1 .gitignore)" ] && echo >> .gitignore
for p in /vendor/ /node_modules/ .env; do
  grep -qxF "$p" .gitignore || echo "$p" >> .gitignore
done
git add .
git status
```

**Windows, in PowerShell**

```powershell
git init -b main
if (-not (Test-Path .gitignore)) { New-Item .gitignore -ItemType File | Out-Null }
$lines = @(Get-Content .gitignore)
foreach ($p in '/vendor/', '/node_modules/', '.env') { if ($lines -notcontains $p) { $lines += $p } }
Set-Content .gitignore $lines
git add .
git status
```

Read what `git status` lists before you commit. If any other file holds a password, such as a config file, add its name to `.gitignore` and run `git rm --cached <file>` on it. Then commit:

```bash
git commit -m "Start the app"
```

With the working copy clean, run it:

```shell
php ../booster.phar run
```

Read more: [Booster's docs](https://booster.apps.wayne.edu/docs/), including the Vue 2 to 3 playbook and what each hop changes.

Who to ask: Enterprise Applications.

[This did not work (journey 3, Upgrade an old app)](https://git.wayne.edu/enterprise-apps/weld/-/issues/new?issuable_template=first-day)

## Write it up

Journey 4 · 5 minutes

Ends with: a branded, accessible PDF (PDF/UA-1) made from a Markdown file: the Wayne State lockup on the cover, contents, numbered headings and page X of Y.

### 1. Get PEREGRINE

PEREGRINE stays inside Wayne State, in the private [peregrine](https://git.wayne.edu/enterprise-apps/peregrine) repo. Open its page and click **Request access**; a maintainer approves it before `composer require` can clone it. In a new folder:

```shell
mkdir my-report
cd my-report
composer init --no-interaction --name my/report
composer config repositories.peregrine git https://git.wayne.edu/enterprise-apps/peregrine.git
composer require waynestate/peregrine --dev
```

### 2. Get Typst, the typesetter

PEREGRINE sets type with Typst 0.14.2, the version it is tested with.

**Linux**

```bash
curl -fsSLO https://github.com/typst/typst/releases/download/v0.14.2/typst-$(uname -m)-unknown-linux-musl.tar.xz
tar -xf typst-$(uname -m)-unknown-linux-musl.tar.xz
mkdir -p ~/.local/bin
mv typst-$(uname -m)-unknown-linux-musl/typst ~/.local/bin/
typst --version
```

**macOS**

```bash
brew install typst
typst --version
```

Homebrew installs the newest Typst, which PEREGRINE is not tested with yet. If a render fails, take 0.14.2 from the [Typst releases](https://github.com/typst/typst/releases/tag/v0.14.2).

**Windows, in PowerShell**

```powershell
winget install --id Typst.Typst -e --version 0.14.2
typst --version
```

Open a new PowerShell first, so it finds `typst`.

### 3. Write something, then press it

Save this as `report.md` in the folder:

```markdown
---
title: My first report
author: Your Name
---

# Summary

Three things happened this quarter, and all of them were on time.

## Uptime

| Service | Uptime |
|---|---|
| Sign-in | 99.98% |
| Registration | 99.95% |
```

Then render it. `report.pdf` lands next to it.

```shell
php vendor/bin/peregrine render report.md
```

Read more: [PEREGRINE's docs](https://peregrine.apps.wayne.edu/docs/): the seven templates (report, memo, policy, runbook and more), its parameters, and a Docker route that needs no PHP. This page's own PDF was made with it.

Who to ask: Enterprise Applications.

[This did not work (journey 4, Write it up)](https://git.wayne.edu/enterprise-apps/weld/-/issues/new?issuable_template=first-day)

## After the four

### When your app goes live

Send your app's public address to the CAS administrators, who register it, and ask the Citadel administrators for a Citadel app. [Squire](https://squire.apps.wayne.edu/docs/) already wrote the build and release scripts Citadel runs.

### Not live yet

Drawbridge, the Entra ID sign-in gateway in front of Citadel apps, and the Entra roles that come with it. Apps sign in with CAS today, so don't build on Drawbridge yet.

### Stuck, or something was wrong?

Open an issue in [WELD's inbox](https://git.wayne.edu/enterprise-apps/weld/-/issues/new?issuable_template=first-day) and say which step, what you ran and what it printed. Every one is read, and the fix lands on this page.

Then meet [the rest of the cast](https://weld.apps.wayne.edu/index.html#cast-title), or read [WELD's docs](https://weld.apps.wayne.edu/docs/index.html).
