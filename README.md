<p align="center">
  <a href="https://tomorrowstudio.co.nz"><img src="assets/banner-1544x500.png" alt="Tomorrow®" width="100%"></a>
</p>

<h1 align="center">Tomorrow® WordPress</h1>

<p align="center">
  Site-wide settings for websites built by <a href="https://tomorrowstudio.co.nz">Tomorrow Studio</a>.<br>
  One plugin in place of several, with every switch on one set of screens.
</p>

<p align="center">
  <a href="https://github.com/tomorrow-nz/tomorrow-wordpress/releases/latest"><img src="https://img.shields.io/github/v/release/tomorrow-nz/tomorrow-wordpress?label=release&color=1a1a1a" alt="Latest release"></a>
  <a href="https://github.com/tomorrow-nz/tomorrow-wordpress/actions/workflows/test.yml"><img src="https://github.com/tomorrow-nz/tomorrow-wordpress/actions/workflows/test.yml/badge.svg" alt="Tests"></a>
  <img src="https://img.shields.io/badge/PHP-8.4-777bb4?logo=php&logoColor=white" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/WordPress-6.8%2B-21759b?logo=wordpress&logoColor=white" alt="WordPress 6.8 or later">
</p>

<p align="center">
  <a href="#features">Features</a> ·
  <a href="#wp-cli">WP-CLI</a> ·
  <a href="#updates">Updates</a> ·
  <a href="#guides">Guides</a> ·
  <a href="#for-themes">For themes</a> ·
  <a href="#working-on-the-plugin">Working on the plugin</a> ·
  <a href="CHANGELOG.md">Changelog</a>
</p>

---

## At a glance

| | |
|---|---|
| **27 switches** | Security, email, writing, media and dashboard settings, each a checkbox under Settings |
| **Replaces other plugins** | Switches itself on where the plugin it replaces was active, then deactivates that plugin |
| **Updates itself** | In the background, through WordPress, on an Early or Stable channel |
| **Works from the terminal** | `wp tomorrow` reads a site's state and flips any switch |
| **Carries the theme's packages** | Timber and the studio's bootstrap classes, so themes do not ship their own |

It needs **PHP 8.4** and **WordPress 6.8**.

**Settings › Tomorrow®** shows what is on, updates, an activity log, debug information and the site's recent PHP errors.

## Features

Each feature is a checkbox on the screen named below. Open a screen to see its switches.

<details open>
<summary><b>Security</b> · 10 switches</summary>

| Feature | Key | Default |
|---|---|---|
| Disable XML-RPC | `disable-xmlrpc` | On |
| Hide the list of users from visitors | `hide-users` | On |
| Disable the theme and plugin file editors | `disable-file-editor` | On |
| Hide the WordPress version | `hide-version` | On |
| Disable application passwords | `disable-application-passwords` | Off |
| Turn off author pages | `block-author-pages` | Off |
| Limit password guessing | `limit-login-attempts` | Off |
| Move the login address | `move-login` | Off, or on where WPS Hide Login was active |
| Send security headers | `security-headers` | Off |
| Report fatal errors to Tomorrow | `report-fatal-errors` | On. Does nothing until the site's `.env` has `TOMORROW_MONITOR_WEBHOOK` |

</details>

<details>
<summary><b>General</b> · 6 switches</summary>

| Feature | Key | Default |
|---|---|---|
| Label test sites in the admin bar | `environment-badge` | On |
| Show the site's own logo on the login screen | `brand-login` | Off |
| Tidy the dashboard | `tidy-dashboard` | Off |
| Show a site overview on the dashboard | `site-overview` | On |
| Hide the ACF field editor | `hide-acf` | Off |
| Use Tomorrow Forms | `forms` | Off. Switching it on deactivates Advanced Forms |

</details>

<details>
<summary><b>Email</b> · 2 switches</summary>

| Feature | Key | Default |
|---|---|---|
| Hold email on local copies | `hold-local-email` | Off |
| Send email through SMTP2GO | `smtp2go` | Off, or on where the SMTP2GO plugin was sending |

</details>

<details>
<summary><b>Writing</b> · 5 switches</summary>

| Feature | Key | Default |
|---|---|---|
| Keep only the last 20 revisions of each post | `limit-revisions` | Off |
| Remove WordPress's emoji script | `remove-emoji` | On |
| Use the classic editor | `classic-editor` | Off, or on where Classic Editor was active |
| Duplicate posts | `duplicate-posts` | Off, or on where Duplicate Post or Duplicate Page was active |
| Drag posts into order | `order-posts` | Off, or on where Simple Custom Post Order was ordering posts only |

</details>

<details>
<summary><b>Reading</b> · 2 switches</summary>

| Feature | Key | Default |
|---|---|---|
| Disable comments | `disable-comments` | On |
| Keep test sites out of search engines | `hide-test-sites` | On |

</details>

<details>
<summary><b>Media</b> · 2 switches</summary>

| Feature | Key | Default |
|---|---|---|
| Keep large images at full size | `keep-full-size-images` | Off |
| Clean SVG files as they are uploaded | `clean-svg-uploads` | On |

</details>

### Setting a feature from the theme

This overrides the setting and locks it. Call it from `functions.php` or the theme's `Site` class:

```php
use Tomorrow\WordPress\Features;

if ( class_exists( Features::class ) ) {
	Features::disable( 'disable-comments' );
}
```

> [!IMPORTANT]
> A theme must always work without this plugin, so keep the `class_exists()` check.

## WP-CLI

| Command | What it does |
|---|---|
| `wp tomorrow status` | This site's state, as JSON |
| `wp tomorrow feature disable-comments off` | Switch a feature on or off |
| `wp tomorrow channel early` | Choose which releases the site receives |
| `wp tomorrow monitor test` | Post a test message to the monitoring channel |

## Updates

The plugin updates itself through WordPress, in the background, and can also be updated from the Plugins screen. Auto-updates are switched on when it is first activated and can be turned off with the usual toggle.

Each site follows a channel:

| Channel | Who it is for | When it gets a release |
|---|---|---|
| **Early** | Test sites | First |
| **Stable** | Everyone else | When the release is promoted, once you are happy with it on Early |

A site only installs a file whose signature and checksum match one Tomorrow Studio signed.

<details>
<summary><b>Releasing a version</b></summary>

1. Set the version in `tomorrow-wordpress.php` and date its entry in `CHANGELOG.md`, then push to `main`. `Tested up to` in the same header is the newest WordPress the plugin has been run on; raise it once a site on that version has been checked. `bin/release` warns when a newer WordPress is out.
2. `bin/release 1.2.3` tags it, and GitHub builds the zip. No site installs it yet.
3. `TOMORROW_SIGNING_KEY=<file> bin/promote 1.2.3 early` checks GitHub's build against your own copy, signs it and offers it to Early sites.
4. When you are ready, `bin/promote 1.2.3 stable` does the same for everyone else. It refuses a version Early does not have yet.

To stop a bad release spreading, promote the previous version to Early, then to Stable. Sites that already updated need a new, higher version.

`bin/keygen <file>` makes a signing key. The public half goes in `src/Updates/Keys.php`. The secret half never goes on GitHub.

</details>

## Guides

How the larger features behave. Open the one you need.

<details>
<summary><b>Email</b> · sending through SMTP2GO</summary>

With **Send email through SMTP2GO** on, `wp_mail()` hands every email to SMTP2GO's API.

- **The API key** is saved sealed with the keys in `wp-config.php`, so a copy of the database on another machine cannot use it and sends the way WordPress normally does.
- **A copy's own key:** define `SMTP2GO_API_KEY` in `wp-config.php` or `.env`. It wins over the saved one.
- **Sender verification:** SMTP2GO refuses email from a sender it has not verified. Once a key is saved, Settings › Email shows whether the From address is a verified sender, and whether its domain and that domain's DKIM and return path records are verified in the account. It asks SMTP2GO at most every five minutes.
- **Key permissions:** the API key needs the `domain/view` and `single_sender_emails/view` endpoints. With a key that may only send, the screen says SMTP2GO would not tell it.
- **Testing:** Settings › Email has a **Send a test email** button. An email that fails is noted in the activity log under Settings › Tomorrow® › Debugging with SMTP2GO's reason.

</details>

<details>
<summary><b>Fatal error reports</b> · PHP errors to the studio's Slack</summary>

With **Report fatal errors to Tomorrow** on, a request on the live site that ends in a PHP fatal error or an uncaught exception posts a message to the studio's monitoring channel in Slack.

**Setting a site up**

The channel's incoming webhook is never saved in the database or in this repository. Each site is given it in the `.env` file one level above the WordPress root, the file the bootstrap reads:

```
TOMORROW_MONITOR_WEBHOOK=https://hooks.slack.com/services/…
```

The plugin reads that one line itself, so the theme does not have to load the file, and a constant of the same name in `wp-config.php` works too. Without it nothing is sent, and Settings › Security says the site is waiting for the key.

**What is reported**

- Only a site `Environment` calls production reports.
- The reporter is a shutdown function registered as the plugin loads. It runs after WordPress has shown its own error screen and sent its recovery email, and sees errors in the theme and in plugins loaded after this one.
- It misses an error in a must-use plugin or a plugin loaded earlier that fails as its file is read, and one on a site whose `php-error.php` drop-in ends the request.
- Runs from WP-CLI and errors while an update is being installed are left out. WP-Cron's are reported and labelled.

**What a message carries**

| Carries | Never carries |
|---|---|
| The site's name and address | An IP address |
| The PHP error type, and the message cut to 500 characters | A user |
| The file and line from the WordPress root, and the plugin or theme the file is in | Cookies or posted fields |
| The request's method and path, with parameter names but no values | Query values |
| Whether it was the front end, admin, REST API, AJAX or cron | The stack trace |
| The PHP, WordPress and plugin versions, and the time in the site's timezone | |

`Monitor\Scrubber` takes email addresses and anything that looks like a key, token or password out of the error message.

**Limits**

- One error, known by its type, file, line and message with numbers, ids and quoted values evened out, is reported once an hour.
- A site sends at most ten different errors an hour, then one notice saying further errors are muted and until when.
- The page is handed to the visitor before Slack is contacted where PHP runs as FastCGI.
- A report Slack does not accept is noted in the activity log at most once an hour.

**Checking it**

`wp tomorrow monitor test` posts a labelled test message the same way and says why when it does not; `--force` sends it from a local or staging copy. `wp tomorrow status` gives the state as `fatal_reports`: `ready`, `off`, `no-key` or `not-live`.

</details>

<details>
<summary><b>Forms</b> · Tomorrow Forms in place of Advanced Forms</summary>

With **Use Tomorrow Forms** on, the site's forms run from [`forms/`](forms/README.md) in this plugin, started before the theme loads.

- It keeps Advanced Forms' forms, entries, hooks and functions, so nothing in the theme changes.
- Advanced Forms, and the old standalone Tomorrow Forms plugin, are deactivated on the next page load. An update never does this by itself.
- It needs ACF Pro 6.8 or later.
- Switching it off does not reactivate Advanced Forms.
- Forms fixes reach a site with a release of this plugin: update the copy with `composer update -d lib --no-dev tomorrow/forms`.

</details>

<details>
<summary><b>Site overview</b> · the dashboard's summary box</summary>

With **Show a site overview on the dashboard** on, the dashboard opens with one box, as wide as all its columns, that sums the site up.

Its upper section takes the admin menu's colours and holds the site's name, a **New** button and up to two charts: form submissions and visitors, with the pages and posts edited each day standing in for whichever the site lacks. Under it is a column for each panel. Each part prints only where the site has its source and the person signed in may see it, and the box is left off when no panel does:

| Panel | Source | Shown to |
|---|---|---|
| Site health | WordPress's last Site Health result, then updates WordPress has found, a live site that asks search engines not to list it, and comments waiting to be approved | Whoever may open Site Health; the studio's own people, among those who may install updates; administrators; moderators |
| Submissions | `af_entry` posts, kept by Tomorrow Forms or Advanced Forms. The unread count needs Tomorrow Forms | Whoever may open entries, once the site has kept one |
| Recent updates | The post types visitors see | Whoever may edit pages |
| Most viewed pages | Google Analytics through Site Kit, where it is connected to a property | Whoever Site Kit shows its dashboard |

The **New** button lists Post, Page and each public post type whose menu is shown and that the person may add. **Request Support**, at the foot of the site health column, opens the Support tab for an administrator.

**What it does to the rest of the dashboard**

While the overview is shown to someone, every other dashboard box and the welcome panel are hidden for them, whatever they chose before. Nothing is saved to do it, so switching the feature off brings their own dashboard back. Their first change under Screen Options is saved by WordPress as usual and marks the choice as theirs (`tomorrow_overview_chose_boxes` and `tomorrow_overview_chose_welcome` in their user meta), after which the plugin leaves their dashboard alone.

**Tidy the dashboard** removes its boxes for everyone and leaves the overview alone; the two do not depend on each other.

**How it is built**

- **Caching:** counts are kept in transients, ten minutes for entries and posts and an hour for visitors. Entries and posts are counted again when one is saved or deleted.
- **Panels:** `src/Overview` holds them, each a `Panel` whose `data()` is printed by the file of the same name in `views/overview`. An empty array leaves the panel out.
- **Visitors:** numbers come from the first connected `Analytics\Provider` listed in `Visitors::PROVIDERS`.
- **Charts:** a panel's `graph` is a `Graph` for the upper section, and `Overview::CHARTED` is the order they are taken in. `Chart` turns a run of daily counts into the line each chart draws under a round-numbered scale, or into a bar for each day when most days are empty or none has more than two. A post keeps only the date of its last edit, so the edits chart has no comparison with the period before.
- **Studio people:** `Studio::isSignedIn()` is true for an email address at the studio's domain, and the `tomorrow_wordpress_studio_member` filter (the verdict, then the user) can say otherwise.
- **The box:** it is a row of its own ahead of the dashboard's columns. It collapses and hides from Screen Options like any other, but cannot be dragged.
- **Script:** `assets/overview.js` moves the box in ahead of the columns, reads the admin menu's ground, text and highlight colours into the upper section (lightening a highlight too close to its own ground until a chart can be read), counts the numbers up once, runs the New menu and shows a day's count on a chart.

</details>

<details>
<summary><b>Support tab</b> · emailing the studio from wp-admin</summary>

Settings › Tomorrow® › Support emails `support@tomorrowstudio.co.nz` about a problem.

- It is sent as the site's admin address, with replies going to whoever wrote it.
- It carries their steps, the page, up to five screenshots, their browser, and (unless unticked) site details and the end of the error log.
- `src/Support` builds the email; `src/Admin/SupportForm.php` handles the form.

</details>

## For themes

`lib/` holds Timber, phpdotenv, opening-hours, svg-sanitize and the `Tomorrow\` bootstrap classes. They load unless the active theme's `composer.json` asks for Timber or the bootstrap package and its `vendor` has them, along with the theme's `inc/` folder as `Tomorrow\`. A class in `inc/` wins over a bootstrap class of the same name.

A theme that relies on this starts with:

```php
if ( ! class_exists( Bootstrap::class ) ) {
	add_action( 'template_redirect', fn () => wp_die( 'This site needs the Tomorrow® WordPress plugin.', '', [ 'response' => 503 ] ) );

	return;
}

( new Site );
```

`bin/migrate-theme <theme folder>` makes that change. It keeps a copy of what it replaces, and leaves packages the plugin does not have in the theme's `composer.json`. Those themes load their own `vendor` after the check above.

> [!TIP]
> Try `bin/migrate-theme <theme folder> --dry-run` first.

To update the packages, run `composer update -d lib --no-dev` and commit `lib`. CI fails if `lib/vendor` is not what `lib/composer.lock` installs.

## Working on the plugin

```bash
composer install
composer test
```

<details>
<summary><b>Adding a feature</b></summary>

Add a class to `src/Features/`, describe it with `#[Feature]`, mark its methods with `#[Hook]`, and list it in `Features::CLASSES`. Its checkbox then appears on the screen named by `page`, in a row shared by everything in the same `group`.

```php
#[Feature(
	key: 'remove-emoji',
	label: 'Remove emoji scripts',
	description: 'What it does, in a sentence the site owner will understand.',
	page: Page::Writing,
	group: 'Emoji',
)]
final class RemoveEmoji {

	#[Hook( 'init' )]
	public function remove(): void {}
}
```

- **Default:** new features default to off, so an update never changes how a site behaves, unless they do nothing until a site is set up for them.
- **Description:** keep `description` to one line of 90 characters or fewer, which a test enforces. Put anything longer in `help`: it shows in a tooltip beside the label.
- **Replacing a plugin:** give the attribute `replaces: [ 'folder/file.php' ]` and the feature switches itself on where any of those plugins is active, then deactivates them.
- **Taking over settings:** a feature that needs the old plugin's settings implements `TakesOver`. `adopt()` copies them across, because deleting a plugin usually deletes its settings, and returns false to leave the plugin running where the feature cannot do its job.
- **Settings of its own:** give it `fields: [ new Field( 'name', 'Label', FieldType::Text ) ]`, drawn under the checkbox while it is ticked, and read each with `Features::find( 'key' )->setting( 'name' )`.

| Field type | What it is |
|---|---|
| `FieldType::Slug` | An address on the site: drawn after the site's URL and saved without slashes, spaces or capitals |
| `FieldType::Secret` | Saved sealed with the site's own keys. Open it with `Secret::open()` |
| `FieldType::PostTypes` | A tick list of the site's post types |

A field's `placeholder` can use `{domain}` for the site's own domain.

</details>
