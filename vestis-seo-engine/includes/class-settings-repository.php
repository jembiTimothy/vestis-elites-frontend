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

	/**
	 * Insert a setting or update it without resetting its original creation time.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value JSON-serializable value.
	 * @return bool
	 */
	public function set( $key, $value ) {
		global $wpdb;
		$key = $this->normalize_key( $key );
		$json = wp_json_encode( $value );
		if ( false === $json ) { return false; }

		$table = $wpdb->prefix . 've_seo_settings';
		$now   = current_time( 'mysql', true );
		$sql   = $wpdb->prepare(
			"INSERT INTO {$table} (option_key, option_value, autoload, created_at, updated_at)
			VALUES (%s, %s, %s, %s, %s)
			ON DUPLICATE KEY UPDATE option_value = VALUES(option_value), autoload = VALUES(autoload), updated_at = VALUES(updated_at)",
			$key,
			$json,
			'no',
			$now,
			$now
		);

		return false !== $wpdb->query( $sql );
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
