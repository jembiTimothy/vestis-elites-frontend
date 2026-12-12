<?php
/**
 * Owner-managed WordPress persistence adapter for registered AI agents.
 *
 * This registry stores identities and grants only. It never stores bearer
 * credentials, client secrets, signing keys or refresh tokens.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_WordPress_Agent_Registry {
	private $table;
	private $allowed_scopes = array(
		'seo.read',
		'seo.audit',
		'seo.metadata.write',
		'seo.schema.write',
		'seo.redirects.write',
		'seo.indexing.write',
		'seo.publish.approve',
		'seo.production.execute',
	);

	public function __construct() {
		global $wpdb;
		$this->table = $wpdb->prefix . 've_seo_agents';
	}

	public function register( $input ) {
		global $wpdb;
		if ( ! is_array( $input ) ) { return new WP_Error( 've_seo_agent_invalid', 'Agent registration must be an object.', array( 'status' => 400 ) ); }
		$name = isset( $input['display_name'] ) && is_string( $input['display_name'] ) ? sanitize_text_field( $input['display_name'] ) : '';
		$provider = isset( $input['provider'] ) && is_string( $input['provider'] ) ? sanitize_key( $input['provider'] ) : '';
		$issuer = isset( $input['issuer'] ) && is_string( $input['issuer'] ) ? esc_url_raw( trim( $input['issuer'] ), array( 'https' ) ) : '';
		$subject = isset( $input['subject'] ) && is_string( $input['subject'] ) ? trim( $input['subject'] ) : '';
		$environment = isset( $input['environment'] ) && is_string( $input['environment'] ) ? $input['environment'] : '';
		if ( '' === $name || strlen( $name ) > 120 || ! preg_match( '/^[a-z0-9][a-z0-9_-]{1,79}$/', $provider ) ) {
			return new WP_Error( 've_seo_agent_invalid_identity', 'A display name and valid provider identifier are required.', array( 'status' => 400 ) );
		}
		$issuer_parts = $issuer ? wp_parse_url( $issuer ) : false;
		if ( ! is_array( $issuer_parts ) || empty( $issuer_parts['scheme'] ) || 'https' !== strtolower( $issuer_parts['scheme'] ) || empty( $issuer_parts['host'] ) || isset( $issuer_parts['user'] ) || isset( $issuer_parts['pass'] ) ) {
			return new WP_Error( 've_seo_agent_invalid_issuer', 'Issuer must be a valid HTTPS issuer URL without embedded credentials.', array( 'status' => 400 ) );
		}
		if ( '' === $subject || strlen( $subject ) > 191 || preg_match( '/[\x00-\x1F\x7F]/', $subject ) ) {
			return new WP_Error( 've_seo_agent_invalid_subject', 'A valid provider subject identifier is required.', array( 'status' => 400 ) );
		}
		if ( ! in_array( $environment, array( 'staging', 'production' ), true ) ) {
			return new WP_Error( 've_seo_agent_invalid_environment', 'Environment must be staging or production.', array( 'status' => 400 ) );
		}
		$scopes = isset( $input['scopes'] ) && is_array( $input['scopes'] ) ? $input['scopes'] : array();
		$validated_scopes = $this->validate_scopes( $scopes );
		if ( is_wp_error( $validated_scopes ) ) { return $validated_scopes; }
		try { $agent_id = 'vea_' . bin2hex( random_bytes( 16 ) ); }
		catch ( Exception $error ) { return new WP_Error( 've_seo_agent_id_unavailable', 'Secure agent identity generation is unavailable.', array( 'status' => 500 ) ); }
		$now = current_time( 'mysql', true );
		$inserted = $wpdb->insert( $this->table, array(
			'agent_id' => $agent_id,
			'display_name' => $name,
			'provider' => $provider,
			'issuer' => untrailingslashit( $issuer ),
			'subject' => $subject,
			'issuer_hash' => hash( 'sha256', untrailingslashit( $issuer ) ),
			'subject_hash' => hash( 'sha256', $subject ),
			'status' => 'pending',
			'environment' => $environment,
			'scopes_json' => wp_json_encode( $validated_scopes ),
			'created_at' => $now,
			'updated_at' => $now,
			'revoked_at' => null,
		), array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );
		if ( false === $inserted ) {
			return new WP_Error( 've_seo_agent_registry_write_failed', 'Agent registration failed. The provider identity may already be registered.', array( 'status' => 409 ) );
		}
		VE_SEO_Engine_Logger::log( 'agent_registered_pending', array( 'agent_id' => $agent_id, 'provider' => $provider, 'environment' => $environment ) );
		return $this->get( $agent_id );
	}

	public function list_agents() {
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT agent_id, display_name, provider, issuer, subject, status, environment, scopes_json, created_at, updated_at, revoked_at FROM {$this->table} ORDER BY created_at DESC LIMIT 200", ARRAY_A );
		if ( ! is_array( $rows ) ) { return array(); }
		return array_map( array( $this, 'present' ), $rows );
	}

	/**
	 * Find a registered identity by its exact trusted issuer and subject.
	 *
	 * @param string $issuer Verified token issuer.
	 * @param string $subject Verified token subject.
	 * @return array|WP_Error
	 */
	public function get_by_identity( $issuer, $subject ) {
		global $wpdb;
		if ( ! is_string( $issuer ) || ! is_string( $subject ) || '' === trim( $issuer ) || '' === trim( $subject ) ) {
			return new WP_Error( 've_seo_agent_identity_invalid', 'A verified issuer and subject are required.', array( 'status' => 400 ) );
		}
		$issuer = untrailingslashit( $issuer );
		$row = $wpdb->get_row( $wpdb->prepare(
			"SELECT agent_id, display_name, provider, issuer, subject, status, environment, scopes_json, created_at, updated_at, revoked_at FROM {$this->table} WHERE issuer_hash = %s AND subject_hash = %s LIMIT 1",
			hash( 'sha256', $issuer ),
			hash( 'sha256', $subject )
		), ARRAY_A );
		if ( ! is_array( $row ) ) {
			return new WP_Error( 've_seo_agent_not_found', 'The provider identity is not registered.', array( 'status' => 404 ) );
		}
		$agent = $this->present( $row );
		if ( ! hash_equals( $agent['issuer'], $issuer ) || ! hash_equals( $agent['subject'], $subject ) ) {
			return new WP_Error( 've_seo_agent_identity_mismatch', 'The registered identity did not match.', array( 'status' => 403 ) );
		}
		return $agent;
	}

	public function get( $agent_id ) {
		global $wpdb;
		if ( ! $this->valid_agent_id( $agent_id ) ) { return new WP_Error( 've_seo_agent_not_found', 'Agent was not found.', array( 'status' => 404 ) ); }
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT agent_id, display_name, provider, issuer, subject, status, environment, scopes_json, created_at, updated_at, revoked_at FROM {$this->table} WHERE agent_id = %s LIMIT 1", $agent_id ), ARRAY_A );
		if ( ! is_array( $row ) ) { return new WP_Error( 've_seo_agent_not_found', 'Agent was not found.', array( 'status' => 404 ) ); }
		return $this->present( $row );
	}

	public function update_status( $agent_id, $status ) {
		global $wpdb;
		if ( 'active' === $status ) {
			$issuer = defined( 'VE_SEO_AUTH0_ISSUER' ) ? VE_SEO_AUTH0_ISSUER : '';
			$audience = defined( 'VE_SEO_AUTH0_AUDIENCE' ) ? VE_SEO_AUTH0_AUDIENCE : '';
			$environment = defined( 'VE_SEO_ENGINE_ENVIRONMENT' ) ? VE_SEO_ENGINE_ENVIRONMENT : '';
			$parts = is_string( $issuer ) && function_exists( 'wp_parse_url' ) ? wp_parse_url( $issuer ) : false;
			if ( ! is_string( $audience ) || '' === trim( $audience ) || ! is_array( $parts ) || 'https' !== strtolower( isset( $parts['scheme'] ) ? $parts['scheme'] : '' ) || empty( $parts['host'] ) || ! in_array( $environment, array( 'staging', 'production' ), true ) || ! function_exists( 'openssl_verify' ) ) {
				return new WP_Error( 've_seo_agent_auth_not_configured', 'Agent activation requires valid Auth0 issuer and audience configuration, a valid environment, and OpenSSL.', array( 'status' => 409 ) );
			}
		}
		if ( ! in_array( $status, array( 'active', 'suspended', 'revoked' ), true ) ) {
			return new WP_Error( 've_seo_agent_invalid_status', 'Status must be active, suspended or revoked.', array( 'status' => 400 ) );
		}
		$current = $this->get( $agent_id );
		if ( is_wp_error( $current ) ) { return $current; }
		if ( 'revoked' === $current['status'] ) {
			return new WP_Error( 've_seo_agent_revoked_terminal', 'A revoked agent cannot be reactivated. Register a new identity instead.', array( 'status' => 409 ) );
		}
		$now = current_time( 'mysql', true );
		$updated = $wpdb->update( $this->table, array(
			'status' => $status,
			'updated_at' => $now,
			'revoked_at' => 'revoked' === $status ? $now : null,
		), array( 'agent_id' => $agent_id ), array( '%s', '%s', '%s' ), array( '%s' ) );
		if ( false === $updated ) { return new WP_Error( 've_seo_agent_update_failed', 'Agent status could not be updated.', array( 'status' => 500 ) ); }
		VE_SEO_Engine_Logger::log( 'agent_status_changed', array( 'agent_id' => $agent_id, 'status' => $status ) );
		return $this->get( $agent_id );
	}

	public function update_scopes( $agent_id, $scopes ) {
		global $wpdb;
		$current = $this->get( $agent_id );
		if ( is_wp_error( $current ) ) { return $current; }
		if ( 'revoked' === $current['status'] ) { return new WP_Error( 've_seo_agent_revoked_terminal', 'A revoked agent cannot receive new permissions.', array( 'status' => 409 ) ); }
		$validated = $this->validate_scopes( $scopes );
		if ( is_wp_error( $validated ) ) { return $validated; }
		$updated = $wpdb->update( $this->table, array( 'scopes_json' => wp_json_encode( $validated ), 'updated_at' => current_time( 'mysql', true ) ), array( 'agent_id' => $agent_id ), array( '%s', '%s' ), array( '%s' ) );
		if ( false === $updated ) { return new WP_Error( 've_seo_agent_update_failed', 'Agent permissions could not be updated.', array( 'status' => 500 ) ); }
		VE_SEO_Engine_Logger::log( 'agent_scopes_changed', array( 'agent_id' => $agent_id, 'scope_count' => count( $validated ) ) );
		return $this->get( $agent_id );
	}

	private function validate_scopes( $scopes ) {
		if ( ! is_array( $scopes ) || count( $scopes ) > count( $this->allowed_scopes ) ) {
			return new WP_Error( 've_seo_agent_invalid_scopes', 'Scopes must be an array within the supported scope limit.', array( 'status' => 400 ) );
		}
		$clean = array();
		foreach ( $scopes as $scope ) {
			if ( ! is_string( $scope ) || ! in_array( $scope, $this->allowed_scopes, true ) ) {
				return new WP_Error( 've_seo_agent_unknown_scope', 'One or more requested scopes are not supported.', array( 'status' => 400 ) );
			}
			if ( in_array( $scope, $clean, true ) ) { return new WP_Error( 've_seo_agent_duplicate_scope', 'Duplicate scopes are not permitted.', array( 'status' => 400 ) ); }
			$clean[] = $scope;
		}
		return $clean;
	}

	private function valid_agent_id( $agent_id ) {
		return is_string( $agent_id ) && (bool) preg_match( '/^vea_[a-f0-9]{32}$/D', $agent_id );
	}

	private function present( $row ) {
		$scopes = isset( $row['scopes_json'] ) ? json_decode( $row['scopes_json'], true ) : array();
		return array(
			'agent_id' => (string) $row['agent_id'],
			'display_name' => (string) $row['display_name'],
			'provider' => (string) $row['provider'],
			'issuer' => (string) $row['issuer'],
			'subject' => (string) $row['subject'],
			'status' => (string) $row['status'],
			'environment' => (string) $row['environment'],
			'scopes' => is_array( $scopes ) ? $scopes : array(),
			'created_at' => (string) $row['created_at'],
			'updated_at' => (string) $row['updated_at'],
			'revoked_at' => isset( $row['revoked_at'] ) ? $row['revoked_at'] : null,
		);
	}
}
