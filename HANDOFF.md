# Handoff

Written 16 Dec 2026. This repo is public, so client names, servers, rollout order and key locations are left out. The full handoff is `plans/HANDOFF.md` on Nick's Mac, in this repo's gitignored `plans/` folder. **Read that first if you have it.**

## What this is

One plugin for every studio site, updating itself from GitHub. It carries site-wide settings, Timber and the bootstrap classes, so themes can lose `vendor` and `composer.json`. `README.md` covers the code and releasing.

## Decided

- PHP 8.4, with each feature a class described by attributes.
- A feature's setting goes on the WordPress screen it belongs to. Settings > Tomorrow® has Updates, Features, Packages and Debugging tabs, in that order.
- The plugin carries the shared Composer packages. Themes with packages only they use keep a small `composer.json` for those.
- The retailer portal is off unless `.env` has `ENABLE_MERCHANT=true`.
- Rollout is one site at a time, with Nick approving each group. Nothing goes on a live site until he signs off.

## State

- 0.2.7 is on Early and Stable. Until a live site has the plugin, releases go to both at once with `--now`; after that Stable waits 24 hours on Early.
- Background updates work locally and on a staging server with the PHP cache on.
- Seven local themes and one staging site ran the same with and without Composer, and were put back. One staging site has since been moved over for good.
- No live site has the plugin.
- Not tested: form submissions, email, payments, or a site left on the plugin's packages for more than a few minutes.

## Next

1. With Nick's yes, move a staging site with the retailer portal, and one that keeps its own packages.
2. Our own site first on live, then the rest in groups.
3. Reporting issues to Support, then folding in Tomorrow Forms. SVG cleaning shipped in 0.2.1.

## Things that will catch you out

- Password-protected staging sites do not run WP-Cron, so they cannot update themselves. Do not trigger it by hand: overdue jobs could send email.
- Servers cache PHP. Reload PHP-FPM after changes made by git or WP-CLI, and never reuse a filename for a temporary PHP file.
- Test one local site and one request at a time. Herd has few PHP workers and will freeze.
- Install a copy of the plugin, never a symlink. WordPress could delete the repo through it.
- `vendor` is not in git, so a deploy leaves the old one behind. The plugin goes by the theme's `composer.json`.
