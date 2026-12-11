---
title: Overview
description: What WELD is: the whole Wayne State app stack joined into one application, and where each part sits in it.
---

# Overview

This page orients you to WELD: what it is, which path to pick first, and where the project stands today.

[![WELD's front page: the headline WELD, 'Wired, Everything, Linked, Deployed. Many parts, one piece.', the composer create-project command, and the welder's-helmet mark on a green tile.](readme/hero.jpg)](../index.html)

**WELD**

![php ^8.3](readme/badges/php.svg) ![laravel ^13.29](readme/badges/laravel.svg) ![license MIT](readme/badges/license.svg)

**W**ired, **E**verything, **L**inked, **D**eployed. Many parts, one piece.

WELD is the whole Wayne State app stack joined into one application. Install it, deploy it, and every part is already
hooked up: sign-in, security headers, checks, coding standards, CI and the WayneUI interface. Think of it as the
Megazord, except it comes with a deploy script and nobody has to shout to make it combine. Sixteen parts, one bead.

## Pick your path

- [Start here](../start/index.html): new to the stack? Four short journeys: get access and set up your computer, bake a first app, plan an upgrade, and press a PDF. Every Linux command on it is run by CI.
- [Quick start](guides/quick-start.md): bring the whole stack up with one Docker command, then run it like Citadel with Parity.
- [Install](install.md): get a copy with composer create-project, or clone it if you want the history too.
- [What is welded in](guides/whats-welded-in.md): the parts and what each does in the app.
- [Running WELD off Citadel](running-off-citadel.md): OpenShift, Coolify and plain Docker, with Citadel for comparison.

## Status

Latest release: 0.4.0 (2026-11-22). The license is MIT.

**Not to be confused with:** `weld:doctor` checks local setup only; standards checks are PROCTOR's.

Agents: fetch [https://weld.apps.wayne.edu/llms.txt](https://weld.apps.wayne.edu/llms.txt).

## Related

- [Install](install.md)
- [Quick start](guides/quick-start.md)
- [What is welded in](guides/whats-welded-in.md)
- [Changelog](changelog.md)
