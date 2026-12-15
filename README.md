# Tomorrow® WordPress

Site-wide settings for websites built by [Tomorrow Studio](https://tomorrowstudio.co.nz).

## Requirements

PHP 8.4 and WordPress 6.8.

## Features

| Feature | Key | Where it is set | Default |
|---|---|---|---|
| Disable comments and pingbacks, and hide existing ones. Product reviews are not affected | `disable-comments` | Settings > Reading | On |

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

1. Set the version in `tomorrow-wordpress.php` and date its entry in `CHANGELOG.md`, then push to `main`.
2. `bin/release 1.2.3` tags it, and GitHub builds the zip. No site installs it yet.
3. `TOMORROW_SIGNING_KEY=<file> bin/promote 1.2.3 early` checks GitHub's build against your own copy, signs it and offers it to Early sites.
4. A day later, `bin/promote 1.2.3 stable` does the same for everyone else. `--now` skips the wait for an urgent fix.

To stop a bad release spreading, promote the previous version to Early, then to Stable with `--now`. Sites that already updated need a new, higher version.

`bin/keygen <file>` makes a signing key. The public half goes in `src/Updates/Keys.php`. The secret half never goes on GitHub.

## Adding a feature

Add a class to `src/Features/`, describe it with `#[Feature]`, mark its methods with `#[Hook]`, and list it in `Features::CLASSES`. Its checkbox then appears on the screen named by `page`. New features default to off, so an update never changes how a site behaves.

```php
#[Feature(
	key: 'remove-emoji',
	label: 'Remove emoji scripts',
	description: 'What it does, in a sentence the site owner will understand.',
	page: Page::Reading,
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
