# Stat Callout

Statistics display with large numbers and labels. Supports grid layout for multiple stats.

## Shortcodes

- `[bma_stat_callout]`
- `[bma_stat]`

## Installation

This package is part of the `balefire-components` monorepo. Install via Composer:

```bash
composer require balefireict/component-stat-callout:dev-main
```

## Usage

Place the shortcode inside a WPBakery `[vc_row][vc_column]` structure. The shortcode outputs bare content (no section wrapper) -- the VC row owns background and padding.

## CSS

Component styles are in `src/style.css` and auto-imported by the host theme's Vite build pipeline via the `balefire/component/css_manifest` filter.

## License

MIT
