<?php
/**
 * ISBN, EAN and ISSN checks.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Normalises and validates product identifiers.
 *
 * @since 0.2.0
 */
class OBM_Identifier {

	/**
	 * Remove hyphens and spaces.
	 *
	 * @since 0.2.0
	 *
	 * @param string $value Raw identifier.
	 * @return string
	 */
	public static function normalize( string $value ): string {
		return strtoupper( (string) preg_replace( '/[\s\-]+/', '', $value ) );
	}

	/**
	 * Whether the value is a 13-digit EAN with a correct check digit.
	 *
	 * @since 0.2.0
	 *
	 * @param string $value Identifier.
	 * @return bool
	 */
	public static function is_ean13( string $value ): bool {
		$value = self::normalize( $value );
		if ( ! preg_match( '/^\d{13}$/', $value ) ) {
			return false;
		}
		return self::check_digit( substr( $value, 0, 12 ) ) === $value[12];
	}

	/**
	 * Check digit of an EAN-13.
	 *
	 * @since 0.6.0
	 *
	 * @param string $digits First 12 digits.
	 * @return string
	 */
	public static function check_digit( string $digits ): string {
		$sum = 0;
		for ( $i = 0; $i < 12; ++$i ) {
			$sum += (int) $digits[ $i ] * ( $i % 2 ? 3 : 1 );
		}
		return (string) ( ( 10 - $sum % 10 ) % 10 );
	}

	/**
	 * Whether the value is a valid ISBN-13.
	 *
	 * @since 0.2.0
	 *
	 * @param string $value Identifier.
	 * @return bool
	 */
	public static function is_isbn13( string $value ): bool {
		return self::is_ean13( $value ) && (bool) preg_match( '/^97[89]/', self::normalize( $value ) );
	}

	/**
	 * Whether the value is a valid ISSN.
	 *
	 * @since 0.2.0
	 *
	 * @param string $value Identifier.
	 * @return bool
	 */
	public static function is_issn( string $value ): bool {
		$value = self::normalize( $value );
		if ( ! preg_match( '/^\d{7}[\dX]$/', $value ) ) {
			return false;
		}
		$sum = 'X' === $value[7] ? 10 : (int) $value[7];
		for ( $i = 0; $i < 7; ++$i ) {
			$sum += (int) $value[ $i ] * ( 8 - $i );
		}
		return 0 === $sum % 11;
	}
}
