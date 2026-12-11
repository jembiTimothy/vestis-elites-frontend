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
