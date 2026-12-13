<?php
/**
 * Focused regression tests for SEO metadata ownership and normalization.
 * Run with: php tests/php/seo-engine-metadata-output-test.php
 */
define( 'ABSPATH', __DIR__ . '/' );

require_once __DIR__ . '/../../vestis-seo-engine/core/contracts/interface-settings-store.php';
require_once __DIR__ . '/../../vestis-seo-engine/core/contracts/interface-metadata-repository.php';
require_once __DIR__ . '/../../vestis-seo-engine/core/class-metadata.php';
require_once __DIR__ . '/../../vestis-seo-engine/core/class-metadata-template-renderer.php';
require_once __DIR__ . '/../../vestis-seo-engine/core/class-metadata-resolver.php';
require_once __DIR__ . '/../../vestis-seo-engine/adapters/wordpress/services/class-settings-store.php';
require_once __DIR__ . '/../../vestis-seo-engine/adapters/wordpress/services/class-metadata-repository.php';
require_once __DIR__ . '/../../vestis-seo-engine/adapters/wordpress/services/class-content-context-provider.php';
require_once __DIR__ . '/../../vestis-seo-engine/adapters/wordpress/services/class-metadata-service.php';
require_once __DIR__ . '/../../vestis-seo-engine/adapters/wordpress/services/class-metadata-output-policy.php';
require_once __DIR__ . '/../../vestis-seo-engine/adapters/wordpress/services/class-metadata-output.php';

function ve_test_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: " . $message . PHP_EOL );
		exit( 1 );
	}
	echo "PASS: " . $message . PHP_EOL;
}

final class VE_Test_Settings implements VE_SEO_Core_Settings_Store_Interface {
	public $values = array();
	public function get( $key, $default = null ) { return array_key_exists( $key, $this->values ) ? $this->values[ $key ] : $default; }
	public function set( $key, $value ) { $this->values[ $key ] = $value; return true; }
	public function delete( $key ) { unset( $this->values[ $key ] ); return true; }
}

final class VE_Test_Repository implements VE_SEO_Core_Metadata_Repository_Interface {
	public $metadata;
	public function get( $type, $id ) { return $this->metadata; }
	public function save( $type, $id, VE_SEO_Core_Metadata $metadata ) { $this->metadata = $metadata; return true; }
	public function delete( $type, $id ) { $this->metadata = null; return true; }
}

final class VE_Test_Context extends VE_SEO_WordPress_Content_Context_Provider {
	public function get_context( $post_id ) { return array( 'title' => 'Fallback title', 'excerpt' => 'Fallback description' ); }
	public function get_permalink( $post_id ) { return 'https://example.test/page/'; }
}

function absint( $value ) { return abs( (int) $value ); }
function get_post( $id ) { return (object) array( 'ID' => (int) $id, 'post_type' => 'page' ); }
function is_singular( $types = array() ) { return true; }
function get_queried_object_id() { return 42; }
function get_option( $key, $default = false ) { return 'blog_public' === $key ? ( $GLOBALS['ve_test_blog_public'] ?? '1' ) : $default; }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $value ) { return filter_var( $value, FILTER_VALIDATE_URL ) ? $value : ''; }
function add_filter() {}
function add_action() {}

$settings = new VE_Test_Settings();
$settings->set( VE_SEO_WordPress_Metadata_Output_Policy::SETTING_KEY, VE_SEO_WordPress_Metadata_Output_Policy::OWNER_DISABLED );
$disabled = new VE_SEO_WordPress_Metadata_Output_Policy( $settings, false );
ve_test_assert( ! $disabled->can_render(), 'output remains disabled until ownership is explicitly assigned' );

$settings->set( VE_SEO_WordPress_Metadata_Output_Policy::SETTING_KEY, VE_SEO_WordPress_Metadata_Output_Policy::OWNER_ENGINE );
$rank_math_present = new VE_SEO_WordPress_Metadata_Output_Policy( $settings, true );
ve_test_assert( ! $rank_math_present->can_render(), 'engine output is blocked when Rank Math is detected' );
$blocked_service = new VE_SEO_WordPress_Metadata_Service( $settings, new VE_Test_Repository(), new VE_Test_Context() );
$blocked_output = new VE_SEO_WordPress_Metadata_Output( $blocked_service, $rank_math_present );
ob_start();
$blocked_output->render();
$blocked_html = ob_get_clean();
ve_test_assert( '' === $blocked_html, 'renderer emits no metadata while Rank Math owns or is detected' );

$rank_math_absent = new VE_SEO_WordPress_Metadata_Output_Policy( $settings, false );
ve_test_assert( $rank_math_absent->can_render(), 'engine output is allowed only when it owns output and Rank Math is absent' );

$metadata = VE_SEO_Core_Metadata::from_array( array(
	'title' => '<b>Executive</b> title',
	'description' => 'Description & details',
	'canonical_url' => 'javascript:alert(1)',
	'open_graph' => array( 'image' => 'https://example.test/social.jpg' ),
) );
ve_test_assert( 'Executive title' === $metadata->get( 'title' ), 'metadata text is stripped of markup' );
ve_test_assert( '' === $metadata->get( 'canonical_url' ), 'unsafe canonical schemes are rejected' );
ve_test_assert( 'https://example.test/social.jpg' === $metadata->get( 'open_graph' )['image'], 'valid social image URL is retained' );

$repository = new VE_Test_Repository();
$repository->metadata = VE_SEO_Core_Metadata::from_array( array( 'title' => 'Owned title', 'description' => 'Owned description' ) );
$service = new VE_SEO_WordPress_Metadata_Service( $settings, $repository, new VE_Test_Context() );
$output = new VE_SEO_WordPress_Metadata_Output( $service, $rank_math_absent );
ob_start();
$output->render();
$html = ob_get_clean();
ve_test_assert( false !== strpos( $html, 'name="description" content="Owned description"' ), 'description metadata is rendered when ownership is valid' );
ve_test_assert( false !== strpos( $html, 'rel="canonical" href="https://example.test/page/"' ), 'entity-specific canonical URL fallback is rendered' );
ve_test_assert( false !== strpos( $html, 'property="og:title" content="Owned title"' ), 'Open Graph title is rendered' );
ve_test_assert( false !== strpos( $html, 'name="twitter:card"' ), 'Twitter card metadata is rendered' );

$GLOBALS['ve_test_blog_public'] = '0';
$robots = $output->filter_robots( array() );
ve_test_assert( ! empty( $robots['noindex'] ) && ! empty( $robots['nofollow'] ), 'staging-wide noindex and nofollow cannot be overridden' );
$GLOBALS['ve_test_blog_public'] = '1';

echo "All SEO metadata output tests passed." . PHP_EOL;
