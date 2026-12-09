<?php
/**
 * WordPress database implementation of the core settings-store contract.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__, 3 ) . '/core/contracts/interface-settings-store.php';
require_once dirname( __DIR__, 2 ) . '/../../includes/class-settings-repository.php';

final class VE_SEO_WordPress_Settings_Store extends VE_SEO_Engine_Settings_Repository implements VE_SEO_Core_Settings_Store_Interface {
}
