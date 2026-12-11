<?php
/**
 * Provider-neutral, fail-closed agent access policy.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_Core_Agent_Access_Policy {
	/**
	 * Validate a normalized principal and enforce an exact granted scope.
	 *
	 * @param mixed  $principal Verified principal from a trusted verifier.
	 * @param string $required_scope Required capability.
	 * @param string $environment Target environment.
	 * @return bool
	 */
	public function allows( $principal, $required_scope, $environment ) {
		if ( ! is_array( $principal ) || empty( $principal['active'] ) ) { return false; }
		if ( empty( $principal['agent_id'] ) || ! is_string( $principal['agent_id'] ) ) { return false; }
		if ( empty( $principal['scopes'] ) || ! is_array( $principal['scopes'] ) ) { return false; }
		if ( ! is_string( $required_scope ) || '' === $required_scope ) { return false; }
		if ( ! is_string( $environment ) || '' === $environment ) { return false; }
		if ( empty( $principal['environment'] ) || ! is_string( $principal['environment'] ) ) { return false; }
		if ( ! hash_equals( $principal['environment'], $environment ) ) { return false; }

		$scopes = array_values( array_filter( $principal['scopes'], 'is_string' ) );
		return in_array( $required_scope, $scopes, true );
	}
}
