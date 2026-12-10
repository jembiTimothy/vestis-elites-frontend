<?php
/**
 * WordPress REST API adapter.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__, 2 ) . '/services/class-metadata-settings-service.php';
require_once dirname( __DIR__, 2 ) . '/services/class-settings-store.php';

final class VE_SEO_Engine_REST_Controller {
	private $metadata_settings;

	public function __construct() {
		$this->metadata_settings = new VE_SEO_WordPress_Metadata_Settings_Service( new VE_SEO_WordPress_Settings_Store() );
	}

	public function register_routes() {
		register_rest_route( 've-seo/v1', '/health', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'get_health' ),
			'permission_callback' => array( $this, 'can_manage' ),
		) );
		register_rest_route( 've-seo/v1', '/settings', array(
			array(
				'methods' => WP_REST_Server::READABLE,
				'callback' => array( $this, 'get_metadata_settings' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
			array(
				'methods' => 'POST',
				'callback' => array( $this, 'update_metadata_settings' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
		) );
	}

	public function get_metadata_settings() {
		return rest_ensure_response( $this->metadata_settings->get_settings() );
	}

	public function update_metadata_settings( $request ) {
		$payload = is_object( $request ) && method_exists( $request, 'get_json_params' ) ? $request->get_json_params() : null;
		if ( ! is_array( $payload ) ) {
			return new WP_Error( 've_seo_invalid_request', 'A JSON object containing metadata settings is required.', array( 'status' => 400 ) );
		}
		$result = $this->metadata_settings->update_settings( $payload );
		if ( is_wp_error( $result ) ) { return $result; }
		return rest_ensure_response( $this->metadata_settings->get_settings() );
	}

	public function can_manage() {
		return current_user_can( 'manage_options' );
	}

	public function get_health() {
		return rest_ensure_response( array(
			'status' => 'ok',
			'engine' => 'vestis-elites-seo-engine',
			'version' => VE_SEO_ENGINE_VERSION,
			'modules' => VE_SEO_Engine::instance()->get_module_ids(),
		) );
	}
}
