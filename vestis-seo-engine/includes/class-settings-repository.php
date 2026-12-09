<?php
/**
 * Persistence for engine-owned configuration.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_Engine_Settings_Repository {
	public function get( $key, $default = null ) {
		global $wpdb;
		$key = $this->normalize_key( $key );
		$table = $wpdb->prefix . 've_seo_settings';
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT option_value FROM {$table} WHERE option_key = %s LIMIT 1", $key ), ARRAY_A );
		if ( ! is_array( $row ) || ! array_key_exists( 'option_value', $row ) ) { return $default; }
		$value = json_decode( $row['option_value'], true );
		return JSON_ERROR_NONE === json_last_error() ? $value : $default;
	}

	public function set( $key, $value ) {
		global $wpdb;
		$json = wp_json_encode( $value );
		if ( false === $json ) { return false; }
		$now = current_time( 'mysql', true );
		$result = $wpdb->replace(
			$wpdb->prefix . 've_seo_settings',
			array( 'option_key' => $this->normalize_key( $key ), 'option_value' => $json, 'autoload' => 'no', 'created_at' => $now, 'updated_at' => $now ),
			array( '%s', '%s', '%s', '%s', '%s' )
		);
		return false !== $result;
	}

	public function delete( $key ) {
		global $wpdb;
		return false !== $wpdb->delete( $wpdb->prefix . 've_seo_settings', array( 'option_key' => $this->normalize_key( $key ) ), array( '%s' ) );
	}

	private function normalize_key( $key ) {
		$key = sanitize_key( $key );
		if ( '' === $key || strlen( $key ) > 191 ) { throw new InvalidArgumentException( 'A valid settings key is required.' ); }
		return $key;
	}
}
