# Aegis Plugin Build

Map, Modal, the admin dashboard, and the Aegis block set. The plugin requires the Aegis theme.

## Requirements

- Node 22.13 or later and npm 10 or later (`.nvmrc`: 22)
- PHP 8.1 or later and Composer 2 (PHPCS only)

## Commands

```bash
cd wp-content/plugins/aegis-dash
npm ci
composer install          # PHPCS / WPCS (dev only; not shipped in release zips)
npm run build             # Admin app
npm run build:admin       # assets/admin/build
npm run lint              # ESLint (admin sources) and package.json lint
composer lint             # PHPCS
npm run translate         # languages/aegis-dash.pot (requires `wp` on PATH)
npm run translate:studio  # languages/aegis-dash.pot (WordPress Studio)
```

Development watch:

```bash
npm run start:admin
```

Map and Modal block assets (`src/Blocks/map/` and `src/Blocks/modal/`: `index.js`, `view.js`, `style.css`) are hand-maintained and not part of the build. Edit them directly.

Compiled assets are committed so the plugin works on sites where Node isn't available. Run `npm run build` after changing admin sources.

Release packaging uses `.distignore` (and matching `.gitattributes` `export-ignore`). The runtime loads classes through `src/autoload.php`, so the release zip has no Composer `vendor/`. See `.github/WORKFLOWS.md`.

## Blocks Build

The plugin builds the six TypeScript blocks (countdown, slider, slide, toggle, toggle-content, related-posts) with `npm run build:blocks` (`webpack.blocks.config.js`; output is written next to each `block.json`, then `tools/generate-blocks-manifest.php` refreshes `src/Blocks/blocks-manifest.php`). Map and Modal are hand-maintained and are never rebundled. Until the theme release that removes them, the theme also builds its own copies: see [`themes/aegis/BUILD.md`](https://github.com/aegiswp/aegis/blob/main/BUILD.md).

## Verification

With the Aegis theme and plugin active, confirm the Map and Modal blocks appear in the inserter and the **Aegis** admin menu loads.

With the theme only (plugin deactivated), the theme still registers the six blocks until the theme release that removes them; Map, Modal, and the Aegis dashboard are unavailable. With both active, the plugin registers the six blocks and the theme skips them.

The plugin does not load on other themes.

## Documentation

- [Plugin docs](https://www.atmostfear-entertainment.com/docs/aegis/plugins/dash/overview/)
- [Theme docs](https://www.atmostfear-entertainment.com/docs/aegis/themes/theme/)
- [Pro docs](https://www.atmostfear-entertainment.com/docs/aegis/plugins/pro/)
