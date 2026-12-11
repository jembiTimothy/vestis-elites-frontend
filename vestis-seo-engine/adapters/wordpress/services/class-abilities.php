<?php
/**
 * Read-only WordPress Abilities API bridge for the SEO engine.
 *
 * This bridge exposes audited read operations to the WordPress MCP Adapter.
 * Write operations remain unavailable until a trusted agent credential
 * verifier and explicit per-agent authorization are implemented.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_WordPress_Abilities {
	public function register_hooks() {
		if ( ! function_exists( 'wp_register_ability' ) || ! function_exists( 'add_action' ) ) { return; }
		add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
	}

	public function register_abilities() {
		if ( ! function_exists( 'wp_register_ability' ) ) { return; }
		$definitions = array(
			've-health' => array(
				'label' => 'Vestis SEO Engine Health',
				'description' => 'Read the Vestis Elites SEO Engine version, operational status and loaded modules. Read-only.',
				'input_schema' => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
				'callback' => array( $this, 'get_health' ),
			),
			've-metadata-audit' => array(
				'label' => 'Audit SEO Metadata',
				'description' => 'Run the bounded metadata audit across published pages, posts and products. Returns duplicate title and description groups. Read-only.',
				'input_schema' => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
				'callback' => array( $this, 'run_metadata_audit' ),
			),
			've-search-content' => array(
				'label' => 'Search Published Content for SEO',
				'description' => 'Search published pages, posts and products by title or content. Returns up to ten matching entities. Read-only.',
				'input_schema' => array(
					'type' => 'object',
					'properties' => array( 'search' => array( 'type' => 'string', 'minLength' => 2, 'maxLength' => 120 ) ),
					'required' => array( 'search' ),
					'additionalProperties' => false,
				),
				'callback' => array( $this, 'search_content' ),
			),
			've-get-content-metadata' => array(
				'label' => 'Get Content SEO Metadata',
				'description' => 'Read resolved SEO metadata and quality diagnostics for one published page, post or product by WordPress post ID. Read-only.',
				'input_schema' => array(
					'type' => 'object',
					'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
					'required' => array( 'id' ),
					'additionalProperties' => false,
				),
				'callback' => array( $this, 'get_content_metadata' ),
			),
			've-preview-schema' => array(
				'label' => 'Preview Structured Data',
				'description' => 'Build and diagnose a schema graph for a published page, post or product without enabling or emitting front-end schema. Read-only preview.',
				'input_schema' => array(
					'type' => 'object',
					'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
					'required' => array( 'id' ),
					'additionalProperties' => false,
				),
				'callback' => array( $this, 'preview_schema' ),
			),
		);

		foreach ( $definitions as $slug => $definition ) {
			wp_register_ability(
				'vestis-seo-engine/' . $slug,
				array(
					'label' => $definition['label'],
					'description' => $definition['description'],
					'category' => 'uncategorized',
					'input_schema' => $definition['input_schema'],
					'execute_callback' => $definition['callback'],
					'required_capabilities' => array( 'manage_options' ),
					'permission_callback' => '__return_true',
					'meta' => array(
						'mcp' => array( 'public' => true, 'type' => 'tool' ),
						'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					),
				)
			);
		}
	}

	public function get_health() {
		return $this->unwrap( ( new VE_SEO_Engine_REST_Controller() )->get_health() );
	}

	public function run_metadata_audit() {
		return $this->unwrap( ( new VE_SEO_Engine_REST_Controller() )->run_metadata_audit() );
	}

	public function search_content( $input ) {
		$request = new WP_REST_Request( 'GET', '/ve-seo/v1/entities' );
		$request->set_param( 'search', isset( $input['search'] ) ? $input['search'] : '' );
		return $this->unwrap( ( new VE_SEO_Engine_REST_Controller() )->search_entities( $request ) );
	}

	public function get_content_metadata( $input ) {
		$request = new WP_REST_Request( 'GET', '/ve-seo/v1/metadata/' . absint( $input['id'] ) );
		$request->set_param( 'id', absint( $input['id'] ) );
		return $this->unwrap( ( new VE_SEO_Engine_REST_Controller() )->get_entity_metadata( $request ) );
	}

	public function preview_schema( $input ) {
		$request = new WP_REST_Request( 'GET', '/ve-seo/v1/schema/preview/' . absint( $input['id'] ) );
		$request->set_param( 'id', absint( $input['id'] ) );
		return $this->unwrap( ( new VE_SEO_Engine_REST_Controller() )->preview_schema( $request ) );
	}

	private function unwrap( $result ) {
		if ( is_wp_error( $result ) ) { return $result; }
		if ( $result instanceof WP_REST_Response ) { return $result->get_data(); }
		return $result;
	}
}
