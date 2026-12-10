<?php
/**
 * Portable, normalized metadata value object.
 */
final class VE_SEO_Core_Metadata {
	private $values;
	private $provided;

	private function __construct( array $values, array $provided ) {
		$this->values = $values;
		$this->provided = $provided;
	}

	/**
	 * Build a metadata value from untrusted input, keeping only supported fields.
	 *
	 * @param array $input Metadata input.
	 * @return self
	 */
	public static function from_array( array $input ) {
		$values = array(
			'title' => self::clean_text( $input['title'] ?? '' ),
			'description' => self::clean_text( $input['description'] ?? '' ),
			'canonical_url' => self::clean_url( $input['canonical_url'] ?? '' ),
			'robots' => self::normalize_robots( $input['robots'] ?? array() ),
			'open_graph' => self::normalize_social( $input['open_graph'] ?? array() ),
			'twitter' => self::normalize_twitter( $input['twitter'] ?? array() ),
		);
		$has_provenance = isset( $input['_provided'] ) && is_array( $input['_provided'] );
		$provided = $has_provenance ? array_values( array_filter( $input['_provided'], 'is_string' ) ) : array();
		if ( ! $has_provenance ) {
		foreach ( array( 'title', 'description', 'canonical_url', 'robots', 'open_graph', 'twitter' ) as $field ) {
			if ( array_key_exists( $field, $input ) ) {
				if ( is_array( $input[ $field ] ) ) {
					foreach ( $input[ $field ] as $child => $unused ) { $provided[] = $field . '.' . $child; }
				} else {
					$provided[] = $field;
				}
			}
		}
		}
		return new self( $values, $provided );
	}

	/** @return array */
	public function to_array() {
		return $this->values;
	}

	/** Persist normalized values together with explicit-field provenance. */
	public function to_storage_array() {
		return $this->values + array( '_provided' => $this->provided );
	}

	/**
	 * Return a new value with explicitly supplied fields overlaid, preserving provenance.
	 *
	 * @param array $overrides Untrusted override fields.
	 * @return self
	 */
	public function with_overrides( array $overrides ) {
		$incoming = self::from_array( $overrides );
		$values = $this->values;
		foreach ( array( 'title', 'description', 'canonical_url' ) as $field ) {
			if ( array_key_exists( $field, $overrides ) ) { $values[ $field ] = $incoming->values[ $field ]; }
		}
		foreach ( array( 'robots', 'open_graph', 'twitter' ) as $field ) {
			if ( ! isset( $overrides[ $field ] ) || ! is_array( $overrides[ $field ] ) ) { continue; }
			foreach ( array_keys( $overrides[ $field ] ) as $child ) {
				if ( array_key_exists( $child, $incoming->values[ $field ] ) ) {
					$values[ $field ][ $child ] = $incoming->values[ $field ][ $child ];
				}
			}
		}
		$provided = array_values( array_unique( array_merge( $this->provided, $incoming->provided ) ) );
		return new self( $values, $provided );
	}

	/** Whether an input field or nested field was explicitly supplied. */
	public function has( $path ) {
		return in_array( $path, $this->provided, true );
	}

	/** @return mixed */
	public function get( $key, $default = null ) {
		return array_key_exists( $key, $this->values ) ? $this->values[ $key ] : $default;
	}

	private static function clean_text( $value ) {
		if ( ! is_scalar( $value ) ) { return ''; }
		return trim( strip_tags( (string) $value ) );
	}

	private static function clean_url( $value ) {
		$url = self::clean_text( $value );
		if ( '' === $url ) { return ''; }
		$scheme = strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || false === filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return '';
		}
		return $url;
	}

	private static function normalize_robots( $input ) {
		$defaults = array( 'index' => true, 'follow' => true, 'noarchive' => false, 'nosnippet' => false );
		if ( ! is_array( $input ) ) { return $defaults; }
		foreach ( $defaults as $key => $default ) {
			if ( array_key_exists( $key, $input ) ) { $defaults[ $key ] = (bool) $input[ $key ]; }
		}
		return $defaults;
	}

	private static function normalize_social( $input ) {
		if ( ! is_array( $input ) ) { $input = array(); }
		return array(
			'title' => self::clean_text( $input['title'] ?? '' ),
			'description' => self::clean_text( $input['description'] ?? '' ),
			'image' => self::clean_url( $input['image'] ?? '' ),
		);
	}

	private static function normalize_twitter( $input ) {
		if ( ! is_array( $input ) ) { $input = array(); }
		$card = isset( $input['card'] ) ? strtolower( self::clean_text( $input['card'] ) ) : 'summary_large_image';
		$allowed_cards = array( 'summary', 'summary_large_image', 'app', 'player' );
		if ( ! in_array( $card, $allowed_cards, true ) ) { $card = 'summary_large_image'; }
		return array(
			'card' => $card,
			'title' => self::clean_text( $input['title'] ?? '' ),
			'description' => self::clean_text( $input['description'] ?? '' ),
			'image' => self::clean_url( $input['image'] ?? '' ),
		);
	}
}
