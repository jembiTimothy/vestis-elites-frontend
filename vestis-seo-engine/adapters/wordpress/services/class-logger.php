<?php
/**
 * WordPress-backed structured event logger and core-contract adapter.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__, 3 ) . '/core/contracts/interface-logger.php';

final class VE_SEO_Engine_Logger {
	private static $sensitive_keys = array( 'authorization', 'access_token', 'api_key', 'client_secret', 'cookie', 'password', 'refresh_token', 'secret', 'token' );

	public static function log( $event, $context = array(), $level = 'info' ) {
		global $wpdb;
		$allowed_levels = array( 'debug', 'info', 'warning', 'error' );
		$level = in_array( $level, $allowed_levels, true ) ? $level : 'info';
		$wpdb->insert( $wpdb->prefix . 've_seo_logs', array(
			'level' => $level,
			'event' => sanitize_key( $event ),
			'context' => wp_json_encode( self::redact( $context ) ),
			'created_at' => current_time( 'mysql', true ),
		), array( '%s', '%s', '%s', '%s' ) );
	}

	private static function redact( $value ) {
		if ( ! is_array( $value ) ) { return $value; }
		$clean = array();
		foreach ( $value as $key => $item ) {
			$clean[ $key ] = is_string( $key ) && in_array( strtolower( $key ), self::$sensitive_keys, true ) ? '[REDACTED]' : self::redact( $item );
		}
		return $clean;
	}
}

final class VE_SEO_WordPress_Logger implements VE_SEO_Core_Logger_Interface {
	public function log( $event, $context = array(), $level = 'info' ) {
		VE_SEO_Engine_Logger::log( $event, $context, $level );
	}
}
