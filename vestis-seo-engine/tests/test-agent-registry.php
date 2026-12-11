<?php
/**
 * Agent registry lifecycle tests.
 * Run with: php vestis-seo-engine/tests/test-agent-registry.php
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
class WP_Error {
	private $code; private $message; private $data;
	public function __construct( $code, $message, $data = array() ) { $this->code = $code; $this->message = $message; $this->data = $data; }
	public function get_error_code() { return $this->code; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_key( $value ) { return strtolower( preg_replace( '/[^a-z0-9_-]/', '', $value ) ); }
function esc_url_raw( $value, $protocols = null ) { return filter_var( $value, FILTER_VALIDATE_URL ) ? $value : ''; }
function wp_parse_url( $value ) { return parse_url( $value ); }
function untrailingslashit( $value ) { return rtrim( $value, '/' ); }
function wp_json_encode( $value ) { return json_encode( $value ); }
function current_time( $type, $gmt = false ) { return '2026-12-11 12:00:00'; }
final class VE_SEO_Engine_Logger {
	public static function log( $event, $context = array(), $level = 'info' ) {}
}
final class VE_SEO_Agent_Registry_Test_DB {
	public $prefix = 'wp_';
	public $rows = array();
	public function insert( $table, $data, $formats ) {
		foreach ( $this->rows as $row ) {
			if ( $row['agent_id'] === $data['agent_id'] || ( $row['issuer'] === $data['issuer'] && $row['subject'] === $data['subject'] ) ) { return false; }
		}
		$this->rows[ $data['agent_id'] ] = $data;
		return 1;
	}
	public function prepare( $query, ...$args ) { return array( $query, $args ); }
	public function get_row( $prepared, $format ) {
		$id = $prepared[1][0];
		return isset( $this->rows[ $id ] ) ? $this->rows[ $id ] : null;
	}
	public function get_results( $query, $format ) { return array_values( $this->rows ); }
	public function update( $table, $data, $where, $formats, $where_formats ) {
		$id = $where['agent_id'];
		if ( ! isset( $this->rows[ $id ] ) ) { return 0; }
		$this->rows[ $id ] = array_merge( $this->rows[ $id ], $data );
		return 1;
	}
}
$wpdb = new VE_SEO_Agent_Registry_Test_DB();
require_once __DIR__ . '/../adapters/wordpress/services/class-agent-registry.php';
function ve_agent_registry_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}
$registry = new VE_SEO_WordPress_Agent_Registry();
$input = array(
	'display_name' => 'ChatGPT SEO Agent',
	'provider' => 'openai',
	'issuer' => 'https://identity.example.test/',
	'subject' => 'client-chatgpt-001',
	'environment' => 'staging',
	'scopes' => array( 'seo.read', 'seo.audit', 'content.pages.draft.write' ),
);
$agent = $registry->register( $input );
ve_agent_registry_assert( is_array( $agent ) && 'pending' === $agent['status'], 'new agent is registered pending by default' );
ve_agent_registry_assert( array( 'seo.read', 'seo.audit', 'content.pages.draft.write' ) === $agent['scopes'], 'agent record exposes only explicitly configured SEO and draft scopes' );
ve_agent_registry_assert( 1 === count( $registry->list_agents() ), 'owner registry lists registered agents' );
$bad = $input;
$bad['scopes'] = array( 'administrator' );
ve_agent_registry_assert( is_wp_error( $registry->register( $bad ) ), 'unknown permissions are rejected' );
$duplicate = $registry->register( $input );
ve_agent_registry_assert( is_wp_error( $duplicate ), 'duplicate provider identity cannot be registered twice' );
$activated = $registry->update_status( $agent['agent_id'], 'active' );
ve_agent_registry_assert( is_wp_error( $activated ) && 've_seo_agent_auth_not_configured' === $activated->get_error_code(), 'activation is blocked until trusted authentication exists' );
$scoped = $registry->update_scopes( $agent['agent_id'], array( 'seo.read' ) );
ve_agent_registry_assert( is_array( $scoped ) && array( 'seo.read' ) === $scoped['scopes'], 'owner can update an agent scope allow-list' );
$suspended = $registry->update_status( $agent['agent_id'], 'suspended' );
ve_agent_registry_assert( is_array( $suspended ) && 'suspended' === $suspended['status'], 'owner can suspend a registered agent' );
$revoked = $registry->update_status( $agent['agent_id'], 'revoked' );
ve_agent_registry_assert( is_array( $revoked ) && 'revoked' === $revoked['status'], 'owner can revoke an agent' );
$reactivated = $registry->update_status( $agent['agent_id'], 'suspended' );
ve_agent_registry_assert( is_wp_error( $reactivated ), 'revoked identity cannot be reactivated' );
$grant_after_revoke = $registry->update_scopes( $agent['agent_id'], array( 'seo.read' ) );
ve_agent_registry_assert( is_wp_error( $grant_after_revoke ), 'revoked identity cannot receive new permissions' );
echo "Agent registry tests passed.\n";
