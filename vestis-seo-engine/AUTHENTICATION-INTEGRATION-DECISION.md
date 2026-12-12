# Agent Authentication Provider Decision

**Decision date:** 11 December 2026  
**Selected provider:** Auth0 Free (provisional, subject to tenant setup and quota confirmation)  
**Canonical development branch:** `feature/independent-seo-engine-core`  
**Target:** Provider-neutral SEO Agent Control Plane

## Cost and quota

Auth0's published Free plan is $0/month, requires no credit card to sign up, and currently includes 1,000 machine-to-machine (M2M) authentications. The M2M allowance is a monthly authentication/token-issuance quota, not permission to request a fresh token on every API call. The integration must cache short-lived access tokens until shortly before expiry and refresh only when necessary. Quota exhaustion can interrupt authentication until reset; monitor usage and fail closed.

No paid Auth0 feature, add-on, custom domain, or upgrade is approved by this decision. If a required security feature is unavailable on Free, stop and report the limitation rather than incur charges or weaken security.

## Selected flow

- OAuth 2.0 Client Credentials for the initial non-interactive server-to-server ChatGPT integration, using a dedicated Auth0 API audience and a dedicated M2M application.
- Short-lived signed access tokens. The SEO Engine validates issuer, audience, expiry, not-before, allowed signing algorithm and key ID against the provider's trusted JWKS.
- Cache provider JWKS with bounded refresh and key-rotation handling; cache issued access tokens by issuer/audience/client context until expiry minus a safety margin.
- No Auth0 Management API access is required by the SEO Engine runtime.
- No refresh token is needed for Client Credentials; obtain a new access token using the client credentials after the cached token expires.
- No token, client secret, private key or credential is committed to GitHub, plugin source, logs or WordPress options.
- Store provider configuration as non-secret issuer/audience identifiers in environment configuration; keep client secret in an environment-level secret store/configuration outside source control and preferably outside the web root.
- Bind each verified `iss` + `sub` identity to one owner-approved registry record, allowed scopes and exact environment. A valid Auth0 token alone does not grant SEO permissions.
- Newly registered agents remain pending. Only the first explicitly owner-authorized identity (ChatGPT) may be activated; all other agents remain denied until separately approved.

## Security and execution requirements

- Use a maintained JWT/JWKS verification library compatible with the plugin's supported PHP baseline. Do not implement JWT cryptography, signature verification or token parsing from scratch.
- Reject missing/malformed bearer credentials, unknown key IDs, unsupported algorithms, wrong issuer/audience, expired/not-yet-valid tokens, unknown registry identities, suspended/revoked agents, missing scopes and environment mismatches.
- Use the existing provider-neutral access policy after trusted credential verification.
- Keep REST as the canonical integration surface. MCP, if later implemented, must call the same capability services and authorization layer; it must not duplicate or bypass authorization.
- Read operations and mutation operations must have separate scopes.
- Mutations must use proposed change sets, property allow-lists, expected-version/hash concurrency checks, risk classification, idempotency, audit events and read-back verification.
- High-impact changes require owner approval bound to the exact change-set hash. Production requires separate credentials/audience, explicit production grant and owner approval.
- Agent write kill switch defaults to off. Authentication alone never enables writes.
- Cache tokens and JWKS to minimize outbound calls and protect shared hosting. Bound request size, execution time, concurrency and scans.

## Owner action required — external account provisioning

The repository implementation can be prepared and tested without live secrets. A tenant owner must still:
1. Create/sign in to an Auth0 account and create a tenant.
2. Create a custom API/audience for the SEO Engine and set a supported signing algorithm (RS256).
3. Create one dedicated Machine-to-Machine application and authorize only the required API scopes.
4. Provide the tenant domain/issuer and API audience to configure the non-secret integration settings.
5. Store the client secret in the approved server-side secret configuration, never in GitHub or chat.

These actions require account-owner authentication and consent. The assistant cannot create the account, accept legal terms, or retrieve/handle a secret from an account it cannot access. Do not share a client secret in chat. If a secure secret-management connection is unavailable, the owner must enter it directly in the hosting environment configuration.

## Acceptance gates before activation

- Unit tests for JWT/JWKS verification: valid token, invalid signature, wrong issuer, wrong audience, expired token, future `nbf`, unknown `kid`, unsupported algorithm, malformed token, JWKS outage and key rotation.
- Registry binding tests: unknown/pending/suspended/revoked identity denied; mismatched issuer/subject/environment denied; only explicit scope grants accepted.
- Token/JWKS cache tests prove reuse and bounded refresh; no secret or bearer token appears in logs or responses.
- REST permission tests prove no agent can reach administrator-only routes through an agent credential and no agent can mutate without the specific mutation scope.
- Change-set, approval-hash, concurrency, idempotency, audit, read-back and kill-switch tests pass.
- Staging identity and credentials are isolated from production.
- Staging integration tests pass before any live WordPress connection is attempted. Production remains untouched and disabled pending separate owner approval.

## Current status

Provider selected for implementation planning; no Auth0 tenant has been provisioned or connected. No client ID, secret, token, issuer or audience has been created. No agent authentication or execution is active. This decision authorizes repository development only; it does not authorize WordPress deployment, production access, or paid services.

## PHP dependency compatibility review

The plugin currently declares PHP 7.4 as its minimum. The current `firebase/php-jwt` major release requires PHP 8.0; its older 6.x line has a published security advisory affecting versions before 7.0. It is therefore not an acceptable default for this plugin while PHP 7.4 compatibility remains a requirement. Do not pin an affected 6.x release merely to preserve the declared baseline.

A candidate, `miladrahimi/php-jwt` 3.4.0, currently declares PHP >=7.4, supports RSA RS256 verification, multiple keys and `kid` handling, and Packagist reports the package was last updated on 4 October 2026. It is not yet approved for production use: its dependency tree, implementation, security history, test coverage, and practical integration with Auth0 JWKS must be reviewed. JWKS-to-verifier key construction and rotation behavior must be tested rather than assumed. The candidate review is not a dependency installation or a completed verifier.

**Current implementation gate:** retain PHP 7.4 compatibility unless a verified production PHP baseline authorizes a deliberate minimum-version change. Do not add JWT parsing/signature code by hand. Do not enable agent authentication until a maintained library and the full negative-case test suite are accepted.

## Auth0 provisioning progress — 12 December 2026

The owner has now created an Auth0 account, a Machine-to-Machine application, and a dedicated Vestis Elites SEO Engine API, and has entered the eight intended API permissions in the Auth0 dashboard. This supersedes the earlier statement that no Auth0 account/application/API had been created.

The screenshots reviewed establish that these dashboard resources exist. They do not yet establish the exact tenant issuer URL, API audience/identifier, saved presence of all eight scopes, M2M grant selection, client credential availability, or a successful token issuance. Those values must be verified from the relevant Auth0 settings before implementation can be configured against a real tenant.

No client secret has been shared or stored. No Auth0 token has been issued to this assistant or the SEO Engine. No agent is authenticated or authorized, and no WordPress site has been changed. Account-owner-only actions remain limited to verifying settings and placing the secret directly into a secure server-side configuration; do not send secrets in chat.


## Source-level dependency review — 12 December 2026

The candidate's tagged v3.4.0 source and Composer manifest have now been inspected directly.

- Runtime requirements are limited to PHP >=7.4, `ext-openssl` and `ext-json`; PHPUnit is a development dependency only. The package declares PSR-4 autoloading and no other runtime Composer packages.
- The library supplies RS256 verification, a verifier factory keyed by `kid`, strict JSON parsing, and a default validator that checks present `exp`, `nbf` and `iat` claims.
- Its parser requires a `typ` header, but its own source permits an absent `alg` header and only checks the algorithm when the header contains one. Our adapter must therefore reject any token unless `alg` is exactly `RS256` before invoking the parser. The adapter must also require a non-empty `kid`, resolve that exact key from the trusted JWKS set, and never select a verifier based on an untrusted algorithm value.
- The default validator does not by itself enforce our exact Auth0 issuer and audience. The adapter must require and validate `iss`, `aud`, `exp`, `nbf`, and the identity claims needed for registry binding, with exact issuer/audience matching and explicit type checks.
- The inspected package source does not provide Auth0 JWKS retrieval, HTTP caching, issuer/audience configuration or our agent registry policy. Those remain small, separate adapter responsibilities and must be tested for cache expiry, bounded refresh, unknown key IDs and rotation.

**Dependency decision:** approve `miladrahimi/php-jwt` 3.4.0 as the preferred verification-library candidate for an isolated implementation spike, not as an already installed or production-approved dependency. It fits the declared PHP baseline and has no extra runtime package dependencies, but the strict adapter and negative-case tests remain mandatory.

**Packaging gate:** the SEO Engine currently has no Composer manifest or vendor autoloader, and its existing GitHub Actions workflow runs standalone PHP tests without Composer. Before adding this dependency, choose one reproducible build/package step that includes the library's vendor files in the distributable plugin while keeping Composer and development dependencies off the production server. Do not hand-copy library source or add an unverified autoloader.

No dependency or runtime code has been added by this review.
