# Installation

This page describes how to install and activate the Aegis companion plugin.

## Prerequisites

Ensure your environment meets the [[requirements]]. The **Aegis theme must be installed and active** before you activate the plugin.

## Installation Order

1. Install and activate the **Aegis theme**.
2. Install and activate the **Aegis plugin**.
3. Optionally install **Aegis Pro** for advanced features.

The plugin is a companion to the theme — it will show an admin notice and refuse to load if the Aegis theme is not active.

**WooCommerce shops:** For WooCommerce block patterns (cart, checkout, product grids, store headers), also install **WooCommerce**. Patterns register only when both the plugin and WooCommerce are active. See [Plugin Patterns](../features/plugin-patterns.md).

## Installation Methods

The plugin is distributed through [GitHub releases](https://github.com/aegiswp/plugin/releases), not WordPress.org. Version 1.0.0 is released on October 19, 2026, alongside Aegis theme 1.0.1. Each release has an `aegis.zip` asset that contains the ready-to-install `aegis` plugin folder.

### From the Theme's Companion Notice

When the Aegis theme is active and the plugin is not, the theme shows a notice on **Appearance → Themes**:

1. Click **Install Aegis Plugin**. WordPress downloads `aegis.zip` from the latest GitHub release and installs it.
2. Click **Activate Aegis Plugin**.

If the plugin is already installed but inactive, the notice offers **Activate Aegis Plugin** directly. The notice also links to the releases page as a manual fallback.

### WordPress Admin Upload

1. Download `aegis.zip` from the latest [GitHub release](https://github.com/aegiswp/plugin/releases/latest). Use the `aegis.zip` asset, not GitHub's "Source code" archives, which unpack to a different folder name.
2. Log in to WordPress admin.
3. Navigate to **Plugins → Add New → Upload Plugin**.
4. Choose `aegis.zip` and click **Install Now**.
5. Click **Activate Plugin**.

### Manual Installation

1. Unzip `aegis.zip` and upload the `aegis` folder to `/wp-content/plugins/`.
2. Activate through **Plugins** in WordPress admin.

## Updates

The plugin updates through the normal WordPress update screens (**Dashboard → Updates** and **Plugins**), including automatic updates if you enable them. The `Update URI` header (`https://github.com/aegiswp/plugin`) stops WordPress.org from offering updates for the `aegis` slug, and `Aegis\Plugin\Admin\GitHubUpdater` supplies them instead:

- It checks the latest GitHub release, skipping drafts and prereleases, and caches the result for 6 hours (30 minutes after a failed request). **Check again** on **Dashboard → Updates** skips the cache.
- It offers an update only when the release tag is a newer version and the release has an `aegis.zip` asset.
- **View details** shows the release name, notes, and date.
- The cache is cleared after any update.

The updater loads before the theme check, so the plugin keeps receiving fixes even when the Aegis theme is not active.

To update from a fork or a private mirror, filter the repository (in `owner/name` form):

```php
add_filter( 'aegis_plugin_update_repository', static function (): string {
	return 'my-org/aegis-plugin';
} );
```

## After Activation

All features are **off by default** on a fresh install. Enable only what you need:

1. Open **Aegis → Dashboard** in the admin menu.
2. Enable block features at **Aegis → Blocks**.
3. Enable integrations at **Aegis → Integrations** (forums under **Community → bbPress**; SEO plugins under **SEO**; bylines under **Content → Co-Authors Plus**).
4. Optionally configure conditionals, snippets, analytics, **Aegis → Performance**, and **Aegis → Settings**.

Existing sites keep previously implicit-on features enabled. Uninstall does not delete data unless **Delete data on uninstall** is enabled under **Aegis → Settings**.

## Next Steps

- [[dashboard-overview]] — Admin menu tour
- [Theme Installation](../../../../themes/aegis/docs/getting-started/installation.md)
- [Pro Installation](../../../aegis-pro/docs/getting-started/installation.md)

For contributors: [CONTRIBUTING.md](../../CONTRIBUTING.md) · [Building Assets](../development/building-assets.md) · [.github/WORKFLOWS.md](../../.github/WORKFLOWS.md).
