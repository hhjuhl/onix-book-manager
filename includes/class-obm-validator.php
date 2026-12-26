<?php
/**
 * Checks before export.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finds missing or invalid data that Bogportalen would reject.
 *
 * @since 0.2.0
 */
class OBM_Validator {

	/**
	 * Problems with the publisher settings.
	 *
	 * @since 0.2.0
	 *
	 * @return string[]
	 */
	public static function settings_errors(): array {
		$errors = array();
		if ( '' === OBM_Settings::get( 'contact' ) ) {
			$errors[] = __( 'Contact person is missing.', 'onix-book-manager' );
		}
		if ( ! is_email( OBM_Settings::get( 'email' ) ) ) {
			$errors[] = __( 'Contact email is missing or invalid.', 'onix-book-manager' );
		}
		if ( '' === OBM_Settings::get( 'dbk_customer' ) ) {
			$errors[] = __( 'DBK customer number is missing.', 'onix-book-manager' );
		}
		if ( 'DKK' !== get_woocommerce_currency() ) {
			$errors[] = __( 'Bogportalen only accepts prices in DKK, but the shop uses another currency.', 'onix-book-manager' );
		}
		if ( ! wc_tax_enabled() && '' === OBM_Settings::get( 'untaxed_price' ) ) {
			$errors[] = __( 'Choose whether your prices include VAT.', 'onix-book-manager' );
		}
		return $errors;
	}

	/**
	 * Problems with an edition.
	 *
	 * @since 0.2.0
	 *
	 * @param OBM_Book $book Edition.
	 * @return string[]
	 */
	public static function book_errors( OBM_Book $book ): array {
		$form = $book->form();
		if ( OBM_Codes::is_digital( $form ) ) {
			return array( __( 'E-books are not sent to Bogportalen.', 'onix-book-manager' ) );
		}

		$errors = array();
		if ( '' === $book->identifier() ) {
			$errors[] = __( 'ISBN is missing.', 'onix-book-manager' );
		} elseif ( ! OBM_Identifier::is_ean13( $book->identifier() ) ) {
			$errors[] = __( 'ISBN is invalid. Check the digits.', 'onix-book-manager' );
		}
		if ( '' === $book->title() ) {
			$errors[] = __( 'Title is missing.', 'onix-book-manager' );
		}
		if ( ! isset( OBM_Codes::forms()[ $form ] ) ) {
			$errors[] = __( 'Format is missing or not linked to an ONIX format.', 'onix-book-manager' );
		}
		if ( ! ctype_digit( $book->get( 'pages' ) ) || (int) $book->get( 'pages' ) < 1 ) {
			$errors[] = __( 'Number of pages is missing.', 'onix-book-manager' );
		}
		if ( '' === $book->publication_date() ) {
			$errors[] = __( 'Publication date is missing.', 'onix-book-manager' );
		}
		if ( '' === $book->description() ) {
			$errors[] = __( 'Description is missing.', 'onix-book-manager' );
		}
		if ( ! $book->has_known_vat() ) {
			$errors[] = __( 'The price without VAT cannot be calculated. Check the tax settings.', 'onix-book-manager' );
		} elseif ( '' === $book->price_excluding_vat() ) {
			$errors[] = __( 'Regular price is missing.', 'onix-book-manager' );
		}
		$discount = '' !== $book->get( 'discount_code' ) ? $book->get( 'discount_code' ) : OBM_Settings::get( 'discount_code' );
		if ( '' === $discount ) {
			$errors[] = __( 'Discount code is missing.', 'onix-book-manager' );
		} elseif ( ! preg_match( '/^[A-Z]$/i', $discount ) ) {
			$errors[] = __( 'Discount code must be a single letter.', 'onix-book-manager' );
		}
		if ( '' !== $book->get( 'series_issn' ) && ! OBM_Identifier::is_issn( $book->get( 'series_issn' ) ) ) {
			$errors[] = __( 'ISSN is invalid. Check the digits.', 'onix-book-manager' );
		}
		if ( '' === $book->get( 'series_title' ) && '' !== $book->get( 'series_number' ) . $book->get( 'series_issn' ) ) {
			$errors[] = __( 'Series title is missing.', 'onix-book-manager' );
		}
		// Bogportalen has the measures of books in DBK's own warehouse.
		if ( '01' !== OBM_Settings::get( 'supplier' ) && ( count( $book->measures() ) < 4 || ! $book->has_plausible_measures() ) ) {
			$errors[] = __( 'Weight and dimensions are missing or look wrong.', 'onix-book-manager' );
		}
		return array_merge( $errors, self::thema_errors( $book ) );
	}

	/**
	 * Problems that do not stop the export.
	 *
	 * @since 0.2.0
	 *
	 * @param OBM_Book $book Edition.
	 * @return string[]
	 */
	public static function book_warnings( OBM_Book $book ): array {
		$warnings = array();
		if ( ! in_array( 'A01', array_column( $book->contributors(), 'role' ), true ) ) {
			$warnings[] = __( 'No author. Bogportalen recommends at least one.', 'onix-book-manager' );
		}
		if ( ! $book->cover_id() ) {
			$warnings[] = __( 'No cover image.', 'onix-book-manager' );
		}
		if ( ! $book->has_plausible_measures() ) {
			$warnings[] = __( 'The dimensions look wrong and are left out. Check the unit.', 'onix-book-manager' );
		}
		return $warnings;
	}

	/**
	 * Problems with the Thema codes.
	 *
	 * @param OBM_Book $book Edition.
	 * @return string[]
	 */
	private static function thema_errors( OBM_Book $book ): array {
		$errors = array();
		$main   = $book->get( 'thema_main' );
		if ( '' === $main ) {
			$errors[] = __( 'Main Thema code is missing.', 'onix-book-manager' );
		} elseif ( strlen( $main ) < 2 || '93' !== OBM_Codes::thema_scheme( $main ) ) {
			$errors[] = __( 'Main Thema code must be a subject with at least two characters.', 'onix-book-manager' );
		}
		foreach ( array_filter( array( $main, ...$book->extra_thema() ) ) as $code ) {
			if ( null === OBM_Thema::subject( $code ) ) {
				/* translators: %s: Thema code */
				$errors[] = sprintf( __( 'Thema code %s does not exist.', 'onix-book-manager' ), $code );
			}
		}
		return $errors;
	}
}
