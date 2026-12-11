<?php
/**
 * Database installation and lifecycle upgrade regression tests.
 * Run with: php vestis-seo-engine/tests/test-database.php
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
$GLOBALS['ve_db_tables'] = array();
$GLOBALS['ve_db_options'] = array();
$GLOBALS['ve_db_delta_calls'] = 0;
$GLOBALS['ve_db_fail_table'] = '';
function plugin_dir_path( $file ) { return rtrim( dirname( $file ), '/\\' ) . '/'; }
function plugin_dir_url( $file ) { return 'https://example.test/plugins/vestis-seo-engine/'; }
function register_activation_hook( $file, $callback ) {}
function add_action( $hook, $callback ) {}
function do_action( $hook, ...$args ) {}
function get_option( $key, $default = false ) { return $GLOBALS['ve_db_options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['ve_db_options'][ $key ] = $value; return true; }
function sanitize_key( $key ) { return strtolower( preg_replace( '~[^a-z0-9_-]~i', '', (string) $key ) ); }
function wp_json_encode( $value ) { return json_encode( $value ); }
function current_time( $type, $gmt = false ) { return '2026-12-09 12:00:00'; }
function dbDelta( $sql ) {
	$GLOBALS['ve_db_delta_calls']++;
	if ( preg_match( '/CREATE TABLE\\s+([a-zA-Z0-9_]+)/', $sql, $matches ) && $matches[1] !== $GLOBALS['ve_db_fail_table'] ) {
		$GLOBALS['ve_db_tables'][ $matches[1] ] = true;
	}
	return array();
}
final class VE_SEO_Database_Test_DB {
	public $prefix = 'wp_';
	public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
	public function prepare( $query, ...$args ) { return str_replace( '%s', "'" . addslashes( $args[0] ) . "'", $query ); }
	public function get_var( $query ) {
		if ( preg_match( "/SHOW TABLES LIKE '([^']+)'/", $query, $matches ) && isset( $GLOBALS['ve_db_tables'][ $matches[1] ] ) ) { return $matches[1]; }
		return null;
	}
	public function insert( $table, $data, $formats ) { return 1; }
}
$wpdb = new VE_SEO_Database_Test_DB();
function ve_db_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}
require_once __DIR__ . '/../vestis-seo-engine.php';

ve_db_assert( true === VE_SEO_Engine_Database::install(), 'installer confirms all required tables exist' );
ve_db_assert( '3' === get_option( 've_seo_engine_db_version' ), 'schema version is recorded after successful installation' );
ve_db_assert( isset( $GLOBALS['ve_db_tables']['wp_ve_seo_agents'] ), 'agent registry table is created' );
$first_calls = $GLOBALS['ve_db_delta_calls'];
ve_db_assert( true === VE_SEO_Engine_Database::install(), 'repeated installation remains successful' );
ve_db_assert( 6 === $GLOBALS['ve_db_delta_calls'] && $first_calls === 3, 'installer safely re-runs dbDelta for idempotent schema checks' );

$GLOBALS['ve_db_options']['ve_seo_engine_db_version'] = '2';
$GLOBALS['ve_db_delta_calls'] = 0;
VE_SEO_Engine::instance()->maybe_upgrade_database();
ve_db_assert( '3' === get_option( 've_seo_engine_db_version' ), 'lifecycle upgrades an existing version-two installation' );
$upgrade_calls = $GLOBALS['ve_db_delta_calls'];
VE_SEO_Engine::instance()->maybe_upgrade_database();
ve_db_assert( $upgrade_calls === $GLOBALS['ve_db_delta_calls'], 'lifecycle skips installation when schema version is current' );

$GLOBALS['ve_db_options']['ve_seo_engine_db_version'] = '2';
unset( $GLOBALS['ve_db_tables']['wp_ve_seo_agents'] );
$GLOBALS['ve_db_fail_table'] = 'wp_ve_seo_agents';
VE_SEO_Engine::instance()->maybe_upgrade_database();
ve_db_assert( '2' === get_option( 've_seo_engine_db_version' ), 'failed agent-table verification does not advance schema version' );
echo "Database installation and lifecycle tests passed.\n";
