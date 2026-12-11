<?php
/**
 * WordPress adapter that builds Schema.org graph nodes from published content.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__, 3 ) . '/core/class-schema-document.php';
require_once __DIR__ . '/class-content-context-provider.php';
require_once __DIR__ . '/class-schema-settings-service.php';

final class VE_SEO_WordPress_Schema_Service {
	private $context_provider;
	private $schema_settings;

	public function __construct( VE_SEO_WordPress_Content_Context_Provider $context_provider = null, VE_SEO_Core_Settings_Store_Interface $settings = null ) {
		$this->context_provider = $context_provider ? $context_provider : new VE_SEO_WordPress_Content_Context_Provider();
		$settings = $settings ? $settings : new VE_SEO_WordPress_Settings_Store();
		$this->schema_settings = new VE_SEO_WordPress_Schema_Settings_Service( $settings );
	}

	public function build_for_post( $post_id ) {
		$post_id = absint( $post_id );
		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'page', 'post', 'product' ), true ) ) { return null; }
		$url = $this->context_provider->get_permalink( $post_id );
		if ( '' === $url ) { return null; }
		$context = $this->context_provider->get_context( $post_id );
		$config = $this->schema_settings->get_settings();
		$site_url = esc_url_raw( home_url( '/' ), array( 'http', 'https' ) );
		$site_name = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
		$organization_name = $config['organization_name'];
		$organization_url = $config['organization_url'];
		$title = wp_strip_all_tags( (string) get_the_title( $post ) );
		$description = isset( $context['excerpt'] ) ? wp_strip_all_tags( (string) $context['excerpt'] ) : '';
		$organization_id = trailingslashit( $organization_url ) . '#organization';
		$website_id = trailingslashit( $site_url ) . '#website';
		$page_id = $url . '#webpage';
		$image = '';
		if ( has_post_thumbnail( $post_id ) ) { $image = esc_url_raw( (string) get_the_post_thumbnail_url( $post_id, 'full' ), array( 'http', 'https' ) ); }
		$organization = array( '@type' => 'Organization', '@id' => $organization_id, 'name' => $organization_name, 'url' => $organization_url );
		if ( '' !== $config['logo_url'] ) { $organization['logo'] = array( '@type' => 'ImageObject', 'url' => $config['logo_url'] ); }
		if ( ! empty( $config['same_as'] ) ) { $organization['sameAs'] = $config['same_as']; }
		$nodes = array(
			$organization,
			array( '@type' => 'WebSite', '@id' => $website_id, 'name' => $site_name, 'url' => $site_url, 'publisher' => array( '@id' => $organization_id ) ),
			array( '@type' => 'WebPage', '@id' => $page_id, 'name' => $title, 'description' => $description, 'url' => $url, 'isPartOf' => array( '@id' => $website_id ), 'publisher' => array( '@id' => $organization_id ) ),
		);
		if ( '' !== $image ) { $nodes[2]['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => $image ); }
		if ( 'post' === $post->post_type ) {
			$article = array( '@type' => 'Article', '@id' => $url . '#article', 'headline' => $title, 'description' => $description, 'mainEntityOfPage' => array( '@id' => $page_id ), 'publisher' => array( '@id' => $organization_id ), 'datePublished' => get_post_time( 'c', true, $post ), 'dateModified' => get_post_modified_time( 'c', true, $post ) );
			if ( '' !== $image ) { $article['image'] = array( $image ); }
			$nodes[] = $article;
		}
		if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post_id );
			if ( $product ) {
				$product_node = array( '@type' => 'Product', '@id' => $url . '#product', 'name' => method_exists( $product, 'get_name' ) ? wp_strip_all_tags( (string) $product->get_name() ) : $title, 'description' => $description, 'url' => $url );
				if ( method_exists( $product, 'get_sku' ) && '' !== (string) $product->get_sku() ) { $product_node['sku'] = sanitize_text_field( (string) $product->get_sku() ); }
				if ( '' !== $image ) { $product_node['image'] = array( $image ); }
				if ( method_exists( $product, 'get_price' ) && '' !== (string) $product->get_price() && is_numeric( $product->get_price() ) ) {
					$product_node['offers'] = array( '@type' => 'Offer', 'url' => $url, 'price' => (string) $product->get_price(), 'priceCurrency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '', 'availability' => method_exists( $product, 'is_in_stock' ) && $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' );
				}
				$nodes[] = $product_node;
			}
		}
		$nodes[] = array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $this->get_breadcrumb_items( $post, $site_url, $title, $url ) );
		$document = VE_SEO_Core_Schema_Document::from_graph( $nodes );
		return $document ? $document : null;
	}

	/**
	 * Return actionable quality diagnostics for a generated graph.
	 * Structural validity is guaranteed by VE_SEO_Core_Schema_Document; these
	 * checks identify useful completeness improvements without blocking preview.
	 *
	 * @param VE_SEO_Core_Schema_Document $document Validated schema document.
	 * @return array
	 */
	public function get_diagnostics( VE_SEO_Core_Schema_Document $document ) {
		$nodes = $document->to_array()['@graph'];
		$by_type = array();
		foreach ( $nodes as $node ) {
			$by_type[ $node['@type'] ] = $node;
		}
		$warnings = array();
		$add_warning = function( $code, $message, $recommendation ) use ( &$warnings ) {
			$warnings[] = array( 'code' => $code, 'message' => $message, 'recommendation' => $recommendation );
		};
		if ( empty( $by_type['Organization']['name'] ) || empty( $by_type['Organization']['url'] ) ) {
			$add_warning( 'organization_identity_incomplete', 'Organization identity is incomplete.', 'Set a clear organization name and canonical website URL in Schema Settings.' );
		}
		if ( empty( $by_type['WebPage']['description'] ) ) {
			$add_warning( 'webpage_description_missing', 'The WebPage node has no description.', 'Add a concise, page-specific meta description.' );
		}
		if ( empty( $by_type['WebPage']['primaryImageOfPage']['url'] ) ) {
			$add_warning( 'webpage_image_missing', 'The page has no featured image connected to its WebPage schema.', 'Add a relevant featured image where the content type supports one.' );
		}
		if ( isset( $by_type['Article'] ) ) {
			if ( empty( $by_type['Article']['datePublished'] ) ) {
				$add_warning( 'article_date_published_missing', 'The Article node has no publication date.', 'Ensure the post has a valid publication date.' );
			}
			if ( empty( $by_type['Article']['image'] ) ) {
				$add_warning( 'article_image_missing', 'The Article node has no image.', 'Add a representative featured image to the article.' );
			}
		}
		if ( isset( $by_type['Product'] ) && empty( $by_type['Product']['offers'] ) ) {
			$add_warning( 'product_offer_missing', 'The Product node has no offer information.', 'Confirm the WooCommerce product has a valid price.' );
		}
		if ( empty( $by_type['BreadcrumbList']['itemListElement'] ) ) {
			$add_warning( 'breadcrumb_items_missing', 'The BreadcrumbList has no usable items.', 'Check the content permalink and its parent or category relationships.' );
		}
		return array(
			'valid' => true,
			'structural_validity' => 'passed',
			'warning_count' => count( $warnings ),
			'warnings' => $warnings,
			'note' => 'Quality warnings are advisory and do not invalidate an otherwise structurally valid graph.',
		);
	}

	/**
	 * Build a bounded, hierarchical breadcrumb trail for supported published content.
	 *
	 * @param WP_Post $post Published entity.
	 * @param string  $site_url Home URL.
	 * @param string  $title Entity title.
	 * @param string  $url Entity permalink.
	 * @return array Schema ListItem nodes.
	 */
	private function get_breadcrumb_items( $post, $site_url, $title, $url ) {
		$trail = array( array( 'name' => 'Home', 'url' => $site_url ) );
		if ( 'page' === $post->post_type && function_exists( 'get_post_ancestors' ) ) {
			$ancestors = array_reverse( get_post_ancestors( $post ) );
			foreach ( array_slice( $ancestors, -8 ) as $ancestor_id ) {
				$ancestor = get_post( $ancestor_id );
				$ancestor_url = get_permalink( $ancestor_id );
				if ( $ancestor && 'publish' === $ancestor->post_status && $ancestor_url ) {
					$trail[] = array( 'name' => wp_strip_all_tags( get_the_title( $ancestor ) ), 'url' => esc_url_raw( $ancestor_url, array( 'http', 'https' ) ) );
				}
			}
		} elseif ( 'post' === $post->post_type && function_exists( 'get_the_category' ) ) {
				$terms = get_the_category( $post->ID );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) && isset( $terms[0]->term_id ) && function_exists( 'get_ancestors' ) && function_exists( 'get_term' ) && function_exists( 'get_term_link' ) ) {
					$term = reset( $terms );
					$term_ids = array_reverse( get_ancestors( $term->term_id, 'category', 'taxonomy' ) );
					$term_ids[] = $term->term_id;
					foreach ( array_slice( $term_ids, -8 ) as $term_id ) {
						$ancestor_term = get_term( $term_id, 'category' );
						$term_url = get_term_link( $term_id, 'category' );
						if ( $ancestor_term && ! is_wp_error( $term_url ) ) {
							$trail[] = array( 'name' => wp_strip_all_tags( $ancestor_term->name ), 'url' => esc_url_raw( $term_url, array( 'http', 'https' ) ) );
						}
					}
				}
		} elseif ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
				$terms = get_the_terms( $post->ID, 'product_cat' );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) && isset( $terms[0]->term_id ) && function_exists( 'get_ancestors' ) && function_exists( 'get_term' ) && function_exists( 'get_term_link' ) ) {
					$term = reset( $terms );
					$term_ids = array_reverse( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) );
					$term_ids[] = $term->term_id;
					foreach ( array_slice( $term_ids, -8 ) as $term_id ) {
						$ancestor_term = get_term( $term_id, 'product_cat' );
						$term_url = get_term_link( $term_id, 'product_cat' );
						if ( $ancestor_term && ! is_wp_error( $term_url ) ) {
							$trail[] = array( 'name' => wp_strip_all_tags( $ancestor_term->name ), 'url' => esc_url_raw( $term_url, array( 'http', 'https' ) ) );
						}
					}
				}
		}
		$trail[] = array( 'name' => $title, 'url' => $url );
		$items = array();
		foreach ( $trail as $index => $crumb ) {
			if ( empty( $crumb['url'] ) ) { continue; }
			$items[] = array( '@type' => 'ListItem', 'position' => count( $items ) + 1, 'name' => $crumb['name'], 'item' => $crumb['url'] );
		}
		return $items;
	}

}
