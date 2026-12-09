<?php
/**
 * Lightweight isolated tests for the SEO engine's WordPress-facing services.
 * Run with: php vestis-seo-engine/tests/test-core.php
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );

function sanitize_key( $key ) {
	return strtolower( preg_replace( '~[^a-z0-9_-]~i', '', (string) $key ) );
}
function wp_json_encode( $value ) { return json_encode( $value ); }
function current_time( $type, $gmt = false ) { return '2026-12-09 12:00:00'; }

final class VE_SEO_Test_DB {
	public $prefix = 'wp_';
	public $last_query = '';
	public $last_insert = array();
	public $row = null;
	public function prepare( $query, ...$args ) {
		foreach ( $args as $arg ) {
			$replacement = is_numeric( $arg ) ? (string) $arg : "'" . addslashes( (string) $arg ) . "'";
			$query = preg_replace( '/%s/', $replacement, $query, 1 );
		}
		return $query;
	}
	public function query( $query ) { $this->last_query = $query; return 1; }
	public function get_row( $query, $format ) { $this->last_query = $query; return $this->row; }
	public function delete( $table, $where, $formats ) { return 1; }
	public function insert( $table, $data, $formats ) { $this->last_insert = $data; return 1; }
}
$wpdb = new VE_SEO_Test_DB();

function ve_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

require_once __DIR__ . '/../core/contracts/interface-module.php';
require_once __DIR__ . '/../core/class-module-registry.php';
require_once __DIR__ . '/../includes/class-settings-repository.php';
require_once __DIR__ . '/../includes/class-logger.php';
require_once __DIR__ . '/../adapters/wordpress/includes/interface-module.php';
require_once __DIR__ . '/../adapters/wordpress/includes/class-module-registry.php';
require_once __DIR__ . '/../adapters/wordpress/services/class-settings-store.php';
require_once __DIR__ . '/../adapters/wordpress/services/class-logger.php';

final class VE_SEO_Test_Module implements VE_SEO_Core_Module_Interface {
	private $id;
	public $calls = 0;
	public function __construct( $id ) { $this->id = $id; }
	public function get_id() { return $this->id; }
	public function register() { $this->calls++; }
}

$registry = new VE_SEO_Core_Module_Registry();
$first = new VE_SEO_Test_Module( 'Metadata' );
$duplicate = new VE_SEO_Test_Module( 'metadata' );
$invalid = new VE_SEO_Test_Module( '!!!' );
$registry->add( $first );
$registry->add( $duplicate );
$registry->add( $invalid );
ve_assert( array( 'metadata' ) === $registry->get_ids(), 'registry normalizes IDs and rejects duplicates/empty IDs; actual=' . wp_json_encode( $registry->get_ids() ) );
$registry->boot();
ve_assert( 1 === $first->calls && 0 === $duplicate->calls, 'registry boots each accepted module once' );

$settings = new VE_SEO_WordPress_Settings_Store();
ve_assert( $settings instanceof VE_SEO_Core_Settings_Store_Interface, 'WordPress settings adapter implements the portable settings contract' );
$wordpress_registry = new VE_SEO_Engine_Module_Registry();
ve_assert( $wordpress_registry instanceof VE_SEO_Core_Module_Registry, 'WordPress module registry delegates to the portable core registry' );
$wordpress_logger = new VE_SEO_WordPress_Logger();
ve_assert( $wordpress_logger instanceof VE_SEO_Core_Logger_Interface, 'WordPress logger implements the portable logging contract' );
ve_assert( true === $settings->set( 'site_title', 'Vestis Elites' ), 'settings repository writes JSON-serializable values' );
ve_assert( false !== strpos( $wpdb->last_query, 'ON DUPLICATE KEY UPDATE' ), 'settings writes use atomic upsert' );
ve_assert( false === strpos( substr( $wpdb->last_query, strpos( $wpdb->last_query, 'ON DUPLICATE KEY UPDATE' ) ), 'created_at =' ), 'settings updates preserve original created_at' );
$wpdb->row = array( 'option_value' => '{"enabled":true,"count":3}' );
ve_assert( array( 'enabled' => true, 'count' => 3 ) === $settings->get( 'feature_flags' ), 'settings repository decodes stored JSON' );
$wpdb->row = null;
ve_assert( 'fallback' === $settings->get( 'missing', 'fallback' ), 'settings repository returns supplied defaults' );
ve_assert( true === $settings->delete( 'site_title' ), 'settings repository deletes by normalized key' );

VE_SEO_Engine_Logger::log(
	'security_event',
	array( 'access_token' => 'do-not-store', 'nested' => array( 'password' => 'hidden', 'safe' => 'visible' ) ),
	'warning'
);
$context = json_decode( $wpdb->last_insert['context'], true );
ve_assert( '[REDACTED]' === $context['access_token'], 'logger redacts top-level credentials' );
ve_assert( '[REDACTED]' === $context['nested']['password'] && 'visible' === $context['nested']['safe'], 'logger recursively redacts nested credentials' );
ve_assert( 'warning' === $wpdb->last_insert['level'], 'logger preserves supported severity levels' );

echo "All SEO engine core tests passed.\n";
