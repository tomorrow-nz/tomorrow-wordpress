---
name: timber-migration
description: >-
  Upgrades a WordPress theme from Timber 1 to Timber 2 so it can run on the
  Timber the Tomorrow® WordPress plugin carries: finds the removed getters and
  constructors in Twig and PHP, swaps them, adds the plugin check to
  functions.php, and tests. Activates when the user says "/timber-migration",
  "upgrade to Timber 2", "migrate from Timber 1", "get this theme off
  timber-library", or when the wordpress:plugin-rollout skill finds a Timber 1 theme.
---

# Upgrading a theme from Timber 1 to Timber 2

For a site that still runs Timber 1, usually through the `timber-library` plugin. The Tomorrow® WordPress plugin carries Timber 2, so the theme needs no Composer of its own: once `timber-library` is off, the plugin's Timber 2 loads in its place. Do this locally, with the Tomorrow plugin active and `timber-library` deactivated, before any rollout step on a server.

Moved here from the `wordpress-bootstrap` package, where it assumed Timber 2 came from the theme's `vendor/`. The rollout itself is the `wordpress:plugin-rollout` skill; this is the theme work it asks for first.

## 1. Find what will break

Twig first. A removed getter fails silently: the link renders as `href=""` with no PHP error.

```sh
grep -rn "\.get_link\|\.get_children\|\.get_field\|\.get_thumbnail\|\.get_terms\|\.get_title\|\.get_content\|\.get_path\|\.get_parent\|\.get_image\|\.get_src\|\.get_preview" --include="*.twig" .
grep -rn "TimberPost\|TimberImage\|TimberMenu\|TimberTerm\|TimberUser\|Timber::get_context\|Timber::get_pagination\|new Timber\\\\Post\|new Timber\\\\Image\|new Timber\\\\PostQuery" --include="*.php" .
grep -rn "get_field" --include="*.php" .
```

Check partials too: mobile menus, footer navigation and overlays are the ones that get missed.

## 2. PHP

| Timber 1 | Timber 2 |
|---|---|
| `new TimberPost()`, `new Timber\Post()` | `Timber::get_post()` |
| `new TimberPost( $id )` | `Timber::get_post( $id )` |
| `new Timber\PostQuery( $args )` | `Timber::get_posts( $args )` |
| `Timber::get_context()` | `Timber::context()` |
| `new TimberImage( $id )`, `new Timber\Image( $id )` | `Timber::get_image( $id )` |
| `new TimberTerm( $id )`, `new Timber\Term( $id )` | `Timber::get_term( $id )` |
| `new TimberUser( $id )`, `new Timber\User( $id )` | `Timber::get_user( $id )` |
| `new TimberMenu( 'name' )`, `new Timber\Menu( 'name' )` | `Timber::get_menu( 'name' )` |
| `Timber::get_pagination()` | `$posts->pagination()` on the collection |

```php
$context               = Timber::context();
$context['posts']      = Timber::get_posts( $args );
$context['pagination'] = $context['posts']->pagination();
```

**ACF fields.** Timber 1 turned the posts and images inside `get_field()` results into Timber objects. Timber 2 does not, so `post.thumbnail.src` and `post.link` on a relationship, post object or flexible content sub-field render empty. Ask for the conversion:

```php
$sections = $post->meta( 'sections', [ 'transform_value' => true ] );
```

## 3. Twig

| Timber 1 | Timber 2 |
|---|---|
| `item.get_link` | `item.link` |
| `item.get_children` | `item.children` |
| `menu.get_items` | `menu.items` (`get_items` still works) |
| `post.get_field( 'name' )` | `post.meta( 'name' )` |
| `post.get_thumbnail()` | `post.thumbnail` |
| `post.get_terms()` | `post.terms()` |
| `post.get_title()`, `post.get_content()` | `post.title`, `post.content` |
| `post.get_preview()` | `post.excerpt()` |
| `image.get_src()` | `image.src` |

`post.link`, `post.title`, `post.content` and `image.src` work in both versions.

## 4. functions.php

A theme that ran on `timber-library` has no `composer.json`, so `bin/migrate-theme` refuses it. Add the check by hand, at the top of `functions.php`, before anything uses Timber:

```php
if ( ! class_exists( 'Timber\Timber' ) ) {
    add_action( 'template_redirect', fn () => wp_die( 'This site needs the Tomorrow® WordPress plugin.', '', [ 'response' => 503 ] ) );

    return;
}

Timber\Timber::init();
```

Timber 2 does nothing until `Timber::init()` is called. A theme moved to the bootstrap pattern (the `wordpress:bootstrap-migration` skill) checks for `Tomorrow\Bootstrap` instead and does not call `init()` itself: the bootstrap does.

Moving to the bootstrap pattern at the same time is optional. It is a bigger change to the theme's PHP; the Timber 2 upgrade alone is enough for the plugin.

## 5. Test locally

With `timber-library` deactivated and the Tomorrow plugin active:

1. Every page template, and a missing page.
2. Navigation: every menu, including children, mobile and footer. Look for `href=""` in the page source.
3. Archive pagination.
4. Each flexible content section that shows related posts or images.
5. Forms, search, and any custom Twig filter or function.

```sh
curl -s http://<site>.test/ | grep -c 'href=""'
```

## 6. On the servers

`timber-library` stays active until the moment the Timber 2 theme is pulled: see "Timber 1 swap" in the `wordpress:plugin-rollout` skill. Delete the `timber-library` folder only once the person is happy with the site.

## When something is wrong

| Symptom | Cause | Fix |
|---|---|---|
| Menu links render `href=""` | `item.get_link` | `item.link` |
| Sub-menus missing | `item.get_children` | `item.children` |
| Posts not loading | `new Timber\PostQuery()` | `Timber::get_posts( $args )` |
| Pagination missing | `Timber::get_pagination()` | `$posts->pagination()` |
| "Class TimberPost not found" | Timber 1 class alias | `Timber::get_post()` |
| Images or related links empty inside ACF sections | `get_field()` returns raw `WP_Post` | `$post->meta( 'field', [ 'transform_value' => true ] )` |
| Blank pages, no Timber output | `Timber::init()` never called | Section 4 |

Reference: [Timber 2.0 upgrade guide](https://timber.github.io/docs/v2/upgrade-guides/2.0/).
