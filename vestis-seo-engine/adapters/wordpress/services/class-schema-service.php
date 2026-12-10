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
		$nodes[] = array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => array(
			array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $site_url ),
			array( '@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => $url ),
		) );
		$document = VE_SEO_Core_Schema_Document::from_graph( $nodes );
		return $document ? $document : null;
	}
}
