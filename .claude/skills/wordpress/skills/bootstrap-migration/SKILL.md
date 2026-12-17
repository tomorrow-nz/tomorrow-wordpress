---
name: bootstrap-migration
description: >-
  Moves a WordPress/Timber theme onto the Tomorrow\ bootstrap classes the
  Tomorrow® WordPress plugin carries: PascalCase classes in inc/, a Site class
  extending Bootstrap, a minimal functions.php with the plugin check, and no
  Composer in the theme. Activates when the user says "/bootstrap-migration",
  "move this theme to the bootstrap pattern", "refactor this theme onto the
  bootstrap", or asks how a theme should be laid out to use the plugin's
  bootstrap classes.
---

# The bootstrap pattern, without Composer

How a theme is laid out to use the `Tomorrow\` bootstrap classes the Tomorrow® WordPress plugin carries. Optional for a Timber 1 upgrade (the `wordpress:timber-migration` skill is enough for the plugin), and already true of any theme that required `tomorrow/wordpress-bootstrap`.

Moved here from the `wordpress-bootstrap` package. What changed with the plugin: the theme has no `composer.json`, no `vendor/` and no `composer update`. The plugin loads Timber 2 and phpdotenv, and autoloads `Tomorrow\` classes from the theme's `inc/` folder first, then from its own `lib/bootstrap/`.

## What the plugin provides

- `Tomorrow\Bootstrap`: extends `TimberSite`, and starts `AdvancedForms`, `Search` and `Scripts`.
- `Tomorrow\TimberSite`: calls `Timber::init()`, reads templates from `templates/` and `views/`, loads `.env` from one level above the WordPress root, adds the theme supports (title tag, thumbnails, menus, custom logo), the `main_menu`, `secondary_menu` and `footer_menu` context, ACF options as `options`, and the common Twig filters.
- `Tomorrow\Scripts`: enqueues the Vite build from `dist/` (or the dev server when `WP_ENV` is `dev`), and removes the block library, global styles and form styles.
- `Tomorrow\AdvancedForms`, `Tomorrow\Search`, `Tomorrow\Retailer`, and the global `WP_Mail` class.

A class in the theme's `inc/` with the same name as one of these wins. That is deliberate for a theme that needs its own version, and a trap otherwise: do not leave an old `inc/Scripts.php` behind, or it replaces the bootstrap's asset loading.

## Theme layout

```
functions.php
inc/
    Site.php        extends Bootstrap
    Admin.php       one class per concern, PascalCase file names
    Api.php
views/              Twig templates
src/js/main.js      Vite entry
dist/               committed build
```

### functions.php

```php
<?php

namespace Tomorrow;

if ( ! class_exists( 'Tomorrow\Bootstrap' ) ) {
    add_action( 'template_redirect', fn () => wp_die( 'This site needs the Tomorrow® WordPress plugin.', '', [ 'response' => 503 ] ) );

    return;
}

(new Site);
```

`bin/migrate-theme` writes that check for a theme that loaded `vendor/autoload.php`.

### inc/Site.php

```php
<?php

namespace Tomorrow;

use Timber\Timber;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Site extends Bootstrap {

    public function __construct() {
        parent::__construct();

        Admin::init();
        Api::init();
    }

    public function add_to_context( $context ) {
        $context = parent::add_to_context( $context );

        $context['primary_navigation'] = Timber::get_menu( 'Primary Navigation' );

        return $context;
    }
}
```

## Moving an older theme to it

1. Rename `includes/` to `inc/`, and each file to the PascalCase name of its class (`api.php` becomes `Api.php`).
2. Turn each procedural file into a class in the `Tomorrow` namespace with a static `init()` that adds its hooks.
3. Delete the theme's own script loading file. Enqueue anything theme-specific (maps, external widgets) from `Site.php`.
4. The bootstrap's `Scripts` expects the entry at `src/js/main.js` and the build in `dist/`. A theme on webpack or Laravel Mix needs moving to Vite separately, before this.
5. Create `inc/Site.php` and replace `functions.php` as above.
6. Put environment values in `.env` one level above the WordPress root (next to `public/` on the servers).
7. Upgrade the templates to Timber 2: the `wordpress:timber-migration` skill.

Then test as section 5 of the `wordpress:timber-migration` skill describes.
