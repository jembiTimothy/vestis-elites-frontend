<?php
/**
 * WordPress adapter contract for SEO modules.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__, 3 ) . '/core/contracts/interface-module.php';

interface VE_SEO_Engine_Module_Interface extends VE_SEO_Core_Module_Interface {
}
