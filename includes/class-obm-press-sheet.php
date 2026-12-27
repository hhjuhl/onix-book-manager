<?php
/**
 * Press sheet of a book.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows a book on a page of its own that can be printed, saved as PDF or sent as a link.
 *
 * Drafts follow WordPress' rules for previews, so only editors can open them.
 *
 * @since 0.5.0
 */
class OBM_Press_Sheet {

	private const PARAMETER = 'obm_press_sheet';

	/**
	 * Register hooks.
	 *
	 * @since 0.5.0
	 *
	 * @return void
	 */
	public static function init(): void {
		// After WooCommerce chose its template. An empty template means that it has shown "Coming soon" instead.
		add_filter( 'template_include', array( __CLASS__, 'choose_template' ), 20 );
	}

	/**
	 * Address of the press sheet.
	 *
	 * @since 0.5.0
	 *
	 * @param WP_Post $post Product post.
	 * @return string
	 */
	public static function url( WP_Post $post ): string {
		$link = 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post );
		return add_query_arg( self::PARAMETER, '1', (string) $link );
	}

	/**
	 * Use the press sheet instead of the theme's product page.
	 *
	 * @since 0.5.0
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function choose_template( $template ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Chooses a view and changes nothing.
		if ( '' === $template || ! isset( $_GET[ self::PARAMETER ] ) || ! is_singular( 'product' ) || post_password_required() ) {
			return $template;
		}
		return OBM_Product_Types::is_book( wc_get_product( get_queried_object_id() ) ) ? OBM_PATH . 'includes/views/press-sheet.php' : $template;
	}

	/**
	 * Facts about the book, as label and HTML.
	 *
	 * @since 0.5.0
	 *
	 * @param WC_Product $product Book.
	 * @return array<int,array{label:string,value:string}>
	 */
	public static function facts( WC_Product $product ): array {
		$book    = new OBM_Book( $product );
		$authors = array();
		foreach ( $book->contributors() as $contributor ) {
			if ( 'A01' === $contributor['role'] ) {
				$authors[] = trim( $contributor['first'] . ' ' . $contributor['last'] );
			}
		}
		$editions = array_filter( OBM_Book::editions( $product ), static fn( OBM_Book $edition ): bool => $edition->is_enabled() );
		$prices   = array();
		foreach ( $editions as $edition ) {
			if ( '' !== $edition->product()->get_price() ) {
				$price    = wc_price( (float) wc_get_price_to_display( $edition->product() ) );
				$prices[] = $price . ( count( $editions ) > 1 ? ' (' . esc_html( $edition->format_name() ) . ')' : '' );
			}
		}
		$facts = array(
			array(
				'label' => esc_html__( 'Author', 'onix-book-manager' ),
				'value' => esc_html( implode( ', ', $authors ) ),
			),
			...array_values( OBM_Frontend::add_rows( array(), $product ) ),
			array(
				'label' => esc_html__( 'Price', 'onix-book-manager' ),
				'value' => implode( ', ', $prices ),
			),
			array(
				'label' => esc_html__( 'Publisher', 'onix-book-manager' ),
				'value' => esc_html( OBM_Settings::get( 'publisher' ) ),
			),
		);
		return array_values( array_filter( $facts, static fn( array $fact ): bool => '' !== $fact['value'] ) );
	}
}
