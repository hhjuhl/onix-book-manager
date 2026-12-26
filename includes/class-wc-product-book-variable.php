<?php
/**
 * Book sold in several formats.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * A book where each format is a variation with its own ISBN and price.
 *
 * @since 0.2.0
 */
class WC_Product_Book_Variable extends WC_Product_Variable {

	/**
	 * Get the product type.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public function get_type() {
		return 'book_variable';
	}

	/**
	 * Also answer to "variable", so WooCommerce and extensions treat the book as a variable product.
	 *
	 * @since 0.2.0
	 *
	 * @param string|string[] $type Type or types to check.
	 * @return bool
	 */
	public function is_type( $type ) {
		return parent::is_type( $type ) || in_array( 'variable', (array) $type, true );
	}
}
