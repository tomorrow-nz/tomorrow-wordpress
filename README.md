# Tomorrow® WordPress

Site-wide settings for websites built by [Tomorrow Studio](https://tomorrowstudio.co.nz).

## Requirements

PHP 8.4 and WordPress 6.8.

## Features

| Feature | Key | Default |
|---|---|---|
| Disable comments and pingbacks, and hide existing ones. Product reviews are not affected | `disable-comments` | On |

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
```

## Adding a feature

Add a class to `src/Features/`, describe it with `#[Feature]`, mark its methods with `#[Hook]`, and list it in `Features::CLASSES`. The settings page picks it up from there. New features default to off, so an update never changes how a site behaves.

```php
#[Feature(
	key: 'remove-emoji',
	label: 'Remove emoji scripts',
	description: 'What it does, in a sentence the site owner will understand.',
	tab: Tab::Content,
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
