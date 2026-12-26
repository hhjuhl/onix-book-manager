<?php
/**
 * Book sold in one format.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * A book with a single ISBN and price. Behaves like a simple product.
 *
 * @since 0.2.0
 */
class WC_Product_Book extends WC_Product_Simple {

	/**
	 * Get the product type.
	 *
	 * @since 0.1.0
	 *
	 * @return string
	 */
	public function get_type() {
		return 'book';
	}

	/**
	 * Also answer to "simple", so WooCommerce and extensions treat the book as a simple product.
	 *
	 * @since 0.2.0
	 *
	 * @param string|string[] $type Type or types to check.
	 * @return bool
	 */
	public function is_type( $type ) {
		return parent::is_type( $type ) || in_array( 'simple', (array) $type, true );
	}
}
