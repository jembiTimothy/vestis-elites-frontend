<?php
/**
 * Fail-closed front-end JSON-LD output adapter.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once __DIR__ . '/class-schema-service.php';
require_once __DIR__ . '/class-metadata-output-policy.php';

final class VE_SEO_WordPress_Schema_Output {
	private $service;
	private $policy;
	private $schema_settings;

	public function __construct( VE_SEO_WordPress_Schema_Service $service = null, VE_SEO_WordPress_Metadata_Output_Policy $policy = null, VE_SEO_WordPress_Schema_Settings_Service $schema_settings = null ) {
		$settings = new VE_SEO_WordPress_Settings_Store();
		$this->service = $service ? $service : new VE_SEO_WordPress_Schema_Service( null, $settings );
		$this->policy = $policy ? $policy : new VE_SEO_WordPress_Metadata_Output_Policy( $settings );
		$this->schema_settings = $schema_settings ? $schema_settings : new VE_SEO_WordPress_Schema_Settings_Service( $settings );
	}

	public function register() { add_action( 'wp_head', array( $this, 'render' ), 30 ); }

	public function render() {
		if ( ! $this->schema_settings->get_settings()['enabled'] || ! $this->policy->can_render() || ! function_exists( 'is_singular' ) || ! is_singular( array( 'page', 'post', 'product' ) ) ) { return; }
		$post_id = get_queried_object_id();
		if ( ! $post_id ) { return; }
		$document = $this->service->build_for_post( $post_id );
		if ( ! $document ) { return; }
		$json = $document->to_json();
		if ( ! is_string( $json ) || '' === $json ) { return; }
		echo "<script type=\"application/ld+json\">" . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoder applies JSON_HEX_* flags.
	}
}
