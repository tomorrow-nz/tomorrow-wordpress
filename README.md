# Tomorrow® WordPress

Site-wide settings for websites built by [Tomorrow Studio](https://tomorrowstudio.co.nz).

## Requirements

PHP 8.4 and WordPress 6.8.

## Features

| Feature | Key | Screen under Settings | Default |
|---|---|---|---|
| Disable XML-RPC | `disable-xmlrpc` | General | On |
| Hide the list of users from visitors | `hide-users` | General | On |
| Disable the theme and plugin file editors | `disable-file-editor` | General | On |
| Hide the WordPress version | `hide-version` | General | On |
| Disable application passwords | `disable-application-passwords` | General | Off |
| Turn off author pages | `block-author-pages` | General | Off |
| Limit password guessing | `limit-login-attempts` | General | Off |
| Move the login address | `move-login` | General | Off, or on where WPS Hide Login was active |
| Send security headers | `security-headers` | General | Off |
| Label test sites in the admin bar | `environment-badge` | General | On |
| Show the site's own logo on the login screen | `brand-login` | General | Off |
| Tidy the dashboard | `tidy-dashboard` | General | Off |
| Hide the ACF field editor | `hide-acf` | General | Off |
| Hold email on local copies | `hold-local-email` | General | Off |
| Keep only the last 20 revisions of each post | `limit-revisions` | Writing | Off |
| Remove WordPress's emoji script | `remove-emoji` | Writing | On |
| Use the classic editor | `classic-editor` | Writing | Off, or on where Classic Editor was active |
| Disable comments | `disable-comments` | Reading | On |
| Keep test sites out of search engines | `hide-test-sites` | Reading | On |
| Keep large images at full size | `keep-full-size-images` | Media | Off |
| Clean SVG files as they are uploaded | `clean-svg-uploads` | Media | On |

**Settings > Tomorrow®** shows what is on, updates, an activity log, debug information and the site's recent PHP errors.

### Setting a feature from the theme

This overrides the setting and locks it. Call it from `functions.php` or the theme's `Site` class:

```php
use Tomorrow\WordPress\Features;

if ( class_exists( Features::class ) ) {
	Features::disable( 'disable-comments' );
}
```

A theme must always work without this plugin, so keep the `class_exists()` check.

## WP-CLI

```bash
wp tomorrow status                          # this site's state, as JSON
wp tomorrow feature disable-comments off    # switch a feature on or off
wp tomorrow channel early                   # choose which releases it receives
```

## Updates

The plugin updates itself through WordPress, in the background, and can also be updated from the Plugins screen. Auto-updates are switched on when it is first activated and can be turned off with the usual toggle.

Each site follows a channel. **Early** gets a release first; **Stable** gets it once it has been running on Early for a day. A site only installs a file whose signature and checksum match one Tomorrow Studio signed.

### Releasing

1. Set the version in `tomorrow-wordpress.php` and date its entry in `CHANGELOG.md`, then push to `main`. `Tested up to` in the same header is the newest WordPress the plugin has been run on; raise it once a site on that version has been checked. `bin/release` warns when a newer WordPress is out.
2. `bin/release 1.2.3` tags it, and GitHub builds the zip. No site installs it yet.
3. `TOMORROW_SIGNING_KEY=<file> bin/promote 1.2.3 early` checks GitHub's build against your own copy, signs it and offers it to Early sites.
4. A day later, `bin/promote 1.2.3 stable` does the same for everyone else. `--now` skips the wait for an urgent fix.

To stop a bad release spreading, promote the previous version to Early, then to Stable with `--now`. Sites that already updated need a new, higher version.

`bin/keygen <file>` makes a signing key. The public half goes in `src/Updates/Keys.php`. The secret half never goes on GitHub.

## Adding a feature

Add a class to `src/Features/`, describe it with `#[Feature]`, mark its methods with `#[Hook]`, and list it in `Features::CLASSES`. Its checkbox then appears on the screen named by `page`, in a row shared by everything in the same `group`. New features default to off, so an update never changes how a site behaves. Give the attribute `replaces: 'folder/file.php'` and the feature switches itself on where that plugin is active, then deactivates it. Give the attribute `input: 'Label'` for a text box under the checkbox; read it with `Features::find( 'key' )->value()`.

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

## Development

```bash
composer install
composer test
```

## Support tab

Settings > Tomorrow® > Support emails `support@tomorrowstudio.co.nz` about a problem. It is sent as the site's admin address with replies going to whoever wrote it, and carries their steps, the page, up to five screenshots, their browser, and (unless unticked) site details and the end of the error log. `src/Support` builds the email; `src/Admin/SupportForm.php` handles the form.

## Packages for themes

`lib/` holds Timber, phpdotenv, opening-hours, svg-sanitize and the `Tomorrow\` bootstrap classes. They load unless the active theme's `composer.json` asks for Timber or the bootstrap package and its `vendor` has them, along with the theme's `inc/` folder as `Tomorrow\`. A class in `inc/` wins over a bootstrap class of the same name.

A theme that relies on this starts with:

```php
if ( ! class_exists( Bootstrap::class ) ) {
	add_action( 'template_redirect', fn () => wp_die( 'This site needs the Tomorrow® WordPress plugin.', '', [ 'response' => 503 ] ) );

	return;
}

( new Site );
```

`bin/migrate-theme <theme folder>` makes that change. It keeps a copy of what it replaces, and leaves packages the plugin does not have in the theme's `composer.json`. Those themes load their own `vendor` after the check above. Try `--dry-run` first.

To update the packages, run `composer update -d lib --no-dev` and commit `lib`. CI fails if `lib/vendor` is not what `lib/composer.lock` installs.
