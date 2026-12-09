<?php
/**
 * Legacy include shim. The WordPress adapter delegates to the platform-neutral registry.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__ ) . '/adapters/wordpress/includes/class-module-registry.php';
