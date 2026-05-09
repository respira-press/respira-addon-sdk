# Hello Addon (example)

Smallest possible Respira add-on. Registers one MCP tool that returns the site URL.

## What to read

1. `respira-addon.json` — the manifest. Every add-on needs one.
2. `respira-hello-addon.php` — the WP plugin entry. Demonstrates lifecycle wiring + tool registration.

## What to do with this

Copy the directory to your own plugin folder, edit:
- `respira-addon.json` — change the slug, name, version, and license tier.
- `respira-hello-addon.php` — add your own `ToolDescriptor` instances + handler methods.

The SDK runtime ships inside Respira core ≥ v7.1.0, so `\Respira\Sdk\Respira_Addon_Base` etc. are available as soon as your add-on activates alongside core.
