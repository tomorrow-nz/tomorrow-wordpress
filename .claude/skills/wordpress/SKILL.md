---
name: wordpress
description: Use when a task is about putting a site on the Tomorrow® WordPress plugin or building a theme that runs on it, and it is not obvious which of the wordpress skills fits, or when the user says "/wordpress" followed by a request about a plugin rollout, a Timber 1 theme, the bootstrap pattern or a section from Figma.
---

# WordPress

Skills for sites that run on the Tomorrow® WordPress plugin, which carries Timber 2 and the `Tomorrow\` bootstrap classes for themes. Find the row that matches the request and load that skill. Do not work from this index alone.

| The request | Skill |
| --- | --- |
| Put a site on the plugin, or find which sites have it | `wordpress:plugin-rollout` |
| Upgrade a theme from Timber 1 to Timber 2 | `wordpress:timber-migration` |
| Lay a theme out on the plugin's bootstrap classes | `wordpress:bootstrap-migration` |
| Build a section from a Figma design | `wordpress:section-from-figma` |

A rollout starts with `wordpress:plugin-rollout`. It sends a Timber 1 theme to `wordpress:timber-migration` first; `wordpress:bootstrap-migration` is optional alongside it.

If the Skill tool does not list one of these names, read `skills/<name>/SKILL.md` inside this folder.
