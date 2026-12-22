---
name: plugin-rollout
description: >-
  Rolls the Tomorrow® WordPress plugin out to a site: audits what the plugin
  will change there, moves the theme off its own Composer packages (upgrading
  it from Timber 1 to Timber 2 first where needed), installs the signed
  release on staging then production in the order that never takes the site
  down, and verifies it. Activates when the user says "/plugin-rollout",
  "roll the plugin out to X", "tomorrow plugin rollout", "put X on the
  Tomorrow plugin", "move X's theme onto the plugin", "which sites have the
  plugin", or asks to upgrade a Timber 1 site so it can use the plugin.
---

# Tomorrow® WordPress plugin rollout

The plugin (this repository) does two separate jobs, and a site can take the first without the second:

1. **Settings features**: security, email, editor and admin switches. They work under any theme.
2. **Packages for themes** (`lib/`): Timber 2, phpdotenv, opening-hours, svg-sanitize and the `Tomorrow\` bootstrap classes. A theme that uses these drops its own `composer.json` and `vendor/`. This is the part that needs the theme on Timber 2.

The plugin's packages stay out of the way while the theme's `composer.json` asks for Timber or the bootstrap and its `vendor/` has them, or while another plugin (the old `timber-library`) already provides Timber. So activating the plugin on an unmigrated site changes no theme behaviour.

Requires PHP 8.4 and WordPress 6.8. Check the server's PHP first; a server below 8.4 cannot take it.

Commands below that start with `bin/` or `.claude/` run from the plugin checkout, the rest from the site's WordPress root.

Other skills in this repository that a rollout leans on:

- `wordpress:timber-migration`: upgrading a theme from Timber 1 to Timber 2. Required before a Timber 1 site can use the plugin's packages.
- `wordpress:bootstrap-migration`: the theme structure the plugin's bootstrap classes expect. Optional.
- `wordpress:section-from-figma`: building a new section in a bootstrap theme. Not part of a rollout.

## 1. Find the site's path

```sh
cd ~/Sites/<Site>
wp core version && php -v | head -1
wp plugin is-active timber-library && echo "Timber 1 plugin"
wp eval 'echo class_exists( "Timber\\Timber" ) ? Timber\Timber::$version : "no Timber", PHP_EOL;'
cat wp-content/themes/<theme>/composer.json
```

| Theme | How to tell | Path |
|---|---|---|
| Bootstrap theme | `composer.json` requires `tomorrow/wordpress-bootstrap`, or its older name `tomorrow/wp-bootstrap` | Sections 2 to 6 as written. Proven on live sites; the older name needs a plugin release that recognises it (after 0.5.3) |
| Timber 2 by Composer, no bootstrap | `composer.json` requires `timber/timber` `^2` | Same. `bin/migrate-theme` keeps `vendor/` if the theme has packages the plugin lacks |
| Timber 1 | `timber-library` active, or `Timber::$version` is 1.x | Do the `wordpress:timber-migration` skill first, then sections 2 to 6 with the Timber 1 swap in section 4 |
| Not a Timber theme | No Timber class | Plugin only: sections 2, 4 (skip the theme steps), 5 and 6 |

`survey.sh` (last section) reports this for every install on a server.

## 2. Audit the live site first (read-only)

Log in as the site's user. Use `--skip-update-check`: a plain `wp plugin list` makes the site refresh its update check.

```sh
wp plugin list --skip-update-check --fields=name,status,version,auto_update --format=csv
wp option get active_plugins --format=json
wp comment list --format=count
wp eval 'echo wp_get_environment_type(), " ", home_url(), PHP_EOL;'
git -C wp-content/themes/<theme> status -sb && git -C wp-content/themes/<theme> log --oneline | head -1
```

**Plugins it takes over.** On the first request after activation, each feature below switches itself on and deactivates the old plugin (deactivates, never deletes). Tell the person what changes before rolling out:

| Active on the site | Feature that takes over | What changes |
|---|---|---|
| `classic-editor` | Use the classic editor | Nothing |
| `wps-hide-login` | Move the login address | Same address, copied from the old plugin's setting |
| `duplicate-post`, `duplicate-page` | Duplicate posts | Covers every content post type. Loses Yoast's Rewrite & Republish, bulk Clone, and the admin bar and edit-screen links |
| `smtp2go` | Send email through SMTP2GO | The only way this feature goes on. Key and sender are adopted only while that plugin is active and sending. Settings left behind by a deleted plugin are not adopted |
| `simple-custom-post-order` | Drag posts into order | The old plugin stays if it also orders categories or tags |
| `advanced-forms-pro`, `advanced-forms`, `tomorrow-forms` | Use Tomorrow Forms | Not automatic: only once someone switches it on. Section 7 first. Gravity Forms is never taken over |

**On by default at activation:** `disable-xmlrpc`, `hide-users`, `disable-file-editor`, `hide-version`, `remove-emoji`, `disable-comments`, `clean-svg-uploads`, `environment-badge`, `hide-test-sites`. If the site uses comments, save the switch off before installing: `wp option add tomorrow_wordpress_disable_comments 0`.

Also confirm which branch each server's theme checkout tracks (staging and production often differ), and that the remote has no commits the servers lack: a pull deploys those too. Just before the push, `git log origin/<branch>..HEAD` must list the migration commit and nothing else: a staging copy on a feature branch holds someone's unreleased work, and none of it may ride along. A checkout that says it is ahead of its remote may hold only old merge commits: `git diff origin/<branch> HEAD --stat` says whether any code differs.

A package in `composer.json` is not proof the theme uses it: grep the theme for its classes before planning a kept `vendor/` or a payment check (three themes required Stripe and never called it, Dec 2026). Check Redirection before naming pages to test: a donation page may already redirect to another site.

**Take the baseline before touching anything.** List every published URL (posts of every public type, term archives, post type archives), add a missing page, `/wp-json/`, a search, the sitemap and the feed, and snapshot the list twice with `snapshot.sh`, next to this file:

```sh
.claude/skills/wordpress/skills/plugin-rollout/snapshot.sh take urls.txt before-1
.claude/skills/wordpress/skills/plugin-rollout/snapshot.sh take urls.txt before-2
.claude/skills/wordpress/skills/plugin-rollout/snapshot.sh compare before-1 before-2
```

Two runs show what the site does by itself, so it is not blamed on the rollout later: pages that answer 200 with an empty body (a PHP template rendering a Twig file that is not in the theme; the script lists them), pages that already answer 500 (a search template and four category archives did, on two sites, Dec 2026), cards in random order (reported as "same lines, different order"), and values that change on every load (a clock in a JSON attribute: strip it with `SNAPSHOT_STRIP='s/…//g'`). Snapshot again after the plugin is active, and again after the cut-over.

## 3. Prepare the theme locally

1. Put the plugin on the local site. Install the release zip (`wp plugin install <zip url> --activate`, URL in section 4). Only when also developing the plugin, symlink the checkout instead (`ln -s <plugin checkout> wp-content/plugins/tomorrow-wordpress`), then `wp plugin auto-updates disable tomorrow-wordpress` and never update it from wp-admin: that would overwrite the working copy.
2. Timber 1 theme: work through the `wordpress:timber-migration` skill now.
3. From a clean theme tree, run the migration from the plugin checkout:

   ```sh
   bin/migrate-theme <site>/wp-content/themes/<theme> --dry-run
   bin/migrate-theme <site>/wp-content/themes/<theme>
   ```

   It copies `composer.json`, `composer.lock`, `vendor/` and `functions.php` to `~/.tmrw/backups/<theme>-composer-<stamp>`, removes the packages the plugin provides (deleting `composer.json`, `composer.lock` and `vendor/` when nothing else is left), and swaps the `vendor/autoload.php` line in `functions.php` for a check that answers 503 when the plugin is missing. A theme with no `composer.json` (Timber 1 by plugin) gets that check by hand: see the `wordpress:timber-migration` skill.
4. Check the local site: home, an inner page of each template, a missing page, a form, the admin. If the search template prints the visitor's search term inside the Vue root, give that element `v-pre` (as its own commit): Vue compiles whatever sits in its delimiters, so a search for `${7*7}` runs as code. Confirm where the classes come from:

   ```sh
   wp eval 'echo ( new ReflectionClass( "Timber\\Timber" ) )->getFileName(), PHP_EOL;'
   ```

   It should print a path under `plugins/tomorrow-wordpress/lib/`.
5. Commit as `chore: Load packages from the Tomorrow plugin`. Do not pull it on a server yet.

**No local copy of the site.** Clone the theme anywhere, run `bin/migrate-theme` on the clone and commit there. Its testing is then the copy render on production in section 4, with `composer install --no-dev` run in the copy when the theme keeps packages. Run that render before pushing the commit, from `git archive` of the clone piped over SSH into the folder outside the web root: a render that fails then leaves the branch clean, and a repository whose push deploys by itself never ships an untested theme. Say in the report that forms and the admin were not exercised.

**Complete form submissions happen on the local copy only**, with `wp tomorrow feature hold-local-email on` first. Bring the local copy's ACF and forms plugins to production's versions first (an older Advanced Forms under a newer ACF answers "Invalid form submission"). reCAPTCHA refuses a `.test` domain without an error on the page: switch it off on that one local form for the test and put it back. A staging copy sends its notifications for real: one emailed the client's staff (Dec 2026). On production, look at the form in a browser (fields show, Vue mounted, console clean) and stop there. For a payment or donation form, prove what can be proved without paying: the gateway's SDK class loads from the theme's `vendor/`, a read-only API call answers, and the confirmation email template renders the same under the plugin's `WP_Mail` as under the old one. The hand-off to the gateway is the person's to test.

## 4. Roll out: staging first, then production

The order is the whole point. **The plugin must be active on a server before the migrated theme is pulled there**: with the check in `functions.php`, a theme without the plugin answers 503 on every page.

On each server, as the site's user, from the WordPress root:

```sh
# 1. Back up the database
mkdir -p ~/backups && wp db export ~/backups/<site>-pre-tomorrow-plugin-$(date +%F).sql

# 2. Download the release, check it against the channel's checksum, install
version=0.3.0
work=$(mktemp -d)
curl -fsSL -o "$work/tomorrow-wordpress.zip" "https://github.com/tomorrow-nz/tomorrow-wordpress/releases/download/v$version/tomorrow-wordpress.zip"
sha256sum "$work/tomorrow-wordpress.zip"
wp plugin install "$work/tomorrow-wordpress.zip" --activate && rm -rf "$work"

# 3. Staging only
wp tomorrow channel early
```

Take `version` and the expected `sha256` from `https://github.com/tomorrow-nz/tomorrow-wordpress/releases/download/channels/stable.json` (or `early.json`). Stop if the checksum differs.

**Visitors move to the plugin's packages the moment the theme is pulled, not at the PHP-FPM reload.** The plugin reads the theme's `composer.json` on every request, and the pull removes it. So on a site with no staging copy, test before the pull: copy the migrated theme to a folder outside the web root, render pages through WP-CLI with a `template_directory` filter pointing at the copy, and compare them with the live pages. Remove the copy afterwards.

```sh
# 4. Push the theme commit to the branch this server tracks, then on the server
git -C wp-content/themes/<theme> pull --ff-only

# 5. As a user who can sudo (on Laravel Forge, forge). Reload the PHP version this site's pool runs on
f=/etc/nginx/sites-available/<domain>; d=$(grep -oE 'forge-conf/[^/;*[:space:]]+' $f | head -1)
grep -rhso 'php[0-9.]*-fpm' $f ${d:+/etc/nginx/$d} | sort -u
sudo -n service php<that version>-fpm reload

# 6. Once section 5 passes: the old vendor is dead weight, and the plugin's Packages tab lists it as the theme's
tar -czf ~/backups/<site>-theme-vendor-$(date +%F).tar.gz -C wp-content/themes/<theme> vendor
rm -rf wp-content/themes/<theme>/vendor
```

Step 6 only after the reload: until then PHP-FPM still runs the old `functions.php`, which requires `vendor/autoload.php`. Before removing it, confirm nothing loads from it (`wp eval` over `get_included_files()` for `/themes/<theme>/vendor/` should count 0), and skip it when `bin/migrate-theme` kept `vendor/` for packages the plugin lacks. Check the site again after.

**What has taken a live site down, and how to avoid each** (Dec 2026):

- **Reloading the wrong PHP.** A server runs several PHP-FPM versions and `php -v` on the command line names only one of them. Reloading 8.4 for a site on 8.5 left every page on 500 until the right service was reloaded. Read the version from the site's nginx config, as in step 5, every time: a site user can have pool files for several versions, and only nginx says which one serves the site.
- **A theme that keeps `vendor/`.** `vendor/` is not in git, so after the pull the server still has the old one with its own Timber, Twig and `WP_Mail`, and every page fails on "Cannot redeclare class". Run `composer install --no-dev --no-interaction` in the theme straight after the pull, before the reload.
- **Lifting maintenance mode blind.** Do steps 4 and 5 behind `wp maintenance-mode activate`, as in the Timber 1 swap below, with any `composer install` inside the window. Before deactivating, check the pages render: maintenance mode answers 503, so anything else in the body's place (a 500, "critical error") means stop and roll back (`git reset --hard <previous commit>`, reload) while visitors still see the maintenance page.
- **Another plugin's app inside the Vue root.** A plugin that draws its own form or widget with JavaScript inside the element Vue mounts on loses it when Vue 3 rebuilds that markup. Status codes do not show this. Find such pages in the audit and look at each in a browser after the swap.

**A theme that keeps its own `vendor/`** (`bin/migrate-theme` printed "Theme keeps: …") cannot take step 4 as written. `vendor/` is not in git, so after the pull the server's copy still holds the packages the plugin now provides, and a theme that had `anthonybudd/wp_mail` answers 500 on every page ("Cannot redeclare class WP_Mail") until `vendor/` is pruned and PHP-FPM reloaded. Seen on a staging copy, Dec 2026. Do the pull, the prune and the reload as one step behind a maintenance file:

```sh
# Before: build the pruned vendor beside the site, not in it
stage=$(mktemp -d -p ~)
git -C wp-content/themes/<theme> fetch -q origin
for file in composer.json composer.lock; do git -C wp-content/themes/<theme> show "origin/<branch>:$file" > "$stage/$file"; done
composer install --no-dev --no-interaction --working-dir="$stage"

# The cut-over: run as one command, about 2 seconds of 503
printf '<?php $upgrading = %s;' "$(date +%s)" > .maintenance
git -C wp-content/themes/<theme> pull --ff-only
mv wp-content/themes/<theme>/vendor ~/backups/<site>-theme-vendor-$(date +%F) && mv "$stage/vendor" wp-content/themes/<theme>/vendor
# reload PHP-FPM, then:
rm .maintenance
```

Skip step 6 for these themes: the theme's `vendor/` is already only what it keeps.

**`cutover.sh`, next to this file, does steps 4 to 6 as that one step**, for a theme that keeps `vendor/` and for one that does not. It reads the PHP-FPM version from the site's nginx config, refuses when the plugin is not active or the pull would touch an uncommitted file, and leaves the old `vendor/` in the site user's home to delete once section 5 passes. Run it as root on the server, `--dry-run` first, with a loop polling the home page from your machine so the 503s are counted:

```sh
ssh root@<server> 'bash -s -- --dry-run <site user> <WordPress root> <theme folder> [<vendor folder kept, e.g. stripe>]' < .claude/skills/wordpress/skills/plugin-rollout/cutover.sh
```

The same steps took about 2.3 seconds of 503 on each of seventeen sites (Dec 2026). One request in 160 got no answer at the reload.

Finish and verify staging before starting production. Production follows Stable without any command.

**Timber 1 swap.** Step 4 changes: the pulled theme is Timber 2 code, and `timber-library` must stop providing Timber 1 at the same moment. Twig files take effect as soon as they are pulled, PHP only after the reload, so do it behind maintenance mode, in one paste from your machine. Deactivate any plugin the theme stopped needing in the same window (an `acf-to-rest-api` the theme replaced with ACF's own REST output, say):

```sh
ssh <site user>@<server> 'set -e; cd <WordPress root>; T=wp-content/themes/<theme>
  wp maintenance-mode activate
  git -C $T pull --ff-only
  wp plugin deactivate timber-library --skip-themes' \
&& ssh <forge alias> 'sudo -n service php<version from step 5>-fpm reload' \
&& ssh <site user>@<server> 'cd <WordPress root> && wp maintenance-mode deactivate'
```

Run on a production site with no staging copy (Dec 2026): the window lasted under a minute and the site came back on the plugin's Timber with nothing in the error log. What made it safe:

- **Test before the pull.** Render each page twice through WP-CLI against the live database: once as it is, once from a `git archive origin/<branch>` copy of the migrated theme outside the web root. Load a `--require` file that filters `option_active_plugins` to drop `timber-library` for the second render only, and points `template_directory` and `stylesheet_directory` at the copy. Compare each page's title, meta, visible text, links and status, and any PHP warnings only the new render raises. A CLI render matched the live HTTP response to the byte, so a clean comparison is a fair stand-in for what PHP-FPM will serve. It cannot show that the CSS and JS run: check those in a browser after the swap.
- **Commit `dist/`.** The server has no Node. Without `dist/manifest.json` in the commit, the new render logs "Manifest file does not exist" and the page has no assets.
- **acf-json edited in wp-admin.** ACF on production writes field group edits into the theme's `acf-json/`, which leaves the checkout dirty and makes `--ff-only` refuse. Copy those files into a commit before the migration. Just before the swap, compare their hashes with that commit (`git hash-object` against `git ls-tree`). Clear them inside the window (`git checkout -- acf-json && git clean -f -- acf-json`), not before, because ACF reads the JSON on every request. That commit is also the rollback target: `git reset --hard <it>` puts back exactly what production served.
- **Takeovers.** `simple-custom-post-order` with no `scporder_options` saved was ordering nothing, so the order-posts feature took over with no types ticked and no list changed.
- **A Timber 1 theme that also keeps `vendor/`.** `cutover.sh` does not deactivate `timber-library`, so it cannot do this swap yet. The window needs both: the staged `vendor/` moved in and `timber-library` deactivated, before the reload. Done once by hand in 4.3 seconds (Dec 2026).

## 5. Verify

```sh
wp tomorrow status
wp eval 'echo ( new ReflectionClass( "Timber\\Timber" ) )->getFileName(), PHP_EOL;'
wp eval 'foreach ( array_slice( (array) get_option( "tomorrow_wordpress_log", [] ), 0, 5 ) as $entry ) { echo $entry["message"], PHP_EOL; }'
```

From outside: the home page returns 200, a missing page returns the theme's 404, `/wp-json/` returns 200, and every link on the home page returns 200. Compare each page's content with a snapshot taken before, not only its status and size: a list that changes order keeps its size. Hash the HTML after stripping what changes on every load (random element IDs, nonces). WP-CLI reads new files straight away and PHP-FPM does not, so trust the rendered pages over the CLI.

Not covered by those checks, so say so or do them: the admin screens, a real form submission, and the PHP error log (an isolated site user cannot read it; a sudo user can). On Forge the nginx error log is `/var/log/nginx/<site id>-error.log`: find it with `grep -l <domain> /var/log/nginx/*-error.log`.

**Differences that are expected**, so a comparison showing only these has passed:

- After activation: the RSD link, the comments feed links and the emoji script and styles leave every page's head, and the generator tag and comment links leave the feed.
- After the cut-over: `/wp-json/` lists the users route, which answers 401 signed out. Advanced Forms textarea fields gain `v-pre="1"`. A form missing from search pages (a footer newsletter form, say) comes back: the old bootstrap's search altered every query on a search page, the form lookup included. A theme that was on Timber 2.0 to 2.2 gains a `menu-item-<id>` class on its menu links.
- A page that answered 500 before and 200 after is not proven by the 200: open it in a browser, since a template that never rendered can still be blanked by Vue.

**Differences that come from the test, not the site:**

- A WP-CLI render ignores the query string, so a search URL renders the home page. Pass the query yourself (`wp( [ 's' => 'term' ] )`) or check search over HTTP after the cut-over.
- A WP-CLI render includes the template inside a function, so a template that reads `$post` without declaring it global warns and renders differently from the live page. Declare WordPress's globals before the include, render the live theme and the copy the same way, and compare those two with each other, not the copy with the HTTP response. On a production server run each render under `nice`, one stream per theme: 633 pages took 35 minutes on two cores.
- WooCommerce prints a random `quantity_<id>` on every load, and a theme may order related products by `RAND()`: strip both. To compare blocks in random order in a WP-CLI render, pin them in the `--require` file: `WP_CLI::add_wp_hook( 'posts_orderby', fn ( $orderby ) => preg_replace( '/RAND\(\s*\d*\s*\)/i', 'ID', $orderby ) );`. Its order notes are comments, and the disable-comments feature leaves them alone.
- On a WPML site a WP-CLI render loses the language in `home_url()`. Render with plain `php` through `wp-blog-header.php` instead.
- The SEO Framework prints its timings in a comment: `SNAPSHOT_STRIP='s/\| [0-9.]+ms meta \| [0-9.]+ms boot//g'`.
- Cloudflare rewrites email addresses in live responses only (`/cdn-cgi/l/email-protection`, `__cf_email__`).
- Requests to a local copy can start WordPress's own updates, which answer 503 for a minute. Wait and take the snapshot again.
- A release promoted to Stable mid-rollout updates the plugin by itself: one 503 and a new version in `wp tomorrow status`. Snapshot again after it.
- Another site's PHP-FPM reload on the same server can give one 502 or an empty answer. Fetch that page again.

## 6. After

- **Features.** Activation leaves only the defaults and takeovers on. Switch the rest on too, on staging and then production: every site gets the whole plugin, except email through SMTP2GO (below). Read the settings off the local site (`wp option list --search='tomorrow_wordpress_*'`) and mirror them:

  ```sh
  wp option update tomorrow_wordpress_order_posts_types '["page","<post type>"]' --format=json
  wp option update tomorrow_wordpress_move_login_value login

  for key in duplicate-posts order-posts limit-login-attempts move-login; do wp tomorrow feature "$key" on; done
  ```

  Tick only the post types the site's editors order by hand, and compare page content straight after: up to 0.3.0, ticking a type the theme lists oldest first flips that list to newest first.

  Before `move-login`, check nothing already lives at the new address (a page, a redirect). After it, `/wp-login.php` answers with the theme's 404 and `/wp-admin/` sends signed-out visitors to the 404, so tell everyone who logs in. Compare the content of the home page's links before and after, as in section 5.
- **Email through SMTP2GO is never switched on by hand.** It is for a site that was already sending with the `smtp2go` plugin: there it takes over by itself at activation, keeps that plugin's key and sender, and deactivates it. Confirm that happened (`wp tomorrow status`, and `wp plugin is-active smtp2go` should fail) and send a test email from Settings › Email. On any other site leave it off, above all on a server that already relays its mail (`postconf -h relayhost` prints a host): that site's email already goes out through the relay, and the switch would only add a second route to keep a key for. Never copy an API key or other secret from one site or machine to another.
- **Error reports.** On every production site, whether or not Oh Dear monitors it (Oh Dear only requests the home page and the pages its crawler reaches, so it misses a 500 a visitor hits on a form, a search or the admin), add `TOMORROW_MONITOR_WEBHOOK=<the studio's monitor webhook>` to the `.env` one level above the WordPress root (create it mode 600, owned by the site user, if there is none). `wp tomorrow status` should then show `"fatal_reports": "ready"`. Without the key, a fatal error a visitor hits reaches nobody. Every site shares the one webhook, and this is the one secret that is copied between sites: take the line from a site on the same server that has it, as root, so the value is never printed or moved off the server:

  ```sh
  env=/home/<site user>/<domain>/.env
  [ -z "$(tail -c1 "$env")" ] || echo | sudo -u <site user> tee -a "$env" > /dev/null
  grep '^TOMORROW_MONITOR_WEBHOOK=' /home/<other user>/<other domain>/.env | sudo -u <site user> tee -a "$env" > /dev/null
  ```

  A server where no site has the key yet: with the person's approval, pipe the line from a server that has it, still without printing it (`ssh root@<has it> "grep '^TOMORROW_MONITOR_WEBHOOK=' <its .env>" | ssh root@<server> 'sudo -u <site user> tee -a <env> > /dev/null'`). No `.env` at all: `install -m 600 -o <site user> -g <site user> /dev/null "$env"` first. Afterwards compare a hash of the value with the source's and count the lines.

  Three sites were rolled out without it on 22 Dec 2026 because this step sat below the fold.

  Add it last, after the final snapshot. From then on every fatal error a request hits posts to the monitoring channel, a snapshot's requests included: re-running a snapshot over a search page that already answered 500 put an alert in the channel (Dec 2026). So an error the baseline found is no longer silent. Before adding the key, either fix it in the theme as its own commit (a template that includes a file that is not there was the cause both times) or give the person the template and line and leave that URL out of later snapshots. The same error is reported at most once an hour.
- **Updates.** A promote to Stable now reaches this site unattended. Before promoting a release, think about what it takes over on every site that has the plugin.
- **Backups.** Once section 5 passes, delete the database export and the old `vendor/` from the server: the servers are already backed up nightly to Backblaze, and copies left in the site user's home are clutter (decided 22 Dec 2026).
- **Later.** Once the person is happy: delete the deactivated plugins the features replaced.

## 7. Before switching on Tomorrow Forms

"Use Tomorrow Forms" (feature key `forms`, Settings › General) runs the site's forms from the forms code in this plugin (`forms/`). There is no separate Tomorrow Forms plugin or package any more. It is never automatic: it stays off until someone switches it on for that site. It is in 0.4.0 and later, and no site should have it on until an audit of the forms code has passed: ask before switching it on anywhere.

Switched on, it deactivates `advanced-forms-pro`, `advanced-forms` and the standalone `tomorrow-forms` plugin on the next page load. Switching it off again does not reactivate them. It needs ACF Pro 6.8 or later.

**A Gravity Forms site keeps Gravity Forms.** The plugin never deactivates it, and the switch stays off there: Tomorrow Forms replaces Advanced Forms only. Check before switching forms on anywhere:

```sh
wp plugin is-active gravityforms && echo "Gravity Forms site: leave the forms switch off"
```

**Switching it on deletes old entries.** With the forms on, entries older than 90 days are deleted every day with their uploads, including the ones Advanced Forms saved. The limit is under Forms › Settings › Privacy (0 keeps them forever), but that screen only exists once the forms are on. From 0.5.2 the first clean-up is scheduled a day after the switch goes on, which is the only window for setting the limit. Before the switch: ask how long this site's entries must be kept, export the database, and count what would go (`wp post list --post_type=af_entry --post_status=any --date_query='{"before":"90 days ago"}' --format=count`). If old entries must stay, make sure that day's grace is really there first:

```sh
wp plugin get tomorrow-wordpress --field=version
wp cron event list --fields=hook,next_run_relative | grep expire_entries
```

Below 0.5.2 there is no grace: update the plugin first. A clean-up already listed keeps its own time and is not pushed back. What to do about one depends on who scheduled it:

- **The old standalone `tomorrow-forms` plugin is active** (`wp plugin is-active tomorrow-forms`): do not delete the event. That plugin schedules a new one for straight away on the next page load. Its forms are already running, so set the limit under Forms › Settings › Privacy first, confirm it saved, and only then switch on.
- **It is not active** and an event is left over: remove it (`wp cron event delete tomorrow/forms/expire_entries`), and the switch schedules a fresh one a day out. Then switch on, set the limit to what was agreed at once, and confirm it saved.

**Check the theme for a namespace clash first.** The forms' classes are `Tomorrow\Forms\*`, and some themes keep their own classes in `inc/Forms/` under the same namespace. With the switch off the theme's classes are its own. With it on, a theme class that has taken a name the forms use makes them stand down: Advanced Forms stays active and a notice names the class, so the switch does nothing until that class moves.

```sh
theme=<site>/wp-content/themes/<theme>
package=forms/src

grep -rHoE '^namespace Tomorrow\\Forms(\\[A-Za-z\\]+)?;' --include='*.php' --exclude-dir=vendor --exclude-dir=node_modules "$theme" | while IFS=: read -r file namespace; do
  sub=$(printf '%s' "$namespace" | sed -E 's/^namespace Tomorrow\\Forms\\?//; s/;$//; s/\\/\//g')
  if [ -f "$package/${sub:+$sub/}$(basename "$file")" ]; then echo "clash: $file"; else echo "shares the namespace: $file"; fi
done
```

- `clash`: move that class to another namespace of the theme's own, and update its `use` lines and references, before the switch goes on for that site.
- `shares the namespace`: works today, and breaks the day the forms add a class of that name. Move it in the same pass.
- No output: the theme is clear.

The fix belongs in the theme, as part of the per-theme work that extracts its bootstrapper logic and updates namespaces anyway. Decided (Dec 2026): no renaming of the forms' namespace.

**Check the theme for code written against Advanced Forms' internals.** Tomorrow Forms is meant to emulate Advanced Forms, so a theme that worked on Advanced Forms and breaks on Tomorrow Forms has found a Tomorrow Forms bug. These get fixed in this plugin's `forms/`, not in themes (decided 17 Dec 2026). Do not rewrite theme code to suit it.

The `[advanced_form]` shortcode, the `af/…` hooks, the `af_*` functions, `AF()->submission`, forms registered in code, existing entries and settings, and reCAPTCHA keys carry over. Since 0.4.0, so do the things themes reach into: `$_POST['af_form']`, the `af_submission` AJAX action, ACF's notice markup, and a `window.acf` shim (`addAction`, `add_action`, `addFilter`, field errors, `af/form/page_changed`) that loads jQuery.

Still not emulated, and each fails without a PHP error:

```sh
grep -rnE "date_picker_args|datepicker\(|acfL10n|acf\.validation" \
  --include='*.php' --include='*.js' --include='*.vue' --include='*.twig' \
  --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=dist "$theme"
```

| Match | What breaks |
|---|---|
| `date_picker_args`, `datepicker(` | The jQuery UI date picker is not loaded, and the filter registers but nothing applies it |
| `acfL10n` | ACF's translated strings object does not exist on the front end |
| `acf.validation` | ACF's validation internals are not there; only the events and field error methods are |

A match means: leave the switch off for that site and report it against this repository; leave the theme alone.

Search the whole theme, not only `inc/` and `src/`: older themes keep this code in `includes/`. A match in a script that only loads in wp-admin (a custom ACF field's JS) is fine: ACF is there.

Whatever the grep says, smoke-test every form on the local site with the switch on: submit each one complete and incomplete, including multi-step forms, file uploads and anything submitted by the theme's own JS. Anything that worked on Advanced Forms and does not now is a bug to report against this repository, with the theme file and line that relies on it.

## Rolling back

1. Theme first: put its packages back before its code. Unpack the archive from step 6 (`tar -xzf ~/backups/<site>-theme-vendor-<date>.tar.gz -C wp-content/themes/<theme>`), or rsync `vendor/` from `~/.tmrw/backups/<theme>-composer-<stamp>`. Then `git revert` the migration commit, push, pull on the server and reload PHP-FPM.
2. Only then `wp plugin deactivate tomorrow-wordpress`, and reactivate the plugins it took over.
3. The database export from step 1 of the rollout is in `~/backups` on the server.

## Which sites have it

`survey.sh`, next to this file, reads every WordPress install on the servers you name over SSH (read-only, as root with a fall back to the plain alias) and prints `server|site|php|plugin version|timber source` for each. Pass your SSH aliases for the servers:

```sh
.claude/skills/wordpress/skills/plugin-rollout/survey.sh <host> <host>…
```

The timber source says which path a site is on: `the plugin` (theme already migrated), `composer v2.x` (section 3), `composer 1.x` or `timber-library plugin` (the `wordpress:timber-migration` skill first; a leftover `timber-library` folder beside a Composer theme is not Timber 1), `none found` (not a Timber theme, or nothing readable). A host with no SSH alias on the machine shows as `UNREACHABLE`.

Keep the list of which sites are on which version out of this repository: it is public.
