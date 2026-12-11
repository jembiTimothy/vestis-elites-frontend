<?php
/**
 * Agent access policy tests.
 * Run with: php vestis-seo-engine/tests/test-agent-access-policy.php
 */
define( 'ABSPATH', __DIR__ . '/' );
require_once __DIR__ . '/../core/class-agent-access-policy.php';

function ve_agent_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}

$policy = new VE_SEO_Core_Agent_Access_Policy();
$valid = array(
	'active' => true,
	'agent_id' => 'agent-chatgpt',
	'scopes' => array( 'seo.read', 'seo.audit' ),
	'environment' => 'staging',
);
ve_agent_assert( $policy->allows( $valid, 'seo.read', 'staging' ), 'active agent receives an explicitly granted read scope' );
ve_agent_assert( ! $policy->allows( $valid, 'seo.metadata.write', 'staging' ), 'read-only agent cannot write metadata' );
ve_agent_assert( ! $policy->allows( $valid, 'seo.read', 'production' ), 'staging permission cannot be reused against production' );
$revoked = $valid;
$revoked['active'] = false;
ve_agent_assert( ! $policy->allows( $revoked, 'seo.read', 'staging' ), 'suspended or revoked agent is denied' );
ve_agent_assert( ! $policy->allows( null, 'seo.read', 'staging' ), 'missing verified identity is denied' );
ve_agent_assert( ! $policy->allows( $valid, '', 'staging' ), 'empty requested capability is denied' );
ve_agent_assert( ! $policy->allows( $valid, 'seo.read', '' ), 'missing target environment is denied' );
echo "SEO agent access policy tests passed.\n";
