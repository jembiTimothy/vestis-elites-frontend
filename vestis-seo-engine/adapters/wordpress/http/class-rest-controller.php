<?php
/**
 * WordPress REST API adapter.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_Engine_REST_Controller {
	public function register_routes() {
		register_rest_route( 've-seo/v1', '/health', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'get_health' ),
			'permission_callback' => array( $this, 'can_manage' ),
		) );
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
