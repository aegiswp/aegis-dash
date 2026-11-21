# Dashboard Overview

The Aegis plugin adds a top-level **Aegis** menu in WordPress admin when the Aegis theme is active (capability: `manage_options`, position 59).

Base URL pattern: `/wp-admin/admin.php?page={slug}`

## Admin Tabs

![The Aegis menu in the WordPress admin sidebar listing Blocks, Modals, Hooks, Code Snippets, Presets, Conditionals, Integrations, Connectors, Performance, Settings, and License, with the Aegis top bar above the screen.](../screenshots/admin-menu.png)

*Every Aegis screen is in the Aegis menu and shares the same top bar.*

The Aegis screens come first. Add-ons follow under an **Add-ons** heading at the end of the menu: **Documentation**, **Advertising**, and **Audio** when those plugins are active, then **License**. The heading is a label, not a link.

| Tab | Menu label | Page slug |
|-----|------------|-----------|
| Dashboard | Dashboard | `aegis-dashboard` |
| Blocks | Blocks | `aegis-blocks` |
| Modals | Modals | `aegis-modals` |
| Hooks | Hooks | `aegis-hook-patterns` |
| Code Snippets | Code Snippets | `aegis-snippets` |
| Presets | Presets | `aegis-visibility-presets` |
| Conditionals | Conditionals | `aegis-settings` |
| Integrations | Integrations | `aegis-integrations` |
| Connectors | Connectors | `aegis-connectors` |
| Performance | Performance | `aegis-performance` |
| Settings | Settings | `aegis-general-settings` |
| License | License | `aegis-license` *(Get Pro screen when Pro is inactive: an **Aegis Pro** card marked **Not installed** with **Open Plugins**, the Pro features, and a donation card, with **Get Aegis Pro** at the top right. Pro replaces it with license activation.)* |

In the admin menu the screens are organised as **Aegis → Plugins → [Plugin]**. After Dashboard, a **Plugins** heading lists **Aegis Dash** (every screen in the table above except Dashboard), **Aegis Pro**, and each installed add-on such as Advertising or Documentation. A plugin with several screens gets a name row with its screens indented below; a plugin with one screen is a single subcategory link.

> [!NOTE]
> The Conditionals tab uses the label "Conditionals" but the page slug is `aegis-settings`.

## Top Bar

Every Aegis screen opens with a full-width top bar that follows your WordPress admin color scheme (since 1.0.2). It shows:

- the Aegis mark and the current screen;
- the plugin version;
- **Get Pro**, a small blue button that opens the License screen, or a **Pro** badge when Aegis Pro is licensed;
- **Settings**, when the screen has its own settings;
- **Documentation**, which opens https://www.atmostfear-entertainment.com/docs/aegis/plugin/aegis-dash/.

The screen description sits in a bar underneath. Add-ons can change the description, the Settings link, and the Documentation link. See [Build an Add-on Screen](../reference/code-snippets.md#build-an-add-on-screen).

## Dashboard Features

The Dashboard is a product home with three tabs: **Overview** (a pulse of your setup, shortcuts into work, and the System and Getting started cards), **Blocks** (every block with one switch each), and **Add-ons** (the add-ons you have installed, with their status and a one-click switch for their features). The Add-ons tab only appears when at least one add-on is installed.

At the top right, **Tools** has **Export** and **Import** for every Aegis setting, the same as on the other Aegis screens, and **Open Site Editor** is the main action. The **Documentation** button in the top bar opens the Dashboard Overview doc.

![The Dashboard Overview tab with stat tiles, shortcuts, and the System and Getting started cards.](../screenshots/dashboard.png)

*The Dashboard Overview tab.*

- Stat tiles: active blocks, conditionals, integrations, hook patterns, and code snippets. Each opens its screen.
- Shortcuts to the Site Editor: **Site Editor**, **Templates**, **Patterns**, and **Global Styles**.
- **System**: the WordPress version (with the newer version when an update is available), PHP, the database (SQLite, MySQL, or MariaDB), the theme, Aegis, and Aegis Pro. **Copy Report** copies these rows as plain text, one `Label: value` line each, for a support request.
- **Getting started**: a checklist. Connecting a plugin, adding a code snippet, and publishing a hook pattern are ticked off when Aegis finds them; **Dismiss** hides it for your user.

### Blocks Tab

![The Dashboard Blocks tab with a card for every block, each with a switch, a Free, Freemium, or Pro label, and a status line.](../screenshots/dashboard-blocks-tab.png)

*Every block in one place.*

Each card has the block's icon, name, a one-line description, a master switch, a status line, and a **Settings** link to that block's own section on **Aegis → Blocks**.

- **Free** blocks have no label. **Freemium** blocks have free features plus extra Pro ones. **Pro** blocks need Aegis Pro; without it their switch is locked and the card says **Needs Aegis Pro**.
- The switch turns every available feature of the block on or off and **saves straight away**. Switching a block off remembers which features were on; switching it on restores them. The first time, it turns on every feature that is available to you.
- The status line counts features that can be on for you, so without Pro it counts only the free ones ("5 of 6 features on" is five free features of six).
- **Search blocks** and the **All**, **On**, **Off**, **Free**, **Freemium**, and **Pro** buttons filter the cards. **Turn All On** and **Turn All Off** switch every block at once; blocks that need Pro are skipped without it.

### Add-ons Tab

![The Dashboard Add-ons tab with a card for each installed add-on: Advertising, Audio, Documentation, Forms, Video, and Aegis Pro. Each active card has a master switch with a count such as 14 of 18 features on, an open button, and Settings.](../screenshots/dashboard-addons-tab.png)

*Add-ons and their status.*

One card for each add-on that is **installed**: **Aegis Ads**, **Aegis Audio**, **Aegis Docs**, **Aegis Forms**, **Aegis Video**, and **Aegis Pro**. An add-on that is not installed is not listed, and with none installed the tab does not appear.

- An **active** add-on shows its status, live numbers, an open button, and **Settings**.
- An add-on that is installed but off shows **Inactive** and is greyed out, with **Open Plugins**.
- The **Aegis Pro** card shows the Aegis logo and the license status (the full Pro feature list lives on **License**). Pro installed but not active shows **Inactive**.

### Switch an Add-on's Features On or Off

An active add-on's card has a **switch** and a count such as **18 of 18 features on**. The switch turns every feature of that add-on on or off in one click and saves straight away. The count follows what you have: Pro features count only while the Aegis Pro license is active, because they cannot run without it.

| Card | What the switch turns on or off |
|------|---------------------------------|
| **Aegis Pro** | The Pro features that live in Aegis Dash (the Pro toggles on **Aegis → Blocks** and **Aegis → Performance**). Turning them on needs an active license |
| **Aegis Video** | The player, styles, theater mode, shortcuts, schema, and the Pro video features |
| **Aegis Audio** | The audio player features, including the Pro ones with a license |
| **Aegis Ads** | Ad label, lazy load, placeholders, sponsored labels, tracking, and the Pro ones (ad refresh, ad-block recovery, click-fraud protection) with a license |
| **Aegis Docs** | The Doc Set features such as search, table of contents, feedback, breadcrumbs, and link scan |
| **Aegis Forms** | Spam protection: the honeypot and Akismet |

Some options are never switched on in bulk because each needs a deliberate choice: **Store IP address** in Aegis Forms (personal data), and **Ask AI** and the **llms.txt site root file** in Aegis Docs. Set those on the add-on's own screen.

Add-ons use one license, entered once in Aegis Pro. See [[license]].

## Loading

Aegis screens load like any other WordPress admin screen, such as **Pages**: each link is a normal page load, and the browser shows its usual progress. After an import, reset, or purge, the screen reloads.

Each screen loads only its own styles and scripts. The add-on screens (**Documentation**, **Advertising**, **Audio**) and **Video Analytics** print the data they start with into the page, so they draw as soon as the page arrives instead of showing a loading message while they ask for it. Changing a view afterwards (another Doc Set, another date range) still asks the server.

Spacing and sizes follow the WordPress admin: the page margin, 32px buttons and fields, 20px between boxes, and the admin's secondary text color. Buttons are WordPress's own buttons, so their corners and colors follow the admin; every button on an Aegis screen, including **Save Settings**, uses the same 32px size (24px for small ones). Segmented controls, filter chips, and pickers use the same 2px corners.

On plugin activation, a welcome redirect sends you to **Aegis → Dashboard** (`?aegis_welcome=1` transient).

## Settings Screens

**Blocks**, **Conditionals**, **Integrations**, **Connectors**, **Performance**, and **Settings** share one layout:

- **Search settings** at the top left filters the settings in the open section.
- **Tools** at the top right holds **Export**, **Import**, and **Reset Defaults**.
- The sections are listed on the left. On narrow screens the list becomes one row you can scroll sideways.
- Each section has a heading with **Enable All** and **Disable All** where they apply, then its settings in one card of rows.
- On **Integrations** and **Blocks → Map**, each plugin or map provider has its own card with its name at the top.
- **Search settings** looks through every section. Sections with matches show together, and the section list marks them; clearing the search goes back to the section you had open.
- **Save Settings** is at the end of the section, like **Save Changes** on the WordPress settings screens.

## Export / Import / Reset

On those six screens, **Export**, **Import**, and **Reset Defaults** are under **Tools**. **Code Snippets** has its own **Export Snippets** and **Import Snippets** under **Tools** on the snippets list, which move snippets and their code. See [[general-settings]] for export scope. **Connectors** reset only clears Connectors-owned toggles/credentials and analytics (not the full Integrations dashboard). Performance reset only clears Performance keys; Blocks reset leaves them unchanged. **Hooks** and **Modals** also have **Export** and **Import** under **Tools**; those move every Aegis setting, not the hook patterns or modals themselves. **Presets** has no export.

![The Tools menu open above an Aegis settings screen, showing Export, Import, and Reset defaults.](../screenshots/export-import-toolbar.png)

*Export, Import, and Reset defaults are under Tools on each settings screen.*

## Modals Tab

Lists `aegis/modal` blocks on the site and creates draft pages from starters. Feature toggles remain at **Aegis → Blocks → Modal**. See [[modals]].

## Hooks Tab

Lists `aegis_hook_pattern` posts (Pro) with enable/disable, edit, delete, click-to-copy hook names, and whether each pattern is **Always** or **Conditional**. Condition types are configured at **Aegis → Conditionals**. See [Hook Patterns](../features/hook-patterns.md).

## Presets Tab

Lists saved visibility rule sets (Pro) with **Add New**, search, edit, and delete. Condition types are configured at **Aegis → Conditionals**. See [Visibility Presets](../features/visibility-presets.md).

## Blocks Tab Sections

The Blocks tab groups feature toggles by block. Site-wide performance toggles are at **Aegis → Performance** — see [Performance](../features/performance.md).

![Aegis → Blocks with a section for each block (Accordion, Code, Countdown, Map, Modal, Slider, and more) in the left list, and the open section's feature toggles.](../screenshots/blocks-sections.png)

*Aegis → Blocks groups feature toggles by block.*

| Section | Purpose |
|---------|---------|
| **Query Loop** | Query shape, layout, AJAX, and WooCommerce sub-features |
| **Slider** | Includes **Lazy Loading** (Splide, Pro) |

See [Performance](../features/performance.md) and [Query Performance (Pro)](../../../aegis-pro/docs/features/query-performance.md).

## Next Steps

- [[custom-blocks]] — Blocks tab
- [Performance](../features/performance.md) — Site-wide and query gating
- [[integrations-dashboard]] — Integrations tab
- [[connectors]] — Connectors tab
- [[code-snippets]] — Snippets tab
- [License (Pro)](../../../aegis-pro/docs/features/license.md)
