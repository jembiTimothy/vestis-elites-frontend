<?php
/**
 * WordPress composition service for resolving complete entity metadata.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once dirname( __DIR__, 3 ) . '/core/class-metadata-resolver.php';
require_once dirname( __DIR__, 3 ) . '/core/class-metadata.php';
require_once __DIR__ . '/class-content-context-provider.php';
require_once __DIR__ . '/class-metadata-repository.php';
require_once __DIR__ . '/class-settings-store.php';

final class VE_SEO_WordPress_Metadata_Service {
	private $settings;
	private $repository;
	private $context_provider;
	private $resolver;

	public function __construct( VE_SEO_Core_Settings_Store_Interface $settings = null, VE_SEO_Core_Metadata_Repository_Interface $repository = null, VE_SEO_WordPress_Content_Context_Provider $context_provider = null ) {
		$this->settings = $settings ? $settings : new VE_SEO_WordPress_Settings_Store();
		$this->repository = $repository ? $repository : new VE_SEO_WordPress_Metadata_Repository( $this->settings );
		$this->context_provider = $context_provider ? $context_provider : new VE_SEO_WordPress_Content_Context_Provider();
		$this->resolver = new VE_SEO_Core_Metadata_Resolver( $this->settings, $this->repository );
	}

	/**
	 * Save only explicitly submitted entity fields, retaining existing override provenance.
	 *
	 * @param int   $post_id WordPress entity ID.
	 * @param array $payload Submitted metadata overrides.
	 * @return true|WP_Error
	 */
	public function save_for_post( $post_id, array $payload ) {
		$post_id = absint( $post_id );
		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || empty( $post->ID ) ) {
			return new WP_Error( 've_seo_entity_not_found', 'The requested content entity was not found.', array( 'status' => 404 ) );
		}
		$allowed = array( 'title', 'description', 'canonical_url', 'robots', 'open_graph', 'twitter' );
		foreach ( array_keys( $payload ) as $field ) {
			if ( ! in_array( $field, $allowed, true ) ) {
				return new WP_Error( 've_seo_invalid_metadata_field', 'The metadata payload contains an unsupported field.', array( 'status' => 400 ) );
			}
		}
		if ( empty( $payload ) ) {
			return new WP_Error( 've_seo_empty_metadata', 'At least one metadata override is required.', array( 'status' => 400 ) );
		}
		foreach ( array( 'title' => 300, 'description' => 1000 ) as $field => $max_length ) {
			if ( array_key_exists( $field, $payload ) && ( ! is_string( $payload[ $field ] ) || strlen( $payload[ $field ] ) > $max_length ) ) {
				return new WP_Error( 've_seo_invalid_metadata_text', 'Metadata text fields must be strings within their permitted length.', array( 'status' => 400 ) );
			}
		}
		if ( array_key_exists( 'canonical_url', $payload ) && ! is_string( $payload['canonical_url'] ) ) {
			return new WP_Error( 've_seo_invalid_canonical', 'Canonical URL must be a string.', array( 'status' => 400 ) );
		}
		foreach ( array( 'robots', 'open_graph', 'twitter' ) as $field ) {
			if ( array_key_exists( $field, $payload ) && ! is_array( $payload[ $field ] ) ) {
				return new WP_Error( 've_seo_invalid_metadata_group', 'Nested metadata fields must be objects.', array( 'status' => 400 ) );
			}
		}
		$nested_rules = array(
			'robots' => array( 'index' => 'bool', 'follow' => 'bool', 'noarchive' => 'bool', 'nosnippet' => 'bool' ),
			'open_graph' => array( 'title' => 300, 'description' => 1000, 'image' => 'url' ),
			'twitter' => array( 'card' => 'card', 'title' => 300, 'description' => 1000, 'image' => 'url' ),
		);
		foreach ( $nested_rules as $group => $rules ) {
			if ( ! isset( $payload[ $group ] ) ) { continue; }
			foreach ( $payload[ $group ] as $key => $value ) {
				if ( ! array_key_exists( $key, $rules ) ) {
					return new WP_Error( 've_seo_invalid_metadata_field', 'The nested metadata payload contains an unsupported field.', array( 'status' => 400 ) );
				}
				$rule = $rules[ $key ];
				if ( 'bool' === $rule && ! is_bool( $value ) ) {
					return new WP_Error( 've_seo_invalid_metadata_value', 'Robots directives must be boolean values.', array( 'status' => 400 ) );
				}
				if ( is_int( $rule ) && ( ! is_string( $value ) || strlen( $value ) > $rule ) ) {
					return new WP_Error( 've_seo_invalid_metadata_value', 'Social metadata text must be a string within its permitted length.', array( 'status' => 400 ) );
				}
				if ( 'url' === $rule ) {
					$scheme = is_string( $value ) ? strtolower( (string) parse_url( $value, PHP_URL_SCHEME ) ) : '';
					if ( ! is_string( $value ) || ( '' !== $value && ( ! in_array( $scheme, array( 'http', 'https' ), true ) || false === filter_var( $value, FILTER_VALIDATE_URL ) ) ) ) {
						return new WP_Error( 've_seo_invalid_metadata_url', 'Social image URLs must be valid HTTP or HTTPS URLs.', array( 'status' => 400 ) );
					}
				}
				if ( 'card' === $rule && ( ! is_string( $value ) || ! in_array( $value, array( 'summary', 'summary_large_image', 'app', 'player' ), true ) ) ) {
					return new WP_Error( 've_seo_invalid_metadata_value', 'Unsupported Twitter card type.', array( 'status' => 400 ) );
				}
			}
		}
		if ( array_key_exists( 'canonical_url', $payload ) && '' !== $payload['canonical_url'] ) {
			$url = is_string( $payload['canonical_url'] ) ? $payload['canonical_url'] : '';
			$scheme = strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) );
			if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || false === filter_var( $url, FILTER_VALIDATE_URL ) ) {
				return new WP_Error( 've_seo_invalid_canonical', 'Canonical URL must be a valid HTTP or HTTPS URL.', array( 'status' => 400 ) );
			}
		}
		$entity_type = isset( $post->post_type ) ? (string) $post->post_type : 'post';
		$existing = $this->repository->get( $entity_type, $post_id );
		$base = $existing ? $existing : VE_SEO_Core_Metadata::from_array( array() );
		$updated = $base->with_overrides( $payload );
		if ( ! $this->repository->save( $entity_type, $post_id, $updated ) ) {
			return new WP_Error( 've_seo_metadata_save_failed', 'Could not save entity metadata.', array( 'status' => 500 ) );
		}
		return true;
	}

	/**
	 * Resolve global defaults, entity overrides, templates and WP content data.
	 *
	 * @param int $post_id WordPress entity ID.
	 * @return VE_SEO_Core_Metadata|null
	 */
	public function resolve_for_post( $post_id ) {
		$post_id = absint( $post_id );
		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || empty( $post->ID ) ) { return null; }

		$entity_type = isset( $post->post_type ) ? (string) $post->post_type : 'post';
		$context = $this->context_provider->get_context( $post_id );
		$resolved = $this->resolver->resolve( $entity_type, $post_id, $context )->to_array();

		// A global canonical URL must never be reused across different entities.
		if ( '' === $resolved['canonical_url'] ) {
			$resolved['canonical_url'] = $this->context_provider->get_permalink( $post_id );
		}

		return VE_SEO_Core_Metadata::from_array( $resolved );
	}
}
