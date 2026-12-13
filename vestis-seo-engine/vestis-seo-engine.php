<?php
/**
 * Plugin Name: Vestis Elites SEO Engine
 * Description: Independent, modular SEO management engine for Vestis Elites.
 * Version: 0.1.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Vestis Elites
 * Text Domain: vestis-seo-engine
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'VE_SEO_ENGINE_VERSION', '0.1.0' );
define( 'VE_SEO_ENGINE_FILE', __FILE__ );
define( 'VE_SEO_ENGINE_PATH', plugin_dir_path( __FILE__ ) );
define( 'VE_SEO_ENGINE_URL', plugin_dir_url( __FILE__ ) );

// Load production dependencies when present in the packaged distribution.
$ve_seo_composer_autoload = VE_SEO_ENGINE_PATH . 'vendor/autoload.php';
if ( is_readable( $ve_seo_composer_autoload ) ) {
    require_once $ve_seo_composer_autoload;
}
unset( $ve_seo_composer_autoload );

// Platform-neutral contracts and registry.
require_once VE_SEO_ENGINE_PATH . 'core/contracts/interface-agent-credential-verifier.php';
require_once VE_SEO_ENGINE_PATH . 'core/class-agent-access-policy.php';
require_once VE_SEO_ENGINE_PATH . 'core/contracts/interface-module.php';
require_once VE_SEO_ENGINE_PATH . 'core/class-module-registry.php';
require_once VE_SEO_ENGINE_PATH . 'core/contracts/interface-settings-store.php';
require_once VE_SEO_ENGINE_PATH . 'core/contracts/interface-logger.php';
require_once VE_SEO_ENGINE_PATH . 'core/class-metadata.php';
require_once VE_SEO_ENGINE_PATH . 'core/class-metadata-template-renderer.php';
require_once VE_SEO_ENGINE_PATH . 'core/class-metadata-resolver.php';
require_once VE_SEO_ENGINE_PATH . 'core/class-metadata-quality-analyzer.php';
require_once VE_SEO_ENGINE_PATH . 'core/class-schema-document.php';
require_once VE_SEO_ENGINE_PATH . 'core/contracts/interface-metadata-repository.php';

// WordPress adapter: infrastructure, persistence, HTTP and lifecycle.
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/includes/interface-module.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/includes/class-module-registry.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-database.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-agent-registry.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-agent-authenticator.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-auth0-credential-verifier.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-settings-repository.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-logger.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-settings-store.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-metadata-repository.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-content-context-provider.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-metadata-service.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-metadata-settings-service.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-metadata-output-policy.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-metadata-output.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-schema-settings-service.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-schema-service.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/services/class-schema-output.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/http/class-rest-controller.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/http/class-agent-rest-controller.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/admin/class-admin-page.php';
require_once VE_SEO_ENGINE_PATH . 'adapters/wordpress/lifecycle/class-engine.php';

register_activation_hook( __FILE__, array( 'VE_SEO_Engine_Database', 'install' ) );
add_action( 'plugins_loaded', static function () { VE_SEO_Engine::instance()->boot(); } );
