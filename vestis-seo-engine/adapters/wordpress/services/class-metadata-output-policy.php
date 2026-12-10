<?php
/**
 * Fail-closed policy for metadata output ownership.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once __DIR__ . '/class-settings-store.php';

final class VE_SEO_WordPress_Metadata_Output_Policy {
	const SETTING_KEY = 'metadata_output_owner';
	const OWNER_DISABLED = 'disabled';
	const OWNER_ENGINE = 'vestis_engine';
	const OWNER_RANK_MATH = 'rank_math';

	private $settings;
	private $rank_math_detected;

	/**
	 * @param VE_SEO_Core_Settings_Store_Interface $settings Settings adapter.
	 * @param bool|null                            $rank_math_detected Test override; null performs runtime detection.
	 */
	public function __construct( VE_SEO_Core_Settings_Store_Interface $settings = null, $rank_math_detected = null ) {
		$this->settings = $settings ? $settings : new VE_SEO_WordPress_Settings_Store();
		$this->rank_math_detected = null === $rank_math_detected ? $this->detect_rank_math() : (bool) $rank_math_detected;
	}

	public function can_render() {
		$owner = $this->get_configured_owner();
		return self::OWNER_ENGINE === $owner && ! $this->rank_math_detected;
	}

	/** @return array A diagnostic snapshot safe for the engine dashboard. */
	public function get_status() {
		$owner = $this->get_configured_owner();
		$enabled = self::OWNER_ENGINE === $owner && ! $this->rank_math_detected;
		$reason = 'Metadata output is disabled until the engine is explicitly assigned ownership.';
		if ( self::OWNER_RANK_MATH === $owner ) {
			$reason = 'Rank Math remains the configured metadata owner.';
		} elseif ( self::OWNER_ENGINE === $owner && $this->rank_math_detected ) {
			$reason = 'Output is blocked because Rank Math is detected; duplicate metadata must be prevented.';
		} elseif ( $enabled ) {
			$reason = 'The engine is the configured owner and Rank Math was not detected.';
		}
		return array(
			'configured_owner' => $owner,
			'rank_math_detected' => $this->rank_math_detected,
			'output_enabled' => $enabled,
			'reason' => $reason,
		);
	}

	private function get_configured_owner() {
		$owner = $this->settings->get( self::SETTING_KEY, self::OWNER_DISABLED );
		$allowed = array( self::OWNER_DISABLED, self::OWNER_ENGINE, self::OWNER_RANK_MATH );
		return in_array( $owner, $allowed, true ) ? $owner : self::OWNER_DISABLED;
	}

	private function detect_rank_math() {
		return defined( 'RANK_MATH_VERSION' ) || defined( 'RANK_MATH_FILE' ) || class_exists( '\\RankMath\\Helper' );
	}
}
