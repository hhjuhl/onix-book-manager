<?php
/**
 * Test bootstrap.
 *
 * @package Onix_Book_Manager
 */

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
require_once dirname( __DIR__ ) . '/vendor/autoload.php';
$obm_tests_dir = getenv( 'WP_PHPUNIT__DIR' );
require_once $obm_tests_dir . '/includes/functions.php';

// The editor and export classes load only in the admin.
define( 'WP_ADMIN', true );

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require __DIR__ . '/tmp/woocommerce/woocommerce.php';
		require dirname( __DIR__ ) . '/onix-book-manager.php';
	}
);
tests_add_filter(
	'setup_theme',
	static function () {
		WC_Install::install();
		// Reload the roles, so administrators get WooCommerce's capabilities in a new database too.
		$GLOBALS['wp_roles'] = null;
		wp_roles();
		OBM_Setup::run();
	}
);

require $obm_tests_dir . '/includes/bootstrap.php';
require __DIR__ . '/class-obm-test-case.php';
