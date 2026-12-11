# Production-First Operating and Release Contract

**Project:** Vestis Elites Independent SEO Engine  
**Primary business system:** https://vestiselites.com.ng/  
**Development branch:** `feature/independent-seo-engine-core`

## 1. Environment priority

Production is the primary business environment and the ultimate deployment target. The live website, its existing search visibility, customer journeys, orders, data integrity, availability and hosting-resource limits take precedence over development convenience.

Staging is a controlled validation environment. It is not the final acceptance target, and passing staging tests does not establish production readiness. Work must be designed with production compatibility and rollback in mind from the outset.

## 2. Non-negotiable environment separation

- Never treat staging and production as interchangeable.
- Never assume staging configuration, database state, plugin versions, PHP version, traffic, cache behavior, URLs, credentials or hosting capacity match production.
- Never copy staging secrets, tokens, credentials, database records or environment-specific URLs into production.
- Use separate environment identities, credentials, grants and OAuth audiences. A staging credential must never authorize production.
- ChatGPT is the owner-approved first-party AI operator by policy, but its runtime identity must be cryptographically verified and its environment grant must be explicit. This is not a hard-coded authentication bypass.
- Other AI agents require the owner's separate explicit authorization of identity, environment and scopes.
- Production agent registration, permissions and activation require separate explicit owner authorization.
- Every environment-sensitive setting must fail closed when its environment cannot be identified.
- Do not run destructive migrations, bulk changes, indexing changes, redirect changes, metadata ownership changes or front-end output changes on production without a separately approved release plan.

## 3. Production-first engineering requirements

Every feature must be assessed against the live site's existing operating constraints before implementation:
- Compatibility with the production WordPress, PHP, database and WooCommerce versions.
- Compatibility with the installed production plugin set, especially Rank Math and existing frontend functionality.
- Minimal database queries, bounded work, no unnecessary cron loops, no unbounded content scans, and no avoidable external requests.
- No duplicate metadata, schema, sitemap, canonical, robots or redirect output.
- No change to existing production URLs, content, products, orders, users or customer-facing behavior unless explicitly approved.
- Backward-compatible schema migrations, idempotent operations and a defined rollback/recovery route.
- No secrets or personal data in logs, test fixtures, source control or diagnostics.

## 4. Required release gates

A production release is blocked until all gates are evidenced:

1. **Production baseline:** Record live WordPress/PHP/database versions, active plugins and versions, relevant SEO configuration, current output ownership, hosting resource limits, backups and known operational risks using read-only inspection.
2. **Change review:** Review the exact commits and database migrations intended for release. No unrelated changes bundled into the release.
3. **Automated verification:** PHP and JavaScript syntax checks, isolated unit/integration tests, migration tests, security/authorization tests and compatibility checks pass.
4. **Staging validation:** Install the exact candidate build on staging; verify admin, REST, frontend rendering, SEO output, WooCommerce paths, logs and resource behavior. Record test evidence.
5. **Production-specific plan:** Document exact files and database changes, pre-release backup, maintenance/traffic considerations, execution order, smoke tests, monitoring and rollback triggers.
6. **Owner approval:** Obtain explicit approval for the specific production release. Approval to continue development or test on staging is not production approval.
7. **Controlled rollout:** Apply only the approved changes, verify read-back and production behavior, and stop immediately if unexpected output, resource pressure, errors or data changes occur.
8. **Post-release acceptance:** Confirm site availability, core customer journeys, SEO output ownership, absence of duplicates, logs, resource usage and rollback readiness.

## 5. Production data and access protections

- Production remains untouched during ordinary development.
- Read-only production inspection may be used to establish the baseline, provided the connector supports it and the inspection itself is safe.
- Never use production as a test fixture.
- No production write access for an AI agent by default.
- Production agent access requires a separately registered identity, trusted credential verification, explicit scopes, a production audience/environment claim, short-lived credentials, revocation and auditable authorization.
- High-impact operations require owner approval even after an agent is authenticated.
- Staging and production permissions must be independently granted and independently revocable.

## 6. Current release status

- Current implementation branch: development only.
- Staging is the validation environment; no claim is made here that the current branch is installed or accepted on staging.
- Production deployment: not authorized and not performed.
- Existing Rank Math ownership and frontend behavior remain protected.
- Schema output remains disabled by default and blocked on detected Rank Math conflict.
- Agent authentication and production authorization are not operational.

This contract is mandatory for all remaining phases and supersedes any interpretation that staging completion alone authorizes production deployment.

## 7. Live-site baseline — read-only snapshots (11 December 2026)

Sources: connected WordPress site inventory, live plugin inventory, WordPress site settings, and public homepage inspection for production site ID `259564479`. These are read-only snapshots, not a full infrastructure or security audit.

### Site identity and current operating state

- Production domain: `vestiselites.com.ng`; public HTTPS homepage is reachable and crawl-readable.
- WordPress-connected platform: Jetpack.
- Earlier site inventory reported active/launched and health status `healthy`, with no health issues reported by that inventory.
- Earlier content inventory reported 17 posts, 31 pages and 326 media items; these counts were not refreshed in the latest inspection.
- Theme reported in the earlier inventory: `astra-child`; not reverified in this latest inspection.
- Latest settings response confirms homepage is a static page (ID 2305), posts page ID 330, and permalink structure `/%postname%/`.
- **URL configuration discrepancy:** the latest settings response reports both `home` and `siteurl` as `http://vestiselites.com.ng`, while the public site is reachable over HTTPS. An earlier inventory recorded `siteurl` as HTTPS. Treat this as an unresolved configuration discrepancy; inspect effective redirects, canonical tags and rendered URLs before proposing any correction. Do not change either setting as part of this work.
- Site title setting is `VE`; the public homepage title previously observed as `Home - VE`. This remains an SEO review item, not an approved change.
- Latest settings response reports SEO tools available and enabled, but the homepage meta description setting is empty. Rank Math is active, so inspect actual rendered metadata before deciding how to correct it.
- Read-only page retrieval for homepage ID 2305 confirms published page title `Home`, slug `home`, and permalink `https://vestiselites.com.ng/`. The REST response's exposed `meta` fields were Astra/Jetpack layout fields; Rank Math metadata fields were not exposed in that response. This does not prove Rank Math emits no metadata.
- The Jetpack connection diagnostic reports a connected, active, healthy self-hosted site with no Jetpack connection errors. This confirms the connector relationship, not PHP/database/hosting health.
- A public crawl of the homepage shows a broad brand proposition and a product grid with product names, descriptions and naira prices, plus Atelier, Journal and Private Consultation paths. The current page content needs a separate search-intent and commercial SEO audit; no page edits are authorized by this observation.

### Latest live plugin inventory

The latest live plugin inventory reports 21 installed plugins: 20 active and one inactive. Rank Math SEO 1.0.284, WooCommerce 11.3.2, Vestis Elites Frontend 1.1.2, Jetpack 16.4, Elementor 4.4.3 and WP Pusher 3.0.18 are active. The standalone Vestis Elites SEO Engine does not appear in the production inventory; do not assume it is installed on the live site.

Other active plugins include AddToAny Share Buttons 1.8.18, Brevo 3.3.6, Click to Chat 4.47, Essential Addons for Elementor 6.8.9, FluentSMTP 2.4.5, Forminator 1.57.1, Meta for WooCommerce 3.7.9, Paystack WooCommerce Payment Gateway 5.9.0, Site Kit by Google 1.192.0, SliceWP 1.2.16, TinyPNG 3.8.1, UpdraftPlus 1.26.16 and WPCode Lite 2.4.2. Query Monitor 4.0.7 is inactive.

The live inventory reports 12 available plugin updates. This count includes an update for inactive Query Monitor. No plugin updates were performed. Do not bulk-update production as part of this SEO Engine project; updates require a separate compatibility and backup decision.

### Public homepage and SEO observations

The live homepage exposes main navigation, private consultation, atelier, journal, product listings/prices and a consultation CTA. These customer-facing and commerce surfaces are protected release smoke-test paths. The rendered homepage title previously appeared as `Home - VE`; inspect the actual HTML head and Rank Math output before changing title or description ownership.

### Unresolved baseline items

The connected read-only tools used in this inspection did not provide usable values for live PHP version, WordPress core version, database engine/version, WooCommerce system status, backup history, sitemap status, hosting CPU/I/O/entry-process limits or raw server configuration. These facts remain unverified. Obtain them from a supported read-only hosting/site diagnostic before any production release.

The current settings response also reports both `home` and `siteurl` as HTTP, conflicting with the earlier mixed-scheme record. Effective HTTPS canonical behavior remains unverified.

No production settings, plugins, files, database records, SEO output or customer-facing content were changed during these inspections.
