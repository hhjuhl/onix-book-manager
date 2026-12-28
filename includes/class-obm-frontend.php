<?php
/**
 * Book data in the shop.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows bibliographic data under "Additional information", and the contents and press quotes in tabs.
 *
 * @since 0.2.0
 */
class OBM_Frontend {

	/**
	 * Register hooks.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_filter( 'woocommerce_display_product_attributes', array( __CLASS__, 'add_rows' ), 10, 2 );
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'add_tabs' ) );
	}

	/**
	 * Add tabs with the contents and the press quotes, when the book has any.
	 *
	 * @since 0.5.0
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function add_tabs( $tabs ) {
		global $product;
		if ( ! OBM_Product_Types::is_book( $product ) ) {
			return $tabs;
		}
		$book = new OBM_Book( $product );
		if ( $book->contents() ) {
			$tabs['obm_contents'] = array(
				'title'    => __( 'Contents', 'onix-book-manager' ),
				'priority' => 12,
				'callback' => static function () use ( $book ): void {
					echo '<h2>' . esc_html__( 'Contents', 'onix-book-manager' ) . '</h2>';
					self::render_contents( $book );
				},
			);
		}
		if ( $book->quotes() ) {
			$tabs['obm_press'] = array(
				'title'    => __( 'In the press', 'onix-book-manager' ),
				'priority' => 14,
				'callback' => static function () use ( $book ): void {
					echo '<h2>' . esc_html__( 'In the press', 'onix-book-manager' ) . '</h2>';
					self::render_quotes( $book );
				},
			);
		}
		return $tabs;
	}

	/**
	 * Print the table of contents.
	 *
	 * @since 0.5.0
	 *
	 * @param OBM_Book $book Book.
	 * @return void
	 */
	public static function render_contents( OBM_Book $book ): void {
		echo '<ul class="obm-contents">';
		foreach ( $book->contents() as $part ) {
			echo '<li>' . esc_html( $part['title'] ) . ( '' !== $part['authors'] ? '<br><em>' . esc_html( $part['authors'] ) . '</em>' : '' ) . '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Print the press quotes.
	 *
	 * @since 0.5.0
	 *
	 * @param OBM_Book $book Book.
	 * @return void
	 */
	public static function render_quotes( OBM_Book $book ): void {
		foreach ( $book->quotes() as $quote ) {
			$source = '' !== $quote['source'] ? $quote['source'] : (string) wp_parse_url( $quote['url'], PHP_URL_HOST );
			/* translators: %s: quote from a review. */
			echo '<blockquote class="obm-quote"><p>' . esc_html( sprintf( __( '“%s”', 'onix-book-manager' ), $quote['text'] ) ) . '</p>';
			if ( '' !== $quote['url'] ) {
				echo '<cite><a href="' . esc_url( $quote['url'] ) . '">' . esc_html( $source ) . '</a></cite>';
			} elseif ( '' !== $source ) {
				echo '<cite>' . esc_html( $source ) . '</cite>';
			}
			echo '</blockquote>';
		}
	}

	/**
	 * Add rows for a book. Rows the shop already has as attributes are not repeated.
	 *
	 * @since 0.2.0
	 *
	 * @param array      $rows    Rows.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public static function add_rows( $rows, $product ) {
		$editions = OBM_Product_Types::is_book( $product ) ? OBM_Book::editions( $product ) : array();
		if ( ! $editions ) {
			return $rows;
		}

		// Shoppers do not see formats that are disabled.
		$editions = array_filter( $editions, static fn( OBM_Book $edition ): bool => $edition->is_enabled() );

		// Shared data comes from the book itself, because a format can have its own page count or date.
		$book     = new OBM_Book( $product );
		$single   = 1 === count( $editions );
		$isbns    = array();
		$subjects = array();
		foreach ( $editions as $edition ) {
			if ( '' !== $edition->identifier() ) {
				$isbns[] = $edition->identifier() . ( $single ? '' : ' (' . $edition->format_name() . ')' );
			}
		}
		foreach ( array_filter( array( $book->get( 'thema_main' ), ...$book->extra_thema() ) ) as $code ) {
			$subjects[] = OBM_Thema::subject( $code );
		}
		$contributors = array();
		foreach ( $book->contributors() as $contributor ) {
			$contributors[ $contributor['role'] ][] = trim( $contributor['first'] . ' ' . $contributor['last'] );
		}
		$date = $book->get( 'publication_date' );

		// Authors are shown by the "Forfatter" attribute, formats of several-format books by "Format".
		unset( $contributors['A01'] );
		$new = array( 'format' => array( __( 'Format', 'onix-book-manager' ), $single ? $book->format_name() : '' ) );
		foreach ( $contributors as $role => $names ) {
			$new[ 'role_' . strtolower( $role ) ] = array( OBM_Codes::roles()[ $role ], implode( ', ', $names ) );
		}
		$new += array(
			'pages'            => array( __( 'Number of pages', 'onix-book-manager' ), $book->get( 'pages' ) ),
			'publication_date' => array( __( 'Publication date', 'onix-book-manager' ), $date ? date_i18n( wc_date_format(), strtotime( $date ) ) : '' ),
			'series'           => array( __( 'Series', 'onix-book-manager' ), trim( $book->get( 'series_title' ) . ' ' . $book->get( 'series_number' ) ) ),
			'issn'             => array( __( 'ISSN', 'onix-book-manager' ), $book->get( 'series_issn' ) ),
			'isbn'             => array( __( 'ISBN', 'onix-book-manager' ), implode( ', ', $isbns ) ),
			'subjects'         => array( __( 'Subjects', 'onix-book-manager' ), implode( ', ', array_filter( $subjects ) ) ),
		);

		$labels = array_map( 'mb_strtolower', array_map( 'wp_strip_all_tags', array_column( $rows, 'label' ) ) );
		if ( in_array( 'sider', $labels, true ) ) {
			unset( $new['pages'] );
		}
		foreach ( $new as $key => list( $label, $value ) ) {
			if ( '' !== $value && ! in_array( mb_strtolower( $label ), $labels, true ) ) {
				$rows[ 'obm_' . $key ] = array(
					'label' => esc_html( $label ),
					'value' => esc_html( $value ),
				);
			}
		}
		return $rows;
	}
}
