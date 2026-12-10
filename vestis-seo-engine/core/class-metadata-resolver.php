<?php
/**
 * Portable metadata inheritance and resolution service.
 */
final class VE_SEO_Core_Metadata_Resolver {
	const GLOBAL_DEFAULTS_KEY = 'global_metadata_defaults';
	const TEMPLATES_KEY = 'metadata_templates';
	const SUPPORTED_ENTITY_TYPES = array( 'page', 'post', 'product' );

	private $settings;
	private $repository;
	private $template_renderer;

	public function __construct( VE_SEO_Core_Settings_Store_Interface $settings, VE_SEO_Core_Metadata_Repository_Interface $repository ) {
		$this->settings = $settings;
		$this->repository = $repository;
		$this->template_renderer = new VE_SEO_Core_Metadata_Template_Renderer();
	}

	/**
	 * Resolve explicit entity values, type/global templates, then native context.
	 *
	 * @return VE_SEO_Core_Metadata
	 */
	public function resolve( $entity_type, $entity_id, array $context = array() ) {
		$defaults = $this->settings->get( self::GLOBAL_DEFAULTS_KEY, array() );
		$global = VE_SEO_Core_Metadata::from_array( is_array( $defaults ) ? $defaults : array() );
		$entity = $this->repository->get( $entity_type, $entity_id );
		if ( ! $entity instanceof VE_SEO_Core_Metadata ) { $entity = VE_SEO_Core_Metadata::from_array( array() ); }

		$merged = $global->to_array();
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
					if ( is_bool( $value ) || '' !== $value ) { $group_values[ $field ] = $value; }
				}
			}
			$merged[ $group ] = $group_values;
		}

		$templates = $this->settings->get( self::TEMPLATES_KEY, array() );
		if ( ! is_array( $templates ) ) { $templates = array(); }
		$type_templates = in_array( $entity_type, self::SUPPORTED_ENTITY_TYPES, true ) && isset( $templates[ $entity_type ] ) && is_array( $templates[ $entity_type ] )
			? $templates[ $entity_type ] : array();
		foreach ( array( 'title', 'description' ) as $field ) {
			if ( $entity->has( $field ) && '' !== $entity->get( $field ) ) { continue; }
			$template = isset( $type_templates[ $field ] ) && is_string( $type_templates[ $field ] ) && '' !== trim( $type_templates[ $field ] )
				? $type_templates[ $field ]
				: ( isset( $templates[ $field ] ) && is_string( $templates[ $field ] ) ? $templates[ $field ] : '' );
			if ( '' !== $template ) {
				$rendered = $this->template_renderer->render( $template, $context );
				if ( '' !== $rendered ) { $merged[ $field ] = $rendered; }
			}
		}

		// Native content values are the final fallback when no explicit/global/template value exists.
		if ( '' === $merged['title'] && isset( $context['title'] ) && is_scalar( $context['title'] ) ) {
			$merged['title'] = trim( strip_tags( (string) $context['title'] ) );
		}
		if ( '' === $merged['description'] && isset( $context['excerpt'] ) && is_scalar( $context['excerpt'] ) ) {
			$merged['description'] = trim( strip_tags( (string) $context['excerpt'] ) );
		}
		return VE_SEO_Core_Metadata::from_array( $merged );
	}
}
