<?php
/**
 * Platform-neutral contract for SEO modules.
 */
interface VE_SEO_Core_Module_Interface {
	/** Return a stable module identifier. */
	public function get_id();

	/** Register the module's capabilities with its host adapter. */
	public function register();
}
