---
name: section-from-figma
description: >-
  End-to-end workflow for translating a Figma section design into an ACF
  flexible-content layout, syncing it via WP CLI, and scaffolding the matching
  twig file. Activates when the user supplies a Figma URL or node ID for a
  section and asks to implement, build, scaffold, or create it.
argument-hint: "<figma-url-or-node-id>"
---

# Section from Figma

Build a new flex-content section in three steps:

1. **ACF JSON layout** added to `acf-json/group_*.json`
2. **Sync** to the database via `wp acf json sync`
3. **Twig scaffold** at `views/sections/{layout_name}.twig` with conditional rendering

The user iterates on the twig output after scaffolding — don't try to nail the design 100% on the first pass.

## Step 1 — Fetch the design

```
mcp__plugin_figma_figma__get_design_context with the file key + node ID
```

**No URL provided?** Don't guess or ask — use the `figma:figma-use` skill + `use_figma` tool to programmatically search the file. Fast pattern:

```js
// Find the page-level frame, then drill into its children
const page = figma.currentPage.query('FRAME[name*=Vets]').first();
return page.children.map(n => ({ name: n.name, id: n.id, y: Math.round(n.y) }));
```

That avoids the "what's the node id?" round-trip when the user asks for "the X page hero".

Extract from the response:
- **Frame name** → snake_case for `acf_fc_layout` and the twig filename
- **Text fields** → ACF text/textarea/wysiwyg fields
- **Repeating content** (cards, blocks, slides) → ACF repeater
- **Header group** if there's a preheader + heading + optional inline button → ACF group field (so the inline button doesn't conflict with a separate `buttons` repeater elsewhere in the section)
- **Imagery** (icons, photos, illustrations) → ACF image field, `return_format: array`
- **CTA** → ACF link field for single, repeater of links for multiple
- **Variants** (dark mode, borders, alignment) → ACF true_false / select fields

Read the screenshot too — it captures alignment, borders, and visual hierarchy that the code dump misses.

## Step 2 — Inspect existing patterns

Before writing anything, read:

- One or two of the most recent files under `views/sections/` to match section root, container, heading, and component-include conventions
- The project's typography partial (often `src/css/partials/typography.css`) to see which `--text-*` and `--font-*` tokens exist
- The project's theme entry CSS (often `src/css/style.css`) to see colour tokens
- The latest `acf-json/group_*.json` containing flexible-content layouts — match the field-key format and structural conventions exactly
- Any existing `components/buttons.twig`, `components/button.twig`, `components/image.twig`, `components/cards/*.twig` — delegate rather than reinventing
- The Vue/Alpine setup in `src/js/main.js` for accordion / slideover / expanded-items helpers that already exist. **Reuse before inventing** — adding a fresh ref or Pinia store when an existing one fits is noise.
- Any `memory/project_existing_layouts.md` note in the agent's memory listing already-defined `acf_fc_layout` names. **Grep before adding** — easy to accidentally duplicate `hero` or recreate something that already ships.

For ACF field-level mechanics (key naming, repeater `parent_repeater`, wrapper widths, return formats), defer to the `acf-section` skill if available.

## Step 3 — Build the ACF layout

Add a new entry to the sections flexible-content group's `layouts` object:

- **Layout key**: `layout_{12-hex}` matching siblings
- **Field keys**: `field_{12-hex}` matching siblings
- **`required`**: `1` only when the section is meaningless without it (e.g. heading on a heading-only section, items on a card grid). Decorative or supplementary fields → `0`.
- **Header pattern**: when a section has preheader + heading + (sometimes) an inline button, wrap them in a `header` ACF **group** field. Don't put `header` as a flat text field if the section also has a separate `buttons` repeater — the group disambiguates intent.

## Step 4 — Sync ACF

```bash
wp acf json sync
```

**Important:** sync only picks up groups whose JSON `modified` timestamp is newer than the DB. Adding a layout to an existing group does NOT bump it automatically. Bump the group's timestamp before syncing:

```bash
jq --argjson ts $(date +%s) '.modified = $ts' acf-json/group_X.json > /tmp/g.json && mv /tmp/g.json acf-json/group_X.json
wp acf json sync
```

Verify with:

```bash
wp acf json status
```

The user adds the new section to a page in WP admin to see it render.

## Per-section PHP for any data prep

Anything more than a direct field render belongs in a per-section PHP file at `sections/{layout_name}.php`, **not** as `{% set %}` blocks in the twig. This includes:

- **Hydrating relationship IDs into Timber posts** so the view has access to thumbnails, ACF meta, permalinks, etc.
- **Resolving admin-selected enum values to class strings** (e.g. a colour-name select → `bg-x text-y` pair) so the view stays declarative
- **Token replacement** in copy strings (e.g. swapping `{year}` for the current year)
- **Pre-flattening menu/repeater structures** the view needs in a specific shape

```php
<?php
use Timber\Timber;
if ( ! defined( 'ABSPATH' ) ) exit;

// Hydrate a relationship field into Timber posts
if ( ! empty( $section['items'] ) ) {
    $section['items'] = Timber::get_posts( $section['items'] );
}

// Resolve a colour-name select into ready-to-use class strings
$dark_palette = [ 'dark-blue', 'dark-green' ];
$bg = $section['background'] ?? 'creme';
$section['classes'] = sprintf(
    'bg-%s %s',
    $bg,
    in_array( $bg, $dark_palette, true ) ? 'text-creme' : 'text-dark-blue'
);
```

`page.php` is expected to iterate sections by reference, so mutating `$section` here propagates into the twig context. Use `Timber::get_posts()` (never `WP_Query` or `get_posts()` directly) and set relationship `return_format` to `"id"` so you get a plain ID array.

If the project's `page.php` doesn't already iterate by reference, fix that — it's a one-line change (`foreach ( $sections as $i => &$section )`) that unlocks per-section enrichment for every section type.

## Step 5 — Scaffold the twig file

Path: `views/sections/{layout_name}.twig`. Skeleton:

```twig
<section id="{{ section.section_id }}" class="{{ section.padding }} {project bg + text classes}" data-section="{layout-name-kebab}">
    <div class="container">
        {# Required fields render directly. Optional fields wrap in {% if %}. #}
    </div>
</section>
```

### Conditional rendering rules

- `required: 0` ACF field → wrap output in `{% if section.field %}`
- `required: 1` → render directly
- ACF **group** fields always exist as an array even when empty — guard the whole block with `{% if section.group.subfield_a or section.group.subfield_b %}` so empty groups don't render an empty container
- Repeaters: `{% if section.items %}` then `{% for item in section.items %}`

### Heading sizes

Use the project's existing typography tokens. Common pattern: one responsive tier per heading level (e.g. `text-3xl sm:text-5xl` for an H2 sub-section, `text-4xl sm:text-6xl` for an H1 hero). Match what the most-recent section in the project already does — don't introduce new sizes unless the design demands it.

For italic mid-word emphasis on serif headings (common in editorial designs), use `|raw` so the editor can wrap with `<em>`:

```twig
<h2 class="{project H2 classes}">{{ section.header|raw }}</h2>
```

### Body text

Default font + base size should come from a base body rule in the project's typography partial — no need to specify on every paragraph. For textarea fields with manual line breaks, use `|nl2br`:

```twig
<p>{{ section.body|nl2br }}</p>
```

### Buttons

Always delegate to the project's button components. Typical pattern:

```twig
{% include 'components/buttons.twig' with { buttons: section.buttons } %}
```

The `buttons.twig` wrapper picks the variant (solid/outline) per button. For a single button (e.g. a header CTA), use `button.twig` directly:

```twig
{% include 'components/button.twig' with { button: section.button } %}
```

### Images

```twig
{% include 'components/image.twig' with { image: section.image, size: 900, class: 'size-full' } %}
```

`size` = the largest expected display width in px. The component should generate webp + 1x/1.5x srcsets.

For decorative SVGs/illustrations, plain include + `aria-hidden`:

```twig
<div aria-hidden="true">
    {% include 'src/img/your-illustration.svg' with { class: 'size-full' } %}
</div>
```

### Backgrounds

Most sections hardcode their bg via twig classes (e.g. `bg-creme text-dark-blue`) or expose a toggle (`dark_background` true_false ACF field). Only set `section.background_colour` in ACF when the project's `Sections.php` uses it for same-bg padding-collapse behaviour and that's what's wanted.

### Prefer tokens over arbitrary values

Don't sprinkle Figma px values straight into class names — it's noise that makes the codebase hard to refactor. Always check the project's tokens first.

**Typography:** read `src/css/partials/typography.css` and use the existing `text-*` utilities. They bundle font-size *and* line-height. If a `--text-base: 17px` with `--text-base--line-height: 23px` exists, that's `text-base` — never write `text-[17px] leading-[23px]`. To override just the line-height, combine: `text-base leading-[26px]`.

**Spacing:** round to the nearest Tailwind spacing token. 67–68px → `p-16` (64px) or `p-17` (68px). Tailwind v4 accepts any integer (or fractional) multiple of the spacing scale — no need to stick to `4 / 6 / 8 / 12`. Match the scale the rest of the project already uses; if existing sections use `px-6 lg:px-12 xl:px-24` for outer gutters, follow that ramp.

**Colours:** any hex that appears more than once should be promoted to a `--color-*` token in the project's theme CSS, then referenced via the Tailwind utility (`bg-x`), not as `bg-[#hex]`. Same for repeated radii — if `rounded-[40px]` is part of the design language, it likely belongs in tokens.

**Use shorthand** when axes match:
- `p-12` over `px-12 py-12` when all four sides match
- `size-6` over `w-6 h-6` (also works for arbitrary values: `size-[20px]` not `w-[20px] h-[20px]`)
- `inset-0` over `top-0 right-0 bottom-0 left-0`; `inset-x-0` / `inset-y-0` for paired axes

The exception is genuinely one-off values the design system doesn't cover — e.g. a 13px button label that no `text-*` token represents. Those can stay arbitrary, but if they recur across multiple sections, push back and add a token.

### Padding

Apply `{{ section.padding }}` (medium default). The project's `Sections.php` typically also exposes `{{ section.small_padding }}` and `{{ section.large_padding }}` — use the larger ones for hero sections, the smaller for tight follow-up sections.

## Step 6 — Verify

After populating the section on a page (admin or `wp eval` with `update_field`), curl the page and check the rendered markup:

```bash
curl -s -L http://site.test/ -o /tmp/check.html
awk '/data-section="layout-name"/,/<\/section>/' /tmp/check.html
```

Catches things you'd otherwise have to spot manually: literal `<br>` from double-encoded fields, stray `target="_self"` on every link, missing fallbacks when content is empty, conditional blocks that never fire. Spending 30 seconds on this beats a back-and-forth iteration with the user.

## Tricks worth knowing

These are the hard-won bits that would have saved hours on past sections — keep them in mind whenever the matching pattern shows up.

### Swiper inside a grid runs away

Slides keep growing on every render when a swiper is inside a grid column whose track sizing is `1fr` (which is `minmax(auto, 1fr)`). The slides feed back into the column's intrinsic size and bloat the layout.

```html
<!-- WRONG -->
<div class="grid lg:grid-cols-[400px_1fr]">
    <header>…</header>
    <div><swiper>…</swiper></div>
</div>

<!-- CORRECT — minmax(0,1fr) on the track + min-w-0 on the wrapper -->
<div class="grid lg:grid-cols-[minmax(0,400px)_minmax(0,1fr)]">
    <header>…</header>
    <div class="min-w-0"><swiper>…</swiper></div>
</div>
```

### `mask-image` clips the element box; use `clip-path` for asymmetric overflow

`mask-image` makes part of an element transparent, but it implicitly clips paint at the element's bounds — slides extending past the wrapper get cut off, even if `overflow-visible` is set inside.

For the common "let slides bleed off the right but hide them on the left when they pass under a heading column" pattern, use an asymmetric `clip-path`:

```html
<div class="lg:[clip-path:inset(-100px_-100vw_-100px_0)]">
    <swiper class="overflow-visible!">…</swiper>
</div>
```

`inset(top right bottom left)` — `0` clips at that edge, negative values let overflow through. Above: hard clip on the left, free on right.

### `<img>`-tag SVGs ignore `currentColor`

When an SVG icon needs to recolour with the surrounding text (e.g. dark icon on light bg, creme icon on dark bg), an `<img>` tag won't work — the SVG renders in its own context and ignores any inherited CSS colour.

Inline the SVG instead:

```twig
{% if block.icon.subtype == 'svg+xml' %}
    <div class="js-draw-icon h-full [&>svg]:h-full [&>svg]:w-auto">
        {{ function('file_get_contents', function('get_attached_file', block.icon.ID))|raw }}
    </div>
{% else %}
    <img src="{{ block.icon.url }}" alt="…" class="size-full object-contain">
{% endif %}
```

The SVG file itself needs `stroke="currentColor"` / `fill="currentColor"` to actually inherit. One uploaded SVG, both light and dark sections — no separate variant uploads.

### Container queries for content that scales with an image

When labels / captions sit over an image and need to scale with the image's width (not the viewport's), use container queries with `cqw` units and `clamp()` for sane min/max:

```twig
<div class="@container relative">
    <img …>
    <p class="absolute font-serif italic text-[clamp(18px,2.4cqw,32px)]"
       style="left: {{ x }}%; top: {{ y }}%;">
        Caption
    </p>
</div>
```

`cqw` is "1% of the container's width" — at typical Figma design width (~1300px), `2.4cqw ≈ 31px` matches the design intent without going microscopic on mobile or oversized on ultra-wide.

### Reusable lightbox

If the project ships `useLightbox` (Pinia store) + `<lightbox>` component (mounted globally in `base.twig`), DON'T add per-section state. Pass the slide set directly:

```twig
<button @click="lightbox.open({{ section.lightbox_images|json_encode|e('html_attr') }}, {{ loop.index0 }})">
    <img src="{{ image.url|resize(1200) }}" …>
</button>
```

The store handles index sync, swiper navigation, ESC / backdrop close, body-scroll lock, and accessibility. Per-section PHP just flattens the gallery to `[{url, alt}, …]`.

### Two SVG draw-animation modes

If the project has `src/js/animation.js` with `initialiseDrawPaths`, two CSS hooks are typically defined:

- `.js-draw-paths` — *sequenced* draw, used for composed illustrations where each path builds on the last
- `.js-draw-icon` — *parallel* draw, used for compact icons (an icon with 9 small strokes shouldn't take 9× longer than an icon with 1 sweep). Triggered by `IntersectionObserver` so it only animates once the icon scrolls into view.

Use `.js-draw-icon` for inlined SVG icons in flexible-content sections.

### Per-group accordion state

If a section has multiple accordion *groups* (e.g. FAQ groups), namespace each item's id so opening item index 1 in group A doesn't open item index 1 in group B:

```twig
{% set group_id = section.section_id ~ '-group-' ~ loop.index0 %}
{% for item in group.items %}
    {% set item_id = group_id ~ '-item-' ~ loop.index %}
    <summary @click.prevent="setActiveAccordionItem('{{ item_id }}')" …>
{% endfor %}
```

The shared `activeAccordionItem` ref still keeps "only one open at a time" — but the namespaced ids make sure the right one closes when a new one opens.

### IntersectionObserver for sticky-sidebar nav

For sections with a left-side nav that highlights the in-view group:

```twig
<div data-faq-group="{{ group_id }}">…</div>
```

```js
new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) activeFaqGroup.value = entry.target.dataset.faqGroup;
    });
}, { rootMargin: '-20% 0% -65% 0%' });  // bias trigger to upper third of viewport
```

The asymmetric `rootMargin` makes "active" feel right — the active group changes when its heading is comfortably visible, not when it's barely peeking in at the bottom.

## Conventions worth respecting

- **No `aria-labelledby` on `<section>`** unless there's a specific disambiguation need. Generic landmark labels are screen-reader noise; the inner heading already provides nav. Same goes for `aria-label` on a section that has a visible heading — the heading already names it.
- **No `<figure>` for decorative images** — wrap in `<div aria-hidden="true">` instead. Reserve `<figure>` for content-bearing images that may carry a caption.
- **Twig views are declarative** — no `{% set %}` blocks deriving display data, no token replacement, no menu/structure flattening. Push that work into the per-section PHP file. No `{# Column 1 — ... #}` style comments either; use semantic HTML (`<section>`, `<nav>`, `<header>`) and blank lines between blocks.
- **Concise, full variable names** in twig sets — `href`, `label`, `target`, not abbreviations or longwinded camel.
- **Don't invent ACF fields** — only what the design needs. Adding hypothetical fields creates content debt.
- **Don't crawl Figma frames hunting for design tokens** — palette + typography are already in the project's CSS. If you need a token Figma defines but the project doesn't, ask before adding it.

## Output format for the user

When done, summarise in a short table: ACF field → twig usage. Mention any flags/toggles (dark mode, borders, etc.) that the user can enable via the new admin UI. Keep it tight — they'll iterate from there.
