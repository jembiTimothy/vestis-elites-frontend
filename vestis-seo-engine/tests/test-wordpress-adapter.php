<?php
/**
 * WordPress adapter integration contract tests using deterministic WP stubs.
 * Run with: php vestis-seo-engine/tests/test-wordpress-adapter.php
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'WP_REST_Server_READABLE', 'GET' );
class WP_REST_Server { const READABLE = 'GET'; }
$GLOBALS['ve_wp_hooks'] = array();
$GLOBALS['ve_wp_routes'] = array();
$GLOBALS['ve_wp_can_manage'] = false;
function add_action( $hook, $callback ) { $GLOBALS['ve_wp_hooks'][ $hook ][] = $callback; }
function do_action( $hook, ...$args ) { foreach ( $GLOBALS['ve_wp_hooks'][ $hook ] ?? array() as $callback ) { call_user_func_array( $callback, $args ); } }
function register_rest_route( $namespace, $route, $args ) { $GLOBALS['ve_wp_routes'][ $namespace . $route ] = $args; }
function current_user_can( $capability ) { return 'manage_options' === $capability && $GLOBALS['ve_wp_can_manage']; }
function rest_ensure_response( $data ) { return $data; }
function plugin_dir_path( $file ) { return rtrim( dirname( $file ), '/\\' ) . '/'; }
function plugin_dir_url( $file ) { return 'https://example.test/plugins/vestis-seo-engine/'; }
function register_activation_hook( $file, $callback ) { $GLOBALS['ve_wp_activation'] = $callback; }
function ve_wp_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}

require_once __DIR__ . '/../vestis-seo-engine.php';
do_action( 'plugins_loaded' );
do_action( 'rest_api_init' );

$route_key = 've-seo/v1/health';
ve_wp_assert( isset( $GLOBALS['ve_wp_routes'][ $route_key ] ), 'health route registers under versioned namespace' );
$route = $GLOBALS['ve_wp_routes'][ $route_key ];
ve_wp_assert( 'GET' === $route['methods'], 'health route is read-only' );
ve_wp_assert( false === call_user_func( $route['permission_callback'] ), 'health route denies users without administrator capability' );
$GLOBALS['ve_wp_can_manage'] = true;
ve_wp_assert( true === call_user_func( $route['permission_callback'] ), 'health route permits administrators' );
$response = call_user_func( $route['callback'] );
ve_wp_assert( 'ok' === $response['status'], 'health route reports engine status' );
ve_wp_assert( 'vestis-elites-seo-engine' === $response['engine'], 'health route identifies the engine' );
ve_wp_assert( '0.1.0' === $response['version'], 'health route reports plugin version' );
ve_wp_assert( array() === $response['modules'], 'health route reports an empty module registry before feature modules are added' );

$rest_hook_count = count( $GLOBALS['ve_wp_hooks']['rest_api_init'] );
$admin_hook_count = count( $GLOBALS['ve_wp_hooks']['admin_init'] );
VE_SEO_Engine::instance()->boot();
ve_wp_assert( $rest_hook_count === count( $GLOBALS['ve_wp_hooks']['rest_api_init'] ), 'engine boot is idempotent for REST hook registration' );
ve_wp_assert( $admin_hook_count === count( $GLOBALS['ve_wp_hooks']['admin_init'] ), 'engine boot is idempotent for admin hook registration' );

echo "WordPress adapter integration tests passed.\n";
