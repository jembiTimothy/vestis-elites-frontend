<?php
/**
 * Contract for a standards-based identity provider adapter.
 *
 * The SEO engine deliberately does not issue or decode OAuth tokens itself.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

interface VE_SEO_Core_Agent_Credential_Verifier_Interface {
	/**
	 * Verify a bearer credential with the configured trusted provider.
	 *
	 * Return a normalized principal only after signature, issuer, audience,
	 * expiry, not-before and allowed-algorithm checks have succeeded.
	 *
	 * @param string $credential Bearer credential.
	 * @return array|null Normalized principal, or null when invalid/unavailable.
	 */
	public function verify( $credential );
}
