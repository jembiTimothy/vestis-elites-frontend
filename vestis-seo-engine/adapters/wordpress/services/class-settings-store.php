<?php
/**
 * WordPress database implementation of the core settings-store contract.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__, 3 ) . '/core/contracts/interface-settings-store.php';
require_once dirname( __DIR__, 3 ) . '/includes/class-settings-repository.php';

final class VE_SEO_WordPress_Settings_Store implements VE_SEO_Core_Settings_Store_Interface {
	private $repository;

	public function __construct() {
		$this->repository = new VE_SEO_Engine_Settings_Repository();
	}

	public function get( $key, $default = null ) {
		return $this->repository->get( $key, $default );
	}

	public function set( $key, $value ) {
		return $this->repository->set( $key, $value );
	}

	public function delete( $key ) {
		return $this->repository->delete( $key );
	}
}
