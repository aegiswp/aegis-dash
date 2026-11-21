# Visibility Presets

**Aegis → Presets** (`admin.php?page=aegis-visibility-presets`) lists saved visibility rule sets for the block editor. Creating and applying those presets requires **Aegis Pro**.

## What You See

![Aegis → Presets with the search field and the Add preset button. Saved presets are listed below.](../screenshots/presets.png)

*Aegis → Presets.*

The screen uses the shared Aegis admin layout:

- **Search presets** at the top left filters the list by name as you type.
- **Add Preset** at the top right opens the editor.
- With no presets yet, the screen shows **No presets yet** with its own **Add Preset** button.
- **Your presets** lists each preset with its **Name**, **Status**, **Last Modified** date, a switch, **Edit**, and **Delete**. **Delete** asks for confirmation first. **Status** is **Active** or **Paused**: the switch pauses a preset, and a paused preset no longer appears in **Apply Preset** in the block editor. Click **Name**, **Status**, or **Last Modified** to sort.
- **Add Preset** and **Edit** open a **New preset** or **Edit preset** card on the same page, with **Name**, **Visibility rules**, **Cancel**, and **Save Preset**. The search field and **Add Preset** are hidden while the card is open.
- Saving, deleting, a missing name, and rules that are not valid JSON each show a notice at the top of the screen, green when it worked and red when it failed.

Without Pro, **Add Preset** links to **Aegis → License** (Get Pro upsell; the free plugin registers this page when Pro is inactive) and a notice at the top explains that presets need Aegis Pro (no in-button Pro badge). Condition types available in presets are toggled at **Aegis → Conditionals** (including **User Status**, **User Role**, **User Capability**, **Specific Users**, and **Schedule**).

Apply a preset from the block editor **Apply Preset** control.

See [Visibility Presets (Pro)](../../../aegis-pro/docs/features/visibility-presets.md).

## Next Steps

- [[conditional-logic]] — Condition type toggles
- [[hook-patterns]] — Hook patterns with their own conditions
- [Pro Visibility Presets](../../../aegis-pro/docs/features/visibility-presets.md)
