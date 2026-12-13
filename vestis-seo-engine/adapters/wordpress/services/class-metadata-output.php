<?php
/**
 * Front-end metadata renderer. Emits tags only when this engine owns SEO output.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_WordPress_Metadata_Output {
	private $service;
	private $policy;

	public function __construct( VE_SEO_WordPress_Metadata_Service $service = null, VE_SEO_WordPress_Metadata_Output_Policy $policy = null ) {
		$settings = new VE_SEO_WordPress_Settings_Store();
		$this->service = $service ? $service : new VE_SEO_WordPress_Metadata_Service( $settings );
		$this->policy = $policy ? $policy : new VE_SEO_WordPress_Metadata_Output_Policy( $settings );
	}

	public function register() {
		add_filter( 'pre_get_document_title', array( $this, 'filter_document_title' ), 20 );
		add_filter( 'wp_robots', array( $this, 'filter_robots' ), 20 );
		add_action( 'wp_head', array( $this, 'render' ), 1 );
	}

	private function current_metadata() {
		if ( ! $this->policy->can_render() || ! function_exists( 'is_singular' ) || ! is_singular( array( 'page', 'post', 'product' ) ) ) { return null; }
		$id = function_exists( 'get_queried_object_id' ) ? absint( get_queried_object_id() ) : 0;
		if ( ! $id ) { return null; }
		return $this->service->resolve_for_post( $id );
	}

	public function filter_document_title( $title ) {
		$metadata = $this->current_metadata();
		$custom = $metadata ? trim( (string) $metadata->get( 'title', '' ) ) : '';
		return '' !== $custom ? $custom : $title;
	}

	public function filter_robots( $robots ) {
		$metadata = $this->current_metadata();
		if ( ! $metadata ) { return $robots; }
		$directives = $metadata->get( 'robots', array() );
		if ( ! is_array( $directives ) ) { return $robots; }
		// Never allow staging's site-wide search-engine discouragement to be overridden.
		if ( function_exists( 'get_option' ) && '0' === (string) get_option( 'blog_public', '1' ) ) {
			$robots['noindex'] = true;
			$robots['nofollow'] = true;
			return $robots;
		}
		if ( isset( $directives['index'] ) ) { $robots['noindex'] = ! (bool) $directives['index']; }
		if ( isset( $directives['follow'] ) ) { $robots['nofollow'] = ! (bool) $directives['follow']; }
		if ( ! empty( $directives['noarchive'] ) ) { $robots['noarchive'] = true; }
		if ( ! empty( $directives['nosnippet'] ) ) { $robots['nosnippet'] = true; }
		return $robots;
	}

	public function render() {
		$metadata = $this->current_metadata();
		if ( ! $metadata ) { return; }
		$title = trim( (string) $metadata->get( 'title', '' ) );
		$description = trim( (string) $metadata->get( 'description', '' ) );
		$canonical = trim( (string) $metadata->get( 'canonical_url', '' ) );
		$open_graph = $metadata->get( 'open_graph', array() );
		$twitter = $metadata->get( 'twitter', array() );

		if ( '' !== $description ) {
			echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
		}
		if ( '' !== $canonical ) {
			echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
		}
		$this->render_social_group( 'og', is_array( $open_graph ) ? $open_graph : array(), $title, $description );
		$this->render_twitter_group( is_array( $twitter ) ? $twitter : array(), $title, $description );
	}

	private function render_social_group( $prefix, $group, $fallback_title, $fallback_description ) {
		$values = array(
			'title' => ! empty( $group['title'] ) ? $group['title'] : $fallback_title,
			'description' => ! empty( $group['description'] ) ? $group['description'] : $fallback_description,
			'image' => isset( $group['image'] ) ? $group['image'] : '',
		);
		foreach ( $values as $key => $value ) {
			if ( '' === (string) $value ) { continue; }
			$property = 'image' === $key ? 'image' : $key;
			echo '<meta property="' . esc_attr( $prefix . ':' . $property ) . '" content="' . ( 'image' === $key ? esc_url( $value ) : esc_attr( $value ) ) . '">' . "\n";
		}
	}

	private function render_twitter_group( $group, $fallback_title, $fallback_description ) {
		$values = array(
			'card' => isset( $group['card'] ) ? $group['card'] : 'summary_large_image',
			'title' => ! empty( $group['title'] ) ? $group['title'] : $fallback_title,
			'description' => ! empty( $group['description'] ) ? $group['description'] : $fallback_description,
			'image' => isset( $group['image'] ) ? $group['image'] : '',
		);
		foreach ( $values as $key => $value ) {
			if ( '' === (string) $value ) { continue; }
			echo '<meta name="twitter:' . esc_attr( $key ) . '" content="' . ( 'image' === $key ? esc_url( $value ) : esc_attr( $value ) ) . '">' . "\n";
		}
	}
}
