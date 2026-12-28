<?php
/**
 * Conversion of existing products to books.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds a bulk action that turns simple and variable products into books and reuses their data.
 *
 * @since 0.2.0
 */
class OBM_Converter {

	private const ACTION = 'obm_convert';

	private const DANISH_MONTHS = array( 'januar', 'februar', 'marts', 'april', 'maj', 'juni', 'juli', 'august', 'september', 'oktober', 'november', 'december' );

	/**
	 * Register hooks.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_filter( 'bulk_actions-edit-product', array( __CLASS__, 'add_action' ) );
		add_filter( 'handle_bulk_actions-edit-product', array( __CLASS__, 'handle' ), 10, 3 );
		add_action( 'admin_notices', array( __CLASS__, 'render_notice' ) );
	}

	/**
	 * Add the bulk action.
	 *
	 * @since 0.2.0
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public static function add_action( $actions ) {
		$actions[ self::ACTION ] = __( 'Convert to book', 'onix-book-manager' );
		return $actions;
	}

	/**
	 * Convert the selected products. WordPress has verified the nonce.
	 *
	 * @since 0.2.0
	 *
	 * @param string $redirect URL to return to.
	 * @param string $action   Chosen action.
	 * @param int[]  $ids      Product IDs.
	 * @return string
	 */
	public static function handle( $redirect, $action, $ids ) {
		if ( self::ACTION !== $action ) {
			return $redirect;
		}
		$converted = 0;
		foreach ( $ids as $id ) {
			if ( current_user_can( 'edit_post', $id ) && self::convert( (int) $id ) ) {
				++$converted;
			}
		}
		return add_query_arg(
			array(
				'obm_converted' => $converted,
				'obm_skipped'   => count( $ids ) - $converted,
			),
			$redirect
		);
	}

	/**
	 * Tell the user how many products were converted.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function render_notice(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only displays two numbers.
		if ( ! isset( $_GET['obm_converted'], $_GET['obm_skipped'] ) ) {
			return;
		}
		$converted = absint( $_GET['obm_converted'] );
		$skipped   = absint( $_GET['obm_skipped'] );
		// phpcs:enable
		$message = sprintf(
			/* translators: %d: number of products */
			_n( '%d product is now a book.', '%d products are now books.', $converted, 'onix-book-manager' ),
			$converted
		);
		if ( $skipped ) {
			$message .= ' ' . sprintf(
				/* translators: %d: number of products */
				_n( '%d was skipped. Only simple and variable products can be converted.', '%d were skipped. Only simple and variable products can be converted.', $skipped, 'onix-book-manager' ),
				$skipped
			);
		}
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}

	/**
	 * Convert one product.
	 *
	 * @since 0.2.0
	 *
	 * @param int $id Product ID.
	 * @return bool False when the product is not a plain simple or variable product.
	 */
	public static function convert( int $id ): bool {
		$classes = array(
			'simple'   => WC_Product_Book::class,
			'variable' => WC_Product_Book_Variable::class,
		);
		$product = wc_get_product( $id );
		if ( ! $product || ! isset( $classes[ $product->get_type() ] ) ) {
			return false;
		}
		$book = new $classes[ $product->get_type() ]( $id );
		self::prefill( $book );
		$book->save();

		self::prefill_formats( $book );
		return true;
	}

	/**
	 * Fill empty book fields from data the product already has.
	 *
	 * @since 0.2.0
	 *
	 * @param WC_Product $book Book.
	 * @return void
	 */
	public static function prefill( WC_Product $book ): void {
		if ( $book instanceof WC_Product_Book ) {
			self::isbn_from_sku( $book );
			if ( ! $book->get_meta( '_obm_form' ) ) {
				$terms = wc_get_product_terms( $book->get_id(), 'pa_format' );
				$form  = 1 === count( $terms ) ? get_term_meta( $terms[0]->term_id, 'obm_form', true ) : '';
				self::set( $book, 'form', (string) $form );
			}
		}
		if ( ! $book->get_meta( '_obm_contributors' ) ) {
			$contributors = array_map( array( __CLASS__, 'contributor' ), wc_get_product_terms( $book->get_id(), 'pa_forfatter', array( 'fields' => 'names' ) ) );
			if ( $contributors ) {
				$book->update_meta_data( '_obm_contributors', $contributors );
			}
		}
		if ( ! $book->get_meta( '_obm_subtitle' ) ) {
			// From the plugin "Product Subtitle for WooCommerce", which allows markup.
			$subtitle = html_entity_decode( wp_strip_all_tags( (string) $book->get_meta( 'pswc_subtitle' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			self::set( $book, 'subtitle', trim( $subtitle ) );
		}
		if ( ! $book->get_meta( '_obm_pages' ) && preg_match( '/\d+/', self::attribute( $book, array( 'sideantal', 'sider', 'antal-sider' ) ), $pages ) ) {
			self::set( $book, 'pages', $pages[0] );
		}
		if ( ! $book->get_meta( '_obm_publication_date' ) ) {
			self::set( $book, 'publication_date', self::parse_date( self::attribute( $book, array( 'udgivelsesdato', 'udgivet' ) ) ) );
		}
	}

	/**
	 * Fill the empty ISBN of each format from its SKU.
	 *
	 * @since 0.3.1
	 *
	 * @param WC_Product $book Saved book.
	 * @return void
	 */
	public static function prefill_formats( WC_Product $book ): void {
		if ( ! $book instanceof WC_Product_Book_Variable ) {
			return;
		}
		foreach ( $book->get_children() as $id ) {
			$variation = wc_get_product( $id );
			if ( $variation ) {
				self::isbn_from_sku( $variation );
				$variation->save();
			}
		}
	}

	/**
	 * Copy a SKU that is an ISBN to the ISBN field.
	 *
	 * @since 0.2.0
	 *
	 * @param WC_Product $product Book or format.
	 * @return void
	 */
	public static function isbn_from_sku( WC_Product $product ): void {
		$sku = OBM_Identifier::normalize( (string) $product->get_sku( 'edit' ) );
		if ( '' !== $product->get_global_unique_id( 'edit' ) || ! OBM_Identifier::is_isbn13( $sku ) ) {
			return;
		}
		try {
			$product->set_global_unique_id( $sku );
		} catch ( WC_Data_Exception $e ) {
			// Another product has the ISBN. The export page reports it as missing here.
			return;
		}
	}

	/**
	 * Parse dates such as "8. juni 2026", "08-06-2026" and "2026-06-08".
	 *
	 * @since 0.2.0
	 *
	 * @param string $text Text.
	 * @return string YYYY-MM-DD, or an empty string.
	 */
	public static function parse_date( string $text ): string {
		$text = mb_strtolower( trim( $text ) );
		if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $text, $m ) ) {
			list( , $year, $month, $day ) = $m;
		} elseif ( preg_match( '/^(\d{1,2})[.\/\-]\s*(\d{1,2})[.\/\-]\s*(\d{4})$/', $text, $m ) ) {
			list( , $day, $month, $year ) = $m;
		} elseif ( preg_match( '/^(\d{1,2})\.?\s+(\p{L}+)\s+(\d{4})$/u', $text, $m ) ) {
			list( , $day, $name, $year ) = $m;
			$month                       = (int) array_search( $name, self::DANISH_MONTHS, true ) + ( in_array( $name, self::DANISH_MONTHS, true ) ? 1 : 0 );
		} else {
			return '';
		}
		return checkdate( (int) $month, (int) $day, (int) $year ) ? sprintf( '%04d-%02d-%02d', $year, $month, $day ) : '';
	}

	/**
	 * Split a name at the last space. A name with "(red.)" is an editor.
	 *
	 * @param string $name Full name.
	 * @return array{role:string,first:string,last:string}
	 */
	private static function contributor( string $name ): array {
		$full  = trim( html_entity_decode( $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$name  = OBM_Book::without_editor_mark( $full );
		$space = strrpos( $name, ' ' );
		return array(
			'role'  => $name === $full ? 'A01' : 'B11',
			'first' => $space ? trim( substr( $name, 0, $space ) ) : '',
			'last'  => $space ? substr( $name, $space + 1 ) : $name,
		);
	}

	/**
	 * Get the first attribute with one of the names.
	 *
	 * @param WC_Product $book  Book.
	 * @param string[]   $names Attribute slugs.
	 * @return string
	 */
	private static function attribute( WC_Product $book, array $names ): string {
		foreach ( $names as $name ) {
			$value = $book->get_attribute( $name );
			if ( '' !== $value ) {
				return $value;
			}
		}
		return '';
	}

	/**
	 * Set a field when there is a value.
	 *
	 * @param WC_Product $book  Book.
	 * @param string     $key   Field key.
	 * @param string     $value Value.
	 * @return void
	 */
	private static function set( WC_Product $book, string $key, string $value ): void {
		if ( '' !== $value ) {
			$book->update_meta_data( '_obm_' . $key, $value );
		}
	}
}
