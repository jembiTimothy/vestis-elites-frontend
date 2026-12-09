<?php
/**
 * Minimal structured logger for engine events.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class VE_SEO_Engine_Logger {
	/**
	 * Write a structured event to the engine log table.
	 *
	 * @param string $event Event identifier.
	 * @param array  $context Safe, non-sensitive context.
	 * @param string $level Severity.
	 * @return void
	 */
	public static function log( $event, $context = array(), $level = 'info' ) {
		global $wpdb;

		$allowed_levels = array( 'debug', 'info', 'warning', 'error' );
		$level          = in_array( $level, $allowed_levels, true ) ? $level : 'info';
		$table          = $wpdb->prefix . 've_seo_logs';

		$wpdb->insert(
			$table,
			array(
				'level'      => $level,
				'event'      => sanitize_key( $event ),
				'context'    => wp_json_encode( $context ),
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s' )
		);
	}
}
