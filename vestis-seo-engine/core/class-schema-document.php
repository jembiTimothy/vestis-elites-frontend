<?php
/**
 * Portable, validated Schema.org JSON-LD document value object.
 * This class deliberately knows nothing about WordPress.
 */
final class VE_SEO_Core_Schema_Document {
	const CONTEXT = 'https://schema.org';
	const ALLOWED_TYPES = array( 'Organization', 'WebSite', 'WebPage', 'Article', 'Product', 'BreadcrumbList', 'ListItem', 'ImageObject', 'Offer', 'Brand' );
	const MAX_DEPTH = 8;
	const MAX_NODES = 500;

	private $graph;

	private function __construct( array $graph ) { $this->graph = $graph; }

	/** @return self|false */
	public static function from_graph( array $nodes ) {
		if ( empty( $nodes ) || count( $nodes ) > self::MAX_NODES ) { return false; }
		$normalized = array();
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) || empty( $node['@type'] ) || ! is_string( $node['@type'] ) || ! in_array( $node['@type'], self::ALLOWED_TYPES, true ) ) { return false; }
			$result = self::clean_node( $node, 0 );
			if ( ! $result['valid'] ) { return false; }
			$clean = $result['value'];
			$clean['@context'] = self::CONTEXT;
			$normalized[] = $clean;
		}
		// Top-level graph nodes represent entities; each declared identity must be unique.
		$identities = array();
		foreach ( $normalized as $node ) {
			if ( array_key_exists( '@id', $node ) ) {
				if ( ! is_string( $node['@id'] ) || '' === trim( $node['@id'] ) || isset( $identities[ $node['@id'] ] ) ) { return false; }
				$identities[ $node['@id'] ] = true;
			}
		}
		return new self( array( '@context' => self::CONTEXT, '@graph' => $normalized ) );
	}

	public function to_array() { return $this->graph; }

	/** JSON_HEX flags prevent values from breaking out of the enclosing script element. */
	public function to_json() {
		return json_encode( $this->graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	}

	private static function clean_node( array $node, $depth ) {
		if ( $depth > self::MAX_DEPTH ) { return array( 'valid' => false ); }
		$clean = array();
		foreach ( $node as $key => $value ) {
			if ( '@context' === $key ) { continue; }
			if ( ! is_string( $key ) || '' === $key || ! preg_match( '/^[@A-Za-z][@A-Za-z0-9_-]*$/', $key ) ) { return array( 'valid' => false ); }
			$result = self::clean_value( $value, $depth + 1 );
			if ( ! $result['valid'] ) { return array( 'valid' => false ); }
			$clean[ $key ] = $result['value'];
		}
		return array( 'valid' => true, 'value' => $clean );
	}

	private static function clean_value( $value, $depth ) {
		if ( $depth > self::MAX_DEPTH ) { return array( 'valid' => false ); }
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) { return array( 'valid' => true, 'value' => $value ); }
		if ( is_string( $value ) ) {
			$value = trim( $value );
			if ( preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value ) ) { return array( 'valid' => false ); }
			return array( 'valid' => true, 'value' => $value );
		}
		if ( ! is_array( $value ) ) { return array( 'valid' => false ); }
		if ( isset( $value['@type'] ) && ( ! is_string( $value['@type'] ) || ! in_array( $value['@type'], self::ALLOWED_TYPES, true ) ) ) { return array( 'valid' => false ); }
		$clean = array();
		foreach ( $value as $key => $item ) {
			if ( is_string( $key ) && ! preg_match( '/^[@A-Za-z][@A-Za-z0-9_-]*$/', $key ) ) { return array( 'valid' => false ); }
			$result = self::clean_value( $item, $depth + 1 );
			if ( ! $result['valid'] ) { return array( 'valid' => false ); }
			$clean[ $key ] = $result['value'];
		}
		return array( 'valid' => true, 'value' => $clean );
	}
}
