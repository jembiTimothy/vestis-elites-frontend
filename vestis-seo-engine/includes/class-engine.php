<?php
/**
 * Main engine application.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class VE_SEO_Engine {
	/**
	 * @var VE_SEO_Engine|null
	 */
	private static $instance = null;

	/**
	 * @var VE_SEO_Engine_Module_Registry
	 */
	private $modules;

	/**
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Return the application singleton.
	 *
	 * @return VE_SEO_Engine
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Prevent direct construction.
	 */
	private function __construct() {
		$this->modules = new VE_SEO_Engine_Module_Registry();
	}

	/**
	 * Start engine services once WordPress is loaded.
	 *
	 * @return void
	 */
	public function boot() {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		add_action( 'rest_api_init', array( new VE_SEO_Engine_REST_Controller(), 'register_routes' ) );
		add_action( 'admin_init', array( $this, 'maybe_upgrade_database' ) );

		/**
		 * Register future modules here or through this filter.
		 *
		 * @param VE_SEO_Engine_Module_Registry $registry Module registry.
		 */
		do_action( 've_seo_engine_register_modules', $this->modules );

		$this->modules->boot();
	}

	/**
	 * Apply schema upgrades after plugin updates.
	 *
	 * @return void
	 */
	public function maybe_upgrade_database() {
		if ( VE_SEO_Engine_Database::DB_VERSION !== get_option( 've_seo_engine_db_version' ) ) {
			VE_SEO_Engine_Database::install();
			VE_SEO_Engine_Logger::log( 'database_schema_upgraded' );
		}
	}

	/**
	 * Return active module IDs.
	 *
	 * @return string[]
	 */
	public function get_module_ids() {
		return $this->modules->get_ids();
	}
}
