<?php
/**
 * Bounded WordPress site-wide duplicate metadata audit.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_WordPress_Metadata_Audit_Service {
	const BATCH_SIZE = 100;
	const MAX_ITEMS = 1000;
	private $metadata_service;

	public function __construct( VE_SEO_WordPress_Metadata_Service $metadata_service = null ) {
		$this->metadata_service = $metadata_service ? $metadata_service : new VE_SEO_WordPress_Metadata_Service();
	}

	public function run() {
		$groups = array( 'title' => array(), 'description' => array() );
		$scanned = 0;
		$pages = (int) ceil( self::MAX_ITEMS / self::BATCH_SIZE );
		$truncated = false;
		for ( $page = 1; $page <= $pages; $page++ ) {
			$query = new WP_Query( array(
				'post_type' => array( 'page', 'post', 'product' ),
				'post_status' => 'publish',
				'posts_per_page' => self::BATCH_SIZE,
				'paged' => $page,
				'no_found_rows' => true,
				'ignore_sticky_posts' => true,
				'orderby' => 'ID',
				'order' => 'ASC',
			) );
			$posts = isset( $query->posts ) && is_array( $query->posts ) ? $query->posts : array();
			if ( empty( $posts ) ) { break; }
			foreach ( $posts as $post ) {
				if ( $scanned >= self::MAX_ITEMS ) { $truncated = true; break 2; }
				if ( empty( $post->ID ) || empty( $post->post_type ) ) { continue; }
				$metadata = $this->metadata_service->resolve_for_post( (int) $post->ID );
				if ( ! $metadata ) { continue; }
				$values = $metadata->to_array();
				$this->collect_value( $groups['title'], isset( $values['title'] ) ? $values['title'] : '', $post );
				$this->collect_value( $groups['description'], isset( $values['description'] ) ? $values['description'] : '', $post );
				$scanned++;
			}
			if ( count( $posts ) < self::BATCH_SIZE ) { break; }
			if ( $page === $pages ) { $truncated = true; }
		}
		$title_groups = $this->duplicate_groups( $groups['title'] );
		$description_groups = $this->duplicate_groups( $groups['description'] );
		return array(
			'scanned' => $scanned,
			'limit' => self::MAX_ITEMS,
			'truncated' => $truncated,
			'duplicate_title_groups' => $title_groups,
			'duplicate_description_groups' => $description_groups,
			'duplicate_title_count' => count( $title_groups ),
			'duplicate_description_count' => count( $description_groups ),
			'generated_at' => function_exists( 'current_time' ) ? current_time( 'mysql', true ) : gmdate( 'Y-m-d H:i:s' ),
			'note' => 'Only published pages, posts and products are scanned. Duplicate groups are advisory; review canonical URLs, page intent and content before changing metadata.',
		);
	}

	private function collect_value( array &$bucket, $value, $post ) {
		if ( ! is_string( $value ) ) { return; }
		$normalized = $this->normalize( $value );
		if ( '' === $normalized ) { return; }
		if ( ! isset( $bucket[ $normalized ] ) ) { $bucket[ $normalized ] = array( 'value' => trim( $value ), 'items' => array() ); }
		$bucket[ $normalized ]['items'][] = array(
			'id' => (int) $post->ID,
			'type' => (string) $post->post_type,
			'title' => wp_strip_all_tags( get_the_title( $post ) ),
			'permalink' => esc_url_raw( get_permalink( $post ), array( 'http', 'https' ) ),
		);
	}

	private function normalize( $value ) {
		$value = html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES, 'UTF-8' );
		$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value, 'UTF-8' ) : strtolower( $value );
		$value = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $value );
		return trim( preg_replace( '/\s+/u', ' ', (string) $value ) );
	}

	private function duplicate_groups( array $bucket ) {
		$duplicates = array();
		foreach ( $bucket as $group ) {
			if ( count( $group['items'] ) > 1 ) {
				$duplicates[] = array( 'value' => $group['value'], 'count' => count( $group['items'] ), 'items' => $group['items'] );
			}
		}
		usort( $duplicates, static function ( $left, $right ) { return $right['count'] <=> $left['count']; } );
		return $duplicates;
	}
}
