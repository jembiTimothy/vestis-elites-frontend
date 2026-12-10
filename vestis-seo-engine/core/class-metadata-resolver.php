<?php
/**
 * Portable metadata inheritance and resolution service.
 */
final class VE_SEO_Core_Metadata_Resolver {
	const GLOBAL_DEFAULTS_KEY = 'global_metadata_defaults';

	private $settings;
	private $repository;
	private $template_renderer;

	public function __construct( VE_SEO_Core_Settings_Store_Interface $settings, VE_SEO_Core_Metadata_Repository_Interface $repository ) {
		$this->settings = $settings;
		$this->repository = $repository;
		$this->template_renderer = new VE_SEO_Core_Metadata_Template_Renderer();
	}

	/**
	 * Resolve global defaults with explicitly supplied entity overrides.
	 *
	 * Empty strings do not erase global values. Boolean false is a valid
	 * explicit override (notably robots index/follow directives).
	 *
	 * @return VE_SEO_Core_Metadata
	 */
	public function resolve( $entity_type, $entity_id, array $context = array() ) {
		$defaults = $this->settings->get( self::GLOBAL_DEFAULTS_KEY, array() );
		$global = VE_SEO_Core_Metadata::from_array( is_array( $defaults ) ? $defaults : array() );
		$entity = $this->repository->get( $entity_type, $entity_id );
		if ( ! $entity instanceof VE_SEO_Core_Metadata ) { $entity = VE_SEO_Core_Metadata::from_array( array() ); }

		$merged = $global->to_array();
		// Canonical URLs are entity-specific; never inherit one site's URL globally.
		$merged['canonical_url'] = '';
		foreach ( array( 'title', 'description', 'canonical_url' ) as $field ) {
			if ( $entity->has( $field ) && '' !== $entity->get( $field ) ) {
				$merged[ $field ] = $entity->get( $field );
			}
		}
		foreach ( array( 'robots', 'open_graph', 'twitter' ) as $group ) {
			$group_values = $merged[ $group ];
			foreach ( $group_values as $field => $default_value ) {
				$path = $group . '.' . $field;
				if ( $entity->has( $path ) ) {
					$value = $entity->get( $group )[ $field ];
					if ( is_bool( $value ) || '' !== $value ) {
						$group_values[ $field ] = $value;
					}
				}
			}
			$merged[ $group ] = $group_values;
		}
		$resolved = VE_SEO_Core_Metadata::from_array( $merged )->to_array();
		$templates = $this->settings->get( 'metadata_templates', array() );
		if ( is_array( $templates ) ) {
			if ( isset( $templates['title'] ) && is_string( $templates['title'] ) && ( ! $entity->has( 'title' ) || '' === $entity->get( 'title' ) ) ) {
				$resolved['title'] = $this->template_renderer->render( $templates['title'], $context );
			}
			if ( isset( $templates['description'] ) && is_string( $templates['description'] ) && ( ! $entity->has( 'description' ) || '' === $entity->get( 'description' ) ) ) {
				$resolved['description'] = $this->template_renderer->render( $templates['description'], $context );
			}
		}
		return VE_SEO_Core_Metadata::from_array( $resolved );
	}
}
