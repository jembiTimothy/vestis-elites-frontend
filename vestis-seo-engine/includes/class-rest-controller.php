<?php
/**
 * Versioned REST API routes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class VE_SEO_Engine_REST_Controller {
	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			've-seo/v1',
			'/health',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_health' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
	}

	/**
	 * Restrict management endpoints to administrators.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Return non-sensitive engine status.
	 *
	 * @return WP_REST_Response
	 */
	public function get_health() {
		return rest_ensure_response(
			array(
				'status'  => 'ok',
				'engine'  => 'vestis-elites-seo-engine',
				'version' => VE_SEO_ENGINE_VERSION,
				'modules' => VE_SEO_Engine::instance()->get_module_ids(),
			)
		);
	}
}
