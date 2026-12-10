<?php
/**
 * Validated global metadata settings and template configuration.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once dirname( __DIR__, 3 ) . '/core/class-metadata.php';
require_once dirname( __DIR__, 3 ) . '/core/contracts/interface-settings-store.php';

final class VE_SEO_WordPress_Metadata_Settings_Service {
	const DEFAULTS_KEY = 'global_metadata_defaults';
	const TEMPLATES_KEY = 'metadata_templates';
	const TEMPLATE_TOKENS = array( 'title', 'site_name', 'excerpt', 'product_name', 'category', 'sku' );

	private $settings;

	public function __construct( VE_SEO_Core_Settings_Store_Interface $settings ) {
		$this->settings = $settings;
	}

	public function get_settings() {
		$defaults = $this->settings->get( self::DEFAULTS_KEY, array() );
		$templates = $this->settings->get( self::TEMPLATES_KEY, array() );
		return array(
			'global_defaults' => VE_SEO_Core_Metadata::from_array( is_array( $defaults ) ? $defaults : array() )->to_array(),
			'templates' => is_array( $templates ) ? $templates : array(),
		);
	}

	/**
	 * Validate and persist only explicitly supplied settings groups.
	 *
	 * @return true|WP_Error
	 */
	public function update_settings( array $payload ) {
		$allowed_keys = array( 'global_defaults', 'templates' );
		foreach ( array_keys( $payload ) as $key ) {
			if ( ! in_array( $key, $allowed_keys, true ) ) {
				return new WP_Error( 've_seo_unknown_setting', 'Unsupported metadata settings field.', array( 'status' => 400 ) );
			}
		}
		if ( empty( $payload ) ) {
			return new WP_Error( 've_seo_empty_settings', 'At least one metadata settings group is required.', array( 'status' => 400 ) );
		}

		$defaults_to_save = null;
		$templates_to_save = null;

		// Validate every supplied group before writing either one. This prevents partial saves.
		if ( array_key_exists( 'global_defaults', $payload ) ) {
			if ( ! is_array( $payload['global_defaults'] ) ) {
				return new WP_Error( 've_seo_invalid_defaults', 'Global defaults must be an object.', array( 'status' => 400 ) );
			}
			$defaults_to_save = VE_SEO_Core_Metadata::from_array( $payload['global_defaults'] )->to_array();
			$defaults_to_save['canonical_url'] = '';
		}

		if ( array_key_exists( 'templates', $payload ) ) {
			$templates_to_save = $this->validate_templates( $payload['templates'] );
			if ( is_wp_error( $templates_to_save ) ) { return $templates_to_save; }
		}

		if ( null !== $defaults_to_save && ! $this->settings->set( self::DEFAULTS_KEY, $defaults_to_save ) ) {
			return new WP_Error( 've_seo_settings_save_failed', 'Could not save global metadata defaults.', array( 'status' => 500 ) );
		}
		if ( null !== $templates_to_save && ! $this->settings->set( self::TEMPLATES_KEY, $templates_to_save ) ) {
			return new WP_Error( 've_seo_settings_save_failed', 'Could not save metadata templates.', array( 'status' => 500 ) );
		}

		return true;
	}

	private function validate_templates( $templates ) {
		if ( ! is_array( $templates ) ) {
			return new WP_Error( 've_seo_invalid_templates', 'Templates must be an object.', array( 'status' => 400 ) );
		}
		$clean = array();
		foreach ( array( 'title' => 300, 'description' => 1000 ) as $field => $max_length ) {
			if ( ! array_key_exists( $field, $templates ) ) { continue; }
			if ( ! is_string( $templates[ $field ] ) || strlen( $templates[ $field ] ) > $max_length ) {
				return new WP_Error( 've_seo_invalid_template', 'A metadata template has an invalid type or exceeds its length limit.', array( 'status' => 400 ) );
			}
			$template = trim( sanitize_text_field( $templates[ $field ] ) );
			preg_match_all( '/\{([a-zA-Z0-9_-]+)\}/', $template, $matches );
			foreach ( $matches[1] as $token ) {
				if ( ! in_array( $token, self::TEMPLATE_TOKENS, true ) ) {
					return new WP_Error( 've_seo_unknown_template_token', 'A metadata template contains an unsupported token.', array( 'status' => 400 ) );
				}
			}
			if ( '' !== $template ) { $clean[ $field ] = $template; }
		}
		foreach ( array_keys( $templates ) as $key ) {
			if ( ! in_array( $key, array( 'title', 'description' ), true ) ) {
				return new WP_Error( 've_seo_unknown_template', 'Unsupported metadata template field.', array( 'status' => 400 ) );
			}
		}
		return $clean;
	}
}
