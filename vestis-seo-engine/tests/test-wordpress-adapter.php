<?php
/**
 * WordPress adapter integration contract tests using deterministic WP stubs.
 * Run with: php vestis-seo-engine/tests/test-wordpress-adapter.php
 */
define( 'ABSPATH', __DIR__ . '/' );
require_once __DIR__ . '/../core/contracts/interface-settings-store.php';
define( 'WP_REST_Server_READABLE', 'GET' );
class WP_REST_Server { const READABLE = 'GET'; }
class WP_Error { private $code; public function __construct( $code, $message = '', $data = array() ) { $this->code = $code; } public function get_error_code() { return $this->code; } }
final class VE_SEO_WP_Test_Settings implements VE_SEO_Core_Settings_Store_Interface {
	public $values = array();
	public function get( $key, $default = null ) { return $this->values[ $key ] ?? $default; }
	public function set( $key, $value ) { $this->values[ $key ] = $value; return true; }
	public function delete( $key ) { unset( $this->values[ $key ] ); return true; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
class VE_SEO_Test_REST_Request { private $params; public function __construct( $params ) { $this->params = $params; } public function get_json_params() { $body = $this->params; unset( $body['id'], $body['search'] ); return $body; } public function get_param( $key ) { return $this->params[ $key ] ?? null; } }
class WP_Query { public $posts = array(); public function __construct( $args ) { $source = isset( $GLOBALS['ve_wp_query_posts'] ) ? $GLOBALS['ve_wp_query_posts'] : array( (object) array( 'ID' => 42, 'post_type' => 'product' ) ); $offset = ( (int) ( $args['paged'] ?? 1 ) - 1 ) * (int) ( $args['posts_per_page'] ?? 10 ); $this->posts = array_slice( $source, $offset, (int) ( $args['posts_per_page'] ?? 10 ) ); } }
$GLOBALS['wpdb'] = (object) array( 'prefix' => 'wp_test_' );
$GLOBALS['ve_wp_hooks'] = array();
$GLOBALS['ve_wp_routes'] = array();
$GLOBALS['ve_wp_can_manage'] = false;
function add_action( $hook, $callback ) { $GLOBALS['ve_wp_hooks'][ $hook ][] = $callback; }
function add_filter( $hook, $callback ) { $GLOBALS['ve_wp_hooks'][ $hook ][] = $callback; }
function do_action( $hook, ...$args ) { foreach ( $GLOBALS['ve_wp_hooks'][ $hook ] ?? array() as $callback ) { call_user_func_array( $callback, $args ); } }
function register_rest_route( $namespace, $route, $args ) { $GLOBALS['ve_wp_routes'][ $namespace . $route ] = $args; }
function __( $text, $domain = null ) { return $text; }
function add_menu_page( ...$args ) { $GLOBALS['ve_wp_admin_menu'][] = $args; return 'toplevel_page_' . $args[3]; }
function wp_enqueue_script( ...$args ) { $GLOBALS['ve_wp_enqueued_scripts'][] = $args; }
function wp_localize_script( ...$args ) { $GLOBALS['ve_wp_localized_scripts'][] = $args; }
function trailingslashit( $value ) { return rtrim( $value, '/\\\\' ) . '/'; }
function rest_url( $path ) { return 'https://example.test/wp-json/' . $path; }
function wp_create_nonce( $action ) { return 'test-rest-nonce'; }
function current_user_can( $capability ) { return 'manage_options' === $capability && $GLOBALS['ve_wp_can_manage']; }
function rest_ensure_response( $data ) { return $data; }
function plugin_dir_path( $file ) { return rtrim( dirname( $file ), '/\\' ) . '/'; }
function plugin_dir_url( $file ) { return 'https://example.test/plugins/vestis-seo-engine/'; }
function absint( $value ) { return abs( (int) $value ); }
function get_post( $post_id ) { $types = array( 42 => 'product', 43 => 'product', 44 => 'page', 46 => 'post', 47 => 'product' ); if ( 45 === (int) $post_id ) { return (object) array( 'ID' => 45, 'post_type' => 'post', 'post_content' => 'Draft content.', 'post_status' => 'draft' ); } return isset( $types[ (int) $post_id ] ) ? (object) array( 'ID' => (int) $post_id, 'post_type' => $types[ (int) $post_id ], 'post_content' => 'A premium linen two-piece made for warm-weather occasions.', 'post_status' => 'publish' ) : null; }
function get_the_title( $post ) { return 'Linen Two-Piece'; }
function get_the_excerpt( $post ) { return ''; }
function wp_trim_words( $text, $count, $more ) { return 'A premium linen two-piece made for warm-weather occasions.'; }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function get_bloginfo( $show ) { return 'Vestis Elites'; }
function get_the_terms( $post_id, $taxonomy ) { return 'product_cat' === $taxonomy ? array( (object) array( 'name' => 'Suits' ) ) : array(); }
function wc_get_product( $post_id ) { return new class { public function get_name() { return 'Linen Two-Piece'; } public function get_sku() { return 'VE-042'; } public function get_price() { return '150000'; } public function is_in_stock() { return true; } }; }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }

function home_url( $path = '/' ) { return 'https://vestiselites.com.ng' . $path; }
function has_post_thumbnail( $post_id ) { return true; }
function get_the_post_thumbnail_url( $post_id, $size = 'full' ) { return 'https://vestiselites.com.ng/uploads/linen.jpg'; }
function get_post_time( $format, $gmt, $post ) { return '2026-12-01T10:00:00+00:00'; }
function get_post_modified_time( $format, $gmt, $post ) { return '2026-12-02T10:00:00+00:00'; }
function get_woocommerce_currency() { return 'NGN'; }
function get_permalink( $post_id ) { return 'https://vestiselites.com.ng/product/linen-two-piece/'; }
function esc_url_raw( $url, $protocols = null ) { return filter_var( $url, FILTER_VALIDATE_URL ) ? $url : ''; }
function wp_http_validate_url( $url ) { return (bool) filter_var( $url, FILTER_VALIDATE_URL ); }

function register_activation_hook( $file, $callback ) { $GLOBALS['ve_wp_activation'] = $callback; }
function ve_wp_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}

require_once __DIR__ . '/../vestis-seo-engine.php';
do_action( 'plugins_loaded' );
do_action( 'rest_api_init' );

$route_key = 've-seo/v1/health';
ve_wp_assert( isset( $GLOBALS['ve_wp_routes'][ $route_key ] ), 'health route registers under versioned namespace' );
$route = $GLOBALS['ve_wp_routes'][ $route_key ];
ve_wp_assert( 'GET' === $route['methods'], 'health route is read-only' );
ve_wp_assert( false === call_user_func( $route['permission_callback'] ), 'health route denies users without administrator capability' );
$GLOBALS['ve_wp_can_manage'] = true;
ve_wp_assert( true === call_user_func( $route['permission_callback'] ), 'health route permits administrators' );
$response = call_user_func( $route['callback'] );
ve_wp_assert( 'ok' === $response['status'], 'health route reports engine status' );
ve_wp_assert( 'vestis-elites-seo-engine' === $response['engine'], 'health route identifies the engine' );
ve_wp_assert( '0.1.0' === $response['version'], 'health route reports plugin version' );
ve_wp_assert( array() === $response['modules'], 'health route reports an empty module registry before feature modules are added' );

$rest_hook_count = count( $GLOBALS['ve_wp_hooks']['rest_api_init'] );
$admin_hook_count = count( $GLOBALS['ve_wp_hooks']['admin_init'] );
VE_SEO_Engine::instance()->boot();
ve_wp_assert( $rest_hook_count === count( $GLOBALS['ve_wp_hooks']['rest_api_init'] ), 'engine boot is idempotent for REST hook registration' );
ve_wp_assert( $admin_hook_count === count( $GLOBALS['ve_wp_hooks']['admin_init'] ), 'engine boot is idempotent for admin hook registration' );


$context_provider = new VE_SEO_WordPress_Content_Context_Provider();
$context = $context_provider->get_context( 42 );
ve_wp_assert( 'Linen Two-Piece' === $context['title'] && 'Vestis Elites' === $context['site_name'], 'content context provider supplies WordPress title and site name' );
ve_wp_assert( 'Linen Two-Piece' === $context['product_name'] && 'VE-042' === $context['sku'], 'WooCommerce context provider supplies product name and SKU' );
ve_wp_assert( 'Suits' === $context['category'] && '' !== $context['excerpt'], 'content context provider supplies product category and fallback excerpt' );
ve_wp_assert( '' === $context_provider->get_permalink( 999 ), 'content context provider safely handles missing entities' );
ve_wp_assert( 'https://vestiselites.com.ng/product/linen-two-piece/' === $context_provider->get_permalink( 42 ), 'content context provider returns a validated entity permalink' );
$schema_service = new VE_SEO_WordPress_Schema_Service( $context_provider, new VE_SEO_WP_Test_Settings() );
$product_schema = $schema_service->build_for_post( 42 );
ve_wp_assert( $product_schema instanceof VE_SEO_Core_Schema_Document, 'WordPress schema adapter builds a product schema graph for published WooCommerce products' );
$product_schema_types = array_map( function( $node ) { return $node['@type']; }, $product_schema->to_array()['@graph'] );
ve_wp_assert( in_array( 'Organization', $product_schema_types, true ) && in_array( 'WebSite', $product_schema_types, true ) && in_array( 'WebPage', $product_schema_types, true ) && in_array( 'Product', $product_schema_types, true ) && in_array( 'BreadcrumbList', $product_schema_types, true ), 'product schema graph includes publisher, website, webpage, product and breadcrumb nodes' );
$product_node = null;
foreach ( $product_schema->to_array()['@graph'] as $node ) { if ( 'Product' === $node['@type'] ) { $product_node = $node; } }
ve_wp_assert( 'VE-042' === $product_node['sku'] && '150000' === $product_node['offers']['price'] && 'NGN' === $product_node['offers']['priceCurrency'], 'product schema uses WooCommerce SKU, price and store currency' );

ve_wp_assert( null === $schema_service->build_for_post( 999 ), 'schema builder safely rejects missing content entities' );
ve_wp_assert( null === $schema_service->build_for_post( 45 ), 'schema builder excludes non-published content entities' );
$page_schema = $schema_service->build_for_post( 44 );
$page_types = array_map( function( $node ) { return $node['@type']; }, $page_schema->to_array()['@graph'] );
ve_wp_assert( in_array( 'WebPage', $page_types, true ) && ! in_array( 'Article', $page_types, true ) && ! in_array( 'Product', $page_types, true ), 'published pages receive WebPage schema without Article or Product nodes' );
$article_schema = $schema_service->build_for_post( 46 );
$article_types = array_map( function( $node ) { return $node['@type']; }, $article_schema->to_array()['@graph'] );
ve_wp_assert( in_array( 'WebPage', $article_types, true ) && in_array( 'Article', $article_types, true ) && ! in_array( 'Product', $article_types, true ), 'published posts receive both WebPage and Article schema nodes' );
$article_node = null;
foreach ( $article_schema->to_array()['@graph'] as $node ) { if ( 'Article' === $node['@type'] ) { $article_node = $node; } }
ve_wp_assert( '2026-12-01T10:00:00+00:00' === $article_node['datePublished'] && '2026-12-02T10:00:00+00:00' === $article_node['dateModified'], 'Article schema includes publication and modification dates' );
$page_diagnostics = $schema_service->get_diagnostics( $page_schema );
ve_wp_assert( true === $page_diagnostics['valid'] && isset( $page_diagnostics['warning_count'], $page_diagnostics['warnings'] ), 'schema diagnostics distinguish structural validity from actionable quality warnings' );



$service_settings = new VE_SEO_WP_Test_Settings();
$service_settings->set( 'global_metadata_defaults', array(
	'title' => 'Default site title',
	'canonical_url' => 'https://vestiselites.com.ng/',
	'description' => 'Global description',
) );
$service_settings->set( 'metadata_templates', array(
	'title' => '{product_name} | {site_name}',
	'description' => '{excerpt} SKU {sku}',
) );
$service_repository = new VE_SEO_WordPress_Metadata_Repository( $service_settings );
$metadata_service = new VE_SEO_WordPress_Metadata_Service( $service_settings, $service_repository );
$nested_base = VE_SEO_Core_Metadata::from_array( array( 'robots' => array( 'index' => false, 'follow' => false ) ) );
$nested_updated = $nested_base->with_overrides( array( 'robots' => array( 'index' => true ) ) );
ve_wp_assert( true === $nested_updated->get( 'robots' )['index'] && false === $nested_updated->get( 'robots' )['follow'], 'partial nested metadata override preserves unspecified robots directives' );
ve_wp_assert( $nested_updated->has( 'robots.index' ) && $nested_updated->has( 'robots.follow' ), 'nested metadata override preserves explicit-field provenance' );
$service_metadata = $metadata_service->resolve_for_post( 42 );
ve_wp_assert( 'Linen Two-Piece | Vestis Elites' === $service_metadata->get( 'title' ), 'metadata service composes templates with live WordPress and WooCommerce context' );
ve_wp_assert( false !== strpos( $service_metadata->get( 'description' ), 'VE-042' ), 'metadata service renders product SKU in the description template' );
ve_wp_assert( 'https://vestiselites.com.ng/product/linen-two-piece/' === $service_metadata->get( 'canonical_url' ), 'metadata service generates an entity-specific canonical instead of inheriting the global URL' );
$service_repository->save( 'product', 42, VE_SEO_Core_Metadata::from_array( array( 'canonical_url' => 'https://vestiselites.com.ng/collections/linen/' ) ) );
$overridden_service_metadata = $metadata_service->resolve_for_post( 42 );
ve_wp_assert( 'https://vestiselites.com.ng/collections/linen/' === $overridden_service_metadata->get( 'canonical_url' ), 'metadata service preserves an explicit entity canonical override' );
ve_wp_assert( null === $metadata_service->resolve_for_post( 999 ), 'metadata service returns null for a missing WordPress entity' );


$schema_settings_route = $GLOBALS['ve_wp_routes']['ve-seo/v1/schema/settings'];
// Exercise preview through a controller with an injected in-memory settings store.
// The plugin's bootstrapped controller correctly uses the production WordPress store;
// this isolated test must not accidentally invoke database-backed WordPress functions.
$preview_settings = new VE_SEO_WP_Test_Settings();
$preview_controller = new VE_SEO_Engine_REST_Controller( $preview_settings );
$preview_controller->register_routes();
$schema_preview_route = $GLOBALS['ve_wp_routes']['ve-seo/v1/schema/preview/(?P<id>\\d+)'];
$GLOBALS['ve_wp_can_manage'] = false;
ve_wp_assert( false === call_user_func( $schema_preview_route['permission_callback'] ), 'schema preview denies non-administrators' );
$GLOBALS['ve_wp_can_manage'] = true;
$schema_preview = call_user_func( $schema_preview_route['callback'], new VE_SEO_Test_REST_Request( array( 'id' => 42 ) ) );
ve_wp_assert( ! ( $schema_preview instanceof WP_Error ) && true === $schema_preview['diagnostics']['valid'], 'administrator schema preview returns a validated graph without enabling output' );
ve_wp_assert( false === $schema_preview['enabled'], 'schema preview does not enable front-end output' );
ve_wp_assert( array() === $preview_settings->get( 'schema_settings', array() ), 'schema preview does not persist or mutate schema settings' );

$settings_route_key = 've-seo/v1/settings';
ve_wp_assert( isset( $GLOBALS['ve_wp_routes'][ $settings_route_key ] ), 'metadata settings route registers under the versioned REST namespace' );
$settings_endpoints = $GLOBALS['ve_wp_routes'][ $settings_route_key ];
$GLOBALS['ve_wp_can_manage'] = false;
ve_wp_assert( 2 === count( $settings_endpoints ), 'metadata settings route exposes separate read and write methods' );
ve_wp_assert( false === call_user_func( $settings_endpoints[0]['permission_callback'] ), 'metadata settings endpoint denies non-administrators' );
$GLOBALS['ve_wp_can_manage'] = true;
$invalid_settings_response = call_user_func( $settings_endpoints[1]['callback'], new VE_SEO_Test_REST_Request( array( 'templates' => array( 'title' => '{title} {unapproved_token}' ) ) ) );
ve_wp_assert( $invalid_settings_response instanceof WP_Error && 've_seo_unknown_template_token' === $invalid_settings_response->get_error_code(), 'metadata settings endpoint rejects unsupported template tokens' );
final class VE_SEO_WP_Settings_Memory implements VE_SEO_Core_Settings_Store_Interface {
	public $values = array();
	public function get( $key, $default = null ) { return $this->values[ $key ] ?? $default; }
	public function set( $key, $value ) { $this->values[ $key ] = $value; return true; }
	public function delete( $key ) { unset( $this->values[ $key ] ); return true; }
}
$settings_memory = new VE_SEO_WP_Settings_Memory();
$schema_settings_service = new VE_SEO_WordPress_Schema_Settings_Service( $settings_memory );
$schema_defaults = $schema_settings_service->get_settings();
ve_wp_assert( false === $schema_defaults['enabled'], 'schema settings default to disabled' );
ve_wp_assert( 'Vestis Elites' === $schema_defaults['organization_name'], 'schema organization name defaults to the WordPress site name' );
$schema_saved = $schema_settings_service->update_settings( array(
	'enabled' => true,
	'organization_name' => 'Vestis Elites',
	'organization_url' => 'https://vestiselites.com.ng/',
	'logo_url' => 'https://vestiselites.com.ng/uploads/logo.png',
	'same_as' => array( 'https://www.instagram.com/vestiselites/' ),
) );
ve_wp_assert( true === $schema_saved && true === $schema_settings_service->get_settings()['enabled'], 'schema settings save explicit opt-in and organization identity' );
$bad_schema_url = $schema_settings_service->update_settings( array( 'logo_url' => 'javascript:alert(1)' ) );
ve_wp_assert( $bad_schema_url instanceof WP_Error && 've_seo_invalid_schema_url' === $bad_schema_url->get_error_code(), 'schema settings reject unsafe organization logo URLs' );
$schema_graph_service = new VE_SEO_WordPress_Schema_Service( null, $settings_memory );
$configured_schema = $schema_graph_service->build_for_post( 42 );
$configured_org = $configured_schema->to_array()['@graph'][0];
ve_wp_assert( 'Vestis Elites' === $configured_org['name'] && 'https://vestiselites.com.ng/uploads/logo.png' === $configured_org['logo']['url'], 'schema graph uses validated organization identity and logo settings' );
$test_rest_controller = new VE_SEO_Engine_REST_Controller( $settings_memory );
$test_rest_controller->register_routes();
$metadata_settings_service = new VE_SEO_WordPress_Metadata_Settings_Service( $settings_memory );
$settings_saved = $metadata_settings_service->update_settings( array(
	'global_defaults' => array( 'title' => 'Vestis Elites | Premium Menswear', 'canonical_url' => 'https://vestiselites.com.ng/' ),
	'templates' => array( 'title' => '{title} | {site_name}', 'description' => '{excerpt} SKU {sku}' ),
) );
$settings_saved_data = $metadata_settings_service->get_settings();
ve_wp_assert( true === $settings_saved && 'Vestis Elites | Premium Menswear' === $settings_saved_data['global_defaults']['title'], 'metadata settings service saves and returns global defaults' );
ve_wp_assert( '' === $settings_saved_data['global_defaults']['canonical_url'], 'metadata settings service rejects global canonical URL inheritance' );
ve_wp_assert( '{title} | {site_name}' === $settings_saved_data['templates']['title'], 'metadata settings service saves validated templates' );
$typed_templates_saved = $metadata_settings_service->update_settings( array( 'templates' => array(
	'page' => array( 'title' => 'Page {title}', 'description' => 'Page {excerpt}' ),
	'post' => array( 'title' => 'Post {title}' ),
	'product' => array( 'title' => 'Product {product_name}', 'description' => 'SKU {sku}' ),
	'title' => 'Generic {title}',
) ) );
$typed_templates = $metadata_settings_service->get_settings()['templates'];
ve_wp_assert( true === $typed_templates_saved && 'Page {title}' === $typed_templates['page']['title'] && 'Product {product_name}' === $typed_templates['product']['title'], 'metadata settings service stores separate page, post and product templates alongside legacy generic templates' );
$invalid_type_template = $metadata_settings_service->update_settings( array( 'templates' => array( 'attachment' => array( 'title' => 'Unsupported' ) ) ) );
ve_wp_assert( $invalid_type_template instanceof WP_Error && 've_seo_unknown_template' === $invalid_type_template->get_error_code(), 'metadata settings service rejects unsupported content-type template keys' );
$invalid_type_shape = $metadata_settings_service->update_settings( array( 'templates' => array( 'page' => 'not-an-object' ) ) );
ve_wp_assert( $invalid_type_shape instanceof WP_Error && 've_seo_invalid_template_type' === $invalid_type_shape->get_error_code(), 'metadata settings service rejects malformed content-type template groups' );
$invalid_typed_token = $metadata_settings_service->update_settings( array( 'templates' => array( 'product' => array( 'description' => '{unsafe}' ) ) ) );
ve_wp_assert( $invalid_typed_token instanceof WP_Error && 've_seo_unknown_template_token' === $invalid_typed_token->get_error_code(), 'metadata settings service validates tokens inside type-specific templates' );
$invalid_combined_save = $metadata_settings_service->update_settings( array(
	'global_defaults' => array( 'title' => 'This must not be saved' ),
	'templates' => array( 'title' => '{unsupported}' ),
) );
ve_wp_assert( $invalid_combined_save instanceof WP_Error, 'metadata settings service rejects invalid template payloads' );
ve_wp_assert( 'Vestis Elites | Premium Menswear' === $metadata_settings_service->get_settings()['global_defaults']['title'], 'metadata settings validation occurs before writing other supplied groups' );




$GLOBALS['ve_wp_admin_menu'] = array();
$GLOBALS['ve_wp_enqueued_scripts'] = array();
$GLOBALS['ve_wp_localized_scripts'] = array();
do_action( 'admin_menu' );
ve_wp_assert( 1 === count( $GLOBALS['ve_wp_admin_menu'] ), 'metadata settings administration menu registers once' );
ve_wp_assert( 'vestis-seo-engine' === $GLOBALS['ve_wp_admin_menu'][0][3], 'metadata settings page uses its stable menu slug' );
do_action( 'admin_enqueue_scripts', 'settings_page_general' );
ve_wp_assert( 0 === count( $GLOBALS['ve_wp_enqueued_scripts'] ), 'metadata administration assets are not loaded on unrelated admin pages' );
do_action( 'admin_enqueue_scripts', 'toplevel_page_vestis-seo-engine' );
ve_wp_assert( 1 === count( $GLOBALS['ve_wp_enqueued_scripts'] ), 'metadata administration script loads on its own page' );
ve_wp_assert( 've-seo-admin' === $GLOBALS['ve_wp_localized_scripts'][0][0] && 'test-rest-nonce' === $GLOBALS['ve_wp_localized_scripts'][0][2]['nonce'], 'metadata administration script receives REST URL and nonce configuration' );


$entities_route_key = 've-seo/v1/entities';
$metadata_route_key = 've-seo/v1/metadata/(?P<id>\\d+)';
ve_wp_assert( isset( $GLOBALS['ve_wp_routes'][ $entities_route_key ] ), 'content entity search route registers' );
ve_wp_assert( isset( $GLOBALS['ve_wp_routes'][ $metadata_route_key ] ) && 2 === count( $GLOBALS['ve_wp_routes'][ $metadata_route_key ] ), 'entity metadata route registers protected read and write methods' );
$audit_route_key = 've-seo/v1/audit/metadata';
ve_wp_assert( isset( $GLOBALS['ve_wp_routes'][ $audit_route_key ] ), 'site-wide metadata audit route registers' );
$GLOBALS['ve_wp_can_manage'] = false;
ve_wp_assert( false === call_user_func( $GLOBALS['ve_wp_routes'][ $audit_route_key ]['permission_callback'] ), 'site-wide metadata audit denies non-administrators' );
$GLOBALS['ve_wp_can_manage'] = true;
$GLOBALS['ve_wp_query_posts'] = array(
	(object) array( 'ID' => 43, 'post_type' => 'product' ),
	(object) array( 'ID' => 47, 'post_type' => 'product' ),
);
$audit_report = call_user_func( $GLOBALS['ve_wp_routes'][ $audit_route_key ]['callback'] );
ve_wp_assert( 2 === $audit_report['scanned'], 'site-wide metadata audit scans published entities in bounded query batches' );
ve_wp_assert( 1 === $audit_report['duplicate_title_count'] && 1 === $audit_report['duplicate_description_count'], 'site-wide metadata audit detects normalized duplicate titles and descriptions' );
ve_wp_assert( 2 === $audit_report['duplicate_title_groups'][0]['count'], 'duplicate report includes the affected entity count' );
unset( $GLOBALS['ve_wp_query_posts'] );
$entity_results = call_user_func( $GLOBALS['ve_wp_routes'][ $entities_route_key ]['callback'], new VE_SEO_Test_REST_Request( array( 'search' => 'linen' ) ) );
ve_wp_assert( 1 === count( $entity_results ) && 42 === $entity_results[0]['id'], 'entity search returns matching published content records' );
$metadata_endpoints = $GLOBALS['ve_wp_routes'][ $metadata_route_key ];
$entity_read = call_user_func( $metadata_endpoints[0]['callback'], new VE_SEO_Test_REST_Request( array( 'id' => 42 ) ) );
ve_wp_assert( ! ( $entity_read instanceof WP_Error ), 'entity metadata read returns data rather than an error: ' . ( $entity_read instanceof WP_Error ? $entity_read->get_error_code() : 'ok' ) );
ve_wp_assert( 'Product Linen Two-Piece' === $entity_read['metadata']['title'], 'entity metadata read returns resolved product-specific metadata' );
ve_wp_assert( isset( $entity_read['quality']['score'], $entity_read['quality']['issues'] ) && 'excellent' !== $entity_read['quality']['grade'], 'entity metadata endpoint includes advisory quality assessment' );
$entity_save = call_user_func( $metadata_endpoints[1]['callback'], new VE_SEO_Test_REST_Request( array( 'id' => 42, 'title' => 'Custom Linen Suit Title' ) ) );
ve_wp_assert( 'Custom Linen Suit Title' === $entity_save['metadata']['title'], 'entity metadata write saves an explicit title override' );
$nested_entity_save = call_user_func( $metadata_endpoints[1]['callback'], new VE_SEO_Test_REST_Request( array(
	'id' => 42,
	'robots' => array( 'index' => false, 'follow' => true ),
	'open_graph' => array( 'title' => 'Linen tailoring editorial', 'image' => 'https://vestiselites.com.ng/media/linen-social.jpg' ),
	'twitter' => array( 'card' => 'summary_large_image', 'description' => 'Discover refined linen tailoring.' ),
) ) );
ve_wp_assert( false === $nested_entity_save['metadata']['robots']['index'] && true === $nested_entity_save['metadata']['robots']['follow'], 'entity editor saves individual robots directives' );
ve_wp_assert( 'Linen tailoring editorial' === $nested_entity_save['metadata']['open_graph']['title'] && 'https://vestiselites.com.ng/media/linen-social.jpg' === $nested_entity_save['metadata']['open_graph']['image'], 'entity editor saves Open Graph title and image' );
ve_wp_assert( 'summary_large_image' === $nested_entity_save['metadata']['twitter']['card'] && 'Discover refined linen tailoring.' === $nested_entity_save['metadata']['twitter']['description'], 'entity editor saves Twitter card metadata' );
ve_wp_assert( false !== strpos( $entity_save['metadata']['description'], 'VE-042' ), 'entity metadata write preserves inherited template description' );
$invalid_entity_save = call_user_func( $metadata_endpoints[1]['callback'], new VE_SEO_Test_REST_Request( array( 'id' => 42, 'canonical_url' => 'javascript:alert(1)' ) ) );
ve_wp_assert( $invalid_entity_save instanceof WP_Error && 've_seo_invalid_canonical' === $invalid_entity_save->get_error_code(), 'entity metadata write rejects unsafe canonical URLs' );
$invalid_text_save = call_user_func( $metadata_endpoints[1]['callback'], new VE_SEO_Test_REST_Request( array( 'id' => 42, 'title' => array( 'unexpected' ) ) ) );
ve_wp_assert( $invalid_text_save instanceof WP_Error && 've_seo_invalid_metadata_text' === $invalid_text_save->get_error_code(), 'entity metadata write rejects invalid text field types' );
$invalid_robots_save = call_user_func( $metadata_endpoints[1]['callback'], new VE_SEO_Test_REST_Request( array( 'id' => 42, 'robots' => array( 'index' => 'false' ) ) ) );
ve_wp_assert( $invalid_robots_save instanceof WP_Error && 've_seo_invalid_metadata_value' === $invalid_robots_save->get_error_code(), 'entity metadata write rejects non-boolean robots directives' );
$invalid_social_save = call_user_func( $metadata_endpoints[1]['callback'], new VE_SEO_Test_REST_Request( array( 'id' => 42, 'open_graph' => array( 'image' => 'javascript:alert(1)' ) ) ) );
ve_wp_assert( $invalid_social_save instanceof WP_Error && 've_seo_invalid_metadata_url' === $invalid_social_save->get_error_code(), 'entity metadata write rejects unsafe social image URLs' );
$unknown_social_save = call_user_func( $metadata_endpoints[1]['callback'], new VE_SEO_Test_REST_Request( array( 'id' => 42, 'twitter' => array( 'unexpected' => 'value' ) ) ) );
ve_wp_assert( $unknown_social_save instanceof WP_Error && 've_seo_invalid_metadata_field' === $unknown_social_save->get_error_code(), 'entity metadata write rejects unsupported nested social fields' );

echo "WordPress adapter integration tests passed.\n";
