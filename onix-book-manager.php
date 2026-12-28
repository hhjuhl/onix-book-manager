<?php
/**
 * Plugin Name: ONIX Book Manager for WooCommerce
 * Plugin URI: https://github.com/hhjuhl/onix-book-manager
 * Description: Manage books and yearbooks in WooCommerce and export them as ONIX 3.1 for Bogportalen (DBK).
 * Version: 0.6.1
 * Author: Hans Henrik Juhl
 * Author URI: https://kopula.dk
 * Text Domain: onix-book-manager
 * Domain Path: /languages
 * Update URI: https://github.com/hhjuhl/onix-book-manager
 * Requires at least: 6.8
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 10.5
 * WC tested up to: 11.4
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

define( 'OBM_VERSION', '0.6.1' );
define( 'OBM_FILE', __FILE__ );
define( 'OBM_PATH', plugin_dir_path( __FILE__ ) );
define( 'OBM_URL', plugin_dir_url( __FILE__ ) );

add_action( 'plugins_loaded', 'obm_init_plugin' );
add_action( 'before_woocommerce_init', 'obm_declare_compatibility' );

/**
 * Load the plugin once WooCommerce is available.
 *
 * @since 0.1.0
 *
 * @return void
 */
function obm_init_plugin(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	$files = array(
		'class-wc-product-book',
		'class-wc-product-book-variable',
		'class-obm-codes',
		'class-obm-identifier',
		'class-obm-thema',
		'class-obm-product-types',
		'class-obm-settings',
		'class-obm-book',
		'class-obm-validator',
		'class-obm-onix-bogportalen',
		'class-obm-frontend',
		'class-obm-schema',
		'class-obm-press-sheet',
	);

	// The setup, editor and export screens are never needed by shoppers.
	if ( is_admin() ) {
		$files[] = 'class-obm-setup';
		$files[] = 'class-obm-converter';
		$files[] = 'class-obm-product-editor';
		$files[] = 'class-obm-content-editor';
		$files[] = 'class-obm-bogportalen-api';
		$files[] = 'class-obm-export';
		$files[] = 'class-obm-isbn-list';
		$files[] = 'class-obm-plan';
	}

	foreach ( $files as $file ) {
		require_once OBM_PATH . 'includes/' . $file . '.php';
	}

	add_action( 'init', 'obm_load_textdomain' );

	OBM_Product_Types::init();
	OBM_Settings::init();
	OBM_Frontend::init();
	OBM_Schema::init();
	OBM_Press_Sheet::init();

	if ( is_admin() ) {
		OBM_Setup::init();
		OBM_Converter::init();
		OBM_Product_Editor::init();
		OBM_Content_Editor::init();
		OBM_Plan::init();
		OBM_Export::init();
	}
}

/**
 * Load translations bundled with the plugin.
 *
 * @since 0.1.0
 *
 * @return void
 */
function obm_load_textdomain(): void {
	load_plugin_textdomain( 'onix-book-manager', false, dirname( plugin_basename( OBM_FILE ) ) . '/languages' );
}

/**
 * Declare compatibility with WooCommerce features.
 *
 * @since 0.2.0
 *
 * @return void
 */
function obm_declare_compatibility(): void {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', OBM_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', OBM_FILE, true );
	}
}
