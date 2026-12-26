<?php
/**
 * Registration of the book product types.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Connects the two book product types to WooCommerce.
 *
 * @since 0.2.0
 */
class OBM_Product_Types {

	public const SINGLE   = 'book';
	public const VARIABLE = 'book_variable';

	/**
	 * Register hooks.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_filter( 'product_type_selector', array( __CLASS__, 'add_types' ) );
		add_filter( 'woocommerce_product_class', array( __CLASS__, 'set_class' ), 10, 2 );
		add_filter( 'woocommerce_data_stores', array( __CLASS__, 'register_data_stores' ) );
		add_filter( 'woocommerce_add_to_cart_handler', array( __CLASS__, 'add_to_cart_handler' ) );
		add_filter( 'woocommerce_delete_variations_on_product_type_change', array( __CLASS__, 'delete_variations_on_change' ), 10, 4 );
		add_action( 'woocommerce_book_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
		add_action( 'woocommerce_book_variable_add_to_cart', 'woocommerce_variable_add_to_cart', 30 );
	}

	/**
	 * Whether a product is one of the book types.
	 *
	 * @since 0.2.0
	 *
	 * @param mixed $product Product to check.
	 * @return bool
	 */
	public static function is_book( $product ): bool {
		return $product instanceof WC_Product_Book || $product instanceof WC_Product_Book_Variable;
	}

	/**
	 * Add the book types to the product type dropdown.
	 *
	 * @since 0.2.0
	 *
	 * @param array $types Product types.
	 * @return array
	 */
	public static function add_types( $types ) {
		$types[ self::SINGLE ]   = __( 'Book', 'onix-book-manager' );
		$types[ self::VARIABLE ] = __( 'Book (several formats)', 'onix-book-manager' );
		return $types;
	}

	/**
	 * Map the book types to their classes.
	 *
	 * @since 0.2.0
	 *
	 * @param string $classname    Class name.
	 * @param string $product_type Product type.
	 * @return string
	 */
	public static function set_class( $classname, $product_type ) {
		if ( self::SINGLE === $product_type ) {
			return WC_Product_Book::class;
		}
		return self::VARIABLE === $product_type ? WC_Product_Book_Variable::class : $classname;
	}

	/**
	 * Store multi-format books the way WooCommerce stores variable products.
	 *
	 * @since 0.2.0
	 *
	 * @param array $stores Data stores.
	 * @return array
	 */
	public static function register_data_stores( $stores ) {
		$stores[ 'product-' . self::VARIABLE ] = $stores['product-variable'];
		return $stores;
	}

	/**
	 * Use the variable add-to-cart handler, which reads the chosen format.
	 *
	 * @since 0.2.0
	 *
	 * @param string $handler Handler name.
	 * @return string
	 */
	public static function add_to_cart_handler( $handler ) {
		return self::VARIABLE === $handler ? 'variable' : $handler;
	}

	/**
	 * Keep variations when switching between variable types; remove them when leaving.
	 *
	 * @since 0.2.0
	 *
	 * @param bool       $delete  Whether to delete the variations.
	 * @param WC_Product $product Product.
	 * @param string     $from    Previous type.
	 * @param string     $to      New type.
	 * @return bool
	 */
	public static function delete_variations_on_change( $delete, $product, $from, $to ) {
		$variable = array( 'variable', self::VARIABLE );
		if ( in_array( $from, $variable, true ) && in_array( $to, $variable, true ) ) {
			return false;
		}
		return $delete || self::VARIABLE === $from;
	}
}
