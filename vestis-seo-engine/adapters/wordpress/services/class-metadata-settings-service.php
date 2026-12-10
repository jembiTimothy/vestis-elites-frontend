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
	const ENTITY_TYPES = array( 'page', 'post', 'product' );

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

	/** Validate every supplied group before persisting any of them. */
	public function update_settings( array $payload ) {
		foreach ( array_keys( $payload ) as $key ) {
			if ( ! in_array( $key, array( 'global_defaults', 'templates' ), true ) ) {
				return new WP_Error( 've_seo_unknown_setting', 'Unsupported metadata settings field.', array( 'status' => 400 ) );
			}
		}
		if ( empty( $payload ) ) {
			return new WP_Error( 've_seo_empty_settings', 'At least one metadata settings group is required.', array( 'status' => 400 ) );
		}

		$defaults_to_save = null;
		$templates_to_save = null;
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
		foreach ( $templates as $key => $value ) {
			if ( in_array( $key, self::ENTITY_TYPES, true ) ) {
				if ( ! is_array( $value ) ) {
					return new WP_Error( 've_seo_invalid_template_type', 'Each content-type template must be an object.', array( 'status' => 400 ) );
				}
				$validated = $this->validate_template_fields( $value );
				if ( is_wp_error( $validated ) ) { return $validated; }
				if ( ! empty( $validated ) ) { $clean[ $key ] = $validated; }
				continue;
			}
			if ( ! in_array( $key, array( 'title', 'description' ), true ) || ! is_string( $value ) ) {
				return new WP_Error( 've_seo_unknown_template', 'Unsupported metadata template field or content type.', array( 'status' => 400 ) );
			}
			$validated = $this->validate_template_fields( array( $key => $value ) );
			if ( is_wp_error( $validated ) ) { return $validated; }
			if ( isset( $validated[ $key ] ) ) { $clean[ $key ] = $validated[ $key ]; }
		}
		return $clean;
	}

	private function validate_template_fields( $fields ) {
		$clean = array();
		foreach ( $fields as $field => $value ) {
			if ( ! in_array( $field, array( 'title', 'description' ), true ) ) {
				return new WP_Error( 've_seo_unknown_template', 'Unsupported metadata template field.', array( 'status' => 400 ) );
			}
			$max_length = 'title' === $field ? 300 : 1000;
			if ( ! is_string( $value ) || strlen( $value ) > $max_length ) {
				return new WP_Error( 've_seo_invalid_template', 'A metadata template has an invalid type or exceeds its length limit.', array( 'status' => 400 ) );
			}
			$template = trim( sanitize_text_field( $value ) );
			preg_match_all( '/\{([a-zA-Z0-9_-]+)\}/', $template, $matches );
			foreach ( $matches[1] as $token ) {
				if ( ! in_array( $token, self::TEMPLATE_TOKENS, true ) ) {
					return new WP_Error( 've_seo_unknown_template_token', 'A metadata template contains an unsupported token.', array( 'status' => 400 ) );
				}
			}
			if ( '' !== $template ) { $clean[ $field ] = $template; }
		}
		return $clean;
	}
}
