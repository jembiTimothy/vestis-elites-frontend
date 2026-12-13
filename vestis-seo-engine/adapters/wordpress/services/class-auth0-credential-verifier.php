<?php
/**
 * Auth0 RS256 access-token verifier using the maintained PHP-JWT package.
 *
 * Configuration is supplied outside source control:
 * VE_SEO_AUTH0_ISSUER   Exact Auth0 issuer, including trailing slash.
 * VE_SEO_AUTH0_AUDIENCE Exact API audience.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

use MiladRahimi\Jwt\Cryptography\Algorithms\Rsa\RS256Verifier;
use MiladRahimi\Jwt\Cryptography\Keys\RsaPublicKey;
use MiladRahimi\Jwt\Parser;

final class VE_SEO_WordPress_Auth0_Credential_Verifier implements VE_SEO_Core_Agent_Credential_Verifier_Interface {
	const CACHE_TTL = 300;
	const MAX_TOKEN_BYTES = 16384;
	const MAX_JWKS_BYTES = 65536;

	public function verify( $credential ) {
		try {
			if ( ! is_string( $credential ) || '' === $credential || strlen( $credential ) > self::MAX_TOKEN_BYTES ) { return null; }
			if ( ! class_exists( Parser::class ) || ! class_exists( RS256Verifier::class ) || ! class_exists( RsaPublicKey::class ) ) { return null; }

			$issuer = defined( 'VE_SEO_AUTH0_ISSUER' ) ? VE_SEO_AUTH0_ISSUER : '';
			$audience = defined( 'VE_SEO_AUTH0_AUDIENCE' ) ? VE_SEO_AUTH0_AUDIENCE : '';
			if ( ! is_string( $issuer ) || ! is_string( $audience ) || '' === $issuer || '' === $audience ) { return null; }
			$issuer_parts = wp_parse_url( $issuer );
			if ( ! is_array( $issuer_parts ) || 'https' !== strtolower( isset( $issuer_parts['scheme'] ) ? $issuer_parts['scheme'] : '' ) || empty( $issuer_parts['host'] ) || isset( $issuer_parts['user'] ) || isset( $issuer_parts['pass'] ) || isset( $issuer_parts['query'] ) || isset( $issuer_parts['fragment'] ) ) { return null; }

			$segments = explode( '.', $credential );
			if ( 3 !== count( $segments ) ) { return null; }
			$header = $this->decode_json_segment( $segments[0] );
			if ( ! is_array( $header ) || ! isset( $header['alg'], $header['kid'] ) || 'RS256' !== $header['alg'] || ! is_string( $header['kid'] ) || '' === $header['kid'] || strlen( $header['kid'] ) > 256 ) { return null; }
			if ( isset( $header['jku'] ) || isset( $header['x5u'] ) || isset( $header['crit'] ) ) { return null; }

			$key = $this->find_signing_key( $issuer, $header['kid'] );
			if ( ! is_array( $key ) ) {
				delete_transient( $this->cache_key( $issuer ) );
				$key = $this->find_signing_key( $issuer, $header['kid'], true );
			}
			if ( ! is_array( $key ) ) { return null; }

			$pem = $this->jwk_to_pem( $key['n'], $key['e'] );
			if ( false === $pem ) { return null; }
			$public_key = new RsaPublicKey( $pem, $header['kid'] );
			$parser = new Parser( new RS256Verifier( $public_key ) );
			$claims = $parser->parse( $credential );

			$now = time();
			if ( ! is_array( $claims ) || ! isset( $claims['iss'], $claims['sub'], $claims['aud'], $claims['exp'] ) || ! is_string( $claims['iss'] ) || ! hash_equals( $issuer, $claims['iss'] ) || ! is_string( $claims['sub'] ) || '' === trim( $claims['sub'] ) || ! is_int( $claims['exp'] ) || $claims['exp'] <= $now ) { return null; }
			$audiences = is_array( $claims['aud'] ) ? $claims['aud'] : array( $claims['aud'] );
			if ( ! in_array( $audience, $audiences, true ) ) { return null; }
			if ( isset( $claims['nbf'] ) && ( ! is_int( $claims['nbf'] ) || $claims['nbf'] > $now ) ) { return null; }
			if ( isset( $claims['iat'] ) && ( ! is_int( $claims['iat'] ) || $claims['iat'] > $now + 60 ) ) { return null; }

			return array( 'issuer' => $claims['iss'], 'subject' => $claims['sub'] );
		} catch ( Throwable $error ) {
			return null;
		}
	}

	private function find_signing_key( $issuer, $kid, $refresh = false ) {
		$keys = $this->get_jwks( $issuer, $refresh );
		if ( ! is_array( $keys ) ) { return null; }
		foreach ( $keys as $candidate ) {
			if ( is_array( $candidate ) && isset( $candidate['kid'], $candidate['kty'], $candidate['n'], $candidate['e'] ) && hash_equals( $kid, (string) $candidate['kid'] ) && 'RSA' === $candidate['kty'] && ( ! isset( $candidate['use'] ) || 'sig' === $candidate['use'] ) && ( ! isset( $candidate['alg'] ) || 'RS256' === $candidate['alg'] ) ) {
				return $candidate;
			}
		}
		return null;
	}

	private function get_jwks( $issuer, $refresh = false ) {
		if ( ! $refresh ) {
			$cached = get_transient( $this->cache_key( $issuer ) );
			if ( is_array( $cached ) && isset( $cached['issuer'], $cached['keys'] ) && hash_equals( $issuer, $cached['issuer'] ) && is_array( $cached['keys'] ) ) { return $cached['keys']; }
		}
		$url = rtrim( $issuer, '/' ) . '/.well-known/jwks.json';
		$response = wp_remote_get( $url, array( 'timeout' => 5, 'redirection' => 0, 'limit_response_size' => self::MAX_JWKS_BYTES, 'headers' => array( 'Accept' => 'application/json' ) ) );
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) { return null; }
		$body = wp_remote_retrieve_body( $response );
		if ( ! is_string( $body ) || strlen( $body ) > self::MAX_JWKS_BYTES ) { return null; }
		$data = json_decode( $body, true );
		if ( ! is_array( $data ) || ! isset( $data['keys'] ) || ! is_array( $data['keys'] ) ) { return null; }
		set_transient( $this->cache_key( $issuer ), array( 'issuer' => $issuer, 'keys' => $data['keys'] ), self::CACHE_TTL );
		return $data['keys'];
	}

	/**
	 * Keep JWKS caches isolated by issuer so staging and production never
	 * overwrite one another's signing-key cache in a shared WordPress database.
	 */
	private function cache_key( $issuer ) {
		return 've_seo_auth0_jwks_v2_' . md5( $issuer );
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

	/**
	 * Convert the trusted RSA JWK public parameters to PEM; signature verification
	 * itself is performed exclusively by the maintained PHP-JWT library.
	 */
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
