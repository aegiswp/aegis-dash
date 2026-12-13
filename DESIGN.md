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

## WordPress defaults

Buttons, fields, checkboxes, switches, page titles and save notices use the sizes and colours of the current WordPress admin. Don't restyle `.button` or form fields; the kit only lays them out. `aegis-ui-switch` matches the WordPress form toggle (32 by 16) and `aegis-ui-toast` matches `.notice`. The dark appearance recolours surfaces and fields, and keeps the accent.

Buttons, tabs, headings and labels are in Title Case. Descriptions and sentences are in sentence case.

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
| `--aegis-backdrop` | `rgba(0, 0, 0, 0.45)` | Behind a dialog |

`--aegis-shadow-xs` and `--aegis-shadow-sm` are the older shell shadows. Use the `--aegis-ui-shadow-*` tokens in new code.

---

## Components

Every admin screen is built from the same parts, defined in `admin-ui.css`.

| Group | Classes |
|-------|---------|
| Frame | `aegis-ui-page`, `aegis-ui-frame`, `aegis-ui-toolbar`, `aegis-ui-body`, `aegis-ui-canvas`, `aegis-ui-panel`, `aegis-ui-savebar` |
| Navigation | `aegis-ui-tabs`, `aegis-ui-tab`, `aegis-ui-subnav`, `aegis-ui-menu`, `aegis-ui-picker-toggle`, `aegis-ui-steps`, `aegis-ui-step` |
| Layout | `aegis-ui-head`, `aegis-ui-section`, `aegis-ui-sections`, `aegis-ui-grid`, `aegis-ui-stack`, `aegis-ui-split`, `aegis-ui-row`, `aegis-ui-inline`, `aegis-ui-group`, `aegis-ui-nested` |
| Content | `aegis-ui-card`, `aegis-ui-tile`, `aegis-ui-tiles`, `aegis-ui-list`, `aegis-ui-item`, `aegis-ui-table`, `aegis-ui-table-scroll`, `aegis-ui-stat`, `aegis-ui-stats`, `aegis-ui-trend`, `aegis-ui-progress`, `aegis-ui-palette`, `aegis-ui-icon` |
| Forms | `aegis-ui-field`, `aegis-ui-fields`, `aegis-ui-input`, `aegis-ui-check`, `aegis-ui-checks`, `aegis-ui-switch`, `aegis-ui-segmented`, `aegis-ui-setting`, `aegis-ui-unit`, `aegis-ui-input-group`, `aegis-ui-choices`, `aegis-ui-drop`, `aegis-ui-file`, `aegis-ui-hint`, `aegis-ui-filter`, `aegis-ui-filters`, `aegis-ui-scope` |
| Actions and feedback | `aegis-ui-btn`, `aegis-ui-link`, `aegis-ui-dialog`, `aegis-ui-notice`, `aegis-ui-toast`, `aegis-ui-status`, `aegis-ui-pill`, `aegis-ui-empty`, `aegis-ui-loading`, `aegis-ui-locked`, `aegis-ui-muted` |

| Component | Markup |
|-----------|--------|
| Dialog | `<dialog class="aegis-ui-dialog">` (`--sm` for short ones) with an `-frame` (usually the `<form>`) holding `-head`, `-body` and `-foot`. Open with `showModal()`. Print it inside `.aegis-admin-page`, or on an Aegis screen, so it gets the tokens. |
| Picker | Inside `aegis-ui-menu-wrap`: `aegis-ui-picker-toggle` with `data-ui-menu`, then `aegis-ui-menu aegis-ui-menu--start` with an `aegis-ui-menu-list` of `role="menuitem"` buttons. A picker with a search field opens its menu with its own script, because `data-ui-menu` closes on any click that is not an item. |
| Drop zone | `aegis-ui-drop`; add `is-dragging` and `has-file` from JavaScript. The chosen file goes in `aegis-ui-file` with `-text`. |
| Choice cards | `aegis-ui-choices` of `<label class="aegis-ui-choice"><input type="radio"><span class="aegis-ui-choice-box">`. |
| Prefixed input | `aegis-ui-input-group` with `aegis-ui-input-addon` before or after `aegis-ui-input`. |
| Unknown progress | `aegis-ui-progress is-indeterminate` with an empty `<i>`. |

Use an existing component before writing new CSS. If a new one is needed by more than one plugin, add it to `admin-ui.css`, not to the plugin's own stylesheet.

---

## Workspace shell

The newer layout: a bar across the top (mark, Pro or Free badge, breadcrumbs, links), an icon rail, a section list, a page title and a note. The bar and the icon rail are always dark (`--aegis-chrome-*` in `admin-app.css`, applied to Aegis Ads and Aegis Press too); the section list and the page follow the light or dark switch. It replaces the old top bar, and it is opt-in so that add-ons written for the top bar do not change when Aegis Dash updates.

| Part | Where |
|------|-------|
| Markup and screen registry | `src/Admin/Shell.php` |
| Styles | `assets/admin/src/css/admin-app.css` (handle `aegis-admin-app`, depends on `aegis-admin-ui`) |
| Appearance and section list | `assets/admin/src/js/admin-app.js` |
| Tokens | `admin-shell.css`, under `body.aegis-shell`; an own-frame screen takes them with `.aegis-app-tokens` (and `.is-dark`) on its root |

### Opting a screen in

```php
add_filter( 'aegis_admin_shell_screens', array( $this, 'shell_screens' ) );

public function shell_screens( array $screens ): array {
	$screens['aegis-example'] = array( 'area' => 'plugins' );
	return $screens;
}
```

| Key | Values |
|-----|--------|
| `area` | `home`, `build`, `settings` or `plugins` (default). The rail icon the page sits under. |
| `label` | Name in the section list, for a page without a menu item. |
| `icon` | A 24 by 24 outline path. |
| `frame` | `dash` (default): Aegis Dash draws the shell. `own`: the plugin draws its own rail and breadcrumbs, and Dash adds only the new top bar and `aegis-no-topbar` on `<body>`. |

Nothing else is needed. The title, note and links come from the same `aegis_admin_*` filters as the top bar. Older versions of Aegis Dash ignore the filter, so an updated add-on keeps the top bar there.

Settings rows (`.aegis-ui-fields > .aegis-ui-setting`) have no card around them: the label and description sit on the left, the control beside them, with a 2px dotted rule between rows.

### Compatibility rules

- Every rule in `admin-app.css` hangs on `body.aegis-shell` or `body.aegis-no-topbar`. Do not change what `admin-ui.css` or the top-bar tokens render.
- The `aegis-admin-ui` handle, the `aegis-ui-*` classes and the `--aegis-*` variables stay. Inside the shell the variables take the new values, so kit components follow without markup changes.
- Appearance is shared by every Aegis screen, in `localStorage`: `aegisAdminTheme` (`dark` or `light`) and `aegisAdminNavClosed` (`1` or empty).

### Shell tokens

| Token | Light | Dark | Use |
|-------|-------|------|-----|
| `--aegis-app-bg` | `#fff` | `#161617` | Page |
| `--aegis-app-bg-2` | `#fafafa` | `#1f1f21` | Rail, section list, notes, stat tiles |
| `--aegis-app-line` | `#e4e4e7` | `#303033` | Borders |
| `--aegis-app-muted` | `#6b6b73` | `#a1a1aa` | Secondary text |
| `--aegis-app-hover` | `#f4f4f5` | `#2a2a2d` | Hover and current item |
| `--aegis-app-track` | `#d4d4d8` | `#3f3f46` | Switch track |

`--aegis-text` is `#18181b` (dark `#f4f4f5`), and the accent is the text colour, not the WordPress admin colour. Spacing: rail 62px, section list 230px, page padding 20px 40px 60px (24px sides below 1200px, 16px below 782px). Radius: 8px controls, 10px cards.

---

## Conventions

- **Writing direction.** Use logical properties (`margin-inline-start`, `inset-inline-end`, `text-align: start`). Transforms and offsets set from JavaScript are physical, so they need a `[dir="rtl"]` rule.
- **No raw colour values in admin CSS.** Use an `--aegis-*` token. A hex value is allowed only as the last fallback inside `var()`, or in the token definitions in `admin-shell.css`.
- **No theme tokens in admin CSS.** `--wp--preset--*` is not defined in wp-admin outside the editor.
- **No raw spacing, radius or font-size values** where a token exists.
- **Plugin tokens build on the shared ones.** A plugin may define its own variables (`--aegis-docs-*`, `--aegis-form-*`) but should set them from `--aegis-*` tokens.
- **New tokens go in `admin-shell.css`**, with a `--wpds-*` mapping where one exists, and a row in this file.
- **Block editor controls** use WordPress components and their variables, not these tokens.
- **Front-end block output** follows the theme's design system, including blocks that ship in a plugin.
- **Text contrast** is at least 4.5:1 against the surface it sits on.

## Charts

Use `window.aegisChart.render()` for any figure over time and `window.aegisChart.period()` to choose the dates (`assets/admin/src/js/admin-chart.js`, styles in `admin-chart.css`). Both load with `aegis-admin-ui`. Labelled bars: `aegis-ui-progress aegis-ui-progress--labeled` with `data-label` on the fill.
