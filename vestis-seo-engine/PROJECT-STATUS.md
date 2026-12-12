# Vestis Elites Independent SEO Engine — Project Register

**Project owner:** Timothy Jembi  
**Repository:** jembiTimothy/vestis-elites-frontend  
**Development branch:** feature/independent-seo-engine-core  
**Primary target:** Production website (live)
**Validation environment:** Staging
**Production deployment:** Not authorized

## Environment priority
Production is the primary business environment and final deployment target. Staging is used to validate changes safely; staging acceptance alone never authorizes production deployment. All remaining work must preserve production compatibility, resource limits, existing SEO ownership and customer-facing behavior. The mandatory environment separation and release gates are defined in `PRODUCTION-FIRST-RELEASE-CONTRACT.md`.

## Status definitions
- **Complete:** Scope delivered and acceptance evidence recorded.
- **Active:** A named implementation task is currently being developed.
- **Verification:** Implementation exists; acceptance checks or integration evidence remain outstanding.
- **Pending:** Dependencies or preceding phases have not cleared the entry gate.
- **Continuous control:** A quality responsibility applied to every relevant change; not a competing feature-development phase.
- **Blocked:** Progress depends on a documented external decision or dependency.

## Phase register

| Phase | Workstream | Status | Entry/dependency | Exit / acceptance gate |
|---|---|---|---|---|
| 1 | Existing website and SEO audit | Complete | Initial site and technical review | Audit findings and constraints recorded |
| 2 | Independent engine architecture | Complete | Phase 1 findings | Portable architecture and separation from existing frontend plugin documented |
| 3 | Core engine and service separation | Complete | Phase 2 architecture | Core contracts, module lifecycle, metadata model/resolution and isolated tests pass |
| 4 | WordPress adapter integration | Supporting | Phases 2–3 | Bootstrap, persistence, REST permissions, lifecycle and WordPress integration tests pass; staging compatibility verified before rollout |
| 5 | Metadata management | Verification | Phase 4 adapter foundation | Settings, templates, entity overrides, canonical/robots/social metadata, quality analysis and duplicate audit pass regression and permission tests; behavior documented |
| 6 | Schema management | Active — primary | Phases 2–4 | Schema settings default off; organization identity validated; Article/Page/Product graphs tested; taxonomy-aware breadcrumbs; preview endpoint and dashboard; duplicate/conflict diagnostics; output requires explicit ownership and opt-in; rich-result validation procedure documented |
| 7 | Sitemap, robots and indexing | Pending | Phase 4 and metadata/schema ownership model | Valid sitemap/index rules, safe robots behavior, exclusions and bounded generation tests |
| 8 | Redirects and crawl management | Pending | Phase 4 routing and persistence foundation | Validated redirect rules, loop/chain detection, safe status handling, permissions and bounded lookup tests |
| 9 | SEO audits and reporting | Verification | Metadata and content context services | Audit coverage, bounded workload, accurate findings, permission protection and repeatable reports verified |
| 10 | Dashboard and analytics | Pending | Stable APIs from Phases 5–9 | Dashboard reflects verified engine data, has clear status/error states and does not imply unimplemented capabilities |
| 11 | Security, performance and full testing | Continuous control | Applies from Phase 1 through rollout | Automated tests, permission/validation review, resource budgets, compatibility checks and staging regression evidence recorded |
| 12 | Staging verification and controlled production rollout | Pending | Phases 4–11 accepted | Exact candidate validated on staging; production baseline, backup/rollback plan, compatibility and resource checks, conflict checks, and explicit owner approval before production changes |

## New strategic workstream — provider-neutral agent control plane

A new architecture specification is recorded in `AGENT-CONTROL-PLANE.md`. The engine is to support independently authorized AI agents through a provider-neutral REST contract, with an optional MCP adapter and CMS adapters. The specification requires standards-based OAuth 2.0 authorization, per-agent scopes, short-lived credentials, revocation, audit logging, rate/resource limits, change-set approvals and environment isolation. This is design documentation, not yet an operational agent authorization implementation. No agent credentials have been issued and no new agent write endpoint is enabled.

### Control-plane delivery status
1. Architecture and threat-control requirements documented — complete.
2. Provider-neutral credential-verifier contract and portable fail-closed scope/environment policy — implemented; expanded negative-case tests pass CI.
3. Persistent per-agent registry, scope management, suspension and revocation — implemented as owner-only WordPress management endpoints; authentication provider integration remains pending.
4. Trusted credential verification, agent authentication middleware and read-only agent API — pending; no agent bearer credential is accepted.
5. Scoped agent write API, approval workflow, MCP adapter, security verification and staging acceptance — pending.

## Active work limits
1. Phase 6 is the sole primary feature-development phase.
2. Phase 4 may receive only supporting integration changes required by Phase 6 or a verified defect.
3. Phase 5 and Phase 9 are in verification status; they must not receive new scope until their current acceptance checks are completed or a defect is recorded.
4. Phase 11 runs as a continuous quality control, not as an independent feature stream.
5. Phase 7, 8 and 10 remain pending until their dependencies are accepted.
6. No production deployment, merge to the default branch, Rank Math deactivation, or front-end output takeover is permitted without explicit approval.\n7. Agent-control implementation must remain fail-closed; do not expose agent write access until authentication, authorization, revocation and security tests pass.

## Current verified implementation snapshot
The development branch currently contains:
- Portable metadata model, resolver, template renderer and quality analyzer.
- WordPress settings/persistence, metadata service, admin UI and administrator-protected REST endpoints.
- Bounded read-only duplicate metadata audit.
- Portable schema document model with allow-listed types, bounded graph/depth, unique top-level `@id` validation and script-context-safe JSON serialization.
- WordPress schema graph builder for published pages, posts and WooCommerce products; administrator-only schema settings and read-only preview REST endpoints.
- Fail-closed schema output adapter using the shared ownership/Rank Math conflict policy; output remains disabled by default.
- Automated CI coverage for core, adapter, database and schema behavior, as reported by the latest verified run in the project log.

This snapshot is not equivalent to a staging installation or production deployment.

## Immediate task queue
### Primary — Phase 6: Schema management
1. Expand independent WebPage, Article and Product graph tests, including non-published and missing-entity behavior.
2. Verify the schema dashboard, REST endpoints and breadcrumbs in a real WordPress staging installation before considering Phase 6 accepted.

Completed in the current development cycle: schema settings default off; organization identity validation; administrator-only settings and preview REST endpoints; dashboard controls for schema opt-in, organization identity, social profiles and read-only preview; visible output-policy/Rank Math conflict status; preview non-mutation test; duplicate top-level `@id` validation and regression coverage; hierarchical page breadcrumbs and post/product taxonomy trails; actionable schema diagnostics distinguishing structural validity from completeness warnings; page, article and product graph regression tests including missing and unpublished entity rejection; documented rich-result validation and staging acceptance procedure.

### Supporting — Phase 4
- Change bootstrap/REST/admin integration only where required for the Phase 6 deliverables.
- Preserve backwards compatibility and fail-closed behavior.

### Verification — Phases 5 and 9
- Run existing automated regression tests and inspect the relevant implementation and permission paths.
- Record gaps as discrete defects; do not silently expand scope.

## Change and release controls
- All work stays on feature/independent-seo-engine-core.
- Every change must pass PHP syntax checks, JavaScript syntax checks where applicable, isolated core/adapter tests and database tests.
- Review CI logs and commit contents before reporting completion.
- Record commit SHA and workflow run for material milestones.

## Latest verification log
- `1a9f486220ac2a90f4327d1884dc362d3d2e02a1` — schema preview test now injects an in-memory settings store; workflow run `48516054798` passed.
- `d46f7ea9fa8c73e865b467759c3cd1ea5b180094` — duplicate top-level schema identity validation and regression tests; workflow run `48516224571` passed.
- `fe63334760535aaf66142bfc17ddec12ca40f607` — schema dashboard controls, hierarchical breadcrumbs and defensive taxonomy API guards; workflow run `48517272982` passed.
- `683e8fb5594b78db3b245b6650fdfd88bb3907e6` — actionable schema quality diagnostics and expanded page/article/product plus unpublished/missing-entity regression coverage; workflow run `48790959233` passed.
- `31ce1642eb68ae1c674570cdc9d146751464c79e` — schema preview and real-site rich-result validation/staging acceptance procedure documented.
- Latest CI confirms PHP syntax, metadata administration JavaScript syntax, isolated core/adapter tests and database tests pass. No staging or production deployment has occurred.
- No merge, production deployment, Rank Math deactivation or output ownership change without explicit approval.

### Agent-control implementation log
- `af63e21cf05266bd11b4c7c2e9fd60f3f6e490a6` — added the provider-neutral credential-verifier contract and portable fail-closed access policy; CI run `48850118226` passed.
- `5112e712f5a6bd98c08d0a54fb1faa0eec7eb808` — hardened principal/scope validation; CI run `48850599760` passed.
- `4cb813977a535869a230a6982e31f8b16e176501` — expanded authorization regression tests for malformed scopes, case sensitivity, missing identity/scopes and environment isolation; CI run `48850607500` passed.
- These changes are foundational only. No agent token issuer, registry, authentication middleware or agent-facing endpoint is active.


### Agent registry implementation log
- `e4fd2b0dd62f4ab2617d2105403848f7654ba541` — added the dedicated agent registry table and version-3 database migration with compact SHA-256 issuer/subject uniqueness keys. The migration matcher test was corrected in `a84fb75ec0903b545209c885d88fde5ad1f64223`; CI run `48851099526` passed.
- `0691c1c0dabcb0894a6837dcb62f4cc1b9e05eae` and `6ae097c54e3c0a9e2baaca97c6de3740d056194b` — implemented the registry service, strict supported-scope allow-list, pending-by-default registration, provider issuer/subject identity uniqueness, individual scope updates, suspension and terminal revocation. Agent activation explicitly fails closed until a trusted credential verifier is configured.
- `c85adefaa4bbeacbc864f43110a6cf7c6f85b809` and `7353b924f42c45bdfb73d3d2ad709b61f3ed4e69` — added owner-only REST management endpoints and loaded the registry service through the plugin bootstrap. Existing administrator-only route permissions are preserved.
- `0db9664dae6b2373e5adf48520d1c06cffff02a1` and `c50638a93f011fb9893f036d1012d1ecbcbd60ee` — added registry lifecycle tests and CI coverage. Latest workflow run `48851551909` passed.
- Management endpoints: `GET/POST /wp-json/ve-seo/v1/agents`, `POST /wp-json/ve-seo/v1/agents/{agent_id}/status`, and `POST /wp-json/ve-seo/v1/agents/{agent_id}/scopes`. All currently require WordPress `manage_options`; they are not agent authentication endpoints.
- No OAuth provider has been selected or connected. No AI agent can authenticate to this registry yet; agent registration starts pending and activation is blocked. No agent tokens or secrets are stored.

- `650ad07db375cb70aaad792d04f85cb960d5953c`, `466e46d565569055803c1777d4721ea9fef64bd5` and `be8562704f5be52fca127233a7033a762c426ae6` — moved the agent registry schema to version 3 and replaced the wide composite issuer/subject index with fixed-width SHA-256 identity keys to improve compatibility with older MySQL index limits. Workflow run `48851732384` passed on the latest implementation commit.


### Production-first governance update
- `b84ede1e4df2d29e4fdfe06ee22b18fa6fa4f529` — added `PRODUCTION-FIRST-RELEASE-CONTRACT.md`. Production is explicitly the primary target; staging is only the validation environment. It defines environment isolation, production baseline, compatibility/resource checks, backup and rollback, separate agent credentials and grants, owner approval, controlled rollout and post-release acceptance.
- This is a governance and engineering constraint, not a deployment. No production changes have been made or authorized.

- `57701a79ad0cd3993c9606da0575379537d10a7c` — added the first read-only production baseline to `PRODUCTION-FIRST-RELEASE-CONTRACT.md`. Confirmed live site inventory, 20 active plugins, Rank Math 1.0.284, WooCommerce 11.3.2, Vestis Elites Frontend 1.1.2, no SEO Engine plugin in the production inventory, and public homepage behavior. PHP/core/database versions and hosting resource limits remain unverified; no live changes were made.

### Integration correction — 11 December 2026
- Canonical development branch remains `feature/independent-seo-engine-core`; this register and its release controls govern the implementation.
- PR #5 (`feature/seo-engine-wordpress-abilities-readonly`) is not an approved integration candidate. It targets `execution/chatgpt-first-agent-security-baseline`, exposes only five read-only WordPress Abilities, and uses `manage_options` rather than the provider-neutral agent identity/scope authorization model. Do not merge or deploy it. It remains open pending owner decision; this note does not close or alter that PR.
- The required end state is **read + controlled execution**. The documented read-only API stage is an initial security gate, not the product's final permission model. The subsequent write API must use separate mutation scopes, proposed change sets, risk classification, exact-change approval for high-impact operations, environment-bound authorization, idempotency, audit logging and read-back verification.
- Existing WordPress REST routes in `adapters/wordpress/http/class-rest-controller.php` are administrator-only routes. Their current `manage_options` checks are not agent authentication and must not be repurposed as agent authorization or exposed directly through MCP.
- The core branch currently has a credential-verifier interface and fail-closed access policy, plus an owner-managed agent registry. It does **not** yet have a configured trusted OAuth provider, concrete credential verifier, agent authentication middleware, agent-facing REST authorization, change-set/approval service or MCP adapter. No agent can currently authenticate or execute changes.
- Auth0 Free is selected provisionally for the initial Client Credentials integration. Its published Free plan currently includes 1,000 M2M authentications per month; the implementation must cache and reuse tokens. See `AUTHENTICATION-INTEGRATION-DECISION.md` for the security design, quota controls and owner provisioning requirements. No Auth0 tenant or credentials exist yet. The next implementation gate is a maintained PHP JWT/JWKS verification dependency compatible with the plugin's PHP baseline, followed by the concrete verifier and fail-closed middleware. Until provider configuration and security tests are complete, agent endpoints remain disabled. Do not simulate authentication, issue placeholder credentials, or weaken the policy to make a demo work.
- ChatGPT is the first intended agent identity; it is not yet registered or authorized in a live environment. No other agent is authorized by implication.
- No WordPress site was modified, no plugin was deployed, and production remains untouched.

### Composer packaging implementation — 12 December 2026
- Added `vestis-seo-engine/composer.json` with the exact `miladrahimi/php-jwt` 3.4.0 dependency, PHP >=7.4 and the required OpenSSL/JSON extensions. The package's development dependencies are excluded from production installation.
- Added `.github/workflows/seo-engine-package.yml` to resolve/install production dependencies on PHP 7.4, validate plugin/dependency syntax, verify the Composer autoloader, and publish the complete plugin directory (including generated `vendor/` and `composer.lock`) to the dedicated `deploy/seo-engine-wppusher` branch.
- Added conditional Composer autoloader loading to the plugin bootstrap; the source branch remains operable without a vendor directory, while a packaged build loads its bundled dependency.
- WP Pusher supports selecting a repository branch and subdirectory, so the intended package source is repository `jembiTimothy/vestis-elites-frontend`, branch `deploy/seo-engine-wppusher`, subdirectory `vestis-seo-engine`. This is based on WP Pusher's documented branch/subdirectory deployment model.
- The deployment branch has been created. The package workflow has been committed but no successful Actions run or generated vendor package has yet been verified. The Actions runner must complete before the branch can be treated as deployable.
- No Auth0 verifier or agent-facing authentication endpoint has been implemented. No staging or production WordPress site has been changed; production deployment remains unauthorized.

### Staging reality check — 12 December 2026 (read-only)
The connected WordPress inventory corrects the earlier assumption that the SEO Engine was not installed on staging:
- Staging site exists at `https://staging.vestiselites.com.ng/`, WordPress site ID `244103334`; it is a separate Jetpack-connected self-hosted site. The platform's managed-staging relationship endpoint is unavailable because this site is not a WordPress.com-hosted site with hosting features, so do not assume automated production/staging synchronization.
- The staging plugin inventory reports **Vestis Elites SEO Engine 0.1.0 active**, **Rank Math SEO 1.0.284 active**, **WP Pusher 3.0.18 active**, WooCommerce 11.3.2 and Vestis Elites Frontend 1.1.2. The SEO Engine plugin folder is `vestis-seo-engine/vestis-seo-engine`.
- Staging is public but `discourage_search_engines=true`; the rendered homepage, a published Journal article, the Shop archive and Private Consultation page all return HTTP 200 and `noindex, nofollow`. Preserve this setting during testing.
- Rendered JSON-LD is parseable on the sampled pages. The homepage reports ProfessionalService, Organization, WebSite and WebPage; the sampled Journal article reports ProfessionalService, Organization, WebSite, ImageObject, BreadcrumbList, WebPage, Person and BlogPosting; the Shop archive reports ProfessionalService, WebSite, BreadcrumbList and CollectionPage; Private Consultation reports BreadcrumbList. The rendered-page inspection attributes SEO head output to Rank Math; no evidence from this inspection establishes that the SEO Engine owns public output. Rank Math remains active and its JSON-LD is visible.
- Canonical is reported null on the sampled pages. This is a verification item; do not change output until the actual HTML and intended canonical policy are confirmed.
- The WordPress.com remote-abilities search for "seo" returned no offered SEO abilities (Rank Math was listed as a plugin not exposing those abilities). This is not proof that the custom REST endpoints are absent; it means this connected tool surface cannot inspect them.
- Production site ID `259564479` still reports no standalone SEO Engine plugin in its active inventory; Rank Math 1.0.284 and WP Pusher 3.0.18 are active. Production remains untouched.
- The actual WP Pusher package configuration (repository, branch, subdirectory and Push-to-Deploy state) is not exposed by the connected WordPress read interface and has not been verified. Do not claim that WP Pusher is already connected to `deploy/seo-engine-wppusher`, and do not trigger any deployment.

### Packaging pipeline result — 12 December 2026
- GitHub Actions workflow `SEO Engine deployment package` completed successfully for source commit `fa8edff3d68d8ec99b0470b0b2db41448676fcd4`; run `48944269358` passed all eight build/package steps.
- Generated WP Pusher package branch: `deploy/seo-engine-wppusher`; package commit `6bb1655c0d5a79595f93fc26a2a9f4224fbf6438`.
- Verified that the generated branch contains `composer.lock`, `vendor/autoload.php` and the bundled `vendor/miladrahimi/php-jwt` dependency. Composer runs on GitHub Actions; the production server does not need Composer.
- WP Pusher's documentation confirms repository branch and subdirectory selection, so the candidate package path is repository `jembiTimothy/vestis-elites-frontend`, branch `deploy/seo-engine-wppusher`, subdirectory `vestis-seo-engine`. This is a technically supported configuration, not evidence that the user's WP Pusher installation has been configured.
- The package workflow is infrastructure only. It does not install or update the plugin on either site, and no deployment was triggered. Staging/production environment-specific release controls remain mandatory.
- The first three workflow attempts included two failures caused by incorrect class-name assertions and one cancelled run; the corrected final run passed. Do not describe the earlier failures as successful.
- Primary development priority remains Phase 6 schema management. The next work is staging acceptance of schema dashboard/settings/preview/output policy and reconciliation of the null canonical observation while preserving Rank Math ownership and staging noindex. Do not let packaging work displace this feature work.
