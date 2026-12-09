<?php
/**
 * Platform-neutral contract for engine configuration persistence.
 */
interface VE_SEO_Core_Settings_Store_Interface {
	public function get( $key, $default = null );
	public function set( $key, $value );
	public function delete( $key );
}
