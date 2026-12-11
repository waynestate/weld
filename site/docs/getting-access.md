---
title: "Getting access | WELD docs"
description: "What it takes to get access: the WSU VPN, a git.wayne.edu sign-in, the enterprise-apps group, and, for a deployed app, a registered CAS service URL and a Citadel app."
url: https://weld.apps.wayne.edu/docs/getting-access.html
llms: https://weld.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

# Getting access | WELD docs

## Getting access [#](https://weld.apps.wayne.edu/docs/getting-access.html#getting-access)

Five things stand between you and the first command. Three are one-time setup; two only matter when your app goes live.

1. **The VPN.** Off campus, git.wayne.edu over SSH works only while GlobalProtect (the WSU VPN) is connected. A "connection timed out" on port 22 means the VPN is down.
2. **A git.wayne.edu sign-in.** Either an SSH key added to your git.wayne.edu profile, or HTTPS with Git's credential manager (it asks once, then remembers).
3. **The `enterprise-apps` group.** Ask Enterprise Applications to add you. Playbook (which `sourdough new` reads) and `images` (which `parity image get` reads) are private, so without it git answers "not found".
4. **A registered CAS service URL**, only for a deployed app (local work signs in with the fake driver). The CAS administrators register it: send them your app's public URL.
5. **A Citadel app**, only when you deploy. The Citadel administrators create it.

Not live yet: DRAWBRIDGE (the sign-in gateway in front of Citadel apps) and the Entra roles that come with it. Apps sign in with CAS today.
