<?php
/**
 * Portable, allow-listed metadata template renderer.
 */
final class VE_SEO_Core_Metadata_Template_Renderer {
	const TOKENS = array( 'title', 'site_name', 'excerpt', 'product_name', 'category', 'sku' );

	/**
	 * Render a template using explicitly supplied scalar context values.
	 * Unknown tokens and missing values resolve to empty strings.
	 */
	public function render( $template, array $context ) {
		if ( ! is_string( $template ) || '' === $template ) { return ''; }
		$allowed = array();
		foreach ( self::TOKENS as $token ) {
			$value = isset( $context[ $token ] ) && is_scalar( $context[ $token ] ) ? (string) $context[ $token ] : '';
			$allowed[ '{' . $token . '}' ] = trim( strip_tags( $value ) );
		}
		$rendered = strtr( $template, $allowed );
		$rendered = preg_replace( '/\{[a-zA-Z0-9_-]+\}/', '', $rendered );
		$rendered = preg_replace( '/\s+/', ' ', $rendered );
		$rendered = preg_replace( '/([|–—,:-])\s*([|–—,:-])+/', '$1', $rendered );
		$rendered = preg_replace( '/^\s*[|–—,:-]\s*|\s*[|–—,:-]\s*$/u', '', $rendered );
		return trim( preg_replace( '/\s+/', ' ', $rendered ) );
	}
}
