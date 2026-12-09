<?php
/**
 * Legacy include shim. The WordPress adapter owns this compatibility contract.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once dirname( __DIR__ ) . '/adapters/wordpress/includes/interface-module.php';
