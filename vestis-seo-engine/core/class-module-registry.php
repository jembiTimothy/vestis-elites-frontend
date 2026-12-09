<?php
/**
 * Platform-neutral module registry.
 */
class VE_SEO_Core_Module_Registry {
	/** @var VE_SEO_Core_Module_Interface[] */
	private $modules = array();

	/**
	 * Register a module once, using a portable identifier normalization rule.
	 *
	 * @param VE_SEO_Core_Module_Interface $module Module implementation.
	 * @return bool Whether the module was accepted.
	 */
	public function add( VE_SEO_Core_Module_Interface $module ) {
		$id = strtolower( preg_replace( '/[^a-z0-9_-]/i', '', (string) $module->get_id() ) );
		if ( '' === $id || isset( $this->modules[ $id ] ) ) {
			return false;
		}
		$this->modules[ $id ] = $module;
		return true;
	}

	/** Boot each registered module once. */
	public function boot() {
		foreach ( $this->modules as $module ) {
			$module->register();
		}
	}

	/** @return string[] */
	public function get_ids() {
		return array_keys( $this->modules );
	}
}
