<?php
/**
 * WordPress lifecycle composition root for the SEO engine.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class VE_SEO_Engine {
	private static $instance = null;
	private $modules;
	private $booted = false;
	private $settings;
	private $logger;

	public static function instance() {
		if ( null === self::$instance ) { self::$instance = new self(); }
		return self::$instance;
	}

	private function __construct() {
		$this->modules = new VE_SEO_Engine_Module_Registry();
		$this->settings = new VE_SEO_WordPress_Settings_Store();
		$this->logger = new VE_SEO_WordPress_Logger();
	}

	public function boot() {
		if ( $this->booted ) { return; }
		$this->booted = true;
		add_action( 'rest_api_init', array( new VE_SEO_Engine_REST_Controller(), 'register_routes' ) );
		add_action( 'rest_api_init', array( new VE_SEO_Engine_Agent_REST_Controller(), 'register_routes' ) );
		$metadata_output = new VE_SEO_WordPress_Metadata_Output();
		$metadata_output->register();
		$schema_output = new VE_SEO_WordPress_Schema_Output();
		$schema_output->register();
		$admin_page = new VE_SEO_WordPress_Admin_Page();
		add_action( 'admin_menu', array( $admin_page, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $admin_page, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'maybe_upgrade_database' ) );
		do_action( 've_seo_engine_register_modules', $this->modules );
		$this->modules->boot();
	}

	public function maybe_upgrade_database() {
		if ( VE_SEO_Engine_Database::DB_VERSION !== get_option( 've_seo_engine_db_version' ) ) {
			if ( VE_SEO_Engine_Database::install() ) {
				$this->logger->log( 'database_schema_upgraded' );
			}
		}
	}

	public function get_module_ids() { return $this->modules->get_ids(); }

	/** @return VE_SEO_Core_Settings_Store_Interface */
	public function settings() { return $this->settings; }
}
