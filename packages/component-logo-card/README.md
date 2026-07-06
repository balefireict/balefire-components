# Logo Card

Partner logo strip with linked logos. Parent grid wraps individual logo card children.

## Shortcodes

- `[bma_logo_card (parent)]`
- `[bma_logo_card_item (child)]`

## Installation

This package is part of the `balefire-components` monorepo. Install via Composer:

```bash
composer require balefireict/component-logo-card:dev-main
```

## Usage

Place the shortcode inside a WPBakery `[vc_row][vc_column]` structure. The shortcode outputs bare content (no section wrapper) -- the VC row owns background and padding.

## CSS

Component styles are in `src/style.css` and auto-imported by the host theme's Vite build pipeline via the `balefire/component/css_manifest` filter.

## License

MIT
