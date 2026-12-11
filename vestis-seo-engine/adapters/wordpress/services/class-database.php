<?php
/**
 * WordPress database installation and schema management.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_Engine_Database {
	const DB_VERSION = '3';

	/**
	 * Install or upgrade engine tables.
	 *
	 * @return bool Whether all required tables are available.
	 */
	public static function install() {
		global $wpdb;
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		$charset_collate = $wpdb->get_charset_collate();
		$settings_table = $wpdb->prefix . 've_seo_settings';
		$logs_table = $wpdb->prefix . 've_seo_logs';
		$agents_table = $wpdb->prefix . 've_seo_agents';

		$sql_settings = "CREATE TABLE {$settings_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			option_key varchar(191) NOT NULL,
			option_value longtext NOT NULL,
			autoload varchar(20) NOT NULL DEFAULT 'no',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY option_key (option_key)
		) {$charset_collate};";
		$sql_logs = "CREATE TABLE {$logs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			level varchar(20) NOT NULL DEFAULT 'info',
			event varchar(191) NOT NULL,
			context longtext NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY level_created (level, created_at),
			KEY event (event)
		) {$charset_collate};";
		$sql_agents = "CREATE TABLE {$agents_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			agent_id varchar(64) NOT NULL,
			display_name varchar(120) NOT NULL,
			provider varchar(80) NOT NULL,
			issuer varchar(255) NOT NULL,
			subject varchar(191) NOT NULL,
			issuer_hash char(64) NOT NULL,
			subject_hash char(64) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			environment varchar(20) NOT NULL,
			scopes_json text NOT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			revoked_at datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY agent_id (agent_id),
			UNIQUE KEY identity_hash (issuer_hash, subject_hash),
			KEY status_environment (status, environment)
		) {$charset_collate};";

		dbDelta( $sql_settings );
		dbDelta( $sql_logs );
		dbDelta( $sql_agents );

		$required_tables = array( $settings_table, $logs_table, $agents_table );
		foreach ( $required_tables as $table ) {
			$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
			if ( $table !== $exists ) { return false; }
		}

		update_option( 've_seo_engine_db_version', self::DB_VERSION, false );
		return true;
	}
}
