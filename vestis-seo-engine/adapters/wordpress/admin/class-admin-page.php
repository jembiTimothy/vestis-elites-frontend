<?php
/**
 * Minimal native WordPress administration screen for global metadata settings.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_WordPress_Admin_Page {
	const PAGE_SLUG = 'vestis-seo-engine';

	public function register_menu() {
		add_menu_page(
			__( 'Vestis SEO Engine', 'vestis-seo-engine' ),
			__( 'Vestis SEO', 'vestis-seo-engine' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-search',
			81
		);
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook_suffix ) { return; }
		$base_url = trailingslashit( VE_SEO_ENGINE_URL ) . 'adapters/wordpress/admin/assets/';
		wp_enqueue_script(
			've-seo-admin',
			$base_url . 'metadata-settings.js',
			array(),
			VE_SEO_ENGINE_VERSION,
			true
		);
		wp_localize_script( 've-seo-admin', 'VESEOAdmin', array(
			'apiUrl' => esc_url_raw( rest_url( 've-seo/v1/settings' ) ),
			'entitiesUrl' => esc_url_raw( rest_url( 've-seo/v1/entities' ) ),
			'metadataUrl' => esc_url_raw( rest_url( 've-seo/v1/metadata/' ) ),
			'auditUrl' => esc_url_raw( rest_url( 've-seo/v1/audit/metadata' ) ),
			'schemaSettingsUrl' => esc_url_raw( rest_url( 've-seo/v1/schema/settings' ) ),
			'schemaPreviewUrl' => esc_url_raw( rest_url( 've-seo/v1/schema/preview/' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'strings' => array(
				'loading' => __( 'Loading settings…', 'vestis-seo-engine' ),
				'saving' => __( 'Saving…', 'vestis-seo-engine' ),
				'saved' => __( 'Settings saved.', 'vestis-seo-engine' ),
				'loadError' => __( 'Could not load settings. Refresh and try again.', 'vestis-seo-engine' ),
				'saveError' => __( 'Could not save settings. Check the values and try again.', 'vestis-seo-engine' ),
			'searchError' => __( 'Could not search content. Try again.', 'vestis-seo-engine' ),
			'noResults' => __( 'No published pages, posts or products matched that search.', 'vestis-seo-engine' ),
			'entityLoaded' => __( 'Entity metadata loaded. Values shown include inherited defaults and templates.', 'vestis-seo-engine' ),
			'entitySaved' => __( 'Entity overrides saved.', 'vestis-seo-engine' ),
			),
		) );
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Vestis Elites SEO Engine', 'vestis-seo-engine' ); ?></h1>
			<p><?php esc_html_e( 'Manage global metadata defaults and templates. Entity-specific overrides are respected.', 'vestis-seo-engine' ); ?></p>
			<div id="ve-seo-settings-status" role="status" aria-live="polite"><?php esc_html_e( 'Loading settings…', 'vestis-seo-engine' ); ?></div>
			<form id="ve-seo-metadata-settings" novalidate>
				<h2><?php esc_html_e( 'Global defaults', 'vestis-seo-engine' ); ?></h2>
				<p>
					<label for="ve-seo-default-title"><strong><?php esc_html_e( 'Fallback SEO title', 'vestis-seo-engine' ); ?></strong></label><br>
					<input class="large-text" type="text" id="ve-seo-default-title" maxlength="300">
				</p>
				<p>
					<label for="ve-seo-default-description"><strong><?php esc_html_e( 'Fallback meta description', 'vestis-seo-engine' ); ?></strong></label><br>
					<textarea class="large-text" rows="3" id="ve-seo-default-description" maxlength="1000"></textarea>
				</p>
				<hr>
				<h2><?php esc_html_e( 'Metadata templates', 'vestis-seo-engine' ); ?></h2>
				<p><?php esc_html_e( 'Templates are used only when an entity does not have its own SEO title or description.', 'vestis-seo-engine' ); ?></p>
				<p>
					<label for="ve-seo-title-template"><strong><?php esc_html_e( 'SEO title template', 'vestis-seo-engine' ); ?></strong></label><br>
					<input class="large-text" type="text" id="ve-seo-title-template" maxlength="300">
				</p>
				<p>
					<label for="ve-seo-description-template"><strong><?php esc_html_e( 'Meta description template', 'vestis-seo-engine' ); ?></strong></label><br>
					<textarea class="large-text" rows="3" id="ve-seo-description-template" maxlength="1000"></textarea>
				</p>
				<?php foreach ( array( 'page' => 'Pages', 'post' => 'Posts', 'product' => 'Products' ) as $type => $label ) : ?>
					<h3><?php echo esc_html( $label ); ?></h3>
					<p><label for="ve-seo-<?php echo esc_attr( $type ); ?>-title-template"><strong><?php esc_html_e( 'SEO title template', 'vestis-seo-engine' ); ?></strong></label><br>
					<input class="large-text" type="text" id="ve-seo-<?php echo esc_attr( $type ); ?>-title-template" maxlength="300"></p>
					<p><label for="ve-seo-<?php echo esc_attr( $type ); ?>-description-template"><strong><?php esc_html_e( 'Meta description template', 'vestis-seo-engine' ); ?></strong></label><br>
					<textarea class="large-text" rows="2" id="ve-seo-<?php echo esc_attr( $type ); ?>-description-template" maxlength="1000"></textarea></p>
				<?php endforeach; ?>
				<p><strong><?php esc_html_e( 'Available tokens:', 'vestis-seo-engine' ); ?></strong> <code>{title}</code> <code>{site_name}</code> <code>{excerpt}</code> <code>{product_name}</code> <code>{category}</code> <code>{sku}</code></p>
				<p><?php esc_html_e( 'Canonical URLs are generated per entity and cannot be set as a global default. Metadata output remains disabled until ownership and staging checks are completed.', 'vestis-seo-engine' ); ?></p>
			<div class="notice notice-info inline">
				<p><strong><?php esc_html_e( 'Search result preview', 'vestis-seo-engine' ); ?></strong></p>
				<div id="ve-seo-global-preview-title" style="font-size:18px;color:#1a0dab;">Vestis Elites</div>
				<div id="ve-seo-global-preview-url" style="color:#006621;">https://vestiselites.com.ng/</div>
				<div id="ve-seo-global-preview-description">Your global meta description preview will appear here.</div>
				<p><small id="ve-seo-global-preview-count"></small></p>
			</div>
				<?php submit_button( __( 'Save metadata settings', 'vestis-seo-engine' ), 'primary', 'submit', false ); ?>
			</form>
			<hr>
			<h2><?php esc_html_e( 'Structured data (Schema.org)', 'vestis-seo-engine' ); ?></h2>
			<p><?php esc_html_e( 'Configure the organization identity used in structured data. Front-end schema output is separately gated by engine ownership and remains disabled unless explicitly enabled.', 'vestis-seo-engine' ); ?></p>
			<div id="ve-seo-schema-status" role="status" aria-live="polite"><?php esc_html_e( 'Loading schema settings…', 'vestis-seo-engine' ); ?></div>
			<form id="ve-seo-schema-settings" novalidate>
				<p><label><input type="checkbox" id="ve-seo-schema-enabled"> <?php esc_html_e( 'Enable Vestis SEO schema output (requires engine ownership and no Rank Math conflict)', 'vestis-seo-engine' ); ?></label></p>
				<p><label for="ve-seo-schema-organization-name"><strong><?php esc_html_e( 'Organization name', 'vestis-seo-engine' ); ?></strong></label><br><input class="regular-text" type="text" id="ve-seo-schema-organization-name" maxlength="160" required></p>
				<p><label for="ve-seo-schema-organization-url"><strong><?php esc_html_e( 'Organization URL', 'vestis-seo-engine' ); ?></strong></label><br><input class="large-text" type="url" id="ve-seo-schema-organization-url" required></p>
				<p><label for="ve-seo-schema-logo-url"><strong><?php esc_html_e( 'Organization logo URL (optional)', 'vestis-seo-engine' ); ?></strong></label><br><input class="large-text" type="url" id="ve-seo-schema-logo-url"></p>
				<p><label for="ve-seo-schema-same-as"><strong><?php esc_html_e( 'Social profile URLs (one per line, maximum 10)', 'vestis-seo-engine' ); ?></strong></label><br><textarea class="large-text" rows="4" id="ve-seo-schema-same-as"></textarea></p>
				<p><?php esc_html_e( 'Output policy:', 'vestis-seo-engine' ); ?> <strong id="ve-seo-schema-policy">Loading…</strong></p>
				<?php submit_button( __( 'Save schema settings', 'vestis-seo-engine' ), 'secondary', 'submit', false ); ?>
			</form>
			<div class="notice notice-info inline">
				<p><strong><?php esc_html_e( 'Schema preview (read-only)', 'vestis-seo-engine' ); ?></strong></p>
				<label for="ve-seo-schema-preview-id"><?php esc_html_e( 'Published page, post or product ID', 'vestis-seo-engine' ); ?></label>
				<input type="number" min="1" step="1" id="ve-seo-schema-preview-id">
				<button type="button" class="button" id="ve-seo-schema-preview-button"><?php esc_html_e( 'Preview schema', 'vestis-seo-engine' ); ?></button>
				<pre id="ve-seo-schema-preview-result" style="max-height:360px;overflow:auto;white-space:pre-wrap;"></pre>
			</div>
			<hr>
			<h2><?php esc_html_e( 'Site-wide metadata audit', 'vestis-seo-engine' ); ?></h2>
			<p><?php esc_html_e( 'Scan up to 1,000 published pages, posts and products for duplicate SEO titles and meta descriptions. The audit is read-only.', 'vestis-seo-engine' ); ?></p>
			<p><button type="button" class="button" id="ve-seo-run-audit"><?php esc_html_e( 'Run metadata audit', 'vestis-seo-engine' ); ?></button></p>
			<div id="ve-seo-audit-results" aria-live="polite"></div>
			<hr>
			<h2><?php esc_html_e( 'Individual page, post and product metadata', 'vestis-seo-engine' ); ?></h2>
			<p><?php esc_html_e( 'Search published content to inspect its effective metadata and save entity-specific overrides.', 'vestis-seo-engine' ); ?></p>
			<p>
				<label for="ve-seo-entity-search"><strong><?php esc_html_e( 'Search content', 'vestis-seo-engine' ); ?></strong></label><br>
				<input type="search" id="ve-seo-entity-search" class="regular-text" minlength="2">
				<button type="button" class="button" id="ve-seo-entity-search-button"><?php esc_html_e( 'Search', 'vestis-seo-engine' ); ?></button>
			</p>
			<div id="ve-seo-entity-results" aria-live="polite"></div>
			<section id="ve-seo-entity-editor" hidden>
				<h3 id="ve-seo-entity-heading"></h3>
				<p id="ve-seo-entity-context"></p>
				<p><label for="ve-seo-entity-title"><strong><?php esc_html_e( 'SEO title override', 'vestis-seo-engine' ); ?></strong></label><br><input class="large-text" type="text" id="ve-seo-entity-title" maxlength="300"></p>
				<p><label for="ve-seo-entity-description"><strong><?php esc_html_e( 'Meta description override', 'vestis-seo-engine' ); ?></strong></label><br><textarea class="large-text" rows="3" id="ve-seo-entity-description" maxlength="1000"></textarea></p>
				<p><label for="ve-seo-entity-canonical"><strong><?php esc_html_e( 'Canonical URL override', 'vestis-seo-engine' ); ?></strong></label><br><input class="large-text" type="url" id="ve-seo-entity-canonical" placeholder="<?php esc_attr_e( 'Leave blank to use the entity permalink', 'vestis-seo-engine' ); ?>"></p>
				<hr>
				<h4><?php esc_html_e( 'Robots directives', 'vestis-seo-engine' ); ?></h4>
				<p><label><input type="checkbox" id="ve-seo-robots-index"> <?php esc_html_e( 'Allow search engines to index this page', 'vestis-seo-engine' ); ?></label></p>
				<p><label><input type="checkbox" id="ve-seo-robots-follow"> <?php esc_html_e( 'Allow search engines to follow links', 'vestis-seo-engine' ); ?></label></p>
				<h4><?php esc_html_e( 'Open Graph (Facebook and other social previews)', 'vestis-seo-engine' ); ?></h4>
				<p><label for="ve-seo-og-title"><strong><?php esc_html_e( 'Social title', 'vestis-seo-engine' ); ?></strong></label><br><input class="large-text" type="text" id="ve-seo-og-title" maxlength="300"></p>
				<p><label for="ve-seo-og-description"><strong><?php esc_html_e( 'Social description', 'vestis-seo-engine' ); ?></strong></label><br><textarea class="large-text" rows="2" id="ve-seo-og-description" maxlength="1000"></textarea></p>
				<p><label for="ve-seo-og-image"><strong><?php esc_html_e( 'Social image URL', 'vestis-seo-engine' ); ?></strong></label><br><input class="large-text" type="url" id="ve-seo-og-image"></p>
				<h4><?php esc_html_e( 'X / Twitter card', 'vestis-seo-engine' ); ?></h4>
				<p><label for="ve-seo-twitter-card"><strong><?php esc_html_e( 'Card type', 'vestis-seo-engine' ); ?></strong></label><br>
					<select id="ve-seo-twitter-card"><option value="summary">Summary</option><option value="summary_large_image">Summary with large image</option><option value="app">App</option><option value="player">Player</option></select>
				</p>
				<p><label for="ve-seo-twitter-title"><strong><?php esc_html_e( 'Card title', 'vestis-seo-engine' ); ?></strong></label><br><input class="large-text" type="text" id="ve-seo-twitter-title" maxlength="300"></p>
				<p><label for="ve-seo-twitter-description"><strong><?php esc_html_e( 'Card description', 'vestis-seo-engine' ); ?></strong></label><br><textarea class="large-text" rows="2" id="ve-seo-twitter-description" maxlength="1000"></textarea></p>
				<p><label for="ve-seo-twitter-image"><strong><?php esc_html_e( 'Card image URL', 'vestis-seo-engine' ); ?></strong></label><br><input class="large-text" type="url" id="ve-seo-twitter-image"></p>
				<div class="notice notice-info inline">
					<p><strong><?php esc_html_e( 'Search result preview', 'vestis-seo-engine' ); ?></strong></p>
					<div id="ve-seo-entity-preview-title" style="font-size:18px;color:#1a0dab;"></div>
					<div id="ve-seo-entity-preview-url" style="color:#006621;"></div>
					<div id="ve-seo-entity-preview-description"></div>
					<p><small id="ve-seo-entity-preview-count"></small></p>
				</div>
				<p><?php esc_html_e( 'These fields show effective values. Saving them creates explicit overrides. Leave a field empty to inherit its global or template value.', 'vestis-seo-engine' ); ?></p>
				<div class="notice notice-warning inline" id="ve-seo-quality-panel" aria-live="polite"><p><?php esc_html_e( 'Metadata quality assessment will appear here.', 'vestis-seo-engine' ); ?></p></div>
				<button type="button" class="button button-primary" id="ve-seo-entity-save"><?php esc_html_e( 'Save entity overrides', 'vestis-seo-engine' ); ?></button>
			</section>
		</div>
		<?php
	}
}
