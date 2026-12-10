<?php
/**
 * WordPress database installation and schema management.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_Engine_Database {
	const DB_VERSION = '1';

	/**
	 * Install or upgrade engine tables.
	 *
	 * The schema version is advanced only after both required tables can be
	 * confirmed through the active database connection.
	 *
	 * @return bool Whether the required schema is available.
	 */
	public static function install() {
		global $wpdb;
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		$charset_collate = $wpdb->get_charset_collate();
		$settings_table = $wpdb->prefix . 've_seo_settings';
		$logs_table = $wpdb->prefix . 've_seo_logs';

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

		dbDelta( $sql_settings );
		dbDelta( $sql_logs );

		$settings_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $settings_table ) );
		$logs_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $logs_table ) );
		if ( $settings_table !== $settings_exists || $logs_table !== $logs_exists ) {
			return false;
		}

		update_option( 've_seo_engine_db_version', self::DB_VERSION, false );
		return true;
	}
}
