=== Aegis Dash ===
Contributors: atmostfearentertainment
Tags: blocks, gutenberg, integrations, woocommerce, seo
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.2.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Custom Gutenberg blocks, integrations dashboard, conditionals, code snippets, and analytics. Requires the Aegis block theme.

== Description ==

Aegis Dash is the dashboard and block toolkit for the [Aegis block theme](https://www.atmostfear-entertainment.com/aegis/). It adds custom blocks, a unified settings dashboard, third-party integrations, display conditionals, code snippets, a hook location catalog, and privacy-friendly analytics.

The plugin requires the Aegis theme. Activate the theme before the plugin.

= Custom blocks =

Enable or disable parent blocks and per-block features from **Aegis → Blocks**:

* Accordion, Counter, Icon, Lightbox, Compare, Map, Marquee, Modal, Newsletter, Query Loop, Related Posts, Slider, SVG, Toggle, and Countdown enhancements (Video enhancements are in the free Aegis Video add-on)
* Schema.org output for FAQ, Event, Local Business, and Video where supported
* Google Maps with OpenStreetMap fallback when no API key is configured

= Integrations dashboard =

Manage third-party plugin compatibility from **Aegis → Integrations**. Each integration can be toggled on or off. Admin notices remind you when a supported plugin is installed but its integration is disabled.

Supported integrations include:

* **E-commerce:** WooCommerce, Easy Digital Downloads, AffiliateWP (dashboard CSS, snippet locations, Pro conditions)
* **LMS:** LearnDash, LifterLMS, Sensei LMS
* **Forms:** Gravity Forms, Ninja Forms, Fluent Forms, Fluent Booking
* **Community:** bbPress (forum styling, Page template wrapper, breadcrumbs, snippet locations)
* **Content:** Co-Authors Plus (multi-author blocks, optional Author Schema)
* **CRM:** FluentCRM (Pro video events), WP Fusion (tags, lists, conditions)
* **SEO:** Rank Math, Yoast SEO, All in One SEO, SEOPress (per-plugin schema delegation and breadcrumb styling; Pro video sitemaps)
* **Developer:** Advanced Custom Fields, Meta Box (field extras, form CSS, bindings), Code Block Pro (theme overlay; no extras), Syntax Highlighting Code Block (theme overlay; no extras)
* **Performance & maps:** Google Maps API settings (browser and server keys) under **Aegis → Connectors**

When an SEO plugin integration is enabled, you can delegate FAQ, Event, Local Business, Video schema, and (with Aegis Pro) video sitemap handling to that plugin instead of the built-in block markup. Each SEO plugin has its own stack description on the Integrations screen.

= Other features =

* **Code Snippets** — Add CSS, JavaScript, HTML, or PHP at theme and integration hook locations (stored in uploads/aegis-snippets/). PHP snippets require an explicit admin opt-in and auto-disable on fatal errors.
* **Conditionals** — Show or hide blocks by user role, capability, device, date, URL, and more
* **Hooks** — Location catalog and instance list for injection points; creating and rendering hook patterns (block CPT) requires **Aegis Pro**
* **Analytics** — Optional, opt-in analytics tags (Google Analytics 4, Google Tag Manager, Plausible, Fathom, Microsoft Clarity, Matomo, Meta Pixel)
* **Modal** — `aegis/modal` block, starter patterns (`aegis/modal-*`), Modals admin tab, and `[aegis_modal id="…"]` shortcode
* **Co-Authors Plus** — Multi-author block rendering when Co-Authors Plus is active. Optional Author Schema extra (off by default) for JSON-LD Person markup.
* **WooCommerce** — Checkout enhancements when WooCommerce is active

= Aegis Pro =

Some integration sub-features (Co-Authors Plus pattern control, BunnyCDN video hosting, advanced query conditions, video sitemap adapters, and additional block features) require the separate **Aegis Pro** plugin. Aegis Pro is not distributed on WordPress.org.

== Installation ==

1. Upload the `aegis` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Open **Aegis** in the admin menu to configure blocks, integrations, conditionals, snippets, and analytics.
4. Activate the Aegis block theme first — the plugin will not load without it.

== Frequently Asked Questions ==

= Do I need the Aegis theme? =

Yes. Aegis Dash requires the Aegis theme and will not bootstrap on other themes.

= Do I need Aegis Pro? =

No. The free plugin includes blocks, integrations toggles, code snippets, conditionals, the Hooks location catalog, analytics, and SEO schema delegation. Pro adds hook pattern CPT rendering, advanced video, query conditions, and pattern control.

= Where do I enter Google Maps or analytics credentials? =

Google Maps keys are configured under **Aegis → Connectors → Google Maps**. Analytics providers are configured under **Aegis → Connectors** (one tab per service). Nothing is sent to third-party services until you save credentials and enable a provider.

== External services ==

This plugin connects to third-party services **only when you turn them on or use the feature**. Every analytics provider is off and has no ID until you enter one. Nothing is sent to Google Maps or OpenStreetMap until a Map block is on a page.

= Google Maps =

* **What:** Geocoding, static maps, and interactive maps in the Map block and editor.
* **When:** When you enter a Google Maps API key and enable the Google Maps integration, or when a map block loads on the frontend.
* **Data sent:** Map coordinates, addresses, and API keys (browser key in frontend scripts; server key used only for server-side geocoding requests).
* **Service:** [Google Maps Platform](https://maps.googleapis.com/) — [Terms](https://cloud.google.com/maps-platform/terms), [Privacy](https://policies.google.com/privacy)

= OpenStreetMap =

* **What:** Map tiles and fallback display when Google Maps is not configured.
* **When:** When the Map block uses OpenStreetMap fallback.
* **Data sent:** Map tile requests (standard browser requests to OpenStreetMap tile servers).
* **Service:** [OpenStreetMap](https://www.openstreetmap.org/) — [Tile usage policy](https://operations.osmfoundation.org/policies/tiles/)

= Analytics providers (optional) =

If you enable analytics under **Aegis → Connectors**, the plugin may load scripts from the provider you choose. Each provider receives data according to its own policy:

* [Google Analytics / Google Tag Manager](https://marketingplatform.google.com/about/analytics/) — [Privacy](https://policies.google.com/privacy)
* [Plausible Analytics](https://plausible.io/) — [Privacy](https://plausible.io/privacy)
* [Fathom Analytics](https://usefathom.com/) — [Privacy](https://usefathom.com/privacy)
* [Microsoft Clarity](https://clarity.microsoft.com/) — [Privacy](https://privacy.microsoft.com/)
* [Matomo](https://matomo.org/) — self-hosted or [Matomo Cloud](https://matomo.org/matomo-cloud/)
* [Meta Pixel](https://www.facebook.com/business/tools/meta-pixel) — [Privacy](https://www.facebook.com/privacy/policy/)

= BunnyCDN Stream =

* **What:** The **Test connection** button on **Aegis → Integrations** asks BunnyCDN whether your API key works. Video upload and streaming calls are handled by the separate Aegis Pro plugin.
* **When:** Only when you save a BunnyCDN API key and press the button.
* **Data sent:** Your BunnyCDN API key, to `api.bunny.net`.
* **Service:** [Bunny.net](https://bunny.net/) — [Terms](https://bunny.net/terms), [Privacy](https://bunny.net/privacy)

= Deactivation feedback =

* **What:** When you deactivate the plugin, a dialog asks why. You can skip it.
* **When:** Only if you pick a reason and press **Send**.
* **Data sent:** The reason, your comment, the plugin name and version. Your site address, WordPress and PHP versions and locale are added only if you tick that box, and your email only if you ask for a reply.
* **Service:** `www.atmostfear-entertainment.com` (this plugin's developer) — [Privacy](https://www.atmostfear-entertainment.com/legal/privacy-policy/)

== Source code ==

The compiled scripts and styles in `assets/*/build` and `src/Blocks` are built from the plugin's source files in the same package with `npm run build`. The full public source is at https://github.com/aegiswp/aegis-dash.

== Third-party libraries ==

* [Splide](https://splidejs.com/) and its Auto Scroll extension, for the Slider block. MIT licence, which is compatible with the GPL. Bundled in `assets/lib/splide`.

== Screenshots ==

1. The Dashboard overview with block counts, shortcuts, system status and getting started steps
2. Blocks: switch features on or off for each block
3. Integrations: connect the other plugins you use
4. Connectors: Google Maps and analytics providers
5. Code Snippets: add PHP, HTML, CSS or JavaScript without editing theme files

== Changelog ==

= 1.2.0 - 2027-01-01 =
* Changed: features that need Aegis Pro (analytics pixels, Pro block settings, Conditionals extras, Visibility Presets, Hook patterns list, Query Loop Performance, Co-Authors Plus extras and pattern control) are now printed by Aegis Pro through new hooks. Saved settings are kept. Update Aegis Pro together with this version.
* Added: a new admin layout on every Aegis Dash screen: a bar across the top with the version, breadcrumbs and links, an icon rail, a section list, a title and note, and a light or dark appearance.
* Added: Code block editor panels and toolbar (line numbers, wrap, syntax highlighting, language label, highlighted and blurred lines, header style, file name, footer, maximum height, collapse, copy and download buttons), with an editor preview that matches the front end. A Syntax Highlighting site default is under Blocks, Code.
* Added: one set of line icons for admin screens, a shared area chart, more components in the admin UI kit, and the aegis-dash-ui style handle for add-ons.
* Added: Remove Keys on Connectors, and a text shadow setting for Countdown on WordPress 7.2.
* Changed: Connectors has one Save Settings button that also saves the Google Maps and BunnyCDN keys. Integrations lists usable integrations first and folds the rest into one list.
* Changed: more room around page headers, notices and setting rows, larger switches, keyboard-friendly menus and bigger tap targets on phones.
* Fixed: Google Maps loads asynchronously, marker popups are readable on dark pages, and the editor preview follows the chosen height.
* Fixed: Tab reaches the buttons in a Modal in Safari, keyboard focus stays on the dark mode toggle, and form fields keep a focus outline in forced-colours mode.
* Fixed: WordPress 7.2 deprecation warnings, restoring a revision now restores its conditions, and settings search finds matches in every section.
* Fixed: Pro-only Blocks settings stayed off with an active Aegis Pro licence, saving Connectors no longer switches off Integrations options, and a Plausible domain is saved again.

= 1.1.0 - 2026-11-20 =
* Added: a framework bridge on the new aegis_framework_companion filter, so the Aegis theme asks Dash for integration, block-setting and conditional-visibility answers instead of looking for Dash classes by name. Behaviour is unchanged; it needs Aegis theme 1.1.0 or newer.
* Changed: the plugin is now called Aegis Dash. The folder is aegis-dash, the text domain is aegis-dash, and the download installs without renaming a folder. Settings, blocks and add-ons are unchanged. Install and activate Aegis Dash to replace the old Aegis plugin; it keeps your settings and deactivates the old copy.
* Added: the Countdown, Related Posts, Slider, Slide, Toggle and Toggle Content blocks are now registered by this plugin. They were part of the Aegis theme. Block names, markup and CSS classes are unchanged, so existing content keeps working.
* Added: the Slider Books pattern and four Related Posts layouts (Cards, Grid, List, Minimal).
* Added: a one-time settings step. If saved content already uses one of these blocks, its settings are turned on the first time the plugin loads. Blocks that no content uses are left as they are. Your earlier block settings are kept in the aegis_blocks_premigration option.
* Changed: extras marked Pro on these blocks stay tied to Aegis Pro. Sites that used them through the theme alone will see them off after installing the plugin.
* Changed: the slider patterns use the theme's versions (no automatic rotation, second-level headings, theme spacing tokens).

= 1.0.2 - 2026-10-24 =
* Added: an aegis_admin_docs_url filter so an add-on screen can point the top-bar Documentation link at its own docs.
* Added: WooCommerce bookshop patterns, including a product buy box, live product grids, store headers, and checkout and order-confirmation pages.
* Changed: the Aegis admin top bar is full-bleed, follows the WordPress admin color scheme, and shows the current screen, the plugin version, and Get Pro or a Pro badge.

= 1.0.1 - 2026-10-20 =
* Changed: the Resources menu in the Aegis top bar is now a Documentation link to https://www.atmostfear-entertainment.com/docs/aegis/.
* Added: extension points for add-ons on the Aegis dashboard (the aegis_general_settings_sections action and the aegis_admin_page_description and aegis_admin_settings_url filters).

= 1.0.0 - 2026-10-19 =
* Initial release.

== Upgrade Notice ==

= 1.2.0 =
New admin layout on every Aegis Dash screen, Code block settings with a matching editor preview, one set of admin icons, and fixes for Maps, Modal, revisions and Pro settings. Add-ons keep working; the old top bar stays for screens that do not join the new layout.

= 1.1.0 =
Aegis is now Aegis Dash and replaces the old Aegis plugin with all settings kept. The Slider, Toggle, Countdown and Related Posts blocks now come from here: update this plugin before the Aegis theme. Pro extras need Aegis Pro.

= 1.0.2 =
Dashboard top bar follows the WordPress admin color scheme and shows the current screen. Adds WooCommerce bookshop patterns.

= 1.0.1 =
Adds dashboard extension points for add-ons. No changes to existing settings.

= 1.0.0 =
Initial release.
