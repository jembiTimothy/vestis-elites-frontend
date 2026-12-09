<?php
/**
 * Platform-neutral contract for structured engine event logging.
 */
interface VE_SEO_Core_Logger_Interface {
	public function log( $event, $context = array(), $level = 'info' );
}
