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

	public function __construct( VE_SEO_WordPress_Schema_Service $service = null, VE_SEO_WordPress_Metadata_Output_Policy $policy = null ) {
		$this->service = $service ? $service : new VE_SEO_WordPress_Schema_Service();
		$this->policy = $policy ? $policy : new VE_SEO_WordPress_Metadata_Output_Policy();
	}

	/** Attach output only when the shared ownership policy explicitly permits it. */
	public function register() {
		add_action( 'wp_head', array( $this, 'render' ), 30 );
	}

	public function render() {
		if ( ! $this->policy->can_render() || ! function_exists( 'is_singular' ) || ! is_singular( array( 'page', 'post', 'product' ) ) ) { return; }
		$post_id = get_queried_object_id();
		if ( ! $post_id ) { return; }
		$document = $this->service->build_for_post( $post_id );
		if ( ! $document ) { return; }
		$json = $document->to_json();
		if ( ! is_string( $json ) || '' === $json ) { return; }
		echo "<script type=\"application/ld+json\">" . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoder applies JSON_HEX_* flags.
	}
}
