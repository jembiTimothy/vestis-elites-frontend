<?php
/**
 * Contract test for the read-only WordPress Abilities bridge.
 * Run with: php vestis-seo-engine/tests/test-abilities.php
 */
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['ve_ability_hooks'] = array();
$GLOBALS['ve_abilities'] = array();
function add_action( $hook, $callback ) { $GLOBALS['ve_ability_hooks'][ $hook ][] = $callback; }
function wp_register_ability( $name, $args ) { $GLOBALS['ve_abilities'][ $name ] = $args; return true; }
function ve_ability_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}
require_once __DIR__ . '/../adapters/wordpress/services/class-abilities.php';
$bridge = new VE_SEO_WordPress_Abilities();
$bridge->register_hooks();
ve_ability_assert( isset( $GLOBALS['ve_ability_hooks']['wp_abilities_api_init'][0] ), 'bridge waits for WordPress Abilities API initialization' );
call_user_func( $GLOBALS['ve_ability_hooks']['wp_abilities_api_init'][0] );
ve_ability_assert( 5 === count( $GLOBALS['ve_abilities'] ), 'exactly five read-only SEO abilities are registered' );
foreach ( $GLOBALS['ve_abilities'] as $name => $ability ) {
	ve_ability_assert( 0 === strpos( $name, 'vestis-seo-engine/' ), 'ability uses the Vestis SEO namespace: ' . $name );
	ve_ability_assert( isset( $ability['required_capabilities'] ) && array( 'manage_options' ) === $ability['required_capabilities'], 'ability requires administrator capability: ' . $name );
	ve_ability_assert( isset( $ability['meta']['mcp']['public'] ) && true === $ability['meta']['mcp']['public'], 'ability is explicitly exposed to MCP: ' . $name );
	ve_ability_assert( isset( $ability['meta']['annotations']['readonly'] ) && true === $ability['meta']['annotations']['readonly'], 'ability is marked read-only: ' . $name );
}
ve_ability_assert( ! isset( $GLOBALS['ve_abilities']['vestis-seo-engine/update-metadata'] ), 'no metadata write ability is exposed' );
ve_ability_assert( ! isset( $GLOBALS['ve_abilities']['vestis-seo-engine/publish-content'] ), 'no publish ability is exposed' );
echo "SEO engine Abilities bridge contract tests passed.\n";
