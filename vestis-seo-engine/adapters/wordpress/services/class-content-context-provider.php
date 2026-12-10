<?php
/**
 * Builds safe, portable template context from a WordPress content entity.
 *
 * All WordPress API calls are intentionally confined to this adapter.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_WordPress_Content_Context_Provider {
	/**
	 * Return the allow-listed values used by portable metadata templates.
	 *
	 * @param int $post_id WordPress post or product ID.
	 * @return array
	 */
	public function get_context( $post_id ) {
		$post_id = absint( $post_id );
		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || empty( $post->ID ) ) { return array(); }

		$post_type = isset( $post->post_type ) ? (string) $post->post_type : 'post';
		$title = get_the_title( $post );
		$excerpt = get_the_excerpt( $post );
		if ( '' === trim( (string) $excerpt ) && ! empty( $post->post_content ) ) {
			$excerpt = wp_trim_words( wp_strip_all_tags( $post->post_content ), 35, '…' );
		}

		$context = array(
			'title'        => wp_strip_all_tags( (string) $title ),
			'site_name'    => (string) get_bloginfo( 'name' ),
			'excerpt'      => wp_strip_all_tags( (string) $excerpt ),
			'product_name' => '',
			'category'     => $this->get_primary_category_label( $post_id, $post_type ),
			'sku'          => '',
		);

		if ( 'product' === $post_type && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post_id );
			if ( $product ) {
				$product_name = method_exists( $product, 'get_name' ) ? $product->get_name() : $title;
				$context['product_name'] = wp_strip_all_tags( (string) $product_name );
				if ( method_exists( $product, 'get_sku' ) ) {
					$context['sku'] = sanitize_text_field( (string) $product->get_sku() );
				}
			}
		}

		return $context;
	}

	/**
	 * Return a validated canonical candidate for the entity permalink.
	 *
	 * @param int $post_id WordPress post or product ID.
	 * @return string
	 */
	public function get_permalink( $post_id ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || ! get_post( $post_id ) ) { return ''; }
		$permalink = get_permalink( $post_id );
		$validated = esc_url_raw( (string) $permalink, array( 'http', 'https' ) );
		return is_string( $validated ) ? $validated : '';
	}

	private function get_primary_category_label( $post_id, $post_type ) {
		$taxonomy = 'product' === $post_type ? 'product_cat' : 'category';
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! is_array( $terms ) || empty( $terms ) ) { return ''; }
		foreach ( $terms as $term ) {
			if ( is_object( $term ) && isset( $term->name ) && is_string( $term->name ) ) {
				return wp_strip_all_tags( $term->name );
			}
		}
		return '';
	}
}
