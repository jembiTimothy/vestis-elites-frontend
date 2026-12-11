# Vestis Elites SEO Engine

Independent, modular SEO management engine for Vestis Elites. The plugin is isolated from the existing Vestis Elites Frontend plugin and does not call Rank Math APIs.

## Current release

**0.1.0 — Core foundation, metadata resolution and WordPress content context**

Recent development adds nested social/robots metadata editing and an advisory per-entity metadata quality assessment. Quality checks count UTF-8 code points, treat noindex as a human-review notice rather than an automatic quality penalty, and assess the entity-specific canonical permalink supplied by the WordPress adapter.

Included:
- WordPress plugin bootstrap and lifecycle adapter.
- Engine-owned, versioned database installation with post-install table verification.
- Dedicated settings and structured event-log tables.
- Platform-neutral module, settings-store, logger and metadata-repository contracts.
- Portable metadata value object for titles, descriptions, canonical URLs, robots directives, Open Graph and Twitter fields.
- Field-level global defaults and explicit entity override resolution, including explicit boolean `false` values.
- Allow-listed metadata templates with `{title}`, `{site_name}`, `{excerpt}`, `{product_name}`, `{category}` and `{sku}` tokens.
- Portable Schema.org JSON-LD document model with bounded graph size/depth, supported-type validation and script-context-safe JSON encoding.
- WordPress schema graph generation for Organization, WebSite, WebPage, Article, Product, Offer, ImageObject and BreadcrumbList nodes using published content and WooCommerce product data.
- Fail-closed schema output adapter that shares the existing explicit engine-ownership and Rank Math conflict policy; output remains disabled by default.
- WordPress content-context adapter for posts, pages and WooCommerce products.
- Composed WordPress metadata service that resolves templates, entity overrides and entity-specific canonical permalinks.
- WordPress metadata repository adapter using namespaced engine settings records.
- Fail-closed metadata output ownership policy.
- WordPress persistence, logging, REST and lifecycle adapters.
- Versioned REST namespace: `/wp-json/ve-seo/v1`.
- Administrator-protected health endpoint: `GET /wp-json/ve-seo/v1/health`.
- Administrator-protected metadata settings endpoints: `GET` and `POST /wp-json/ve-seo/v1/settings`.
- Administrator-protected content search: `GET /wp-json/ve-seo/v1/entities?search=...`.
- Administrator-protected entity metadata endpoints: `GET` and `POST /wp-json/ve-seo/v1/metadata/{id}`. A metadata GET includes an advisory `quality` object with score, grade, issue list and corrective guidance. The administrator-only `GET /wp-json/ve-seo/v1/audit/metadata` endpoint performs a read-only duplicate title/description scan across published pages, posts and products in batches of 100, with a hard cap of 1,000 entities per run.

Current gaps and pending acceptance:
- Real WordPress staging acceptance for metadata and schema output, including Google Rich Results Test / Schema Markup Validator evidence.
- Trusted OAuth identity integration, ChatGPT runtime authentication, authorization middleware and agent-facing API; the existing owner-managed agent registry is not an authentication service.
- Controlled WordPress content adapter for draft creation/update and page-builder-aware SEO validation.
- Sitemap and robots.txt controls.
- Redirect management and crawl/indexing controls.
- Expanded SEO audit coverage, reporting and analytics.
- Rank Math migration/deactivation and SEO output ownership transfer; these remain separately approval-gated.
- Live production PHP, WordPress core, database and hosting-resource baseline.



## Metadata administration

The WordPress dashboard menu **Vestis SEO** provides a native settings screen for global fallback title/description values and title/description templates, with live search-result previews and character counts. It also searches published pages, posts and WooCommerce products, loads effective metadata and supports entity-specific title, description and canonical overrides. The editor submits only fields changed by the administrator. It loads only on its own admin page and communicates with the versioned REST API using the WordPress REST nonce. The endpoints require the `manage_options` capability. Templates are validated against the allow-listed token set before settings are persisted. This interface does not enable front-end output or change Rank Math ownership.

## Entity metadata editing

The administration screen searches published WordPress pages, posts and WooCommerce products. Selecting an entity loads its effective metadata after global defaults, templates and saved overrides have been resolved. The editor compares the submitted values with the loaded values and sends only fields that changed. The service preserves existing field-level provenance and partial nested overrides. Entity writes validate field names, types, lengths and canonical URL schemes. Robots index/follow directives, Open Graph fields and X/Twitter card fields are editable. The metadata response includes a quality assessment for title/description presence and advisory lengths, canonical validity, noindex review and Open Graph title/image coverage. Lengths are measured as UTF-8 code points. An intentional noindex directive is flagged for review but is not automatically treated as a quality defect. The search, metadata and site-wide audit routes require `manage_options`; the editor and audit do not expose draft or private content. Duplicate detection normalizes case, punctuation, whitespace and HTML entities; it reports affected entities and URLs without changing content. The audit is capped to protect shared hosting and reports when the cap is reached.

## Metadata resolution rules

- Global metadata defaults provide shared title, description, robots and social defaults. Explicit entity values override matching fields; omitted fields inherit.
- Empty entity text does not erase an inherited value. Explicit boolean `false` remains a valid override for robots directives.
- Resolution precedence is explicit entity metadata, matching content-type template, legacy generic/global template, then native WordPress title/excerpt context. Each field resolves independently; an empty or missing type-specific template falls back to its generic counterpart. Explicit entity values always win.
- Template tokens are allow-listed. Unknown or missing tokens resolve to empty text; HTML markup is stripped from token values.
- Canonical URLs are entity-specific. A global canonical URL is never inherited by every page or product. The WordPress adapter uses the entity permalink unless an explicit entity canonical override is saved.
- WooCommerce-specific product name and SKU values are retrieved only in the WordPress adapter. The portable core remains CMS-independent.
- Template configuration remains stored under `metadata_templates`. Legacy top-level `title` and `description` template keys remain supported; optional `page`, `post` and `product` groups provide type-specific `title` and `description` values. Global defaults are stored under `global_metadata_defaults`.

## Structured data and schema

The portable core represents Schema.org JSON-LD as a validated graph document. It fixes the context to `https://schema.org`, permits only the supported schema node types, rejects unsupported PHP objects/resources and control characters, bounds graph size and nesting depth, and serializes with JSON_HEX flags to prevent a value from terminating the enclosing script element.

The WordPress adapter builds entity-specific graphs for published pages, posts and WooCommerce products. Shared graph nodes describe the Organization, WebSite and WebPage. Posts receive Article data; products receive Product and, when a valid WooCommerce price is available, Offer data with the store currency and stock availability. A BreadcrumbList is included. Featured images are included only when WordPress reports a valid featured image URL. The builder does not write content or persist schema.

The WordPress **Vestis SEO** administration screen includes Schema Settings for explicit schema opt-in, Organization name and URL, optional logo URL, social profile URLs, output-policy status, Rank Math conflict visibility, and a read-only schema preview by published content ID. Schema settings default to disabled. The administrator-only REST endpoints are `GET` and `POST /wp-json/ve-seo/v1/schema/settings` and `GET /wp-json/ve-seo/v1/schema/preview/{id}`. Preview does not save settings or enable output. Its diagnostics separate structural validity from advisory completeness warnings and include a code, explanation and corrective recommendation for each warning. The preview also explicitly states that it does not emit front-end schema.\n\nBreadcrumbs include published page ancestors and available post/product taxonomy trails, with bounded ancestor traversal and defensive handling when taxonomy APIs or terms are unavailable. The front-end adapter is registered on `wp_head`, but emits JSON-LD only for singular supported content when the existing explicit output-ownership policy allows the Vestis engine and Rank Math is not detected. The default owner is `disabled`; therefore registering the adapter does not itself enable schema output.

 
## Schema preview and staging acceptance

The schema preview is an administrator-only, read-only inspection tool. It accepts a published page, post or WooCommerce product ID and returns the generated graph, current opt-in state, output-policy status and quality diagnostics. A structurally valid graph can still carry advisory warnings; warnings do not imply that Google will award a rich result.

Before Phase 6 can be accepted, perform these checks on a real WordPress staging installation:

1. Install the feature branch on staging only, with a verified backup and rollback path. Do not install on production.
2. Open **Vestis SEO → Schema Settings** as an administrator. Confirm schema output is disabled by default and the current output owner/Rank Math conflict is visible.
3. Save a valid Organization name and canonical URL; optionally save a logo and public social profile URLs. Confirm settings reload accurately after navigation.
4. Preview at least one published page, one published post and one published WooCommerce product. Confirm the graph types match the content type, entity URLs are correct, product offer currency matches WooCommerce, and breadcrumbs follow the available parent/category hierarchy.
5. Preview a draft, private or missing content ID. The endpoint must refuse to generate a preview for it.
6. Review each diagnostic code and recommendation. Add missing descriptions or featured images where appropriate; confirm diagnostics update on the next preview.
7. Confirm preview requests do not change settings and do not cause front-end JSON-LD output.
8. Confirm the front-end output remains blocked while ownership is disabled, Rank Math is detected, or ownership is otherwise invalid.
9. Use Google's Rich Results Test and Schema Markup Validator against staging URLs only after any intentional output test has been explicitly approved. Review parsing errors, warnings and unsupported rich-result types; passing a validator is not a guarantee of rich-result eligibility or display.
10. Record screenshots, endpoint responses, tested content IDs, validator results, plugin versions and any conflicts in the Phase 6 acceptance record. Production activation remains a separate approval gate.

Automated CI verifies deterministic core and adapter behavior. It does not substitute for these real-site staging checks.

## Metadata ownership and Rank Math safety

Metadata output is disabled by default. The ownership setting is `metadata_output_owner` and accepts only `disabled`, `rank_math` or `vestis_engine`. The same fail-closed policy gates the schema output adapter; schema is not emitted while ownership is disabled, assigned to Rank Math, invalid, or Rank Math is detected.

The WordPress policy blocks engine output whenever Rank Math is detected, even if the engine has been configured as the owner. Engine output can only be enabled when the ownership value is explicitly set to `vestis_engine` and Rank Math is no longer detected. This policy does not deactivate Rank Math or migrate its data. Do not change ownership or activate output until migration and staging verification are complete.


## AI agent execution and authorization

The provider-neutral AI agent control-plane architecture, security requirements, permission model and staged delivery gates are documented in [AGENT-CONTROL-PLANE.md](AGENT-CONTROL-PLANE.md). The design supports multiple independently authorized AI agents and future CMS adapters; it does not make WordPress or any single AI provider a requirement. This specification is not an operational authorization API: agent write access remains unavailable until the OAuth integration, authorization middleware, audit controls and security acceptance tests are implemented.

## Design boundaries

- `core/` contains platform-neutral contracts, value objects and registry logic only. It must not call WordPress functions, depend on WordPress globals, or reference WordPress runtime classes.
- `adapters/wordpress/` contains all WordPress-specific persistence, database schema, logging, HTTP/REST, lifecycle and output-policy implementations.
- The root plugin file is the WordPress entry point and composition root; it loads core contracts and the WordPress adapter.
- Feature modules depend on core contracts, not WordPress implementation classes.
- Engine data uses its own `ve_seo_*` tables and version option. Entity metadata is currently namespaced in the settings table; it does not create a third table.
- Existing site plugin files and behavior remain untouched.
- No SEO output is enabled by this foundation release.

## Installation and smoke test

1. Install/activate this plugin only on the staging site, after staging deployment and rollback procedures are verified and approved.
2. Confirm activation creates `{prefix}ve_seo_settings` and `{prefix}ve_seo_logs`.
3. As an administrator, request `/wp-json/ve-seo/v1/health`.
4. Confirm the response reports status `ok`, version `0.1.0`, and the current module list.
5. As a logged-out or non-administrator user, confirm the endpoint returns an authorization error.
6. Confirm existing frontend, search, cart, products and page rendering are unchanged.

Do not install on production without explicit deployment approval.

## Database schema

### `{prefix}ve_seo_settings`
Stores engine-owned configuration and entity metadata as namespaced key/value records. Values are not autoloaded through WordPress options.

### `{prefix}ve_seo_logs`
Stores severity, event identifier, JSON context and UTC timestamp. Never place credentials, access tokens, personal customer data or full request payloads in log context.

The installer advances the stored schema version only after it confirms that both required tables exist.

## Automated checks

The repository workflow runs PHP syntax validation, isolated core and adapter tests, metadata normalization and ownership-policy tests, database installation/upgrade tests, a portable-core dependency boundary test, and a plugin bootstrap smoke test. These checks do not replace integration testing against a real WordPress staging installation.

## Extension contract

Portable modules implement `VE_SEO_Core_Module_Interface`. WordPress adapter modules may implement `VE_SEO_Engine_Module_Interface`, which extends the portable contract. Modules register through the `ve_seo_engine_register_modules` action. Module IDs must be stable and unique.

## Versioning

Database schema changes must increment `VE_SEO_Engine_Database::DB_VERSION` and remain safe to apply repeatedly through `dbDelta()`. The installer must verify required tables before recording the new schema version.
