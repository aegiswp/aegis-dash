# Requirements

System requirements for the Aegis companion plugin.

## Production Requirements

| Requirement | Minimum Version |
|-------------|-----------------|
| WordPress | 7.0 or later |
| PHP | 8.1 or later |
| Aegis theme | 1.0.0 or later, installed and active (required) |

The plugin code uses PHP 8.1 syntax (for example, `match` expressions), so it cannot run on older PHP versions. The Aegis theme it depends on also requires WordPress 7.0+ and PHP 8.1+.

### PHP Extensions

- **Required:** `json`
- **Recommended:** `openssl` (used to encrypt stored integration secrets; without it, secrets are stored unencrypted)

## Theme Requirements

The Aegis plugin **requires** the Aegis theme. On any other theme it shows an admin notice and loads nothing except its updater, so it can still receive updates. If the theme is older than 1.0.0, the plugin loads but shows a notice recommending an update.

| Product | Requirement |
|---------|-------------|
| Aegis plugin | **Aegis theme (required)** |
| Aegis theme | WordPress 7.0+, PHP 8.1+ (WordPress 7.1+ for native Icon library registration) |
| Aegis Pro | Aegis theme ≥ 1.0.0 + free Aegis plugin (recommended) |

Install and activate the Aegis theme **before** activating the plugin.

## Development Requirements

| Requirement | Minimum Version |
|-------------|-----------------|
| Node.js | 20 or later |
| npm | 9 or later |
| Composer | 2 or later (if building from source) |

See [Building Assets](../development/building-assets.md) for build commands.

## Browser Support

Admin UI supports modern browsers (Chrome, Firefox, Safari, Edge — last two major versions).

## Next Steps

- [[installation]] — Install the plugin
- [Theme Requirements](../../../../themes/aegis/docs/getting-started/requirements.md)
