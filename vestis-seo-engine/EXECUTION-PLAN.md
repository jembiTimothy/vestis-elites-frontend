# Vestis Elites Independent SEO Engine — Execution Plan

**Owner:** Timothy Jembi  
**Repository:** `jembiTimothy/vestis-elites-frontend`  
**Base development branch:** `feature/independent-seo-engine-core`  
**Execution branch:** `execution/chatgpt-first-agent-security-baseline`  
**Primary environment:** Production (read-only baseline and final target)  
**Validation environment:** Staging  
**Production writes/deployment:** Not authorized

## 1. Product vision and operating decision

Build an independently owned, modular SEO operations engine. WordPress is the first CMS adapter, not the permanent boundary of the SEO business logic. The engine will manage SEO data, policies, audits, structured data, indexing/crawl capabilities and controlled AI operations.

ChatGPT is the owner-approved first-party AI operator. Its authorization must be enforced through a verified runtime identity, not a hard-coded bypass. ChatGPT's ordinary approved workflow should support inspection, audits, SEO metadata operations and controlled content drafting as those capabilities are implemented. Every other AI agent remains denied until the owner explicitly authorizes its identity, environment and scopes.

The engine must be able to support page creation and editing through a bounded CMS content adapter, while the portable SEO core independently validates the page's search intent, metadata, canonical, robots directives, structured data, internal linking and technical readiness. Content publishing, global SEO output ownership, plugin changes and production execution remain separately approval-gated.

## 2. Commercial SEO objective

The purpose is not traffic volume for its own sake. The objective is to attract qualified visitors with relevant purchase intent and convert them into product enquiries, consultations or purchases.

The SEO system must distinguish:
- **Demand and intent:** what a searcher is trying to buy, compare, learn or locate.
- **Landing-page fit:** whether the page genuinely satisfies that intent.
- **Product truth:** accurate names, descriptions, materials, fit, sizes, availability, prices, images and delivery claims from trusted store data.
- **Technical eligibility:** crawlability, indexability, canonical correctness, metadata, structured data, internal links, mobile usability and performance.
- **Business outcomes:** qualified organic visits, product engagement, enquiries, add-to-carts, checkout starts, purchases and revenue.

No search volume, ranking, indexing, stock, review, price, delivery promise or customer demand may be fabricated. Technical validation is not a ranking or sales guarantee. Avoid thin, duplicated, doorway and keyword-stuffed pages.

## 3. Architecture boundaries

1. Portable core: SEO models, policies, validators, scoring and capability contracts.
2. WordPress adapter: WordPress/WooCommerce content context, persistence, page draft operations, REST, admin integration and output hooks.
3. Agent control plane: trusted identity, token verification, scopes, environment binding, quotas, approvals, audit and revocation.
4. Optional MCP adapter: exposes the same REST/core capabilities to compatible agents without duplicating business logic.
5. Future CMS adapters: implement the same contracts without coupling portable core to WordPress.

The engine must never expose arbitrary PHP, SQL, shell, filesystem access, unrestricted URL fetching or a generic proxy to an agent.

## 4. Authorization model

- ChatGPT is the first owner-approved agent by policy.
- ChatGPT must authenticate with a trusted, verified client identity and short-lived audience-bound credentials.
- ChatGPT receives only explicitly enumerated scopes in a named environment.
- Other agents receive no access until the owner explicitly authorizes them individually.
- Staging and production use separate audiences, credentials and grants.
- Production authorization is not implied by ChatGPT's first-party designation.
- High-impact operations require owner approval bound to an immutable change-set hash.
- A global kill switch disables agent writes while preserving owner access and read-only diagnostics.
- Agent revocation must take effect immediately.

## 5. Execution sequence and gates

### Workstream A — Complete the production baseline (current priority)

Read-only checks already confirm 21 installed plugins (20 active, one inactive), Rank Math 1.0.284, WooCommerce 11.3.2, Elementor 4.4.3, Jetpack 16.4, Vestis Elites Frontend 1.1.2 and WP Pusher 3.0.18. The homepage is configured as static page ID 2305, posts page ID 330, and permalink structure is `/%postname%/`. The current settings response reports both `home` and `siteurl` as HTTP, while the public site responds over HTTPS. The homepage SEO description field is empty while Rank Math is active. Twelve plugin updates are available; no update was performed.

Still required:
- Obtain PHP version, WordPress core version, database engine/version and hosting CPU/I/O/entry-process limits from a supported read-only diagnostic.
- Confirm backup provider, latest successful backup timestamp, restore capability and recovery path.
- Inspect rendered homepage and representative product/page HTML: title, description, canonical, robots, Open Graph, Twitter and JSON-LD; identify exactly which plugin emits each item.
- Confirm sitemap and robots.txt output and current Search Console/analytics ownership without changing settings.
- Record actual production resource constraints and representative page response/performance baseline.
- Resolve the HTTP settings versus public HTTPS/canonical discrepancy through evidence only; do not change settings in this workstream.

**Exit gate:** a dated, source-backed production baseline with unknowns explicitly listed. No production write.

### Workstream B — Finish current SEO foundation

- Complete Phase 6 schema implementation and real WordPress staging acceptance for page, article and product entities.
- Complete Phase 5 metadata regression and permission verification.
- Complete Phase 9 audit coverage, workload bounds, permission verification and repeatability.
- Reconcile README statements with current implemented code and remove ambiguity around legacy/unloaded implementation directories.
- Preserve Rank Math output ownership until a separately planned migration proves no duplicate or missing output.

**Exit gate:** automated tests and staging evidence for metadata, schema, audit, output ownership and existing storefront behavior.

### Workstream C — Build the trusted ChatGPT agent interface

1. Select and integrate a maintained OAuth 2.0 authorization provider; do not create a custom OAuth server.
2. Establish ChatGPT's verified client identity and owner-approved staging grant.
3. Enforce token issuer, audience, signature, expiry, not-before, client identity, environment and exact scopes.
4. Implement per-agent revocation, key rotation, quotas, rate limits, payload limits and write kill switch.
5. Add owner-managed grants for additional agents; default deny.
6. Publish a versioned OpenAPI contract and read-only capability discovery.
7. Add automated negative tests for invalid, expired, revoked, wrong-issuer, wrong-audience, tampered, cross-environment and over-scoped requests.

**Exit gate:** ChatGPT authenticates through the trusted integration; a second unapproved agent is denied; no production token exists by default.

### Workstream D — Controlled SEO and content actions

- Implement a WordPress content adapter for reading eligible pages/products and creating/updating drafts only.
- Support optimistic concurrency, property allow-lists, revision/change-set diffs and read-back verification.
- Add buyer-intent page planning and validation: distinct search intent, factual product data, page purpose, title/description, canonical, robots, structured data, internal links, indexability and conversion path.
- Add product/category SEO coverage without fabricating product facts, price, stock, reviews or delivery information.
- Keep publishing approval separate from draft-write permission.
- Require approval for public SEO output ownership, site-wide robots/indexing changes, bulk redirects, plugin changes and production writes.

**Exit gate:** a ChatGPT staging draft can be created/updated under its exact scope, validated, read back and presented as a change set; unapproved publish and production operations are rejected.

### Workstream E — Expand technical SEO capabilities

Implement in dependency order:
1. Sitemap and robots/indexing controls.
2. Redirect management with loop/chain detection and safe status handling.
3. Crawl diagnostics and site-wide technical audits.
4. Dashboard and analytics based on verified data.
5. Search performance and conversion measurement integrations.

Each capability must be bounded for shared hosting, tested, permission-gated and CMS-adapter based.

### Workstream F — Security and production release

- Threat model and security requirements mapped to OWASP ASVS 5.0.0 and OWASP API Security Top 10.
- Static analysis, dependency vulnerability checks, secret scanning, PHP/JS tests, authorization abuse tests and security regression tests.
- Independent security assessment before production agent write access.
- Exact release candidate tested on staging with backup/rollback evidence.
- Separate owner approval for production credentials, public output takeover and deployment.
- Controlled production rollout with read-back, customer-journey smoke tests, resource monitoring and rollback triggers.

## 6. Security invariants

- Least privilege; deny by default.
- No secrets in source control, logs or error messages.
- No permanent shared master key or WordPress administrator credentials for agents.
- No agent can grant itself scopes or change its own environment.
- No staging credential can authorize production.
- No write without validated schema, scope, object access and environment.
- No high-impact execution without approval of the exact change set.
- Every mutation has correlation ID, minimal redacted audit record, idempotency/concurrency protection where appropriate and read-back verification.
- Resource limits are enforced to protect the live store.
- A tested backup and rollback path is mandatory before installation or migration.

## 7. Current execution status

- Repository execution branch created: `execution/chatgpt-first-agent-security-baseline`.
- ChatGPT-first policy and per-agent authorization requirements documented.
- Live plugin and settings inventory refreshed read-only.
- Production settings, plugins, files, database records, content, SEO output and customer journeys were not changed.
- PHP/core/database/hosting resource baseline remains incomplete.
- OAuth provider is not yet selected; no trusted agent authentication is operational.
- The current SEO Engine plugin is not present in the live production plugin inventory.
- Production deployment and production agent access remain unauthorized.

## 8. Immediate next actions

1. Obtain the missing production infrastructure and backup facts through a supported read-only hosting diagnostic.
2. Inspect rendered live HTML for actual Rank Math metadata/schema/sitemap/canonical ownership.
3. Complete Phase 6 staging acceptance and close Phase 5/9 verification.
4. **Preferred provider candidate: WorkOS AuthKit / Connect.** Its current official documentation describes managed OAuth for MCP clients including ChatGPT, third-party Agent Registration (GA), separate staging/production environments, and M2M applications. AuthKit advertises the first 1 million MAUs free; production activation requires billing details. WorkOS Agent Auth is separately feature-gated, so do not make implementation depend on it. Use standard MCP OAuth / Agent Registration capabilities unless WorkOS confirms Agent Auth is enabled. Confirm account terms, production billing requirements, token claims, audience/resource indicators, revocation semantics and exact ChatGPT connector compatibility before locking the provider. Keep the engine's credential-verifier contract provider-neutral.
5. Implement the verified ChatGPT identity and staging-only authorization path.
6. Implement the draft-only WordPress content adapter and SEO change-set workflow.
