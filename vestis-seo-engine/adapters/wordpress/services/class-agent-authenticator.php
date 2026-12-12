<?php
/**
 * Authenticates an already-verified provider principal against owner grants.
 *
 * This class does not parse JWTs or trust claims supplied by the request.
 * A configured credential verifier must validate signature and provider claims.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_WordPress_Agent_Authenticator {
	private $verifier;
	private $registry;
	private $policy;

	public function __construct( VE_SEO_Core_Agent_Credential_Verifier_Interface $verifier, VE_SEO_WordPress_Agent_Registry $registry = null, VE_SEO_Core_Agent_Access_Policy $policy = null ) {
		$this->verifier = $verifier;
		$this->registry = $registry ? $registry : new VE_SEO_WordPress_Agent_Registry();
		$this->policy = $policy ? $policy : new VE_SEO_Core_Agent_Access_Policy();
	}

	/**
	 * Resolve a bearer token to an active, owner-approved principal.
	 *
	 * @param string $credential Raw bearer token.
	 * @param string $required_scope Exact required scope.
	 * @param string $environment Exact target environment.
	 * @return array|WP_Error
	 */
	public function authenticate( $credential, $required_scope, $environment ) {
		if ( ! is_string( $credential ) || '' === trim( $credential ) || strlen( $credential ) > 16384 ) {
			return new WP_Error( 've_seo_agent_unauthorized', 'A valid bearer credential is required.', array( 'status' => 401 ) );
		}
		$principal = $this->verifier->verify( $credential );
		if ( ! is_array( $principal ) ) {
			return new WP_Error( 've_seo_agent_unauthorized', 'The bearer credential could not be verified.', array( 'status' => 401 ) );
		}
		foreach ( array( 'issuer', 'subject' ) as $claim ) {
			if ( ! isset( $principal[ $claim ] ) || ! is_string( $principal[ $claim ] ) || '' === trim( $principal[ $claim ] ) ) {
				return new WP_Error( 've_seo_agent_unauthorized', 'The verified identity is incomplete.', array( 'status' => 401 ) );
			}
		}

		$match = null;
		foreach ( $this->registry->list_agents() as $agent ) {
			if ( isset( $agent['issuer'], $agent['subject'] ) &&
				hash_equals( (string) $agent['issuer'], $principal['issuer'] ) &&
				hash_equals( (string) $agent['subject'], $principal['subject'] ) ) {
				$match = $agent;
				break;
			}
		}
		if ( ! is_array( $match ) || 'active' !== $match['status'] ) {
			return new WP_Error( 've_seo_agent_forbidden', 'This provider identity is not owner-authorized.', array( 'status' => 403 ) );
		}

		$authorized = array(
			'active' => true,
			'agent_id' => $match['agent_id'],
			'scopes' => $match['scopes'],
			'environment' => $match['environment'],
		);
		if ( ! $this->policy->allows( $authorized, $required_scope, $environment ) ) {
			return new WP_Error( 've_seo_agent_forbidden', 'The agent lacks the required permission for this environment.', array( 'status' => 403 ) );
		}
		return $authorized;
	}

	/**
	 * Extract only a conventional Bearer authorization header.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return string|null
	 */
	public static function bearer_from_request( $request ) {
		if ( ! is_object( $request ) || ! method_exists( $request, 'get_header' ) ) { return null; }
		$header = $request->get_header( 'authorization' );
		if ( ! is_string( $header ) || ! preg_match( '/^Bearer[ ]+([A-Za-z0-9._~+\/-]+=*)$/iD', trim( $header ), $matches ) ) { return null; }
		return $matches[1];
	}
}
