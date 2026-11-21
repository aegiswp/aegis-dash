# Aegis Admin Design System

The design system for every Aegis admin screen: Aegis Dash, Aegis Pro, and the Ads, Audio, Docs, Forms and Video plugins. It is separate from the theme's design system (`wp-content/themes/aegis/DESIGN.md`), which covers the front end.

| Surface | System | Source of truth |
|---------|--------|-----------------|
| Front end: templates, patterns, block output | Theme tokens (`--wp--preset--*`, `--wp--custom--*`) | Theme `theme.json` |
| Admin screens under the Aegis menu | Admin tokens (`--aegis-*`, `--aegis-ui-*`) and the `aegis-ui-*` components | `assets/admin/src/css/admin-shell.css`, `admin-ui.css` |
| Block editor controls (inspector panels, toolbars, placeholders) | WordPress components and their variables (`--wp-admin-theme-color`, `--wp-components-*`) | WordPress |

Admin tokens follow the WordPress admin colours, so screens match wp-admin and the user's admin colour scheme. They do not use the theme palette.

---

## Loading

| Handle | File | Provides |
|--------|------|----------|
| `aegis-admin-shell` | `assets/admin/src/css/admin-shell.css` | Tokens, page wrapper, top bar |
| `aegis-admin-ui` | `assets/admin/src/css/admin-ui.css`, `assets/admin/src/js/admin-ui.js` | App frame and components |

Tokens are scoped to `body.aegis-plugin-admin` and `.aegis-admin-page`. Add-ons list `aegis-admin-ui` as a dependency of their own admin stylesheet and keep only their own content styles there.

---

## Colour

Each token maps to a WordPress Design System variable (`--wpds-*`) with a fixed fallback.

### Accent

| Token | Fallback | Use |
|-------|----------|-----|
| `--aegis-accent` | `--wp-admin-theme-color`, `#3858e9` | Primary actions, active states |
| `--aegis-accent-hover` | `--wp-admin-theme-color-darker-10`, `#2c4bdb` | Hover and pressed |
| `--aegis-accent-soft` | `#ecf0fa` | Tinted backgrounds |
| `--aegis-accent-dim-10` | `#ecf0fa` | Selected rows |
| `--aegis-accent-dim-20` | `#e6eaf4` | Pressed tinted backgrounds |
| `--aegis-accent-ring` | `--wp-admin-theme-color`, `#3858e9` | Focus ring |
| `--aegis-on-accent` | `#fff` | Text and icons on accent |

### Text, borders and surfaces

| Token | Fallback | Use |
|-------|----------|-----|
| `--aegis-text` | `#1e1e1e` | Body text |
| `--aegis-text-secondary` | `#5e5e5e` | Descriptions, hints |
| `--aegis-text-muted` | `#5e5e5e` | Placeholder and disabled text |
| `--aegis-border` | `#dbdbdb` | Cards, inputs, dividers |
| `--aegis-border-subtle` | `#f0f0f0` | Row separators |
| `--aegis-surface` | `#fff` | Cards, panels |
| `--aegis-page` | `#fcfcfc` | Page background |
| `--aegis-surface-muted` | `#f4f4f4` | Toolbars, inset areas |

`--aegis-text-secondary` is darker than the WordPress weak-neutral colour (`#707070`) on purpose: that colour falls below 4.5:1 contrast on grey and tinted panels.

### Status

| State | Background | Text | Border |
|-------|-----------|------|--------|
| Success | `--aegis-success-bg` `#c6f7cd` | `--aegis-success-text` `#002900` | `--aegis-success-border` `#94d29e` |
| Error | `--aegis-error-bg` `#f6e6e3` | `--aegis-error-text` `#470000` | `--aegis-error-border` `#dab1aa` |
| Warning | `--aegis-warning-bg` `#fde6be` | `--aegis-warning-text` `#2e1900` | `--aegis-warning-border` `#e1bc7c` |
| Info | `--aegis-info-bg` `#deebfa` | `--aegis-info-text` `#001b4f` | `--aegis-info-border` `#006bd7` |

---

## Spacing

Fixed pixel values that mirror the first six steps of the theme spacing scale.

| Token | Value | Theme equivalent |
|-------|-------|------------------|
| `--aegis-ui-space-1` | `4px` | `xxxs` |
| `--aegis-ui-space-2` | `8px` | `xxs` |
| `--aegis-ui-space-3` | `12px` | `2xs` |
| `--aegis-ui-space-4` | `16px` | `xs` |
| `--aegis-ui-space-5` | `24px` | `sm` |
| `--aegis-ui-space-6` | `32px` | `md` |

Use these for padding, margin and gap. Don't add in-between values.

---

## Typography

Admin screens use the WordPress admin font stack. Sizes are fixed, not fluid.

| Token | Value | Use |
|-------|-------|-----|
| `--aegis-ui-font-sm` | `12px` | Hints, badges, meta |
| `--aegis-ui-font-base` | `13px` | Body, controls |
| `--aegis-ui-font-md` | `14px` | Emphasised body, tabs |
| `--aegis-ui-font-lg` | `18px` | Section headings |
| `--aegis-ui-font-xl` | `24px` | Stat values, page headings |

---

## Radius

| Token | Value | Use |
|-------|-------|-----|
| `--aegis-ui-radius-control` | `2px` | Inputs, buttons |
| `--aegis-ui-radius-tile` | `6px` | Tiles, menu items |
| `--aegis-ui-radius-card` | `8px` | Cards, the app frame |

`--aegis-radius-sm` (4px), `--aegis-radius-md` (8px) and `--aegis-radius-lg` (12px) are the older shell radii. Use the `--aegis-ui-radius-*` tokens in new code.

---

## Shadow

| Token | Value | Use |
|-------|-------|-----|
| `--aegis-ui-shadow-card` | `0 1px 2px rgba(107, 114, 128, 0.12)` | Cards, the app frame |
| `--aegis-ui-shadow-float` | `0 4px 16px rgba(107, 114, 128, 0.18)` | Menus, toasts, popovers |

`--aegis-shadow-xs` and `--aegis-shadow-sm` are the older shell shadows. Use the `--aegis-ui-shadow-*` tokens in new code.

---

## Components

Every admin screen is built from the same parts, defined in `admin-ui.css`.

| Group | Classes |
|-------|---------|
| Frame | `aegis-ui-page`, `aegis-ui-frame`, `aegis-ui-toolbar`, `aegis-ui-body`, `aegis-ui-canvas`, `aegis-ui-panel`, `aegis-ui-savebar` |
| Navigation | `aegis-ui-tabs`, `aegis-ui-tab`, `aegis-ui-subnav`, `aegis-ui-menu`, `aegis-ui-steps`, `aegis-ui-step` |
| Layout | `aegis-ui-head`, `aegis-ui-section`, `aegis-ui-sections`, `aegis-ui-grid`, `aegis-ui-stack`, `aegis-ui-split`, `aegis-ui-row`, `aegis-ui-inline`, `aegis-ui-group`, `aegis-ui-nested` |
| Content | `aegis-ui-card`, `aegis-ui-tile`, `aegis-ui-tiles`, `aegis-ui-list`, `aegis-ui-item`, `aegis-ui-table`, `aegis-ui-stat`, `aegis-ui-stats`, `aegis-ui-trend`, `aegis-ui-progress`, `aegis-ui-palette`, `aegis-ui-icon` |
| Forms | `aegis-ui-field`, `aegis-ui-fields`, `aegis-ui-input`, `aegis-ui-check`, `aegis-ui-checks`, `aegis-ui-switch`, `aegis-ui-segmented`, `aegis-ui-setting`, `aegis-ui-unit`, `aegis-ui-hint`, `aegis-ui-filter`, `aegis-ui-filters`, `aegis-ui-scope` |
| Actions and feedback | `aegis-ui-btn`, `aegis-ui-link`, `aegis-ui-notice`, `aegis-ui-toast`, `aegis-ui-status`, `aegis-ui-pill`, `aegis-ui-empty`, `aegis-ui-loading`, `aegis-ui-locked`, `aegis-ui-muted` |

Use an existing component before writing new CSS. If a new one is needed by more than one plugin, add it to `admin-ui.css`, not to the plugin's own stylesheet.

---

## Conventions

- **No raw colour values in admin CSS.** Use an `--aegis-*` token. A hex value is allowed only as the last fallback inside `var()`, or in the token definitions in `admin-shell.css`.
- **No theme tokens in admin CSS.** `--wp--preset--*` is not defined in wp-admin outside the editor.
- **No raw spacing, radius or font-size values** where a token exists.
- **Plugin tokens build on the shared ones.** A plugin may define its own variables (`--aegis-docs-*`, `--aegis-form-*`) but should set them from `--aegis-*` tokens.
- **New tokens go in `admin-shell.css`**, with a `--wpds-*` mapping where one exists, and a row in this file.
- **Block editor controls** use WordPress components and their variables, not these tokens.
- **Front-end block output** follows the theme's design system, including blocks that ship in a plugin.
- **Text contrast** is at least 4.5:1 against the surface it sits on.
