<?php
/**
 * Provider-neutral, fail-closed agent access policy.
 */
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
		if ( ! is_array( $principal ) || ! isset( $principal['active'] ) || true !== $principal['active'] ) { return false; }
		if ( ! isset( $principal['agent_id'] ) || ! is_string( $principal['agent_id'] ) || '' === trim( $principal['agent_id'] ) ) { return false; }
		if ( ! isset( $principal['scopes'] ) || ! is_array( $principal['scopes'] ) ) { return false; }
		if ( ! is_string( $required_scope ) || ! preg_match( '/^seo\\.[a-z]+(?:\\.[a-z]+)?$/D', $required_scope ) ) { return false; }
		if ( ! is_string( $environment ) || '' === trim( $environment ) ) { return false; }
		if ( ! isset( $principal['environment'] ) || ! is_string( $principal['environment'] ) || '' === trim( $principal['environment'] ) ) { return false; }
		if ( ! hash_equals( $principal['environment'], $environment ) ) { return false; }

		foreach ( $principal['scopes'] as $scope ) {
			if ( ! is_string( $scope ) || ! preg_match( '/^seo\\.[a-z]+(?:\\.[a-z]+)?$/D', $scope ) ) { return false; }
		}
		return in_array( $required_scope, $principal['scopes'], true );
	}
}
