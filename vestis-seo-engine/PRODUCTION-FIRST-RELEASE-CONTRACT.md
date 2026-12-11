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


## 7. Initial live-site baseline — read-only snapshot (11 December 2026)

Source: connected WordPress site inventory, site settings and plugin inventory for production site ID `259564479`, plus a public read of `https://vestiselites.com.ng/`. This is a snapshot, not a full infrastructure audit.

### Site identity and current operating state
- Production domain: `vestiselites.com.ng`; public HTTPS homepage responds and is crawl-readable.
- WordPress-connected platform: Jetpack.
- WordPress site inventory reports active/launched and health status `healthy`, with no health issues reported by that inventory.
- Reported inventory: 17 posts, 31 pages, 326 media items, 20 active plugins out of 21 installed.
- Theme reported: `astra-child`.
- Site settings: homepage is static page ID 2305; posts page ID 330; permalink structure `/%postname%/`.
- WordPress settings returned `home=http://vestiselites.com.ng` and `siteurl=https://vestiselites.com.ng`, while the public site is reachable over HTTPS. Confirm intended canonical HTTPS behavior during the production SEO baseline; do not change either setting as part of this work.
- Site title setting is `VE`; homepage public title currently appears as `Home - VE`. This is a verified SEO review item, not an approved change.
- Homepage meta description field is empty in the site settings response. Rank Math is active, so the actual rendered metadata must be inspected before any recommendation is applied.

### Production plugin inventory
The live plugin inventory reports Rank Math SEO 1.0.284 active, WooCommerce 11.3.2 active, Vestis Elites Frontend 1.1.2 active, Jetpack 16.4 active and WP Pusher 3.0.18 active. The standalone Vestis Elites SEO Engine does not appear in this production plugin inventory; it must not be assumed installed on the live site.

Other active business-critical plugins include Paystack WooCommerce Payment Gateway 5.9.0, Elementor 4.4.3, Brevo 3.3.6, Forminator 1.57.1, Site Kit by Google 1.192.0, UpdraftPlus 1.26.16 and WP Fastest Cache 1.5.5. Query Monitor 4.0.7 is the one inactive plugin.

The plugin inventory reports 12 available plugin updates. No plugin updates were performed. Do not bulk-update production as part of this SEO Engine project; updates require a separate compatibility and backup decision.

### Public homepage observations
The live homepage currently exposes the main navigation, private consultation, atelier, journal, product listings and prices, and a consultation CTA. These customer-facing and commerce surfaces are protected release smoke-test paths. The public crawl displayed the homepage title as `Home - VE`; inspect the actual HTML head and Rank Math output before changing title or description ownership.

### Baseline limitations / next read-only checks
The connected site inventory does not expose the live PHP version, WordPress core version, database engine/version, hosting CPU/I/O/entry-process limits, backup recency or raw server configuration. The WooCommerce system-status endpoint was not published for this production site through the connected interface. These facts remain unverified; do not infer them from staging or plugin versions. Obtain them from a supported read-only hosting/site diagnostic before any production release.

No production settings, plugins, files, database records, SEO output or customer-facing content were changed during this baseline inspection.
