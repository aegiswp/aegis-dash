# SVG Upload

The Aegis plugin stores the SVG upload settings (`svg_upload`, `svg_strip_colors`, `svg_strip_dimensions`, `svg_strip_styles` in the `aegis_settings` option). The upload handling and sanitization itself is done by the Aegis theme framework. SVG upload settings are separate from the **SVG block variation** toggle on **Aegis → Blocks**.

## Configuration

Navigate to **Aegis → Settings** (`admin.php?page=aegis-general-settings`).

| Setting | Default | Description |
|---------|---------|-------------|
| SVG Upload | Disabled | Allow SVG files in the media library. |
| Strip Colors | Disabled | Remove color attributes on upload. |
| Strip Dimensions | Disabled | Remove width/height from SVG root. |
| Strip Styles | Disabled | Remove inline style attributes. |

## Security

Sanitization is done by the theme framework's own `Aegis\Framework\DesignSystem\SvgUpload` class, not by a third-party library. On `wp_handle_upload_prefilter`, `SvgUpload::sanitize_svg()` passes every `.svg` / `.svgz` upload through `SvgUpload::sanitize()`, which:

- Rejects the upload for users without the `upload_files` capability.
- Removes `DOCTYPE` and `ENTITY` declarations, CDATA sections, and comments, and parses with network access disabled (XXE protection).
- Removes `<script>`, animation (`set`, `animate*`), `handler`, and `listener` elements, plus any element that is not on its allow list (including `<foreignObject>`).
- Removes `on*` event handler attributes and any attribute containing `javascript:`, `data:`, or `vbscript:` URLs.
- Keeps `href` / `xlink:href` only for fragment links (`#id`) and image files (relative paths, or `https://` URLs).
- Applies **Strip Colors**, **Strip Dimensions**, and **Strip Styles** when they are enabled. The framework reads these from `aegis_settings`; the `aegis_svg_settings` filter can change them.

The framework allows SVG and SVGZ uploads for any user with `upload_files`. The free plugin does not block uploads when **SVG Upload** is off. That enforcement comes from Aegis Pro (see below).

## SVG Gating (Pro)

When **Aegis Pro** is active, [SVG Gating](../../../aegis-pro/docs/features/svg-gating.md) disables uploads if SVG upload is turned off in Settings.

## SVG Block Variation

The **SVG** block variation is an Image block (`core/image` + `is-style-svg`) for pasted inline SVG. The style is registered once in PHP. Extras are at **Aegis → Blocks → SVG** (Paste Markup, Mask Mode, Onclick, Inline SVG in text, Inline SVG files). Paste markup in **SVG Settings**; there is no Optimize SVG control. Those toggles do not control Media Library SVG uploads, and this is not the WordPress **Icon** block (`core/icon`).

For library icons (Core + Aegis collections), use the Icon block — see [Theme SVG Icons](../../../../themes/aegis/docs/features/svg-icons.md).

## Next Steps

- [SVG Icons](../../../../themes/aegis/docs/features/svg-icons.md) — Theme icon system
- [[general-settings]] — Other general settings
- [SVG Gating (Pro)](../../../aegis-pro/docs/features/svg-gating.md)
