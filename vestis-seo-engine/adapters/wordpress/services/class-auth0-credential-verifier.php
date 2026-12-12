<?php
/**
 * Auth0 RS256 access-token verifier with issuer-pinned JWKS retrieval.
 *
 * Configuration is supplied outside source control:
 * VE_SEO_AUTH0_ISSUER   Exact Auth0 issuer, including trailing slash.
 * VE_SEO_AUTH0_AUDIENCE Exact API audience.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_WordPress_Auth0_Credential_Verifier implements VE_SEO_Core_Agent_Credential_Verifier_Interface {
	const CACHE_KEY = 've_seo_auth0_jwks_v1';
	const CACHE_TTL = 300;
	const MAX_TOKEN_BYTES = 16384;
	const MAX_JWKS_BYTES = 65536;

	public function verify( $credential ) {
		try {
			if ( ! is_string( $credential ) || strlen( $credential ) > self::MAX_TOKEN_BYTES ) { return null; }
			$issuer = defined( 'VE_SEO_AUTH0_ISSUER' ) ? VE_SEO_AUTH0_ISSUER : '';
			$audience = defined( 'VE_SEO_AUTH0_AUDIENCE' ) ? VE_SEO_AUTH0_AUDIENCE : '';
			if ( ! is_string( $issuer ) || ! is_string( $audience ) || '' === $issuer || '' === $audience ) { return null; }
			$issuer_parts = wp_parse_url( $issuer );
			if ( ! is_array( $issuer_parts ) || 'https' !== strtolower( isset( $issuer_parts['scheme'] ) ? $issuer_parts['scheme'] : '' ) || empty( $issuer_parts['host'] ) || isset( $issuer_parts['user'] ) || isset( $issuer_parts['pass'] ) || isset( $issuer_parts['query'] ) || isset( $issuer_parts['fragment'] ) ) { return null; }
			$parts = explode( '.', $credential );
			if ( 3 !== count( $parts ) ) { return null; }
			$header = $this->decode_json_segment( $parts[0] );
			$claims = $this->decode_json_segment( $parts[1] );
			$signature = $this->base64url_decode( $parts[2] );
			if ( ! is_array( $header ) || ! is_array( $claims ) || false === $signature ) { return null; }
			if ( ! isset( $header['alg'], $header['kid'] ) || 'RS256' !== $header['alg'] || ! is_string( $header['kid'] ) || '' === $header['kid'] || strlen( $header['kid'] ) > 256 ) { return null; }
			if ( isset( $header['jku'] ) || isset( $header['x5u'] ) || isset( $header['crit'] ) ) { return null; }

			$keys = $this->get_jwks( $issuer );
			if ( ! is_array( $keys ) ) { return null; }
			$key = null;
			foreach ( $keys as $candidate ) {
				if ( is_array( $candidate ) && isset( $candidate['kid'], $candidate['kty'], $candidate['n'], $candidate['e'] ) && $header['kid'] === $candidate['kid'] && 'RSA' === $candidate['kty'] && ( ! isset( $candidate['use'] ) || 'sig' === $candidate['use'] ) && ( ! isset( $candidate['alg'] ) || 'RS256' === $candidate['alg'] ) ) { $key = $candidate; break; }
			}
			if ( null === $key ) {
				delete_transient( self::CACHE_KEY );
				$keys = $this->get_jwks( $issuer, true );
				if ( ! is_array( $keys ) ) { return null; }
				foreach ( $keys as $candidate ) {
					if ( is_array( $candidate ) && isset( $candidate['kid'], $candidate['kty'], $candidate['n'], $candidate['e'] ) && $header['kid'] === $candidate['kid'] && 'RSA' === $candidate['kty'] && ( ! isset( $candidate['use'] ) || 'sig' === $candidate['use'] ) && ( ! isset( $candidate['alg'] ) || 'RS256' === $candidate['alg'] ) ) { $key = $candidate; break; }
				}
			}
			if ( null === $key ) { return null; }
			$pem = $this->jwk_to_pem( $key['n'], $key['e'] );
			if ( false === $pem ) { return null; }
			$public_key = openssl_pkey_get_public( $pem );
			if ( false === $public_key ) { return null; }
			$verified = openssl_verify( $parts[0] . '.' . $parts[1], $signature, $public_key, OPENSSL_ALGO_SHA256 );
			if ( function_exists( 'openssl_free_key' ) ) { openssl_free_key( $public_key ); }
			if ( 1 !== $verified ) { return null; }

			$now = time();
			if ( ! isset( $claims['iss'], $claims['sub'], $claims['aud'], $claims['exp'] ) || ! is_string( $claims['iss'] ) || ! hash_equals( $issuer, $claims['iss'] ) || ! is_string( $claims['sub'] ) || '' === trim( $claims['sub'] ) || ! is_int( $claims['exp'] ) || $claims['exp'] <= $now ) { return null; }
			if ( isset( $claims['nbf'] ) && ( ! is_int( $claims['nbf'] ) || $claims['nbf'] > $now ) ) { return null; }
			$audiences = is_array( $claims['aud'] ) ? $claims['aud'] : array( $claims['aud'] );
			if ( ! in_array( $audience, $audiences, true ) ) { return null; }
			if ( isset( $claims['iat'] ) && ( ! is_int( $claims['iat'] ) || $claims['iat'] > $now + 60 ) ) { return null; }
			return array( 'issuer' => $claims['iss'], 'subject' => $claims['sub'] );
		} catch ( Throwable $error ) {
			return null;
		}
	}

	private function get_jwks( $issuer, $refresh = false ) {
		if ( ! $refresh ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_array( $cached ) && isset( $cached['issuer'], $cached['keys'] ) && hash_equals( $issuer, $cached['issuer'] ) && is_array( $cached['keys'] ) ) { return $cached['keys']; }
		}
		$url = rtrim( $issuer, '/' ) . '/.well-known/jwks.json';
		$response = wp_remote_get( $url, array( 'timeout' => 5, 'redirection' => 0, 'limit_response_size' => self::MAX_JWKS_BYTES, 'headers' => array( 'Accept' => 'application/json' ) ) );
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) { return null; }
		$body = wp_remote_retrieve_body( $response );
		if ( ! is_string( $body ) || strlen( $body ) > self::MAX_JWKS_BYTES ) { return null; }
		$data = json_decode( $body, true );
		if ( ! is_array( $data ) || ! isset( $data['keys'] ) || ! is_array( $data['keys'] ) ) { return null; }
		set_transient( self::CACHE_KEY, array( 'issuer' => $issuer, 'keys' => $data['keys'] ), self::CACHE_TTL );
		return $data['keys'];
	}

	private function decode_json_segment( $segment ) {
		$decoded = $this->base64url_decode( $segment );
		if ( false === $decoded ) { return null; }
		$value = json_decode( $decoded, true );
		return is_array( $value ) ? $value : null;
	}

	private function base64url_decode( $value ) {
		if ( ! is_string( $value ) || '' === $value || ! preg_match( '/^[A-Za-z0-9_-]+$/D', $value ) ) { return false; }
		$decoded = base64_decode( strtr( $value, '-_', '+/' ) . str_repeat( '=', ( 4 - strlen( $value ) % 4 ) % 4 ), true );
		return false === $decoded ? false : $decoded;
	}

	private function jwk_to_pem( $modulus, $exponent ) {
		$n = $this->base64url_decode( $modulus );
		$e = $this->base64url_decode( $exponent );
		if ( false === $n || false === $e || strlen( $n ) < 256 || strlen( $n ) > 1024 || strlen( $e ) > 8 ) { return false; }
		$rsa = $this->der_sequence( $this->der_integer( $n ) . $this->der_integer( $e ) );
		$algorithm = hex2bin( '300d06092a864886f70d0101010500' );
		$bit_string = "\x03" . $this->der_length( strlen( $rsa ) + 1 ) . "\x00" . $rsa;
		$spki = $this->der_sequence( $algorithm . $bit_string );
		return "-----BEGIN PUBLIC KEY-----\n" . chunk_split( base64_encode( $spki ), 64, "\n" ) . "-----END PUBLIC KEY-----\n";
	}

	private function der_integer( $value ) {
		if ( '' === $value ) { return "\x02\x01\x00"; }
		if ( ord( $value[0] ) > 127 ) { $value = "\x00" . $value; }
		return "\x02" . $this->der_length( strlen( $value ) ) . $value;
	}

	private function der_sequence( $value ) { return "\x30" . $this->der_length( strlen( $value ) ) . $value; }

	private function der_length( $length ) {
		if ( $length < 128 ) { return chr( $length ); }
		$bytes = '';
		while ( $length > 0 ) { $bytes = chr( $length & 255 ) . $bytes; $length >>= 8; }
		return chr( 128 | strlen( $bytes ) ) . $bytes;
	}
}
