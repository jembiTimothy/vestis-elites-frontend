<?php
/**
 * Agent access policy tests.
 * Run with: php vestis-seo-engine/tests/test-agent-access-policy.php
 */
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
$content_principal = $valid;
$content_principal['scopes'] = array( 'content.pages.read', 'content.pages.draft.write' );
ve_agent_assert( $policy->allows( $content_principal, 'content.pages.read', 'staging' ), 'content read scope is accepted only when explicitly granted' );
ve_agent_assert( $policy->allows( $content_principal, 'content.pages.draft.write', 'staging' ), 'draft-write scope is accepted only when explicitly granted' );
ve_agent_assert( ! $policy->allows( $content_principal, 'content.pages.publish.approve', 'staging' ), 'draft-write scope does not imply publish approval' );
ve_agent_assert( ! $policy->allows( $valid, 'seo.metadata.write', 'staging' ), 'read-only agent cannot write metadata' );
ve_agent_assert( ! $policy->allows( $valid, 'seo.read', 'production' ), 'staging permission cannot be reused against production' );
ve_agent_assert( ! $policy->allows( $valid, 'SEO.read', 'staging' ), 'scope matching is case-sensitive' );
ve_agent_assert( ! $policy->allows( $valid, 'seo.read.extra', 'staging' ), 'unregistered scope shape is denied' );
$revoked = $valid;
$revoked['active'] = false;
ve_agent_assert( ! $policy->allows( $revoked, 'seo.read', 'staging' ), 'suspended or revoked agent is denied' );
$malformed = $valid;
$malformed['scopes'] = array( 'seo.read', 42 );
ve_agent_assert( ! $policy->allows( $malformed, 'seo.read', 'staging' ), 'malformed scope collections are rejected in full' );
$missing_scopes = $valid;
unset( $missing_scopes['scopes'] );
ve_agent_assert( ! $policy->allows( $missing_scopes, 'seo.read', 'staging' ), 'missing scope list is denied' );
$missing_agent = $valid;
unset( $missing_agent['agent_id'] );
ve_agent_assert( ! $policy->allows( $missing_agent, 'seo.read', 'staging' ), 'missing agent identity is denied' );
$wrong_agent = $valid;
$wrong_agent['agent_id'] = 'agent-other';
ve_agent_assert( ! $policy->allows( $wrong_agent, 'seo.metadata.write', 'staging' ), 'another agent receives no implicit write permission' );
ve_agent_assert( ! $policy->allows( null, 'seo.read', 'staging' ), 'missing verified identity is denied' );
ve_agent_assert( ! $policy->allows( $valid, '', 'staging' ), 'empty requested capability is denied' );
ve_agent_assert( ! $policy->allows( $valid, 'seo.read', '' ), 'missing target environment is denied' );
$wrong_environment = $valid;
$wrong_environment['environment'] = 'production';
ve_agent_assert( ! $policy->allows( $wrong_environment, 'seo.read', 'staging' ), 'principal environment must exactly match the target' );
echo "SEO agent access policy tests passed.\n";
