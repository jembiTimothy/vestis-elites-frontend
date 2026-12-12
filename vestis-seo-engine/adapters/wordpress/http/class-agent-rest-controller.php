<?php
/**
 * Scoped, read-only agent REST API. Owner/admin routes remain separate.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_Engine_Agent_REST_Controller {
	private $authenticator;
	private $metadata_service;
	private $quality_analyzer;
	private $metadata_audit;
	private $schema_service;
	private $schema_settings;
	private $output_policy;

	public function __construct() {
		$settings = new VE_SEO_WordPress_Settings_Store();
		$this->authenticator = new VE_SEO_WordPress_Agent_Authenticator(
			new VE_SEO_WordPress_Auth0_Credential_Verifier()
		);
		$this->metadata_service = new VE_SEO_WordPress_Metadata_Service( $settings );
		$this->quality_analyzer = new VE_SEO_Core_Metadata_Quality_Analyzer();
		$this->metadata_audit = new VE_SEO_WordPress_Metadata_Audit_Service( $this->metadata_service );
		$this->schema_service = new VE_SEO_WordPress_Schema_Service( null, $settings );
		$this->schema_settings = new VE_SEO_WordPress_Schema_Settings_Service( $settings );
		$this->output_policy = new VE_SEO_WordPress_Metadata_Output_Policy( $settings );
	}

	public function register_routes() {
		register_rest_route( 've-seo/v1', '/agent/capabilities', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'capabilities' ),
			'permission_callback' => array( $this, 'can_read' ),
		) );
		register_rest_route( 've-seo/v1', '/agent/entities', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'entities' ),
			'permission_callback' => array( $this, 'can_read' ),
			'args' => array( 'search' => array( 'required' => true, 'type' => 'string' ) ),
		) );
		register_rest_route( 've-seo/v1', '/agent/metadata/(?P<id>\\d+)', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'metadata' ),
			'permission_callback' => array( $this, 'can_read' ),
		) );
		register_rest_route( 've-seo/v1', '/agent/audit/metadata', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'audit' ),
			'permission_callback' => array( $this, 'can_audit' ),
		) );
		register_rest_route( 've-seo/v1', '/agent/schema/preview/(?P<id>\\d+)', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array( $this, 'schema_preview' ),
			'permission_callback' => array( $this, 'can_read' ),
		) );
	}

	private function authorize( $request, $scope ) {
		$environment = defined( 'VE_SEO_ENGINE_ENVIRONMENT' ) ? VE_SEO_ENGINE_ENVIRONMENT : '';
		if ( ! in_array( $environment, array( 'staging', 'production' ), true ) ) {
			return new WP_Error( 've_seo_agent_environment_unconfigured', 'Agent API environment is not configured.', array( 'status' => 503 ) );
		}
		$token = VE_SEO_WordPress_Agent_Authenticator::bearer_from_request( $request );
		if ( null === $token ) {
			return new WP_Error( 've_seo_agent_unauthorized', 'A bearer access token is required.', array( 'status' => 401 ) );
		}
		return $this->authenticator->authenticate( $token, $scope, $environment );
	}

	public function can_read( $request ) {
		$result = $this->authorize( $request, 'seo.read' );
		return is_wp_error( $result ) ? $result : true;
	}

	public function can_audit( $request ) {
		$result = $this->authorize( $request, 'seo.audit' );
		return is_wp_error( $result ) ? $result : true;
	}

	public function capabilities() {
		return rest_ensure_response( array(
			'api_version' => '1',
			'read_only' => true,
			'capabilities' => array( 'content_inventory', 'metadata_read', 'metadata_audit', 'schema_preview' ),
			'write_api' => 'not_available',
		) );
	}

	public function entities( $request ) {
		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
		if ( strlen( $search ) < 2 || strlen( $search ) > 100 ) {
			return new WP_Error( 've_seo_agent_search_invalid', 'Search must contain between 2 and 100 characters.', array( 'status' => 400 ) );
		}
		$query = new WP_Query( array(
			'post_type' => array( 'post', 'page', 'product' ),
			'post_status' => 'publish',
			's' => $search,
			'posts_per_page' => 10,
			'no_found_rows' => true,
			'ignore_sticky_posts' => true,
		) );
		$items = array();
		foreach ( $query->posts as $post ) {
			$items[] = array(
				'id' => (int) $post->ID,
				'type' => (string) $post->post_type,
				'title' => wp_strip_all_tags( get_the_title( $post ) ),
				'permalink' => esc_url_raw( get_permalink( $post ), array( 'http', 'https' ) ),
			);
		}
		return rest_ensure_response( array( 'items' => $items, 'limit' => 10 ) );
	}

	public function metadata( $request ) {
		$id = absint( $request->get_param( 'id' ) );
		$post = get_post( $id );
		if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page', 'product' ), true ) || 'publish' !== $post->post_status ) {
			return new WP_Error( 've_seo_agent_entity_not_found', 'Published content entity was not found.', array( 'status' => 404 ) );
		}
		$metadata = $this->metadata_service->resolve_for_post( $id );
		if ( ! $metadata ) { return new WP_Error( 've_seo_agent_metadata_unavailable', 'Metadata could not be resolved.', array( 'status' => 404 ) ); }
		$data = $metadata->to_array();
		return rest_ensure_response( array(
			'entity_id' => $id,
			'metadata' => $data,
			'quality' => $this->quality_analyzer->analyze( $data ),
			'permalink' => esc_url_raw( get_permalink( $id ), array( 'http', 'https' ) ),
		) );
	}

	public function audit() {
		return rest_ensure_response( $this->metadata_audit->run() );
	}

	public function schema_preview( $request ) {
		$id = absint( $request->get_param( 'id' ) );
		$post = get_post( $id );
		if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page', 'product' ), true ) || 'publish' !== $post->post_status ) {
			return new WP_Error( 've_seo_agent_entity_not_found', 'Published content entity was not found.', array( 'status' => 404 ) );
		}
		$document = $this->schema_service->build_for_post( $id );
		if ( ! $document ) { return new WP_Error( 've_seo_agent_schema_unavailable', 'Schema preview is unavailable.', array( 'status' => 404 ) ); }
		$diagnostics = $this->schema_service->get_diagnostics( $document );
		$diagnostics['warnings'][] = array( 'code' => 'preview_only', 'message' => 'This is a read-only preview; it does not enable front-end schema output.' );
		return rest_ensure_response( array(
			'entity_id' => $id,
			'enabled' => $this->schema_settings->get_settings()['enabled'],
			'output_policy' => $this->output_policy->get_status(),
			'graph' => $document->to_array(),
			'diagnostics' => $diagnostics,
		) );
	}
}
