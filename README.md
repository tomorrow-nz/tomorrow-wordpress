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

## Development

```bash
composer install
composer test
```
