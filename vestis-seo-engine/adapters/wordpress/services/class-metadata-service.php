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
