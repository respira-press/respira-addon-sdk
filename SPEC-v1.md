# Respira Add-on SDK · v1 Spec

**Status:** Draft (alpha). Locked enough to build first-party Forms add-on; will iterate as partner add-ons surface gaps.

**Audience:** plugin / theme developers writing add-ons that extend Respira.

**Compatibility target:** Respira core v7.1.0+. Backwards compatible with v7.0.x via a thin shim (TBD).

---

## 1. What an add-on is

A WordPress plugin that:

1. Declares itself to Respira via a `respira-addon.json` manifest at the plugin root.
2. Boots through the SDK's `Respira_Addon_Base` abstract class (or a functional equivalent).
3. Registers zero or more MCP tools, REST routes, audit-log scopes, builder integrations, or admin UI panels.
4. Exposes a license / entitlement check that core can call before activating any of the add-on's surfaces.

A standard WordPress plugin without the manifest still installs and activates as usual. The SDK is purely additive — its only effect is making the add-on discoverable + introspectable + license-gated by Respira core.

## 2. Manifest

Every add-on MUST ship a `respira-addon.json` at the plugin root. Minimum shape:

```json
{
  "$schema": "https://respira.press/schema/respira-addon-v1.json",
  "slug": "respira-forms-addon",
  "name": "Respira Forms",
  "description": "Read form submissions from WPForms, Contact Form 7, Gravity Forms, Forminator, and Fluent Forms.",
  "version": "1.0.0",
  "sdk_version": "1.0.0",
  "core_compat": ">=7.1.0",
  "license": {
    "tier": "free",
    "bundled_with": [],
    "purchase_url": null
  },
  "author": {
    "name": "Respira",
    "url": "https://respira.press",
    "email": "support@respira.press"
  },
  "main": "respira-forms-addon.php",
  "tools": "tools.json",
  "homepage": "https://respira.press/addons/forms",
  "changelog_url": "https://github.com/respira-press/respira-forms-addon/blob/main/CHANGELOG.md"
}
```

### Field reference

| Field | Type | Notes |
|---|---|---|
| `slug` | string | Unique. Lowercase, hyphenated. Must match the WP plugin folder name. |
| `version` | string | SemVer. Bumps follow standard SemVer rules. |
| `sdk_version` | string | SDK version this add-on was built against. Core uses this to pick compat shims. |
| `core_compat` | string | Composer-style version range (`^7.1`, `>=7.1.0 <8.0`, etc). |
| `license.tier` | enum | `free` · `paid` · `bundled` · `lifetime`. |
| `license.bundled_with` | string[] | Plan slugs the add-on is bundled into (e.g. `["studio","studio-yearly"]`). Empty when `tier !== "bundled"`. |
| `license.purchase_url` | string | Required when `tier === "paid"`. Used by core to deep-link the user to checkout. |
| `tools` | string | Path to a JSON file declaring the add-on's MCP tools (see §4). |

## 3. Lifecycle hooks

Add-ons subclass `Respira_Addon_Base` and override the hooks they care about.

```php
<?php
use Respira\Sdk\Respira_Addon_Base;

class Respira_Forms_Addon extends Respira_Addon_Base {

    public function manifest(): array {
        return require __DIR__ . '/respira-addon.json.php'; // or read the JSON
    }

    /**
     * Called after the SDK is loaded but before tools are registered.
     * Use for config validation, dependency checks, capability registration.
     */
    public function boot(): void {
        // e.g. assert that at least one supported form plugin is active
        if (!$this->any_form_plugin_active()) {
            $this->disable('No supported form plugin detected.');
            return;
        }
    }

    /**
     * Return the array of ToolDescriptor instances to register with core.
     */
    public function register_tools(): array {
        return [
            new ToolDescriptor(
                'respira_forms_list',
                'List all registered forms across detected plugins.',
                /* schema */ [...],
                /* scope  */ 'read:forms',
                /* handler */ [$this, 'handle_list']
            ),
            // ...more tools
        ];
    }

    /**
     * Called when the add-on is deactivated (user click or core-driven).
     * Tear down cron, transients, scheduled events. Keep DB rows.
     */
    public function deactivate(): void {}

    /**
     * Called when the add-on is uninstalled (plugin deleted).
     * Drop your rows / options / user_meta. Be polite.
     */
    public function uninstall(): void {}
}
```

The SDK ensures only ONE `Respira_Addon_Base` subclass per plugin can register at a time.

## 4. Tool registration

Each tool is a `ToolDescriptor`. Registration happens once per page-load via `register_tools()` and is cached for the rest of the request.

```php
new ToolDescriptor(
    name:       'respira_forms_entries_count',
    description: 'Count form submissions for a given form between two dates.',
    schema:      [
        'type' => 'object',
        'properties' => [
            'form_id'    => ['type' => 'string', 'required' => true],
            'date_from'  => ['type' => 'string', 'format' => 'date'],
            'date_to'    => ['type' => 'string', 'format' => 'date'],
        ],
    ],
    scope:       'read:forms',          // mapped onto the audit-log scope vocabulary
    risk_level:  'low',                 // low|medium|high — drives Approvals queue routing
    handler:     [$this, 'handle_count'],
    rate_limit:  [60, 'minute'],        // optional; defaults to core's policy
);
```

Handler signature:

```php
public function handle_count(array $params, RequestContext $ctx): ToolResponse {
    // $ctx exposes: user, site, agent_client, license_state
    // Return a ToolResponse with structured data (used by MCP shape).
    return new ToolResponse([...]);
}
```

Tools registered by an add-on appear in the agent's MCP tool list automatically once the add-on is active and licensed. Their audit-log entries get a `addon_slug` column so the per-add-on activity rolls up cleanly.

## 5. License & entitlement contract

Core calls the SDK's entitlement helper before every tool invocation. The SDK ships a default helper that:

1. Reads `manifest.license.tier`.
2. If `free`, returns `granted` immediately.
3. If `paid`, hits respira.press for a signed entitlement check (cached for 24h).
4. If `bundled`, checks whether the user's active license plan slug is in `manifest.license.bundled_with`.
5. If `lifetime`, checks the lifetime-license registry.

If entitlement is denied, the tool is hidden from the MCP catalogue and core returns a structured error directing the user to `manifest.license.purchase_url`.

Add-ons can override the entitlement check by implementing `entitlement(): EntitlementResult` on the addon class — useful for plans that don't fit the four built-in tiers.

## 6. Version pinning

Three version axes:

| Axis | Source | Purpose |
|---|---|---|
| **SDK version** | `manifest.sdk_version` | Which SDK API the add-on was built against. SDK ships compat shims for older minor versions for at least 12 months. |
| **Core compat** | `manifest.core_compat` | Version range of Respira core the add-on supports. Core refuses to load add-ons whose range doesn't include the running core version, with a structured error. |
| **Add-on version** | `manifest.version` | The add-on's own SemVer. Drives the update channel. |

If `sdk_version` is missing or older than the SDK's deprecation window, the add-on loads in a degraded mode (warning shown in admin) and only its non-tool surfaces are active.

## 7. Error taxonomy hooks

Add-on tool handlers throw `Respira\Sdk\Errors\ToolError` (or any subclass). Core catches these and shapes them into the same structured-error envelope the rest of the plugin uses, with these reserved fields populated automatically:

- `addon_slug`
- `addon_version`
- `tool_name`
- `scope`

Subclasses for the common shapes:

- `ValidationError` — caller's input is malformed.
- `EntitlementError` — license / tier mismatch (rarely thrown manually; SDK does this for you).
- `UpstreamError` — third-party plugin (the form plugin, the SEO plugin, etc) failed.
- `RateLimitError` — caller exceeded the per-tool rate limit.
- `IntegrationDisabledError` — the dependency this tool wraps is not installed/active.

## 8. Install / update / uninstall flow

### Install
1. User downloads the add-on zip from respira.press (license-gated for paid add-ons).
2. User uploads via WP `Plugins → Add New → Upload`.
3. WordPress activates the plugin like any other.
4. SDK reads the manifest, registers the addon class, runs `boot()` then `register_tools()`.
5. Core's add-ons admin screen shows the add-on as Active with a green status pill.

### Update
1. Add-on's `update_url` (declared in `respira-addon.json` or via WP's standard plugin-update mechanism) reports a newer version.
2. WordPress shows the standard update prompt.
3. Updating runs the SDK's `before_update($from, $to)` hook (DB migrations, etc), then activates the new code.

### Uninstall
1. User clicks Delete in WP plugins screen.
2. SDK runs `deactivate()` first, then `uninstall()`.
3. `uninstall()` is responsible for cleaning up all add-on data. Core does not auto-delete add-on rows.

## 9. Security model

- All add-on tool handlers run in the WordPress request lifecycle, meaning they inherit core's CSRF / capability / nonce checks.
- The SDK's request gateway requires every tool call to pass through a capability map (`scope` field on the ToolDescriptor). Add-ons cannot escalate scope beyond what they declare in the manifest.
- Add-ons declared as `tier: free` cannot register `risk_level: high` tools. Mid-tier and high-tier risk levels require `paid` or `bundled` tier.
- File-system access from add-ons is restricted to `wp-content/uploads/` and the add-on's own plugin directory unless the user grants an explicit `write:filesystem` scope upgrade.
- Outbound HTTP calls from add-ons are logged via WP's HTTP API filter and visible in the audit log.

## 10. Distribution

- Free add-ons: published to wp.org and / or hosted on respira.press downloads.
- Paid / bundled add-ons: license-gated zip on respira.press, downloaded via signed URL.
- Each release ships with a SHA256 checksum that core verifies before activating.

## 11. Reference implementation

The official WooCommerce add-on (already shipping as a paid product) is the v1 reference. Its repo will be migrated to the SDK shape during Phase 1 of the v7.1 sprint and the diff serves as the migration guide for any existing add-ons.

## 12. Open questions for v1.1

- Do partner add-ons need a vetting flow (security review + manifest validation) before going on the marketplace, or is GitHub-issue-based submission enough for the first 12 months?
- Should the SDK ship a Composer package alongside the WP-plugin distribution, so add-ons can `composer require` the runtime?
- Multi-site (network) install behaviour — punted to v1.1 unless a customer hits the case sooner.
