<?php
/**
 * Bootstrap smoke test with a minimal WordPress lifecycle harness.
 * Run with: php vestis-seo-engine/tests/test-bootstrap.php
 */
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['ve_test_hooks'] = array();
$GLOBALS['ve_test_activation'] = null;
function plugin_dir_path( $file ) { return trailingslashit( dirname( $file ) ); }
function plugin_dir_url( $file ) { return 'https://example.test/plugins/vestis-seo-engine/'; }
function trailingslashit( $value ) { return rtrim( $value, '/\\\\' ) . '/'; }
function register_activation_hook( $file, $callback ) { $GLOBALS['ve_test_activation'] = $callback; }
function add_action( $hook, $callback ) { $GLOBALS['ve_test_hooks'][ $hook ][] = $callback; }
function add_filter( $hook, $callback ) { $GLOBALS['ve_test_hooks'][ $hook ][] = $callback; }
function do_action( $hook, ...$args ) { foreach ( $GLOBALS['ve_test_hooks'][ $hook ] ?? array() as $callback ) { call_user_func_array( $callback, $args ); } }
function ve_boot_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\\n" ); exit( 1 ); }
	echo "PASS: {$message}\\n";
}
require_once __DIR__ . '/../vestis-seo-engine.php';
ve_boot_assert( is_callable( $GLOBALS['ve_test_activation'] ), 'plugin registers its adapter database installer' );
ve_boot_assert( isset( $GLOBALS['ve_test_hooks']['plugins_loaded'][0] ), 'plugin registers lifecycle bootstrap' );
do_action( 'plugins_loaded' );
ve_boot_assert( class_exists( 'VE_SEO_Engine' ), 'WordPress lifecycle adapter loads through plugin bootstrap' );
ve_boot_assert( class_exists( 'VE_SEO_Engine_Database' ), 'database adapter loads through plugin bootstrap' );
ve_boot_assert( class_exists( 'VE_SEO_Engine_Settings_Repository' ), 'settings persistence adapter loads through plugin bootstrap' );
ve_boot_assert( class_exists( 'VE_SEO_Engine_REST_Controller' ), 'REST adapter loads through plugin bootstrap' );
ve_boot_assert( isset( $GLOBALS['ve_test_hooks']['rest_api_init'] ), 'engine registers REST lifecycle hook' );
ve_boot_assert( isset( $GLOBALS['ve_test_hooks']['admin_init'] ), 'engine registers database upgrade lifecycle hook' );
echo "SEO engine bootstrap smoke test passed.\\n";
