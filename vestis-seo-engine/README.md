# Vestis Elites SEO Engine

Independent, modular SEO management engine for Vestis Elites. The plugin is isolated from the existing Vestis Elites Frontend plugin and does not call Rank Math APIs.

## Current release

**0.1.0 — Core foundation**

Included:
- WordPress plugin bootstrap and lifecycle adapter.
- Engine-owned, versioned database installation.
- Dedicated settings and structured event-log tables.
- Platform-neutral module, settings-store and logger contracts.
- WordPress persistence, logging, REST and lifecycle adapters.
- Versioned REST namespace: `/wp-json/ve-seo/v1`.
- Administrator-protected health endpoint: `GET /wp-json/ve-seo/v1/health`.

Not yet included:
- Metadata output or editing.
- Schema generation.
- Sitemap or robots.txt control.
- Redirect management.
- Crawl/indexing controls.
- Dashboard UI.
- Rank Math migration or deactivation.

## Design boundaries

- `core/` contains platform-neutral contracts and registry logic only. It must not call WordPress functions, depend on WordPress globals, or reference WordPress runtime classes.
- `adapters/wordpress/` contains all WordPress-specific persistence, database schema, logging, HTTP/REST and lifecycle implementations.
- The root plugin file is the WordPress entry point and composition root; it loads core contracts and the WordPress adapter.
- Feature modules depend on core contracts, not WordPress implementation classes.
- Engine data uses its own `ve_seo_*` tables and version option.
- Existing site plugin files and behavior remain untouched.
- No SEO output is enabled by this foundation release.

## Installation and smoke test

1. Install/activate this plugin only on the staging site, after staging deployment and rollback procedures are verified and approved.
2. Confirm activation creates `{prefix}ve_seo_settings` and `{prefix}ve_seo_logs`.
3. As an administrator, request `/wp-json/ve-seo/v1/health`.
4. Confirm the response reports status `ok`, version `0.1.0`, and an empty module list.
5. As a logged-out or non-administrator user, confirm the endpoint returns an authorization error.
6. Confirm existing frontend, search, cart, products and page rendering are unchanged.

Do not install on production without explicit deployment approval.

## Database schema

### `{prefix}ve_seo_settings`
Stores engine-owned configuration as key/value records. Values are not autoloaded through WordPress options.

### `{prefix}ve_seo_logs`
Stores severity, event identifier, JSON context and UTC timestamp. Never place credentials, access tokens, personal customer data or full request payloads in log context.

## Automated checks

The repository workflow runs PHP syntax validation, isolated core/adapter contract tests, a portable-core dependency boundary test, and a plugin bootstrap smoke test. These checks do not replace integration testing against a real WordPress staging installation.

## Extension contract

Modules implement `VE_SEO_Engine_Module_Interface` and register through the `ve_seo_engine_register_modules` action. Module IDs must be stable and unique.

## Versioning

Database schema changes must increment `VE_SEO_Engine_Database::DB_VERSION` and remain safe to apply repeatedly through `dbDelta()`.
