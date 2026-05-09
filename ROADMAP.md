# Respira Add-on SDK — Roadmap

## v1.0 (Phase 1, current)

- [x] v1 spec drafted (`SPEC-v1.md`)
- [ ] Reference runtime: `Respira_Addon_Base` abstract class + `ToolDescriptor` + `ToolError` hierarchy
- [ ] Manifest validator (`scripts/validate-manifest.php`)
- [ ] Integration with Respira core ≥ v7.1.0 (loads addons declared in `respira-addon.json`)
- [ ] Migrate the WooCommerce add-on to the SDK shape (becomes the v1 reference implementation)

## v1.1 (Phase 2 onwards)

- [ ] Composer package distribution (so add-ons can `composer require` the runtime)
- [ ] Multi-site (network) install behaviour
- [ ] Public marketplace submission flow (replaces "GitHub issue" intake)
- [ ] Telemetry: per-add-on usage rollups in core's audit-log admin

## First add-ons shipping on the SDK

- **Forms** (free) — WPForms, Contact Form 7, Gravity Forms, Forminator, Fluent Forms.
- **SEO** (paid · bundled with Respira Studio) — Yoast, RankMath, AIOSEO, SEOPress, The SEO Framework, plus IndexNow + Bing Webmaster + Google Search Console.
- **Newsletter** — Stefano Satollo plugin integration.
- **WooCommerce** (already shipping; migrating to SDK shape during Phase 1).
