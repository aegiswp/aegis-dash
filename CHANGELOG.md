# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]


## [1.2.0] - 2027-01-01

### Added

- **Map:** an optional **Map ID** on **Aegis → Connectors**. With one, Google Maps use advanced markers, which ends Google's deprecation notice for the old marker. Google then styles the map from Cloud Console, so the block's style presets do not apply. Without a Map ID nothing changes. Maps that use Aegis Pro's marker features keep the classic markers for now.
- **Upgrades:** the one-time steps that converted settings saved before 1.1.0 are gone. Sites on 1.1.0 or later are unaffected; update a 1.0.x site to 1.1.0 first.
- **Patterns:** the Author, Book, Journal and Bookshop store pages no longer include sections that do not exist, and the Slider Features pattern uses a built-in WordPress icon, so it shows in the editor without Aegis Pro.

- **Translations:** the plugin no longer loads its own translation files; WordPress.org loads them for hosted plugins.

- **Compatibility:** the admin menu icon is registered only when WordPress provides the icon functions, so the plugin keeps its WordPress 7.0 minimum.


- **Admin shell:** the WordPress menu no longer paints over the left side of the admin bar (logo, site name, updates) on Aegis screens, including when the page is scrolled.


- **Admin shell:** an add-on page can list its own sections in the section list with the `sections` key of `aegis_admin_shell_screens`. Choosing one updates the breadcrumb and the `#section=` address and fires an `aegis:section` event, so the page can switch views without a reload.

- **Map:** Google Maps now loads asynchronously, which removes Google's loading warning from the browser console.
- **Map:** marker popups are readable on dark pages, the editor preview follows the chosen height, and a preview image Google refuses is no longer shown as broken.
- **Modal:** in Safari, pressing Tab now reaches the links and buttons in a modal and focus stays inside it.
- **Accessibility:** keyboard focus stays on the dark mode toggle after switching, and its buttons are named.
- **WordPress 7.2:** the Slider, Slide, Toggle and Toggle Content blocks no longer log a deprecation warning in the editor.
- **Revisions:** restoring a revision now restores the content's conditions.
- **Admin icons:** on WordPress 7.2 the Aegis menu and admin bar items use the registered icon system.

- **Security:** the Map block only loads its interactive script from Google's Maps address.
- **Connectors:** **Remove Keys** deletes the stored Google Maps or BunnyCDN keys.
- **Icons:** admin screens use one set of line icons, including our own line-art marks for integrations, in place of Dashicons and vendor logos.
- **For add-ons:** `aegis_icon()`, `aegis_the_icon()` and the `aegis_icons_registry` filter.
- **For add-ons:** the `aegis-dash-ui` style handle, `aegis_dash_enqueue_ui()` and the `aegis_dash_ui_registered` action.
- **Charts:** a shared area chart with hover figures, Day/Week/Month grouping, a figures table and a period picker (recent days, month, year or two dates), plus labelled progress bars. Add-ons call `window.aegisChart`.
- **Countdown:** text shadow can be set on WordPress 7.2.
- **For add-ons:** screens that draw their own frame (`'frame' => 'own'`) get the workspace colour tokens with `aegis-app-tokens` on their root, plus `is-dark` for dark.
- **For add-ons:** the `aegis-admin-ui` kit gains a dialog, picker, drop zone, file line, choice cards, prefixed input, table scroll and unknown-length progress.
- **Code block:** editor sidebar panels (**Code**, **Code lines**, **Code header and footer**, **Code size and buttons**). Per block: line numbers with a starting number, wrap, syntax highlighting with a language field, language label, tab size, remove padding, copy button text; with Aegis Pro also highlighted and blurred lines (blur can lift on hover), header style and text, file name, footer text and link, maximum height, collapse after N lines with its own labels, download button, and copy button position. A block's own setting wins over the site default. Aegis Pro options show only while Aegis Pro is active.
- **Code block editor = front end.** A Code block that is not selected now shows the exact HTML the front end produces, rendered by the same PHP (the theme's renderer and syntax highlighter) through a new `POST /aegis-dash/v1/code-preview` route (editors only), and styled by the theme's own Code block stylesheets loaded in the editor. Select the block to edit it; the editable version keeps an approximate preview.
- **Code block editable preview:** the editor now shows line numbers (with the starting number), syntax colours, highlighted and blurred lines, the language or file name header, footer text, wrap, tab size, padding, maximum height and the collapse cut-off as you change the settings. The copy and download buttons show as icons, a collapsed block shows a Show more label, and highlight-on-hover and blur-reveal work on hover. Only what the buttons do is front-end only. Syntax colours need a browser with the CSS Custom Highlight API (current Chrome, Edge, Safari and Firefox).
- **Code block buttons:** the copy and download buttons now line up in the header bar (the download button was dropping below it).
- **Code block languages** are listed alphabetically in the toolbar menu and the sidebar, and now include Mermaid and React.
- **Header style** is a visual picker (None, Plain, Dots, Pill) instead of a drop-down, and the language menu lists each language on its own and scrolls.
- **Code block toolbar:** a language button that switches the block between the supported languages (or plain text) and turns syntax highlighting on.
- **Blocks → Code:** a **Syntax Highlighting** site default. Every Code setting, including **Copy Button**, now starts off on a fresh install. Existing sites keep what they saved.
- **Header style → None** now removes the header bar, including header text and file name, when switching from another style. A block with header text or a file name and no style set shows as Plain.

### Changed

- Modals, Hooks, Code Snippets and Presets share one list toolbar: search, **Tools** and an add button. Where a feature needs Aegis Pro, the controls stay in place but disabled, with the same empty-state layout. Add-ons can print it with `UI::list_toolbar()`.
- Meta Pixel, the GTM data layer, Consent Mode v2 and Debug Mode now belong to Aegis Pro. Aegis Dash keeps Google Analytics, Tag Manager, Clarity, Plausible, Fathom and Matomo, and gives add-ons the `aegis_analytics_defaults`, `aegis_analytics_sanitize`, `aegis_analytics_notes`, `aegis_analytics_nav_items`, `aegis_analytics_settings_fields`, `aegis_analytics_has_provider`, `aegis_analytics_load_for_admins`, `aegis_analytics_prefetch_domains`, `aegis_analytics_head_early`, `aegis_analytics_head_scripts` and `aegis_analytics_footer_scripts` hooks. Saved settings stay in the same option.
- the Pro-only settings for Accordion, Counter, Icon, Marquee, Utilities, Countdown, Query Loop, Slider, Toggle, Code, Modal, Map and the Compare block now come from Aegis Pro. Aegis Dash lists only the free ones on **Aegis → Blocks**, and the Compare section appears when Aegis Pro is active. Saved values are kept.
- the Slider no longer contains the Pro code for autoplay, lightbox, lazy loading, fade effect and mousewheel. Aegis Pro now supplies them through the new `aegis_slider_autoplay`, `aegis_slider_lightbox` and `aegis_slider_content` filters and the `aegis-slider-options` and `aegis-slider-mounted` events. Update Aegis Pro and Aegis Dash together. Saved slider settings are kept.
- the Modal no longer contains the Pro code for scroll, exit-intent and timed triggers, show once, auto close and device visibility. Aegis Pro now supplies them through the new `aegis_modal_trigger_type` filter, the `aegis-modal-ready` and cancelable `aegis-modal-before-open` events and the `aegis.modal.triggerTypes` editor filter. Update Aegis Pro and Aegis Dash together. Saved modal settings are kept.
- the Newsletter and Cookie Consent modal patterns and their starters on **Aegis → Modals** now come from Aegis Pro, because they use its triggers. Dash adds the `aegis_modal_starters` filter for them.
- the Code block's editor no longer contains the Pro panels, preview and line highlights (highlighted and blurred lines, header and footer, maximum height, collapse, download, copy position). Aegis Pro now adds them through the `aegis.codeBlock.groups`, `aegis.codeBlock.preview` and `aegis.codeBlock.paint` editor hooks. Saved block attributes and site defaults stay as they were, and the `aegis_code_block_pro_available` filter is gone.
- the Conditionals extras that need Aegis Pro (Cookie, Referral Source, Advanced Location, Post Meta, User Meta, ACF Field, Meta Box Field and the Image Source group) and their evaluation now come from Aegis Pro. Aegis Dash keeps the saved settings, adds the `aegis_conditionals_defaults`, `aegis_conditionals_plugin_keys`, `aegis_conditionals_settings`, `aegis_conditionals_integration_toggles`, `aegis_conditions_render`, `aegis_smart_condition_match` and `aegis_smart_condition_field_enabled` filters and the `aegis_admin_conditionals_visibility_fields`, `aegis_admin_conditionals_user_fields` and `aegis_admin_conditionals_subnav` actions, and no longer locks switches with a Pro badge. Saving the Conditionals screen without Aegis Pro keeps the stored values of those groups.
- the Visibility Presets screen is now printed by Aegis Pro through the new `aegis_admin_visibility_presets_content` action. Without Aegis Pro, **Aegis → Presets** shows a short notice. Saved presets stay in the same option.
- the Cookie, Referral Source, ACF Field, Meta Box Field, Post Meta, User Meta and Advanced Location panels of the Hook pattern conditions editor, and the Page / URL field of Smart Conditions, now come from Aegis Pro. Aegis Dash adds the `window.aegisConditionsEditorExtensions` editor extension point and the `aegis_smart_condition_field_options` filter for them. Saved conditions are unchanged.
- the Query Loop Performance switch on **Performance**, the Co-Authors Plus Social Links, Role Badges and Patterns switches and the pattern control switches on **Integrations** are now printed by Aegis Pro, which also saves the pattern control option. New hooks: `aegis_admin_performance_core_blocks_fields`, `aegis_admin_integration_extras`, `aegis_integrations_saved`, `aegis_integrations_defaults`, `aegis_integrations_extra_parents`, `aegis_blocks_performance_keys`. Saved values are not touched. Aegis Pro must be updated with Dash.
- the list on **Aegis → Hooks** is now printed by Aegis Pro through the new `aegis_admin_hooks_content` action, together with the switch, delete and copy handlers. Without Aegis Pro the screen shows a short notice. Saved hook patterns are not touched.
- block settings that Aegis Pro adds are no longer cached before Aegis Pro has registered them, so saved Pro block settings read as on from the first request.
- the Blocks overview no longer has Freemium and Pro filters or badges, and the dashboard no longer counts Pro features, because Aegis Dash holds no Pro-only block settings any more.
- **Admin icons:** on WordPress 7.2 the Aegis menu and admin bar items use the registered icon system.
- **Layout:** each screen's description now sits in a strip under the top bar, not in a box above the settings.
- **Navigation:** the current screen's sub-tabs are listed under it in the sidebar, with a chevron to fold them.
- **Switches:** on/off switches are larger.
- **Integrations:** each tab shows the integrations you can use first. Those whose plugin is
  not installed or inactive are folded into one list below; search and direct links open it.
- **Connectors:** **Save Settings** now saves the Google Maps and BunnyCDN keys as well, so the
  separate **Save API Settings** button is gone. Add-ons can check the new
  `aegis_connectors_single_save` filter.
- **Spacing:** admin screens have more room around page headers, notices, setting rows, table cells and row actions.
- **Dark appearance:** the active side panel tab and filter use light text, which passes WCAG AA contrast.
- **Phones:** the Aegis header sits below the admin bar instead of behind it, without the empty band above the section list, and the text buttons and chart group buttons are at least 24px to tap.
- **Menus:** the Tools and "More" menus follow the keyboard menu pattern. Opening one moves focus to its first item, Up and Down move between items and wrap, Home and End jump to the first and last, Tab and Escape close it and return focus to the button, and Up or Down on the closed button opens it.
- **New admin layout** on every Aegis Dash screen: a bar across the top with the version, breadcrumbs and links, an icon rail, a section list, a title and note, and a light or dark appearance, matching Aegis Ads and Aegis Press. It replaces the dark top bar.
- **Bar links:** Docs opens the page for the screen you are on; Support opens support tickets with a Pro licence and the community group without; Donate shows only without a Pro licence.
- **Navigation:** the bar shows breadcrumbs and Free or Pro; the section list is light; the bar and side columns stay in view. The page scrolls inside the Aegis panel, so the WordPress menu stays put. The Aegis menu is one flat list, and Block Utilities opens from Blocks → Utilities.
- **Look:** Buttons, fields, switches, page titles and save notices follow the current WordPress admin; labels are in Title Case; the mark in the bar has no tile.
- **For add-ons:** a screen joins the layout through the new `aegis_admin_shell_screens` filter. Add-ons that do not use it keep the top bar and look as before; the `aegis-admin-ui` kit is unchanged.

### Fixed

- **Admin:** the Connectors note no longer mentions BunnyCDN, which Aegis Video provides, and the Dashboard System card names the plugin Aegis Dash.
- **Code Snippets:** **Fullscreen** in the snippet editor now covers the whole screen, including the WordPress menu and admin bar, instead of opening underneath them.
- Icons no longer disappear from the theme when Aegis Dash is active: the Icon block setting is now on by default, matching how the theme behaves without Dash.
- Settings rows that hold only a switch now span the full width, with the switch at the right edge instead of a third of the way across.
- Switches that are off because they need Aegis Pro or another plugin keep their pill shape instead of showing a grey rectangle.
- Settings rows inside a bordered card now keep space on both sides, so fields and switches no longer touch the card border.
- The "Settings saved" message is a standard WordPress admin notice.
- **Support** in the top bar opens the plugin's WordPress.org support forum for sites without Aegis Pro.
- rules added to a hook pattern that had no saved conditions were not saved.
- **Map:** Google Maps now loads asynchronously, which removes Google's loading warning from the browser console.
- **Map:** marker popups are readable on dark pages, the editor preview follows the chosen height, and a preview image Google refuses is no longer shown as broken.
- **Modal:** in Safari, pressing Tab now reaches the links and buttons in a modal and focus stays inside it.
- **Accessibility:** keyboard focus stays on the dark mode toggle after switching, and its buttons are named.
- **WordPress 7.2:** the Slider, Slide, Toggle and Toggle Content blocks no longer log a deprecation warning in the editor.
- **Revisions:** restoring a revision now restores the content's conditions.
- **Accessibility:** form fields keep a focus outline in forced-colours mode, and more transitions respect reduced motion.
- **Settings search** finds matches in every section, not only the one you are on.
- **Funnel Thank You pattern:** the check icon shows again, in the editor as well as on the site.
- **WordPress 7.2:** new Slide blocks no longer use a deprecated paragraph setting, and the admin screens no longer call deprecated jQuery functions.
- **Right-to-left languages:** the shared admin kit's spacing, borders, alignment and switches now mirror.
- Pro-only Blocks settings (such as Code → Collapse, Download and Filename) stayed off on sites with an active Aegis Pro licence: the Pro check ran once, before Aegis Pro had loaded, and the result was cached. It now runs on every read.
- Saving **Aegis → Connectors** no longer switches off the pattern and template options chosen on **Aegis → Integrations**.
- **Analytics:** a Plausible domain is saved again. It was dropped with a PHP warning.

### Removed

- **Local Script Loading** on **Aegis → Connectors**. Google Analytics and Tag Manager now always load from Google, as Google requires. The cached copies and their daily refresh are deleted automatically.

## [1.1.0] - 2026-11-20

### Changed

- Pro-flagged settings follow the Aegis Pro license: `AEGIS_PRO_VERSION` is defined only while a license is activated, so those settings stay locked until then and start off when it is. Aegis Pro owns **Aegis → License** whenever it is installed, and the dashboard System card shows "Installed, not licensed" for an unlicensed Pro.
- **Renamed to Aegis Dash.** The plugin folder is `aegis-dash/`, the main file `aegis-dash.php`, the text domain `aegis-dash`, the GitHub repository `aegiswp/aegis-dash`, and the release asset `aegis-dash.zip`, so the download installs without renaming a folder. Block names, CSS classes, REST routes, option names, and hooks keep their `aegis` names, so saved content, settings, and add-ons are unaffected.
- Upgrading from "Aegis" 1.0.x: install and activate Aegis Dash. It deactivates the old "Aegis" copy, keeps every setting, and stops the old copy's uninstall routine from purging that data when you delete it. The 1.0.x updater looks for `aegis.zip` and cannot deliver this release, so the Aegis theme offers to install it instead.
- Extras marked **Pro** on the moved blocks (Slider autoplay, lazy load, lightbox, thumbnails and the rest; Toggle animations, persistence and nested toggles; Countdown evergreen, animation, auto-restart, expiry actions and urgency) follow the Blocks settings and are off until Aegis Pro enables them. Before this release the theme switched them on when the plugin was missing, so a site that used them through the theme alone sees them turn off once the plugin is active. The one-time migration turns on only the free settings.
- The slider patterns are the theme's versions: no automatic rotation by default, second-level headings (so a page keeps one `h1`), and the theme's spacing tokens.
- Block ownership: this plugin registers the six blocks above; `Registrar.php` no longer says the theme owns them. The release workflow no longer expects `assets/editor/build/video-editor.js`, and checks the compiled blocks and Splide files instead.
- Video moved to the separate **Aegis Video** add-on (**Aegis → Video**), the same way Audio works. **Blocks → Video** now says where the video settings went: **Open Video settings** when Aegis Video is active, **Open Plugins** when it is installed but inactive, or **Get Aegis Video**. Without Aegis Video, Video blocks use the browser player, the video extras are off, and nothing else changes: saved Video blocks stay valid and keep their content. The old `video_*` values stay in `aegis_blocks` so Aegis Video copies them when it is first activated.
- The **BunnyCDN** section on **Aegis → Connectors**, the **Video Sitemap** and **Video Schema** rows under each SEO plugin on **Aegis → Integrations**, and the **Before video block** / **After video block** hook locations are now added by Aegis Video. Their settings are still saved in the same options, so Aegis Pro and existing snippets keep working. Without Aegis Video they are hidden and the BunnyCDN and SEO video keys read as off; **Connectors** then opens on the first remaining connector, also when a link points at `#bunnycdn`.
- The `lint:js` npm script checks `assets/admin/src`, and `npm run lint` passes: the admin scripts were reformatted to the WordPress style, with strict equality checks, typed JSDoc, and renamed variables that hid outer ones. **Copy report** checks for clipboard access before reading the System card.
- Buttons match the WordPress admin on every Aegis screen: kit buttons use WordPress's own button corners, and every `.button` on an Aegis screen (including **Save Settings**, **Activate license**, and **Test Connection**, which were 40px) is 32px, or 24px when small. Segmented controls and filter chips use the same 2px corners instead of 3px and pill shapes.
- Kit text fields and selects are 32px on every screen. WordPress's own field styles had been winning, so many were 40px and stretched the buttons next to them (**Activate license**).
- The save bar no longer floats at the bottom of the window. It sits at the end of the form, like **Save Changes** on the WordPress settings screens, with the button first and the status after it.
- Aegis screens load like other WordPress admin screens: links are normal page loads instead of being fetched through `admin-ajax.php` and swapped into the page, which could look stuck on a slow server. Each screen loads only its own styles and scripts (Blocks no longer loads the Ads, Docs, Audio, Hooks, and Modals files). `window.aegisNavigateAdmin()` and `window.aegisReloadAdmin()` remain as plain navigation and reload.
- The admin UI kit uses the WordPress admin's sizes: 32px buttons and fields (24px small buttons), 2px control corners, 20px canvas padding, 13px setting descriptions, the admin's secondary text color (`#646970`), and the standard page margin (the extra 26px above every Aegis screen is gone).
- The Aegis menu shows **Dashboard** as its first item again, and the add-on screens no longer sit between Modals and Hooks.
- Dashboard shortcuts are the four Site Editor destinations (**Site Editor**, **Templates**, **Patterns**, **Global Styles**) in one row. The **System** card lists WordPress (with the available update), PHP, the database, the theme, Aegis, and Aegis Pro.
- Tested up to WordPress 7.1.4.
- **Blocks**, **Conditionals**, **Integrations**, **Connectors**, **Performance**, and **Settings** use the shared Aegis admin layout. The dark section list and dark section banners are gone: sections are listed on the left in a light list, each section has a plain heading with **Enable All** / **Disable All**, its settings sit in one card of rows, and **Save Settings** stays in view at the bottom. On **Integrations** and **Blocks → Map**, each plugin or map provider has its own card with its name at the top. **Enable All** / **Disable All** read **Enable all** / **Disable all**. **Search settings** is at the top left, and **Export**, **Import**, and **Reset defaults** are under **Tools** at the top right.
- **Code Snippets** uses the shared Aegis admin layout: **Snippets** and **Settings** tabs, **Tools** (**Export snippets**, **Import snippets**) and **Add snippet** at the top right, the **Your snippets** card with type filters, search, tag filter, sort, **Hide inactive**, and **Grouped** / **Table**, rows that end with the status switch, **Edit**, download, and delete, settings as cards of switches with **Save settings** in view at the bottom, and the editor in the same frame with the type tabs, **Enabled**, **Cancel**, and **Create snippet** / **Update snippet** at the top. Snippet status reads **Active**, **Disabled**, or **Paused**.
- **Modals** uses the shared Aegis admin layout: **Search modals** at the top left, **Tools** (**Export**, **Import**) and **Add modal** at the top right, notices for a failed create and for Modal features that are off, an empty state, the **Modals on this site** table with the enable switch, **Edit**, and **Delete** at the end of each row, and the starter chooser as a dialog of tiles. Status labels use colour: **Published** green, **Trigger off** and other post statuses amber, **Disabled** grey. Switching a modal on or off and deleting it now confirm with a message, and say so when they fail.
- **Hooks** uses the shared Aegis admin layout: **Search hook patterns** at the top left, **Tools** (**Export**, **Import**) and **Add hook pattern** at the top right, an empty state, and the **Hook patterns on this site** table with the enable switch, **Edit**, and **Delete** at the end of each row. Status labels use colour: **Published** green, other post statuses amber, **Disabled** grey. Switching a pattern on or off and deleting it now confirm with a message, and say so when they fail.
- **Presets** uses the shared Aegis admin layout: **Search presets** at the top left, **Add preset** at the top right, an empty state, the **Your presets** table, and the preset editor as a card with **Save preset**.
- **License** (shown while Aegis Pro is not installed) uses the shared Aegis admin layout: an **Aegis Pro** card marked **Not installed** with **Open Plugins**, the Pro features as tiles, a donation card, and **Get Aegis Pro** at the top right.
- The **Dashboard** uses the shared Aegis admin layout, with **Overview**, **Add-ons**, **Getting started**, and **System** tabs and an **Open Site Editor** button. Overview shows the stat tiles, a card for each active add-on and for Aegis Pro, shortcuts, the system versions, and Getting started as a checklist that ticks off what you have already set up.

### Added

- `FrameworkBridge` answers the Aegis theme framework's questions about integrations, block settings and conditional visibility through the new `aegis_framework_companion` filter, so the framework no longer looks for Dash classes by name. No change in behaviour; it needs a theme that includes the `Companion` interface (Aegis 1.1.0 or newer) and is ignored under other themes.
- Countdown, Related Posts, Slider, Slide, Toggle, and Toggle Content blocks, registered by `ThemeBlocksRegistrar`. They used to be Aegis theme blocks. Block names, markup, CSS classes, and the `splide` and `splide-autoscroll` script handles are unchanged, so saved content, Aegis Pro, and compatible add-ons keep working. The registrar skips a block that is already registered, so the theme and plugin can both be active.
- Bundled Splide (`assets/lib/splide/`) for the Slider block, registered once under the same handles the theme used.
- Slider Books pattern and four Related Posts patterns (`aegis/related-posts-cards`, `-grid`, `-list`, `-minimal`). Pattern files now also read the `Keywords` and `Viewport Width` headers.
- Block build tooling for the TypeScript blocks: `npm run build:blocks`, `webpack.blocks.config.js`, `tsconfig.json`, `src/types/`, and `tools/generate-blocks-manifest.php`. Map and Modal remain hand-maintained and are not rebundled.
- One-time migration (`aegis_theme_blocks_v2`): if saved content uses one of the moved blocks, its free settings are turned on, including ones saved as off by earlier versions, so sites that used the blocks through the theme alone keep them after installing the plugin. Blocks that no content uses are left as they are. Earlier settings are copied to `aegis_blocks_premigration`.
- Hooks for add-ons: `aegis_connectors_sections` (sections on **Aegis → Connectors**), `aegis_seo_integration_rows` (extra rows under each SEO plugin on **Aegis → Integrations**), `aegis_integration_locations` (more hook locations for snippets and hook patterns), and `aegis_video_integrations_available`.
- `aegis_video_feature_enabled` filter. `Repository::is_block_enabled()` answers every `video_*` key through it (default off), so the Aegis Video add-on, Aegis Pro, and the theme read the video toggles from one place.
- Deactivation feedback: **Deactivate** on the Plugins screen for Aegis, Aegis Pro, and the Aegis add-ons opens a short dialog with a reason and an optional note. **Send and deactivate** sends the plugin, version, reason, and note to Atmostfear Entertainment, plus the site address and versions or an email address only when those boxes are ticked; **Skip and deactivate** sends nothing. Bulk deactivation and WP-CLI skip it, and a failed send never blocks deactivation. Add-ons register with `aegis_deactivation_feedback_plugins`; `aegis_deactivation_feedback_endpoint` and `aegis_deactivation_feedback_privacy_url` change where answers go and the privacy link.
- **Plugins** heading in the Aegis menu (Aegis → Plugins → [Plugin]). Aegis Dash's own screens, Aegis Pro (License, Block Utilities) and each add-on are listed under it; a plugin with several screens gets a name row with its screens indented. Tabs choose their plugin with `'plugin' => '…'` in the `aegis_admin_tabs` entry, or `'group' => 'add-ons'` for a single-screen plugin; the `aegis_admin_plugin_labels` filter names it. `AdminTabs::plugin()` reports a tab's plugin.
- **Copy report** on the dashboard **System** card copies a full support report: server (web server, PHP limits and extensions, OPcache, HTTPS), WordPress (debug constants, cron, cache, permalinks, uploads), Aegis settings, active, must-use and drop-in plugins. It never includes passwords, license keys or API keys. Add-ons can add a section with the `aegis_system_report_sections` filter.
- Pro-flagged block settings (the toggles marked Pro on **Aegis → Blocks**) read as off and show unchecked while Aegis Pro is not active, then start off for you to turn on. A one-time step turns off any that older versions saved as on without Pro (`aegis_pro_toggles_reset_v1`).
- One-time migration markers now live in a single autoloaded option, `aegis_migrations`, instead of one non-autoloaded option each. That removes about 14 database queries from every page load.
- Shared admin UI kit for Aegis add-on screens: `admin-ui.css` and `admin-ui.js` (handle `aegis-admin-ui`, loaded on every Aegis screen) plus `Aegis\Plugin\Admin\UI` PHP helpers. It provides the app frame (toolbar, tabs, canvas, side panel), stat tiles, cards, pills, notices, empty states, setting rows, switches, a save bar that stays in view, and toasts, all with the `aegis-ui-` prefix. `window.aegisUI.mount()` starts an add-on app once the page has loaded.
- More admin UI kit components: drop-down menus (`aegisUI.menu()`), a "More" tab for tabs that do not fit the toolbar, page heads, side-panel tabs, filter chips, segmented controls, checkbox lists, data tables, progress bars, change-against-last-period labels (`aegisUI.trend()`), and a section nav for settings with many sections. Toasts now stay in the corner of the screen wherever the page is scrolled.
- `aegis_dashboard_addons` filter: add-ons add a card to the Aegis dashboard with a status, one line of live numbers, an open button, and a **Settings** link.
- Search field for the admin UI kit toolbar (`.aegis-ui-scope--search`) and row actions for kit tables (`.aegis-ui-row-actions`).
- Feature tiles in the admin UI kit (`.aegis-ui-tiles` / `.aegis-ui-tile`): an icon, a title, and one line of text, used for the list of what Aegis Pro adds.
- Tabs for admin screens drawn in PHP: a frame with `data-ui-tabs` switches its `data-ui-panel` blocks and keeps the tab in the address (`aegisUI.showTab()`).
- Admin UI kit pieces for settings screens: setting rows with an icon tile and a text, number, or select field (`.aegis-ui-setting-main`, `-icon`, `-text`, `-control`, with `is-disabled` and `is-pro` states), section panels switched by a section list (`.aegis-ui-sections` / `.aegis-ui-section`, `is-active`), group heads inside a card (`.aegis-ui-group-head`), card footers (`.aegis-ui-card-foot`), and a plain column (`.aegis-ui-stack`).
- `--aegis-ui-*` spacing, radius, and type tokens in `admin-shell.css`, based on the Aegis theme's scale.

### Fixed

- **Performance** and other settings screens no longer stay on "Saving..." when the form has a switch without a field name. The WooCommerce **Turn Off WooCommerce Admin** switch is one, so on sites running WooCommerce the Performance page never sent its save request. The save scripts now skip switches that have no name.
- The Wishlist template pattern (TI WooCommerce Wishlist) uses the `[ti_wishlistsview]` shortcode. It used `[ti_wishlisttable]`, which does not exist, so the page printed that text as plain words.
- Commerce pattern registration no longer overwrites `header-default` when a child theme ships `patterns/header/default.php`.
- The section list on Blocks, Conditionals, Integrations, and the other settings screens showed underlined links. The items are plain again, with a focus outline for the keyboard.
- **Code Snippets → Settings → Save settings** turned **Enable Safe Mode** and **Auto Safe Mode on fatal error** off every time, because the save request left them out. Both now save as shown.
- **Search settings** now looks through every section of the screen, shows the sections with matches, and marks them in the section list. Clearing the search goes back to the section you had open.
- **Blocks → Map** and **Connectors → Google Maps** messages after **Save API Settings** or a connection test did not appear. They now show at the bottom right of the screen.
- Messages from the settings scripts (for example **Settings saved.** on Code Snippets, and Export / Import results on Hooks and Modals) did not appear on screens that use the shared admin layout. They now show at the bottom right of the screen.

### Removed

- The BunnyCDN Connectors section (`templates/connectors-bunnycdn-section.php`, `assets/js/bunnycdn-settings.js`) and the video block hook locations moved to Aegis Video.
- The Video block editor script (video type picker, the deprecated `aegis/video` block) and Video schema output (`BlocksVideoSchema`). Both are in Aegis Video now, with the same block attributes and script handle. The `build:editor` and `start:editor` npm scripts went with them.
- `PageLoader` and the `aegis_load_admin_page` AJAX action (in-place screen loading), the `aegis-admin-page-ready` event, and `scripts/verify-admin-spa.php`.
- The old admin classes and the styles behind them. The settings screens now print only the shared kit classes (`aegis-ui-*`), and about 2,700 lines of `admin-settings.css` and `admin-shell.css` are gone: the dark section list and banners, the old toggle cards and switches, the API forms, the old dashboard, License, and stat cards, and the `.aegis-settings-frame` rules that restyled the old classes. `aegis-settings-wrap`, `aegis-settings-section`, `aegis-settings-grid`, `aegis-settings-layout`, `aegis-settings-nav`, `aegis-nav-item`, `aegis-toggle-card`, `aegis-toggle` / `aegis-toggle-slider` (on these screens), `aegis-api-*`, `aegis-plugin-status`, and `aegis-section-header` no longer exist; markup added through `aegis_connectors_nav_items`, `aegis_connectors_*_section`, or `aegis_admin_conditionals_sections` should use the kit classes (see the developer reference). `aegis-settings-form`, `aegis-plugin-stack`, `aegis-bulk-enable` / `aegis-bulk-disable`, and `aegis-search-input` stay as script hooks without styles, and `aegis-pro-badge` stays as the shared **Pro** label.
- A second **Presets** save and delete handler in `admin-settings.js`. When it ran, saving a preset also posted it again as a new preset; Aegis Pro's own Presets script now handles that screen alone.
- `assets/admin/build/` is rebuilt from the current sources (it still held the styles from before the shared layout).
- SVG upload settings. **Aegis → Settings** no longer has the Media section with **SVG Uploads**, **Strip Colors**, **Strip Dimensions**, and **Strip Styles**, because the Aegis theme no longer allows SVG uploads. To use SVG, paste the markup into the **SVG** Image variation. Saved values in `aegis_settings` are ignored. `Repository::is_svg_upload_enabled()` and `General\Settings::is_svg_upload_enabled()` are deprecated and always return `false`.

## [1.0.2] - 2026-10-24

### Added

- `aegis_admin_docs_url` filter for the Documentation link in the Aegis top bar, so an add-on screen can point at its own docs. The default is still https://www.atmostfear-entertainment.com/docs/aegis/.
- WooCommerce bookshop patterns:
  - **Book Buy Box** and **Related Novels** for a single product.
  - Live product grids: **Bookshop Catalog**, **Selected Works**, **Author's Desk**, and **Journal Edition**, plus the **Journal Shop Sidebar**.
  - **Catalog Store Header** and **Bookshop Store Header**, with search, the customer account, and the mini cart.
  - Full pages: **Author Shop**, **Book Product**, **Journal Shop**, **Coastline Essay**, **Bookshop**, **Archival Checkout**, and **Bindery Confirmation**.

### Changed

- The Aegis admin top bar is full-bleed and follows the active WordPress admin color scheme. It shows the Aegis mark, the current screen, the plugin version, **Get Pro** or a **Pro** badge, **Settings**, and **Documentation**. The screen description sits in a bar underneath.

## [1.0.1] - 2026-10-20

### Added

- Extension points for add-ons on the Aegis dashboard:
  - `aegis_general_settings_sections` action on **Aegis → Settings**, so add-ons can add their own settings section to the same form.
  - `aegis_admin_page_description` filter for the description shown under an admin tab's title.
  - `aegis_admin_settings_url` filter for the Settings link in the Aegis top bar on add-on pages.

### Changed

- The **Resources** menu in the Aegis top bar is now a **Documentation** link to the documentation site at https://www.atmostfear-entertainment.com/docs/aegis/.

### Documentation

- Added `docs/aegis-docs.json`, a repository-only manifest for the plugin documentation (sections, order, icons, and screenshot placeholders). It is not included in the plugin zip.

## [1.0.0] - 2026-10-19

- Initial release.
