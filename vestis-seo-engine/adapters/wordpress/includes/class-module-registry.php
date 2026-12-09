<?php
/**
 * Backward-compatible WordPress module registry adapter.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__, 3 ) . '/core/class-module-registry.php';

final class VE_SEO_Engine_Module_Registry extends VE_SEO_Core_Module_Registry {
}
