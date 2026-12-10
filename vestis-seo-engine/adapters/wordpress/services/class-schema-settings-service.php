<?php
/**
 * Validated structured-data settings. Schema output is opt-in and remains off by default.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once dirname( __DIR__, 3 ) . '/core/contracts/interface-settings-store.php';

final class VE_SEO_WordPress_Schema_Settings_Service {
	const SETTING_KEY = 'schema_settings';
	private $settings;

	public function __construct( VE_SEO_Core_Settings_Store_Interface $settings ) {
		$this->settings = $settings;
	}

	public function get_settings() {
		$saved = $this->settings->get( self::SETTING_KEY, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'enabled' => isset( $saved['enabled'] ) && true === $saved['enabled'],
			'organization_name' => isset( $saved['organization_name'] ) && is_string( $saved['organization_name'] ) ? $saved['organization_name'] : ( function_exists( 'get_bloginfo' ) ? ( function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) : strip_tags( (string) get_bloginfo( 'name' ) ) ) : '' ),
			'organization_url' => isset( $saved['organization_url'] ) && is_string( $saved['organization_url'] ) ? $saved['organization_url'] : ( function_exists( 'home_url' ) && function_exists( 'esc_url_raw' ) ? esc_url_raw( home_url( '/' ), array( 'http', 'https' ) ) : '' ),
			'logo_url' => isset( $saved['logo_url'] ) && is_string( $saved['logo_url'] ) ? $saved['logo_url'] : '',
			'same_as' => isset( $saved['same_as'] ) && is_array( $saved['same_as'] ) ? $saved['same_as'] : array(),
		);
	}

	public function update_settings( array $payload ) {
		$allowed = array( 'enabled', 'organization_name', 'organization_url', 'logo_url', 'same_as' );
		foreach ( array_keys( $payload ) as $key ) {
			if ( ! in_array( $key, $allowed, true ) ) {
				return new WP_Error( 've_seo_unknown_schema_setting', 'Unsupported schema settings field.', array( 'status' => 400 ) );
			}
		}
		if ( empty( $payload ) ) {
			return new WP_Error( 've_seo_empty_schema_settings', 'At least one schema settings field is required.', array( 'status' => 400 ) );
		}
		$current = $this->get_settings();
		$next = $current;
		if ( array_key_exists( 'enabled', $payload ) ) {
			if ( ! is_bool( $payload['enabled'] ) ) { return new WP_Error( 've_seo_invalid_schema_enabled', 'Schema enabled must be a boolean.', array( 'status' => 400 ) ); }
			$next['enabled'] = $payload['enabled'];
		}
		if ( array_key_exists( 'organization_name', $payload ) ) {
			if ( ! is_string( $payload['organization_name'] ) || strlen( $payload['organization_name'] ) > 160 ) { return new WP_Error( 've_seo_invalid_organization_name', 'Organization name must be text up to 160 characters.', array( 'status' => 400 ) ); }
			$name = trim( sanitize_text_field( $payload['organization_name'] ) );
			if ( '' === $name ) { return new WP_Error( 've_seo_invalid_organization_name', 'Organization name cannot be empty.', array( 'status' => 400 ) ); }
			$next['organization_name'] = $name;
		}
		foreach ( array( 'organization_url', 'logo_url' ) as $field ) {
			if ( array_key_exists( $field, $payload ) ) {
				if ( ! is_string( $payload[ $field ] ) || strlen( $payload[ $field ] ) > 2048 ) { return new WP_Error( 've_seo_invalid_schema_url', 'Schema URLs must be valid HTTP or HTTPS URLs.', array( 'status' => 400 ) ); }
				$url = esc_url_raw( trim( $payload[ $field ] ), array( 'http', 'https' ) );
				if ( '' === $url || ! wp_http_validate_url( $url ) ) { return new WP_Error( 've_seo_invalid_schema_url', 'Schema URLs must be valid HTTP or HTTPS URLs.', array( 'status' => 400 ) ); }
				$next[ $field ] = $url;
			}
		}
		if ( array_key_exists( 'same_as', $payload ) ) {
			if ( ! is_array( $payload['same_as'] ) || count( $payload['same_as'] ) > 10 ) { return new WP_Error( 've_seo_invalid_same_as', 'Social profile URLs must be an array containing no more than 10 URLs.', array( 'status' => 400 ) ); }
			$urls = array();
			foreach ( $payload['same_as'] as $candidate ) {
				if ( ! is_string( $candidate ) || strlen( $candidate ) > 2048 ) { return new WP_Error( 've_seo_invalid_same_as', 'Each social profile must be a valid HTTP or HTTPS URL.', array( 'status' => 400 ) ); }
				$url = esc_url_raw( trim( $candidate ), array( 'http', 'https' ) );
				if ( '' === $url || ! wp_http_validate_url( $url ) ) { return new WP_Error( 've_seo_invalid_same_as', 'Each social profile must be a valid HTTP or HTTPS URL.', array( 'status' => 400 ) ); }
				$urls[] = $url;
			}
			$next['same_as'] = array_values( array_unique( $urls ) );
		}
		if ( ! $this->settings->set( self::SETTING_KEY, $next ) ) {
			return new WP_Error( 've_seo_schema_settings_save_failed', 'Could not save schema settings.', array( 'status' => 500 ) );
		}
		return true;
	}
}
