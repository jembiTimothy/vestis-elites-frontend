<?php
/**
 * Contract implemented by each independent SEO module.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface VE_SEO_Engine_Module_Interface {
	/**
	 * Stable module identifier.
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Register module hooks and services.
	 *
	 * @return void
	 */
	public function register();
}
