# GitHub Actions — Aegis Plugin

| Workflow | File | Purpose |
|----------|------|---------|
| CI | `workflows/ci.yml` | `npm ci`, `npm run build`, `npm run lint`, Composer install, PHPCS, required-file checks |
| Spelling | `workflows/spelling.yml` | Typos via `.typos.toml` |
| Stale | `workflows/stale.yml` | Auto-close inactive issues/PRs |
| Release | `workflows/release.yml` | Tag `v*` → build assets, package zip with `.distignore`, draft GitHub Release |

## Release packaging

- **Included:** `aegis-dash.php`, `uninstall.php`, `src/`, `config/`, `patterns/`, `templates/`, `languages/`, `public/`, compiled block/admin/editor assets
- **Excluded:** `.github/`, `docs/`, Node/Composer manifests, `vendor/`, the video editor TypeScript/SCSS sources and admin webpack entry, tests/tools — see root `.distignore`. `assets/admin/src/css/` and `assets/admin/src/js/` ship because the admin screens load them directly.
- **Parity:** `.gitattributes` `export-ignore` mirrors `.distignore` for `git archive`

Local dry-run:

```bash
rsync -am ./ /tmp/aegis-dist/ --exclude-from='.distignore'
```
