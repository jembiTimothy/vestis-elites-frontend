<?php
/**
 * Auth0 JWKS cache isolation tests.
 * Run with: php vestis-seo-engine/tests/test-auth0-cache.php
 */
define( 'ABSPATH', __DIR__ . '/' );
require_once __DIR__ . '/../core/contracts/interface-agent-credential-verifier.php';
require_once __DIR__ . '/../adapters/wordpress/services/class-auth0-credential-verifier.php';

function ve_auth0_cache_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}

$verifier = new VE_SEO_WordPress_Auth0_Credential_Verifier();
$method = new ReflectionMethod( $verifier, 'cache_key' );
$method->setAccessible( true );
$staging_key = $method->invoke( $verifier, 'https://staging-tenant.example.auth0.com/' );
$production_key = $method->invoke( $verifier, 'https://production-tenant.example.auth0.com/' );
$repeat_staging_key = $method->invoke( $verifier, 'https://staging-tenant.example.auth0.com/' );

ve_auth0_cache_assert( is_string( $staging_key ) && 0 === strpos( $staging_key, 've_seo_auth0_jwks_v2_' ), 'JWKS cache keys use a versioned private namespace' );
ve_auth0_cache_assert( $staging_key !== $production_key, 'staging and production issuers receive different JWKS cache keys' );
ve_auth0_cache_assert( $staging_key === $repeat_staging_key, 'the same issuer receives a stable JWKS cache key' );

echo "Auth0 cache isolation tests passed.\n";
