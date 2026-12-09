<?php
/**
 * WordPress database implementation of the core logger contract.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__, 3 ) . '/core/contracts/interface-logger.php';

final class VE_SEO_WordPress_Logger implements VE_SEO_Core_Logger_Interface {
	public function log( $event, $context = array(), $level = 'info' ) {
		VE_SEO_Engine_Logger::log( $event, $context, $level );
	}
}
