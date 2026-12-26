<?php
/**
 * Code lists supported by Bogportalen.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * ONIX codes with human-readable labels. Source: DBK "ONIX in" specification 1.5.
 *
 * @since 0.2.0
 */
class OBM_Codes {

	/**
	 * Product forms, keyed "ProductForm" or "ProductForm:ProductFormDetail".
	 *
	 * @since 0.2.0
	 *
	 * @return array<string,string>
	 */
	public static function forms(): array {
		return array(
			'BC'      => __( 'Paperback', 'onix-book-manager' ),
			'BC:B504' => __( 'Paperback with flaps', 'onix-book-manager' ),
			'BB'      => __( 'Hardback', 'onix-book-manager' ),
			'BB:B501' => __( 'Hardback with dust jacket', 'onix-book-manager' ),
			'BF:B310' => __( 'Booklet, stapled', 'onix-book-manager' ),
			'BE'      => __( 'Spiral bound', 'onix-book-manager' ),
			'BH'      => __( 'Board book', 'onix-book-manager' ),
			'BA'      => __( 'Book, binding unspecified', 'onix-book-manager' ),
			'ED:E101' => __( 'E-book (EPUB)', 'onix-book-manager' ),
			'ED:E107' => __( 'E-book (PDF)', 'onix-book-manager' ),
		);
	}

	/**
	 * Whether a form is digital. Bogportalen only takes physical products.
	 *
	 * @since 0.2.0
	 *
	 * @param string $form Form key.
	 * @return bool
	 */
	public static function is_digital( string $form ): bool {
		return str_starts_with( $form, 'ED' );
	}

	/**
	 * Contributor roles.
	 *
	 * @since 0.2.0
	 *
	 * @return array<string,string>
	 */
	public static function roles(): array {
		return array(
			'A01' => __( 'Author', 'onix-book-manager' ),
			'B11' => __( 'Editor', 'onix-book-manager' ),
			'B06' => __( 'Translator', 'onix-book-manager' ),
			'A12' => __( 'Illustrator', 'onix-book-manager' ),
			'A13' => __( 'Photographer', 'onix-book-manager' ),
			'A23' => __( 'Foreword', 'onix-book-manager' ),
			'A36' => __( 'Cover design', 'onix-book-manager' ),
		);
	}

	/**
	 * Languages.
	 *
	 * @since 0.2.0
	 *
	 * @return array<string,string>
	 */
	public static function languages(): array {
		return array(
			'dan' => __( 'Danish', 'onix-book-manager' ),
			'eng' => __( 'English', 'onix-book-manager' ),
			'ger' => __( 'German', 'onix-book-manager' ),
			'nor' => __( 'Norwegian', 'onix-book-manager' ),
			'swe' => __( 'Swedish', 'onix-book-manager' ),
		);
	}

	/**
	 * Product life cycles as "MarketPublishingStatus:ProductAvailability".
	 *
	 * Bogportalen rejects any other combination of the two codes.
	 *
	 * @since 0.2.0
	 *
	 * @return array<string,string>
	 */
	public static function lifecycles(): array {
		return array(
			'02:10' => __( 'Forthcoming', 'onix-book-manager' ),
			'04:20' => __( 'Active, available', 'onix-book-manager' ),
			'04:23' => __( 'Active, print on demand', 'onix-book-manager' ),
			'04:32' => __( 'Active, reprint under way', 'onix-book-manager' ),
			'04:40' => __( 'Active, not available', 'onix-book-manager' ),
			'04:42' => __( 'Active, another edition available', 'onix-book-manager' ),
			'04:44' => __( 'Active, sold only by the publisher', 'onix-book-manager' ),
			'06:40' => __( 'Out of print', 'onix-book-manager' ),
			'16:46' => __( 'Sales stopped temporarily', 'onix-book-manager' ),
			'11:46' => __( 'Sales stopped permanently', 'onix-book-manager' ),
			'08:10' => __( 'Hidden, forthcoming', 'onix-book-manager' ),
			'08:20' => __( 'Hidden, available', 'onix-book-manager' ),
			'08:23' => __( 'Hidden, print on demand', 'onix-book-manager' ),
			'08:40' => __( 'Hidden, inactive', 'onix-book-manager' ),
			'08:01' => __( 'Created by mistake', 'onix-book-manager' ),
		);
	}

	/**
	 * ONIX subject scheme for a Thema code. Qualifiers start with a digit.
	 *
	 * @since 0.2.0
	 *
	 * @param string $code Thema code.
	 * @return string
	 */
	public static function thema_scheme( string $code ): string {
		$qualifiers = array(
			'1' => '94',
			'2' => '95',
			'3' => '96',
			'4' => '97',
			'5' => '98',
			'6' => '99',
		);
		return $qualifiers[ $code[0] ?? '' ] ?? '93';
	}
}
