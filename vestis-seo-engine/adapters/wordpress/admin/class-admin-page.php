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
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'strings' => array(
				'loading' => __( 'Loading settings…', 'vestis-seo-engine' ),
				'saving' => __( 'Saving…', 'vestis-seo-engine' ),
				'saved' => __( 'Settings saved.', 'vestis-seo-engine' ),
				'loadError' => __( 'Could not load settings. Refresh and try again.', 'vestis-seo-engine' ),
				'saveError' => __( 'Could not save settings. Check the values and try again.', 'vestis-seo-engine' ),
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
				<p><strong><?php esc_html_e( 'Available tokens:', 'vestis-seo-engine' ); ?></strong> <code>{title}</code> <code>{site_name}</code> <code>{excerpt}</code> <code>{product_name}</code> <code>{category}</code> <code>{sku}</code></p>
				<p><?php esc_html_e( 'Canonical URLs are generated per entity and cannot be set as a global default. Metadata output remains disabled until ownership and staging checks are completed.', 'vestis-seo-engine' ); ?></p>
				<?php submit_button( __( 'Save metadata settings', 'vestis-seo-engine' ), 'primary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}
}
