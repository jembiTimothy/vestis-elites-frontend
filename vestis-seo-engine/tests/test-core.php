<?php
/**
 * Lightweight isolated tests for portable core and WordPress adapter services.
 * Run with: php vestis-seo-engine/tests/test-core.php
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
function sanitize_key( $key ) { return strtolower( preg_replace( '~[^a-z0-9_-]~i', '', (string) $key ) ); }
function wp_json_encode( $value ) { return json_encode( $value ); }
function current_time( $type, $gmt = false ) { return '2026-12-09 12:00:00'; }

final class VE_SEO_Test_DB {
	public $prefix = 'wp_';
	public $last_query = '';
	public $last_insert = array();
	public $row = null;
	public $query_result = 1;
	public function prepare( $query, ...$args ) {
		foreach ( $args as $arg ) {
			$replacement = is_numeric( $arg ) ? (string) $arg : "'" . addslashes( (string) $arg ) . "'";
			$query = preg_replace( '/%s/', $replacement, $query, 1 );
		}
		return $query;
	}
	public function query( $query ) { $this->last_query = $query; return $this->query_result; }
	public function get_row( $query, $format ) { $this->last_query = $query; return $this->row; }
	public function delete( $table, $where, $formats ) { return 1; }
	public function insert( $table, $data, $formats ) { $this->last_insert = $data; return 1; }
}
$wpdb = new VE_SEO_Test_DB();
function ve_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}

require_once __DIR__ . '/../core/contracts/interface-module.php';
require_once __DIR__ . '/../core/class-module-registry.php';
require_once __DIR__ . '/../core/contracts/interface-settings-store.php';
require_once __DIR__ . '/../core/contracts/interface-logger.php';
require_once __DIR__ . '/../adapters/wordpress/includes/interface-module.php';
require_once __DIR__ . '/../adapters/wordpress/includes/class-module-registry.php';
require_once __DIR__ . '/../adapters/wordpress/services/class-settings-repository.php';
require_once __DIR__ . '/../adapters/wordpress/services/class-settings-store.php';
require_once __DIR__ . '/../adapters/wordpress/services/class-logger.php';
require_once __DIR__ . '/../adapters/wordpress/services/class-metadata-repository.php';
require_once __DIR__ . '/../adapters/wordpress/services/class-metadata-output-policy.php';
require_once __DIR__ . '/../adapters/wordpress/services/class-schema-service.php';
require_once __DIR__ . '/../adapters/wordpress/services/class-schema-output.php';

final class VE_SEO_Test_Module implements VE_SEO_Core_Module_Interface {
	private $id;
	public $calls = 0;
	public function __construct( $id ) { $this->id = $id; }
	public function get_id() { return $this->id; }
	public function register() { $this->calls++; }
}
$registry = new VE_SEO_Core_Module_Registry();
$first = new VE_SEO_Test_Module( 'Metadata' );
$duplicate = new VE_SEO_Test_Module( 'metadata' );
$invalid = new VE_SEO_Test_Module( '!!!' );
$registry->add( $first ); $registry->add( $duplicate ); $registry->add( $invalid );
ve_assert( array( 'metadata' ) === $registry->get_ids(), 'registry normalizes IDs and rejects duplicates/empty IDs' );
$registry->boot();
ve_assert( 1 === $first->calls && 0 === $duplicate->calls, 'registry boots each accepted module once' );
$settings = new VE_SEO_WordPress_Settings_Store();
ve_assert( $settings instanceof VE_SEO_Core_Settings_Store_Interface, 'WordPress settings adapter implements portable contract' );
$wordpress_registry = new VE_SEO_Engine_Module_Registry();
ve_assert( $wordpress_registry instanceof VE_SEO_Core_Module_Registry, 'WordPress module registry delegates to portable core' );
$wordpress_logger = new VE_SEO_WordPress_Logger();
ve_assert( $wordpress_logger instanceof VE_SEO_Core_Logger_Interface, 'WordPress logger implements portable contract' );
ve_assert( true === $settings->set( 'site_title', 'Vestis Elites' ), 'settings repository writes JSON-serializable values' );
ve_assert( false !== strpos( $wpdb->last_query, 'ON DUPLICATE KEY UPDATE' ), 'settings writes use atomic upsert' );
ve_assert( false === strpos( substr( $wpdb->last_query, strpos( $wpdb->last_query, 'ON DUPLICATE KEY UPDATE' ) ), 'created_at =' ), 'settings updates preserve original created_at' );
$wpdb->row = array( 'option_value' => '{"enabled":true,"count":3}' );
ve_assert( array( 'enabled' => true, 'count' => 3 ) === $settings->get( 'feature_flags' ), 'settings repository decodes stored JSON' );
$wpdb->row = null;
ve_assert( 'fallback' === $settings->get( 'missing', 'fallback' ), 'settings repository returns supplied defaults' );
$wpdb->row = array( 'option_value' => '{invalid-json' );
ve_assert( 'safe-default' === $settings->get( 'corrupt', 'safe-default' ), 'settings repository safely falls back for corrupt stored JSON' );
$wpdb->row = null;
$resource = fopen( 'php://memory', 'r' );
ve_assert( false === $settings->set( 'unencodable', $resource ), 'settings repository rejects values that cannot be JSON encoded' );
fclose( $resource );
$wpdb->query_result = false;
ve_assert( false === $settings->set( 'database_failure', 'value' ), 'settings repository reports database write failures' );
$wpdb->query_result = 1;
$invalid_key_rejected = false;
try { $settings->get( '!!!' ); } catch ( InvalidArgumentException $exception ) { $invalid_key_rejected = true; }
ve_assert( true === $invalid_key_rejected, 'settings repository rejects keys that normalize to an empty value' );
ve_assert( true === $settings->delete( 'site_title' ), 'settings repository deletes by normalized key' );
VE_SEO_Engine_Logger::log( 'security_event', array( 'access_token' => 'do-not-store', 'nested' => array( 'password' => 'hidden', 'safe' => 'visible' ) ), 'warning' );
$context = json_decode( $wpdb->last_insert['context'], true );
ve_assert( '[REDACTED]' === $context['access_token'], 'logger redacts top-level credentials' );
ve_assert( '[REDACTED]' === $context['nested']['password'] && 'visible' === $context['nested']['safe'], 'logger recursively redacts nested credentials' );
ve_assert( 'warning' === $wpdb->last_insert['level'], 'logger preserves supported severity levels' );


// Metadata value-object contract and normalization.
require_once __DIR__ . '/../core/class-metadata.php';
require_once __DIR__ . '/../core/class-metadata-template-renderer.php';
require_once __DIR__ . '/../core/class-metadata-resolver.php';
require_once __DIR__ . '/../core/class-metadata-quality-analyzer.php';
require_once __DIR__ . '/../core/class-schema-document.php';
require_once __DIR__ . '/../core/contracts/interface-metadata-repository.php';
$metadata = VE_SEO_Core_Metadata::from_array( array(
	'title' => '  <b>Vestis Elites</b>  ',
	'description' => 'Premium menswear <script>bad()</script> in Lagos.',
	'canonical_url' => 'javascript:alert(1)',
	'robots' => array( 'index' => false, 'follow' => true, 'unknown' => true ),
	'open_graph' => array( 'title' => '  Editorial title  ', 'image' => 'https://example.com/social.jpg' ),
	'twitter' => array( 'card' => 'invalid-card', 'description' => 'Social summary' ),
	'unknown_field' => 'must be discarded',
) );
$normalized_metadata = $metadata->to_array();
ve_assert( 'Vestis Elites' === $normalized_metadata['title'], 'metadata trims text and strips markup' );
ve_assert( 'Premium menswear bad() in Lagos.' === $normalized_metadata['description'], 'metadata removes HTML tags from descriptions' );
ve_assert( '' === $normalized_metadata['canonical_url'], 'metadata rejects non-HTTP canonical URLs' );
ve_assert( false === $normalized_metadata['robots']['index'] && true === $normalized_metadata['robots']['follow'], 'metadata normalizes explicit robots directives' );
ve_assert( ! array_key_exists( 'unknown_field', $normalized_metadata ), 'metadata discards unsupported fields' );
ve_assert( 'https://example.com/social.jpg' === $normalized_metadata['open_graph']['image'], 'metadata accepts valid social image URLs' );
ve_assert( 'summary_large_image' === $normalized_metadata['twitter']['card'], 'metadata normalizes unsupported Twitter card values to a safe default' );

$quality_analyzer = new VE_SEO_Core_Metadata_Quality_Analyzer();
$weak_quality = $quality_analyzer->analyze( array() );
ve_assert( 30 === $weak_quality['score'] && 'poor' === $weak_quality['grade'] && 5 === $weak_quality['issue_count'], 'metadata quality analyzer identifies missing title, description, canonical and social fields' );
$good_quality = $quality_analyzer->analyze( array(
	'title' => 'Premium Bespoke Menswear and Tailoring | Vestis Elites',
	'description' => 'Discover premium bespoke menswear, tailored suits and refined wardrobe services from Vestis Elites. Book a private consultation in Lagos today.',
	'canonical_url' => 'https://vestiselites.com.ng/atelier/',
	'robots' => array( 'index' => true ),
	'open_graph' => array( 'title' => 'Vestis Elites Atelier', 'image' => 'https://vestiselites.com.ng/atelier-social.jpg' ),
) );
ve_assert( 100 === $good_quality['score'] && 'excellent' === $good_quality['grade'] && 0 === $good_quality['issue_count'], 'metadata quality analyzer recognizes complete, well-sized metadata' );
$noindex_quality = $quality_analyzer->analyze( array(
	'title' => 'Premium Bespoke Menswear and Tailoring | Vestis Elites',
	'description' => 'Discover premium bespoke menswear, tailored suits and refined wardrobe services from Vestis Elites. Book a private consultation in Lagos today.',
	'canonical_url' => 'https://vestiselites.com.ng/atelier/',
	'robots' => array( 'index' => false ),
	'open_graph' => array( 'title' => 'Vestis Elites Atelier', 'image' => 'https://vestiselites.com.ng/atelier-social.jpg' ),
) );
ve_assert( 'noindex_enabled' === $noindex_quality['issues'][0]['code'], 'metadata quality analyzer flags intentional noindex for administrator review' );
ve_assert( 100 === $noindex_quality['score'] && 0 === $noindex_quality['issues'][0]['deduction'], 'intentional noindex is a review notice and does not reduce the quality score' );
$unicode_quality = $quality_analyzer->analyze( array(
	'title' => str_repeat( '界', 30 ),
	'description' => str_repeat( '界', 120 ),
	'canonical_url' => 'https://vestiselites.com.ng/unicode/',
	'open_graph' => array( 'title' => 'Unicode title', 'image' => 'https://vestiselites.com.ng/unicode.jpg' ),
) );
ve_assert( 100 === $unicode_quality['score'] && 0 === $unicode_quality['issue_count'], 'metadata quality analyzer measures multilingual text by UTF-8 code points rather than bytes' );


final class VE_SEO_Test_Settings_Store implements VE_SEO_Core_Settings_Store_Interface {
	public $values = array();
	public function get( $key, $default = null ) { return $this->values[ $key ] ?? $default; }
	public function set( $key, $value ) { $this->values[ $key ] = $value; return true; }
	public function delete( $key ) { unset( $this->values[ $key ] ); return true; }
}
$metadata_store = new VE_SEO_Test_Settings_Store();
$metadata_repository = new VE_SEO_WordPress_Metadata_Repository( $metadata_store );
$metadata_record = VE_SEO_Core_Metadata::from_array( array( 'title' => 'Product page', 'description' => 'Tailored clothing' ) );
ve_assert( true === $metadata_repository->save( 'product', 49, $metadata_record ), 'WordPress metadata adapter saves entity metadata through the settings contract' );
$loaded_metadata = $metadata_repository->get( 'product', 49 );
ve_assert( $loaded_metadata instanceof VE_SEO_Core_Metadata && 'Product page' === $loaded_metadata->get( 'title' ), 'WordPress metadata adapter restores the portable metadata value object' );
ve_assert( null === $metadata_repository->get( 'page', 49 ), 'WordPress metadata adapter isolates metadata by entity type' );
ve_assert( true === $metadata_repository->delete( 'product', 49 ) && null === $metadata_repository->get( 'product', 49 ), 'WordPress metadata adapter deletes one entity record' );
$invalid_entity_rejected = false;
try { $metadata_repository->get( 'product', 0 ); } catch ( InvalidArgumentException $exception ) { $invalid_entity_rejected = true; }
ve_assert( true === $invalid_entity_rejected, 'WordPress metadata adapter rejects invalid entity identifiers' );


$policy_settings = new VE_SEO_Test_Settings_Store();
$policy_default = new VE_SEO_WordPress_Metadata_Output_Policy( $policy_settings, false );
ve_assert( false === $policy_default->can_render(), 'metadata output is disabled by default' );
$policy_settings->set( VE_SEO_WordPress_Metadata_Output_Policy::SETTING_KEY, VE_SEO_WordPress_Metadata_Output_Policy::OWNER_ENGINE );
$policy_with_rank_math = new VE_SEO_WordPress_Metadata_Output_Policy( $policy_settings, true );
ve_assert( false === $policy_with_rank_math->can_render(), 'metadata output remains blocked while Rank Math is detected' );
ve_assert( true === $policy_with_rank_math->get_status()['rank_math_detected'], 'metadata policy exposes Rank Math conflict diagnostics' );
$policy_without_rank_math = new VE_SEO_WordPress_Metadata_Output_Policy( $policy_settings, false );
ve_assert( true === $policy_without_rank_math->can_render(), 'metadata output requires explicit engine ownership and no detected Rank Math' );
$policy_settings->set( VE_SEO_WordPress_Metadata_Output_Policy::SETTING_KEY, 'unknown-owner' );
ve_assert( false === ( new VE_SEO_WordPress_Metadata_Output_Policy( $policy_settings, false ) )->can_render(), 'unknown metadata ownership values fail closed' );
$schema_output_disabled = new VE_SEO_WordPress_Schema_Output( null, new VE_SEO_WordPress_Metadata_Output_Policy( $policy_settings, false ) );
ob_start();
$schema_output_disabled->render();
$disabled_schema_markup = ob_get_clean();
ve_assert( '' === $disabled_schema_markup, 'schema output emits nothing when engine ownership is disabled or invalid' );



$global_defaults = array(
	'title' => 'Vestis Elites | Premium Menswear',
	'description' => 'Premium menswear and bespoke tailoring in Lagos.',
	'canonical_url' => 'https://vestiselites.com.ng/',
	'robots' => array( 'index' => true, 'follow' => true ),
	'open_graph' => array( 'title' => 'Vestis Elites', 'image' => 'https://vestiselites.com.ng/social-default.jpg' ),
	'twitter' => array( 'card' => 'summary_large_image', 'title' => 'Vestis Elites' ),
);
$metadata_store->set( VE_SEO_Core_Metadata_Resolver::GLOBAL_DEFAULTS_KEY, $global_defaults );
$metadata_repository->save( 'product', 51, VE_SEO_Core_Metadata::from_array( array(
	'title' => '  Bespoke Suit  ',
	'robots' => array( 'index' => false ),
	'open_graph' => array( 'image' => 'https://vestiselites.com.ng/suit-social.jpg' ),
) ) );
$metadata_resolver = new VE_SEO_Core_Metadata_Resolver( $metadata_store, $metadata_repository );
$resolved = $metadata_resolver->resolve( 'product', 51 )->to_array();
ve_assert( 'Bespoke Suit' === $resolved['title'], 'entity metadata overrides the global title when explicitly supplied' );
ve_assert( 'Premium menswear and bespoke tailoring in Lagos.' === $resolved['description'], 'entity metadata inherits the global description when omitted' );
ve_assert( false === $resolved['robots']['index'] && true === $resolved['robots']['follow'], 'entity robots override preserves explicit false and inherits omitted directives' );
ve_assert( 'https://vestiselites.com.ng/suit-social.jpg' === $resolved['open_graph']['image'], 'entity social image overrides global image' );
ve_assert( 'Vestis Elites' === $resolved['open_graph']['title'], 'entity social metadata inherits omitted global fields' );
ve_assert( 'Vestis Elites | Premium Menswear' === $metadata_resolver->resolve( 'page', 51 )->get( 'title' ), 'global defaults apply when an entity has no overrides' );


$metadata_store->set( 'metadata_templates', array(
	'title' => '{title} | {site_name}',
	'description' => '{excerpt} Shop {product_name} in {category}. SKU: {sku}',
) );
$template_context = array(
	'title' => 'Linen Two-Piece',
	'site_name' => 'Vestis Elites',
	'excerpt' => 'A refined summer tailoring option.',
	'product_name' => 'Linen Two-Piece',
	'category' => 'Suits',
	'sku' => 'VE-001',
);
$template_resolved = $metadata_resolver->resolve( 'product', 52, $template_context )->to_array();
ve_assert( 'Linen Two-Piece | Vestis Elites' === $template_resolved['title'], 'metadata templates render supported content tokens: ' . var_export( $template_resolved['title'], true ) );
ve_assert( false !== strpos( $template_resolved['description'], 'VE-001' ), 'metadata templates render product-specific context tokens' );
$missing_token_result = ( new VE_SEO_Core_Metadata_Template_Renderer() )->render( '{title} | {missing_token}', array( 'title' => '<b>Clean title</b>' ) );
ve_assert( 'Clean title' === $missing_token_result, 'metadata templates strip markup and remove unresolved tokens' );

$metadata_store->set( 'metadata_templates', array(
	'title' => '{title} | Global',
	'description' => 'Global {excerpt}',
	'page' => array( 'title' => 'Page: {title}', 'description' => 'Page summary: {excerpt}' ),
	'post' => array( 'title' => 'Article: {title}' ),
	'product' => array( 'title' => 'Product: {product_name}', 'description' => 'Product {product_name} in {category} ({sku})' ),
) );
$page_template = $metadata_resolver->resolve( 'page', 60, $template_context )->to_array();
$post_template = $metadata_resolver->resolve( 'post', 61, $template_context )->to_array();
$product_template = $metadata_resolver->resolve( 'product', 62, $template_context )->to_array();
ve_assert( 'Page: Linen Two-Piece' === $page_template['title'] && 'Page summary: A refined summer tailoring option.' === $page_template['description'], 'page-specific templates override global templates' );
ve_assert( 'Article: Linen Two-Piece' === $post_template['title'] && 'Global A refined summer tailoring option.' === $post_template['description'], 'post-specific fields fall back independently to the generic template' );
ve_assert( 'Product: Linen Two-Piece' === $product_template['title'] && false !== strpos( $product_template['description'], 'VE-001' ), 'product-specific templates render product context' );
$metadata_repository->save( 'page', 60, VE_SEO_Core_Metadata::from_array( array( 'title' => 'Explicit page title' ) ) );
$explicit_page = $metadata_resolver->resolve( 'page', 60, $template_context )->to_array();
ve_assert( 'Explicit page title' === $explicit_page['title'] && 'Page summary: A refined summer tailoring option.' === $explicit_page['description'], 'explicit entity metadata wins while other fields continue through template resolution' );
$metadata_store->set( 'metadata_templates', array( 'page' => array( 'title' => '   ' ), 'title' => '{title} | Generic' ) );
$fallback_template = $metadata_resolver->resolve( 'page', 63, $template_context )->to_array();
ve_assert( 'Linen Two-Piece | Generic' === $fallback_template['title'], 'empty type-specific templates safely fall back to the generic template' );
$metadata_store->set( 'metadata_templates', array() );
$metadata_store->set( VE_SEO_Core_Metadata_Resolver::GLOBAL_DEFAULTS_KEY, array() );
$native_fallback = $metadata_resolver->resolve( 'page', 64, $template_context )->to_array();
ve_assert( 'Linen Two-Piece' === $native_fallback['title'] && 'A refined summer tailoring option.' === $native_fallback['description'], 'native title and excerpt are the final metadata fallback' );

$schema = VE_SEO_Core_Schema_Document::from_graph( array(
	array( '@type' => 'Organization', '@id' => 'https://vestiselites.com.ng/#organization', 'name' => 'Vestis Elites', 'url' => 'https://vestiselites.com.ng/' ),
	array( '@type' => 'Product', 'name' => 'Linen Two-Piece', 'offers' => array( '@type' => 'Offer', 'price' => '150000', 'availability' => 'https://schema.org/InStock', 'eligible' => false ) ),
) );
ve_assert( $schema instanceof VE_SEO_Core_Schema_Document, 'schema document accepts supported Organization and Product graph nodes' );
$schema_array = $schema->to_array();
ve_assert( 'https://schema.org' === $schema_array['@context'] && 2 === count( $schema_array['@graph'] ), 'schema document fixes the Schema.org context and preserves graph nodes' );
ve_assert( false === $schema_array['@graph'][1]['offers']['eligible'], 'schema document preserves explicit boolean false values' );
$schema_json = $schema->to_json();
ve_assert( is_string( $schema_json ) && false !== strpos( $schema_json, '@graph' ), 'schema JSON serialization returns a valid graph string' );
ve_assert( false === VE_SEO_Core_Schema_Document::from_graph( array( array( '@type' => 'UnsupportedType', 'name' => 'Invalid' ) ) ), 'schema document rejects unsupported schema types' );
ve_assert( false === VE_SEO_Core_Schema_Document::from_graph( array(
	array( '@type' => 'Organization', '@id' => 'https://example.test/#org', 'name' => 'First' ),
	array( '@type' => 'WebSite', '@id' => 'https://example.test/#org', 'name' => 'Second' ),
) ), 'schema document rejects duplicate top-level @id identities' );
ve_assert( false === VE_SEO_Core_Schema_Document::from_graph( array( array( '@type' => 'Product', '@id' => '   ', 'name' => 'Invalid identity' ) ) ), 'schema document rejects empty top-level @id identities' );
ve_assert( false !== VE_SEO_Core_Schema_Document::from_graph( array(
	array( '@type' => 'Organization', '@id' => 'https://example.test/#org', 'name' => 'First' ),
	array( '@type' => 'Product', '@id' => 'https://example.test/#product', 'brand' => array( '@type' => 'Brand', '@id' => 'https://example.test/#org', 'name' => 'Brand reference' ) ),
) ), 'schema document permits repeated nested @id references to existing graph entities' );
ve_assert( false === VE_SEO_Core_Schema_Document::from_graph( array( array( '@type' => 'Product', 'name' => new stdClass() ) ) ), 'schema document rejects non-serializable object values' );
ve_assert( false === VE_SEO_Core_Schema_Document::from_graph( array() ), 'schema document rejects an empty graph' );
$unsafe_schema = VE_SEO_Core_Schema_Document::from_graph( array( array( '@type' => 'Article', 'headline' => '</script><script>alert(1)</script>' ) ) );
ve_assert( $unsafe_schema instanceof VE_SEO_Core_Schema_Document && false !== strpos( $unsafe_schema->to_json(), '\\u003C/script\\u003E' ), 'schema JSON escapes script-closing markup to prevent HTML script-context breakout' );

// Guard the architecture: portable core source must not depend on WordPress APIs.
$core_files = array_merge( glob( __DIR__ . '/../core/*.php' ), glob( __DIR__ . '/../core/contracts/*.php' ) );
foreach ( $core_files as $core_file ) {
	$source = file_get_contents( $core_file );
	ve_assert( 1 !== preg_match( '/\b(?:ABSPATH|WP_[A-Z0-9_]+|wpdb|add_action|do_action|register_rest_route|sanitize_key|current_time|wp_json_encode)\b/i', $source ), basename( $core_file ) . ' has no WordPress runtime dependencies' );
}
echo "All SEO engine core and adapter tests passed.\n";
