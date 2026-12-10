<?php
/**
 * Portable, validated Schema.org JSON-LD document value object.
 *
 * This class deliberately knows nothing about WordPress.
 */
final class VE_SEO_Core_Schema_Document {
	const CONTEXT = 'https://schema.org';
	const ALLOWED_TYPES = array( 'Organization', 'WebSite', 'WebPage', 'Article', 'Product', 'BreadcrumbList', 'ListItem', 'ImageObject', 'Offer', 'Brand' );
	const MAX_DEPTH = 8;
	const MAX_NODES = 500;

	private $graph;

	private function __construct( array $graph ) {
		$this->graph = $graph;
	}

	/**
	 * Normalize an array of schema nodes. Unsupported types and unsafe values fail closed.
	 *
	 * @param array $nodes Candidate graph nodes.
	 * @return self|false
	 */
	public static function from_graph( array $nodes ) {
		if ( empty( $nodes ) || count( $nodes ) > self::MAX_NODES ) { return false; }
		$normalized = array();
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) || empty( $node['@type'] ) || ! is_string( $node['@type'] ) || ! in_array( $node['@type'], self::ALLOWED_TYPES, true ) ) {
				return false;
			}
			 $result = self::clean_node( $node, 0 );
			if ( ! $result['valid'] ) { return false; }
			$clean = $result['value'];
			$clean['@context'] = self::CONTEXT;
			$normalized[] = $clean;
		}
		return new self( array( '@context' => self::CONTEXT, '@graph' => $normalized ) );
	}

	/** @return array */
	public function to_array() {
		return $this->graph;
	}

	/** @return string|false */
	public function to_json() {
		if ( function_exists( 'wp_json_encode' ) ) {
			return wp_json_encode( $this->graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		}
		return json_encode( $this->graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	private static function clean_node( array $node, $depth ) {
		if ( $depth > self::MAX_DEPTH ) { return false; }
		$clean = array();
		foreach ( $node as $key => $value ) {
			if ( '@context' === $key ) { continue; }
			if ( ! is_string( $key ) || '' === $key || false !== strpos( $key, '<' ) || false !== strpos( $key, '>' ) ) { return false; }
			$clean_value = self::clean_value( $value, $depth + 1 );
			if ( false === $clean_value ) { return false; }
			$clean[ $key ] = $clean_value;
		}
		return $clean;
	}

	private static function clean_value( $value, $depth ) {
		if ( $depth > self::MAX_DEPTH ) { return false; }
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) { return $value; }
		if ( is_string( $value ) ) {
			$value = trim( $value );
			if ( preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value ) ) { return false; }
			return $value;
		}
		if ( ! is_array( $value ) ) { return false; }
		$clean = array();
		foreach ( $value as $key => $item ) {
			if ( is_string( $key ) && ( false !== strpos( $key, '<' ) || false !== strpos( $key, '>' ) ) ) { return false; }
			$normalized = self::clean_value( $item, $depth + 1 );
			if ( false === $normalized ) { return false; }
			$clean[ $key ] = $normalized;
		}
		return $clean;
	}
}
