<?php
/**
 * WordPress REST API adapter.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__ ) . '/services/class-agent-registry.php';
require_once dirname( __DIR__ ) . '/services/class-metadata-settings-service.php';
require_once dirname( __DIR__ ) . '/services/class-settings-store.php';
require_once dirname( __DIR__ ) . '/services/class-metadata-service.php';
require_once dirname( __DIR__ ) . '/services/class-metadata-audit-service.php';
require_once dirname( __DIR__ ) . '/services/class-schema-settings-service.php';
require_once dirname( __DIR__ ) . '/services/class-schema-service.php';
require_once dirname( __DIR__ ) . '/services/class-metadata-output-policy.php';
require_once dirname( __DIR__, 3 ) . '/core/class-metadata-quality-analyzer.php';

final class VE_SEO_Engine_REST_Controller {
	private $metadata_settings;
	private $metadata_service;
	private $quality_analyzer;
	private $metadata_audit;
	private $schema_settings;
	private $schema_service;
	private $output_policy;
	private $agent_registry;

	public function __construct( VE_SEO_Core_Settings_Store_Interface $settings = null ) {
		$settings = $settings ? $settings : new VE_SEO_WordPress_Settings_Store();
		$this->metadata_settings = new VE_SEO_WordPress_Metadata_Settings_Service( $settings );
		$this->metadata_service = new VE_SEO_WordPress_Metadata_Service( $settings );
		$this->quality_analyzer = new VE_SEO_Core_Metadata_Quality_Analyzer();
		$this->metadata_audit = new VE_SEO_WordPress_Metadata_Audit_Service( $this->metadata_service );
		$this->schema_settings = new VE_SEO_WordPress_Schema_Settings_Service( $settings );
		$this->schema_service = new VE_SEO_WordPress_Schema_Service( null, $settings );
		$this->output_policy = new VE_SEO_WordPress_Metadata_Output_Policy( $settings );
		$this->agent_registry = new VE_SEO_WordPress_Agent_Registry();
	}

	public function register_routes() {
		register_rest_route( 've-seo/v1', '/agents', array(
			array(
				'methods' => WP_REST_Server::READABLE,
				'callback' => array( $this, 'list_agents' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
			array(
				'methods' => 'POST',
				'callback' => array( $this, 'register_agent' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
		) );
		register_rest_route( 've-seo/v1', '/agents/(?P<agent_id>vea_[a-f0-9]{32})/status', array(
			'methods' => 'POST',
			'callback' => array( $this, 'update_agent_status' ),
			'permission_callback' => array( $this, 'can_manage' ),
		) );
		register_rest_route( 've-seo/v1', '/agents/(?P<agent_id>vea_[a-f0-9]{32})/scopes', array(
			'methods' => 'POST',
			'callback' => array( $this, 'update_agent_scopes' ),
			'permission_callback' => array( $this, 'can_manage' ),
		) );
		register_rest_route( 've-seo/v1', '/health', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'get_health' ),
			'permission_callback' => array( $this, 'can_manage' ),
		) );
		register_rest_route( 've-seo/v1', '/entities', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'search_entities' ),
			'permission_callback' => array( $this, 'can_manage' ),
		) );
		register_rest_route( 've-seo/v1', '/metadata/(?P<id>\\d+)', array(
			array(
				'methods' => WP_REST_Server::READABLE,
				'callback' => array( $this, 'get_entity_metadata' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
			array(
				'methods' => 'POST',
				'callback' => array( $this, 'save_entity_metadata' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
		) );
		register_rest_route( 've-seo/v1', '/audit/metadata', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'run_metadata_audit' ),
			'permission_callback' => array( $this, 'can_manage' ),
		) );
		register_rest_route( 've-seo/v1', '/schema/settings', array(
			array( 'methods' => WP_REST_Server::READABLE, 'callback' => array( $this, 'get_schema_settings' ), 'permission_callback' => array( $this, 'can_manage' ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'update_schema_settings' ), 'permission_callback' => array( $this, 'can_manage' ) ),
		) );
		register_rest_route( 've-seo/v1', '/schema/preview/(?P<id>\\d+)', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'preview_schema' ),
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

	public function list_agents() {
		$auth_configured = defined( 'VE_SEO_AUTH0_ISSUER' ) && is_string( VE_SEO_AUTH0_ISSUER ) && '' !== VE_SEO_AUTH0_ISSUER && defined( 'VE_SEO_AUTH0_AUDIENCE' ) && is_string( VE_SEO_AUTH0_AUDIENCE ) && '' !== VE_SEO_AUTH0_AUDIENCE && defined( 'VE_SEO_ENGINE_ENVIRONMENT' ) && in_array( VE_SEO_ENGINE_ENVIRONMENT, array( 'staging', 'production' ), true ) && function_exists( 'openssl_verify' );
		return rest_ensure_response( array( 'agents' => $this->agent_registry->list_agents(), 'activation_available' => $auth_configured ) );
	}

	public function register_agent( $request ) {
		$payload = is_object( $request ) && method_exists( $request, 'get_json_params' ) ? $request->get_json_params() : null;
		$result = $this->agent_registry->register( $payload );
		if ( is_wp_error( $result ) ) { return $result; }
		return new WP_REST_Response( $result, 201 );
	}

	public function update_agent_status( $request ) {
		$id = is_object( $request ) && method_exists( $request, 'get_param' ) ? (string) $request->get_param( 'agent_id' ) : '';
		$payload = is_object( $request ) && method_exists( $request, 'get_json_params' ) ? $request->get_json_params() : null;
		if ( ! is_array( $payload ) || ! isset( $payload['status'] ) || ! is_string( $payload['status'] ) ) {
			return new WP_Error( 've_seo_agent_invalid_status_request', 'A status value is required.', array( 'status' => 400 ) );
		}
		$result = $this->agent_registry->update_status( $id, $payload['status'] );
		if ( is_wp_error( $result ) ) { return $result; }
		return rest_ensure_response( $result );
	}

	public function update_agent_scopes( $request ) {
		$id = is_object( $request ) && method_exists( $request, 'get_param' ) ? (string) $request->get_param( 'agent_id' ) : '';
		$payload = is_object( $request ) && method_exists( $request, 'get_json_params' ) ? $request->get_json_params() : null;
		if ( ! is_array( $payload ) || ! isset( $payload['scopes'] ) || ! is_array( $payload['scopes'] ) ) {
			return new WP_Error( 've_seo_agent_invalid_scopes_request', 'A scopes array is required.', array( 'status' => 400 ) );
		}
		$result = $this->agent_registry->update_scopes( $id, $payload['scopes'] );
		if ( is_wp_error( $result ) ) { return $result; }
		return rest_ensure_response( $result );
	}

	public function get_schema_settings() {
		return rest_ensure_response( array( 'settings' => $this->schema_settings->get_settings(), 'output_policy' => $this->output_policy->get_status() ) );
	}

	public function update_schema_settings( $request ) {
		$payload = is_object( $request ) && method_exists( $request, 'get_json_params' ) ? $request->get_json_params() : null;
		if ( ! is_array( $payload ) ) { return new WP_Error( 've_seo_invalid_schema_request', 'A JSON object containing schema settings is required.', array( 'status' => 400 ) ); }
		$result = $this->schema_settings->update_settings( $payload );
		if ( is_wp_error( $result ) ) { return $result; }
		return $this->get_schema_settings();
	}

	public function preview_schema( $request ) {
		$id = is_object( $request ) && method_exists( $request, 'get_param' ) ? absint( $request->get_param( 'id' ) ) : 0;
		$document = $this->schema_service->build_for_post( $id );
		if ( ! $document ) { return new WP_Error( 've_seo_schema_preview_unavailable', 'Schema preview is available only for published pages, posts and products.', array( 'status' => 404 ) ); }
		$diagnostics = $this->schema_service->get_diagnostics( $document );
		$diagnostics['warnings'][] = array( 'code' => 'preview_only', 'message' => 'This response is a preview and does not enable or emit front-end schema.', 'recommendation' => 'Use the output policy status and explicit schema opt-in controls before considering front-end output.' );
		return rest_ensure_response( array( 'entity_id' => $id, 'enabled' => $this->schema_settings->get_settings()['enabled'], 'output_policy' => $this->output_policy->get_status(), 'graph' => $document->to_array(), 'diagnostics' => $diagnostics ) );
	}

	public function run_metadata_audit() {
		return rest_ensure_response( $this->metadata_audit->run() );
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

	public function search_entities( $request ) {
		$search = is_object( $request ) && method_exists( $request, 'get_param' ) ? sanitize_text_field( (string) $request->get_param( 'search' ) ) : '';
		if ( strlen( $search ) < 2 ) {
			return new WP_Error( 've_seo_search_too_short', 'Enter at least two characters to search content.', array( 'status' => 400 ) );
		}
		$query = new WP_Query( array(
			'post_type' => array( 'post', 'page', 'product' ),
			'post_status' => 'publish',
			's' => $search,
			'posts_per_page' => 10,
			'no_found_rows' => true,
			'ignore_sticky_posts' => true,
		) );
		$results = array();
		foreach ( $query->posts as $post ) {
			$results[] = array(
				'id' => (int) $post->ID,
				'type' => (string) $post->post_type,
				'title' => wp_strip_all_tags( get_the_title( $post ) ),
				'permalink' => esc_url_raw( get_permalink( $post ), array( 'http', 'https' ) ),
			);
		}
		return rest_ensure_response( $results );
	}

	public function get_entity_metadata( $request ) {
		$id = is_object( $request ) && method_exists( $request, 'get_param' ) ? absint( $request->get_param( 'id' ) ) : 0;
		$metadata = $this->metadata_service->resolve_for_post( $id );
		if ( ! $metadata ) {
			return new WP_Error( 've_seo_entity_not_found', 'The requested content entity was not found.', array( 'status' => 404 ) );
		}
		$resolved = $metadata->to_array();
		return rest_ensure_response( array(
			'metadata' => $resolved,
			'quality' => $this->quality_analyzer->analyze( $resolved ),
			'permalink' => esc_url_raw( get_permalink( $id ), array( 'http', 'https' ) ),
		) );
	}

	public function save_entity_metadata( $request ) {
		$id = is_object( $request ) && method_exists( $request, 'get_param' ) ? absint( $request->get_param( 'id' ) ) : 0;
		$payload = is_object( $request ) && method_exists( $request, 'get_json_params' ) ? $request->get_json_params() : null;
		if ( ! is_array( $payload ) ) {
			return new WP_Error( 've_seo_invalid_request', 'A JSON object containing metadata overrides is required.', array( 'status' => 400 ) );
		}
		$result = $this->metadata_service->save_for_post( $id, $payload );
		if ( is_wp_error( $result ) ) { return $result; }
		return $this->get_entity_metadata( $request );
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
