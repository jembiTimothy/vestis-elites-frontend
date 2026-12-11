# Vestis Elites Independent SEO Engine — Project Register

**Project owner:** Timothy Jembi  
**Repository:** jembiTimothy/vestis-elites-frontend  
**Development branch:** feature/independent-seo-engine-core  
**Current execution branch:** execution/chatgpt-first-agent-security-baseline  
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

A new architecture specification is recorded in `AGENT-CONTROL-PLANE.md`. ChatGPT is the owner's first-party approved AI operator by policy; its runtime identity must still be cryptographically verified and scoped. Every additional agent requires the owner's explicit authorization of its identity, environment and scopes. The engine supports a provider-neutral REST contract, optional MCP adapter and future CMS adapters. Required controls include standards-based OAuth 2.0, per-agent scopes, short-lived credentials, revocation, audit logging, rate/resource limits, exact change-set approvals and environment isolation. This is an owner-approved policy and implementation plan, not yet an operational authorization service. No agent credentials have been issued and no agent-facing write endpoint is enabled.

### Control-plane delivery status
1. Architecture and threat-control requirements documented — complete.
2. Provider-neutral credential-verifier contract and portable fail-closed scope/environment policy — implemented; namespaced content-read/draft/publish scopes added to the owner registry and access-policy syntax; negative-case tests pass CI.
3. Persistent per-agent registry, scope management, suspension and revocation — implemented as owner-only WordPress management endpoints; authentication provider integration remains pending.
4. Trusted credential verification, agent authentication middleware and read-only agent API — pending; ChatGPT-first policy is documented, but no agent bearer credential is accepted.
5. Scoped agent write API, content-draft adapter, approval workflow, MCP adapter, security verification and staging acceptance — pending.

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
- Namespaced agent scopes for SEO operations and content page read/draft/publish approval; publishing remains a distinct scope.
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


### ChatGPT-first authorization and execution baseline
- `48a389a9af814b11cef492a3899a1cba4eff761a` — documented ChatGPT as the first owner-approved AI operator, requiring verified runtime identity and bounded scopes; explicitly denied all additional agents until individual owner authorization.
- `7931069cd455acddfc61f0b7897b6add979d8466` and `a424785c9b5f355924a8120fd0fee9e8b6c188fd` — added content page read/draft/publish scopes to the owner registry and expanded portable scope syntax.
- `10edd79645558cc73194541e498e4d9c5a5a3b29` and `f1d6593974475f9025480bc360349d6217551f91` — added regression coverage proving draft-write permission does not imply publish approval and registry grants remain explicit.
- `48856822292` — GitHub Actions run passed PHP syntax validation, admin JavaScript syntax validation and isolated core, bootstrap, WordPress adapter, database and agent-policy/registry tests for the scope changes.
- Draft PR #4: https://github.com/jembiTimothy/vestis-elites-frontend/pull/4. It is not merged. No staging or production deployment occurred.
- Current OAuth provider candidate is WorkOS AuthKit/Connect for MCP OAuth and third-party Agent Registration; provider selection is not locked pending account/feature and integration verification. No credentials have been created.
- Live read-only follow-up confirmed homepage page ID 2305 is published with HTTPS permalink; the REST response did not expose Rank Math metadata fields. Jetpack connection is connected/healthy. The actual rendered HTML metadata and infrastructure baseline remain outstanding.
