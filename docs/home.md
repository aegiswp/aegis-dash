# Aegis Plugin Documentation

Welcome to the documentation for the **Aegis** companion plugin. The plugin requires the [Aegis theme](../../../themes/aegis/docs/home.md) and adds Map and Modal blocks, a unified admin dashboard, integrations, conditionals, code snippets, hook references, and privacy-friendly analytics.

**Canonical sources**

- [Aegis documentation](https://www.atmostfear-entertainment.com/docs/aegis/plugin/aegis-dash/)

## About the Plugin

The Aegis plugin is a **companion** to the Aegis theme. It will not bootstrap without the Aegis theme active — it is not designed for other block themes.

![Aegis → Dashboard in WordPress admin: the Aegis top bar, at-a-glance stats for blocks, conditionals, integrations, hook patterns, and snippets, and shortcut cards below.](screenshots/dashboard.png)

*The Aegis dashboard added by the companion plugin.*

**Block ownership:**

| Layer | Registers |
|-------|-----------|
| **Theme** | None once the removal release ships (it registers the six blocks below only when the plugin has not) |
| **Plugin** | Six custom blocks (countdown, slider, slide, toggle, toggle-content, related-posts), Map (`aegis/map`), Modal (`aegis/modal`), Modal starter patterns (`aegis/modal-*`), admin dashboard, `core/video` editor extensions, **WooCommerce/TI Wishlist patterns** (when dependencies active) |
| **Pro** | Tabs, tab, image-compare; extends `core/video` and `core/query` |

Video is the WordPress **`core/video`** block (enhanced by the theme framework and plugin editor scripts), not a separate `aegis/video` block. The plugin loads only with the Aegis theme or a child theme.

## Documentation Contents

### Getting Started

- [[installation]] — Install and activate the plugin
- [[requirements]] — System requirements

### Admin

- [[dashboard-overview]] — Aegis admin menu and tabs
- [[deactivation-feedback]] — The optional feedback dialog on Deactivate, and what it sends

### Blocks

- [[custom-blocks]] — Map and Modal blocks
- [[map]] — Map block
- [[modal]] — Modal block
- [[marquee]] — Group Marquee variation
- [[newsletter]] — Newsletter block variation
- [[query-loop]] — Query Loop (`core/query`) extensions
- [[block-variations]] — Feature toggles for framework block variations
- [[modals]] — Modals admin tab overview

### Features

- [[integrations-dashboard]] — Third-party plugin toggles
- [[connectors]] — BunnyCDN, Google Maps, and analytics connectors
- [[analytics]] — Analytics providers and privacy settings
- [[conditional-logic]] — Block and page visibility rules
- [[code-snippets]] — CSS, JS, HTML, and PHP snippets
- [[visibility-presets]] — Saved visibility rule sets (Pro)
- [[injection-preview]] — Frontend hook position preview
- [[hook-patterns]] — Hook reference UI (CPT management requires Pro)
- [[seo-schema-delegation]] — SEO plugin schema delegation
- [[general-settings]] — Export, import, and reset
- [[performance]] — Site-wide frontend optimizations and Query Loop Pro gating
- [[woocommerce-checkout]] — Multi-step checkout (integration on + multi-step template)
- [[plugin-patterns]] — Plugin-shipped block patterns

### Development

- [[building-assets]] — Build commands, release packaging (`.distignore`), and `languages/aegis.pot`
- [[file-structure]] — Directory layout
- [[architecture]] — Plugin architecture

### Reference

- [Code Snippets Reference](reference/code-snippets.md) — Copy-paste code examples for developers

### Help

- [[faq]] — Frequently asked questions

---

**Plugin Version:** 1.0.2  
**Requires WordPress:** 7.0 or later  
**Requires PHP:** 8.1 or later  
**Requires Theme:** Aegis theme (required)  
**License:** GPL-2.0-or-later  
**Theme docs:** [Aegis Theme Documentation](../../../themes/aegis/docs/home.md)  
**Pro docs:** [Aegis Pro](../../aegis-pro/docs/home.md)
