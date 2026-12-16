---
title: "Getting access | WELD docs"
description: "What it takes to get access: the WSU VPN, a git.wayne.edu sign-in, access to the repos you need, and, for a deployed app, a Citadel app."
url: https://weld.apps.wayne.edu/docs/getting-access.html
llms: https://weld.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

# Getting access | WELD docs

## Getting access [#](https://weld.apps.wayne.edu/docs/getting-access.html#getting-access)

Four things stand between you and the first command. Three are one-time setup; one only matters when you deploy.

1. **The VPN.** Off campus, git.wayne.edu over SSH works only while GlobalProtect (the WSU VPN) is connected. A "connection timed out" on port 22 means the VPN is down.
2. **A git.wayne.edu sign-in.** Either an SSH key added to your git.wayne.edu profile, or HTTPS with Git's credential manager (it asks once, then remembers).
3. **Access to the repos you need.** Every repo under `enterprise-apps` on git.wayne.edu is private, and access is per repo: open the repo's page, click **Request access**, and a maintainer approves it. You get access to the repos you asked for, and only those. A first day needs [Playbook](https://git.wayne.edu/enterprise-apps/playbook), which the app's `composer install` clones, and [images](https://git.wayne.edu/enterprise-apps/images), which `parity image get` pulls Citadel's image from; writing it up adds [PEREGRINE](https://git.wayne.edu/enterprise-apps/peregrine). Without access, git answers "not found".
4. **A Citadel app**, only when you deploy. The Citadel administrators create it.

CAS sign-in needs nothing from you or anyone else: Playbook tells SESAME where WSU's CAS lives, and CAS accepts any wayne.edu address, so a deployed app signs in with no registration. Local work signs in with SESAME's fake driver.

Not live yet: DRAWBRIDGE (the sign-in gateway in front of Citadel apps) and the Entra roles that come with it. Apps sign in with CAS today.
