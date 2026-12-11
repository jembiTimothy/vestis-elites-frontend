# Provider-Neutral SEO Agent Control Plane

**Status:** Architecture approved for implementation planning; not yet an operational authorization service.  
**Scope:** The independent SEO engine, its WordPress adapter, and future CMS adapters.  
**Compatibility:** Any AI agent or automation client that can use the documented REST API and supported authorization flow. WordPress and ChatGPT are clients/adapters, not architectural dependencies.

## Objective

Allow the site owner to authorize multiple independent AI agents to inspect and operate SEO capabilities, with separately assignable permissions, expiry, revocation, auditability and bounded execution. No agent receives blanket administrator access by default.

## Security position

Absolute protection against hacking cannot be guaranteed. The engineering objective is defence in depth, least privilege, secure defaults, continuous verification, rapid revocation and recoverability. The security baseline is OWASP ASVS 5.0.0, OWASP API Security Top 10 (2023), and current OAuth 2.0 security best current practice (RFC 9700), reviewed at implementation time.

## Provider-neutral integration model

1. **Core capability layer:** platform-neutral SEO operations and typed input/output contracts.
2. **Authorization server / credential broker:** issues identity-bound, short-lived credentials to named agent clients after owner authorization. Do not implement a home-grown OAuth server or cryptographic protocol.
3. **REST API:** versioned, documented OpenAPI contract. The REST API is the canonical integration surface.
4. **Optional MCP adapter:** maps the same capability contracts to MCP tools. MCP is a protocol adapter, not an authentication or authorization substitute.
5. **CMS adapters:** WordPress first; future CMS adapters implement the same core contracts without changing agent permissions or business logic.
6. **Agent registry:** owner can register, authorize, scope, suspend, rotate and revoke each agent independently.

## Authorization requirements

- Use a standards-based OAuth 2.0 authorization server/provider. Follow RFC 9700 security BCP; use Authorization Code + PKCE for interactive owner grants and an appropriately secured machine-client flow for trusted server agents.
- Never accept a shared permanent master API key, WordPress administrator password, browser cookie, or unrestricted WordPress Application Password as an agent credential.
- Issue short-lived access tokens with explicit issuer, audience, subject/client ID, expiry, not-before, unique token ID and narrow scopes.
- Validate signature/issuer/audience/expiry/not-before and allowed algorithms; reject unsigned tokens and algorithm confusion.
- Keep signing keys outside the repository and web root, rotate them, and support key IDs and emergency revocation.
- Store only credential hashes/references where possible; never log bearer tokens, authorization headers, secrets, refresh tokens or full credential-bearing payloads.
- Refresh-token rotation and reuse detection; revoke a token family after detected reuse.
- Per-agent allow-listed scopes and per-operation authorization. Never trust an agent-supplied role or scope claim unless cryptographically validated.
- Enforce object-level authorization on every entity ID and property-level allow-lists on every write.
- Read-only access is the default. Mutating scopes are separately granted. High-impact actions (output ownership changes, enabling public SEO output, redirect bulk changes, production rollout, plugin changes) require a separate explicit owner approval policy.
- Every write is validated, bounded, rate-limited, idempotent where appropriate, logged with a correlation ID, and followed by read-back verification.
- Agent revocation takes effect immediately; owner can revoke one agent without affecting others.
- Provide per-agent quotas, concurrency limits, request-body limits, timeouts and bounded scans to protect shared hosting.
- Use TLS only; reject insecure transport in production. Apply restrictive CORS (CORS is not authentication), CSRF protection for browser-based owner flows, and strict content-type/request validation.
- No arbitrary PHP execution, SQL execution, shell commands, filesystem access, unrestricted URL fetches or generic proxy endpoint is exposed to agents.
- SSRF controls: outbound requests disabled by default; if a feature requires fetching, use strict scheme/host allow-lists, block private/link-local/loopback/metadata IP ranges, revalidate DNS/redirect targets and cap response size/time.
- Sanitize output and encode by context. Use prepared database queries, capability checks, nonces for cookie-authenticated admin requests, and explicit REST permission callbacks.
- Audit log records actor/client ID, action, target, outcome, timestamp, correlation ID and minimal redacted diff; never record secrets or unnecessary personal data.
- Include a kill switch to disable all agent writes while retaining owner access and read-only diagnostics.

## Initial scope model

Example scopes (final names must be versioned and documented):
- `seo.read`: read content context, metadata, schema, sitemap and audit reports.
- `seo.audit`: run bounded read-only audits.
- `seo.metadata.write`: write approved SEO metadata fields.
- `seo.schema.write`: manage schema settings/overrides, but not activate public output ownership.
- `seo.redirects.write`: manage validated redirects.
- `seo.indexing.write`: manage indexing directives and sitemap controls within policy.
- `seo.publish.approve`: approve a specific staged SEO change set.
- `seo.production.execute`: separately granted, production-only execution scope requiring explicit owner approval and environment binding.

Scopes are not WordPress roles. The owner can grant different combinations to different agents and revoke them independently.

## Execution safety

- Agent writes should create a proposed change set with a diff, target environment, risk classification and validation result.
- Low-risk changes may be auto-executed only under a policy the owner has explicitly enabled.
- High-risk changes require approval bound to the exact change-set hash; any change invalidates that approval.
- Production is a separate environment and credential audience. Staging credentials must never authorize production.
- Use optimistic concurrency (expected version/hash) to prevent overwriting changes made since the agent read the resource.
- After execution, read the resource back and report verified state; failed or ambiguous writes must not be reported as successful.

## Delivery sequence

1. **Control-plane threat model and contract:** document trust boundaries, scopes, risk classes, OpenAPI schema and provider-neutral capability interfaces.
2. **Credential integration:** integrate a maintained OAuth 2.0 authorization provider; owner consent, agent registry, token lifecycle, key rotation and revocation.
3. **Authorization middleware:** central scope checks, object/property authorization, environment binding, rate limits and fail-closed defaults.
4. **Read-only agent API:** health, capability discovery, content inventory, metadata/schema reads and bounded audits.
5. **Write API:** metadata/schema/redirect/indexing mutations with change sets, idempotency, approvals and read-back verification.
6. **MCP adapter:** optional tools over the same core operations; no duplicated business logic.
7. **Security verification:** ASVS 5.0.0-based requirements, OWASP API Top 10 threat tests, dependency/SAST/secrets scanning, abuse tests, penetration test and staging acceptance.
8. **Controlled rollout:** staging first; production remains disabled until separate explicit owner approval.

## Acceptance gates

- A newly registered agent has no permissions until the owner grants them.
- Agent A cannot use Agent B's credentials, scopes, resources or revocation controls.
- Read-only agents cannot mutate any resource.
- Expired, revoked, malformed, wrong-audience, wrong-issuer and tampered tokens are rejected.
- Cross-site/object ID manipulation and unauthorized property writes are rejected.
- Rate, payload, timeout and scan limits are enforced.
- Secrets are absent from logs, error responses, source control and exported diagnostics.
- High-risk changes cannot execute without approval for the exact proposed change set.
- Staging credentials cannot call production resources.
- Revocation and global write kill switch are verified.
- API contract, authorization matrix, threat model, test evidence and recovery procedure are documented.

## Explicit limitations

This architecture reduces risk; it cannot make software impossible to hack. Security also depends on hosting, WordPress core, themes, plugins, credentials, DNS, backups, operating-system patching and operational practices. A qualified independent security assessment is required before production agent write access.
