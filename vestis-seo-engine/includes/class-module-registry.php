<?php
/**
 * Registers and boots engine modules.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class VE_SEO_Engine_Module_Registry {
	/**
	 * @var VE_SEO_Engine_Module_Interface[]
	 */
	private $modules = array();

	/**
	 * Register a module.
	 *
	 * @param VE_SEO_Engine_Module_Interface $module Module instance.
	 * @return void
	 */
	public function add( VE_SEO_Engine_Module_Interface $module ) {
		$id = sanitize_key( $module->get_id() );

		if ( '' === $id || isset( $this->modules[ $id ] ) ) {
			return;
		}

		$this->modules[ $id ] = $module;
	}

	/**
	 * Register all loaded modules.
	 *
	 * @return void
	 */
	public function boot() {
		foreach ( $this->modules as $module ) {
			$module->register();
		}
	}

	/**
	 * Return registered module identifiers.
	 *
	 * @return string[]
	 */
	public function get_ids() {
		return array_keys( $this->modules );
	}
}
