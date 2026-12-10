<?php
/**
 * WordPress adapter for portable entity metadata persistence.
 *
 * Metadata is namespaced in the engine-owned settings store so the initial
 * adapter does not create another table or couple the core to WordPress.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__, 3 ) . '/core/contracts/interface-metadata-repository.php';
require_once dirname( __DIR__, 3 ) . '/core/class-metadata.php';
require_once __DIR__ . '/class-settings-store.php';

final class VE_SEO_WordPress_Metadata_Repository implements VE_SEO_Core_Metadata_Repository_Interface {
	private $settings;

	public function __construct( VE_SEO_Core_Settings_Store_Interface $settings = null ) {
		$this->settings = $settings ? $settings : new VE_SEO_WordPress_Settings_Store();
	}

	public function get( $entity_type, $entity_id ) {
		$key = $this->build_key( $entity_type, $entity_id );
		$stored = $this->settings->get( $key, null );
		if ( ! is_array( $stored ) ) { return null; }
		return VE_SEO_Core_Metadata::from_array( $stored );
	}

	public function save( $entity_type, $entity_id, VE_SEO_Core_Metadata $metadata ) {
		return (bool) $this->settings->set( $this->build_key( $entity_type, $entity_id ), $metadata->to_storage_array() );
	}

	public function delete( $entity_type, $entity_id ) {
		return (bool) $this->settings->delete( $this->build_key( $entity_type, $entity_id ) );
	}

	private function build_key( $entity_type, $entity_id ) {
		$type = strtolower( (string) $entity_type );
		if ( ! preg_match( '/^[a-z][a-z0-9_-]{0,63}$/', $type ) || ! is_numeric( $entity_id ) || (int) $entity_id < 1 || (string) (int) $entity_id !== (string) $entity_id ) {
			throw new InvalidArgumentException( 'A valid entity type and positive integer entity ID are required.' );
		}
		return 'metadata_' . $type . '_' . (int) $entity_id;
	}
}
