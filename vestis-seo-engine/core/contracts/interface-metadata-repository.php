<?php
/**
 * Portable persistence contract for entity metadata.
 */
interface VE_SEO_Core_Metadata_Repository_Interface {
	/** @return VE_SEO_Core_Metadata|null */
	public function get( $entity_type, $entity_id );

	/** @return bool */
	public function save( $entity_type, $entity_id, VE_SEO_Core_Metadata $metadata );

	/** @return bool */
	public function delete( $entity_type, $entity_id );
}
