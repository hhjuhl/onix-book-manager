<?php
/**
 * The publisher's own ISBN numbers.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Works out which numbers in the publisher's series are used, reserved and free.
 *
 * @since 0.6.0
 */
class OBM_Isbn_List {

	private const RESERVED = 'obm_isbn_reserved';

	/**
	 * Lines from the settings as "digits => valid". A series has 9 to 11 digits, so it holds 10 to 1000 numbers.
	 *
	 * @since 0.6.0
	 *
	 * @return array<int,array{prefix:string,valid:bool}>
	 */
	public static function series(): array {
		$series = array();
		foreach ( (array) preg_split( '/[\r\n,;]+/', OBM_Settings::get( 'isbn_series' ), -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
			$prefix = OBM_Identifier::normalize( (string) $line );
			if ( '' !== $prefix ) {
				$series[ 'p' . $prefix ] = array(
					'prefix' => $prefix,
					'valid'  => (bool) preg_match( '/^97[89]\d{6,8}$/', $prefix ),
				);
			}
		}
		return array_values( $series );
	}

	/**
	 * Every number in a series.
	 *
	 * @since 0.6.0
	 *
	 * @param string $prefix First digits.
	 * @return string[]
	 */
	public static function numbers( string $prefix ): array {
		$length  = 12 - strlen( $prefix );
		$numbers = array();
		for ( $i = 0; $i < 10 ** $length; ++$i ) {
			$number    = $prefix . str_pad( (string) $i, $length, '0', STR_PAD_LEFT );
			$numbers[] = $number . OBM_Identifier::check_digit( $number );
		}
		return $numbers;
	}

	/**
	 * Number to suggest for the next book. Gaps may be older books that are not in the shop, so they come last.
	 *
	 * @since 0.6.0
	 *
	 * @param string[] $free  Free numbers in order.
	 * @param string[] $taken Taken numbers.
	 * @return string An empty string when no number is free.
	 */
	public static function next( array $free, array $taken ): string {
		$highest = $taken ? max( $taken ) : '';
		foreach ( $free as $isbn ) {
			if ( $isbn > $highest ) {
				return $isbn;
			}
		}
		return $free[0] ?? '';
	}

	/**
	 * Products by ISBN. Other products than books count too, and so do products in the trash.
	 *
	 * @since 0.6.0
	 *
	 * @return array<int|string,int[]>
	 */
	public static function used(): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WooCommerce cannot list identifiers without loading every product.
		$rows = $wpdb->get_results(
			"SELECT m.post_id, m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE m.meta_key IN ( '_global_unique_id', '_sku' ) AND m.meta_value LIKE '97%'
			AND p.post_type IN ( 'product', 'product_variation' ) ORDER BY m.post_id"
		);
		$used = array();
		foreach ( (array) $rows as $row ) {
			$isbn = OBM_Identifier::normalize( $row->meta_value );
			if ( OBM_Identifier::is_isbn13( $isbn ) ) {
				$used[ $isbn ][ (int) $row->post_id ] = (int) $row->post_id;
			}
		}
		return array_map( 'array_values', $used );
	}

	/**
	 * Notes of the numbers that are reserved or used outside the shop.
	 *
	 * @since 0.6.0
	 *
	 * @return array<int|string,string>
	 */
	public static function reserved(): array {
		$reserved = get_option( self::RESERVED, array() );
		return is_array( $reserved ) ? $reserved : array();
	}

	/**
	 * Reserve numbers.
	 *
	 * @since 0.6.0
	 *
	 * @param string $text One or more ISBN numbers.
	 * @param string $note What they are for.
	 * @return string|WP_Error Message to the user, or the reason nothing was reserved.
	 */
	public static function reserve( string $text, string $note ) {
		$own = array();
		foreach ( self::series() as $series ) {
			if ( $series['valid'] ) {
				$own[] = $series['prefix'];
			}
		}
		$used     = self::used();
		$reserved = self::reserved();
		$count    = 0;
		foreach ( (array) preg_split( '/[\r\n,;]+/', $text, -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
			$isbn = OBM_Identifier::normalize( (string) $line );
			if ( '' === $isbn ) {
				continue;
			}
			if ( ! OBM_Identifier::is_isbn13( $isbn ) ) {
				/* translators: %s: ISBN */
				return new WP_Error( 'obm_isbn', sprintf( __( 'Nothing was reserved. %s is not a valid ISBN.', 'onix-book-manager' ), $isbn ) );
			}
			if ( ! array_filter( $own, static fn( string $prefix ): bool => str_starts_with( $isbn, $prefix ) ) ) {
				/* translators: %s: ISBN */
				return new WP_Error( 'obm_isbn', sprintf( __( 'Nothing was reserved. %s is not in your ISBN series.', 'onix-book-manager' ), $isbn ) );
			}
			if ( isset( $used[ $isbn ] ) || isset( $reserved[ $isbn ] ) ) {
				/* translators: %s: ISBN */
				return new WP_Error( 'obm_isbn', sprintf( __( 'Nothing was reserved. %s is already taken.', 'onix-book-manager' ), $isbn ) );
			}
			$reserved[ $isbn ] = $note;
			++$count;
		}
		if ( ! $count ) {
			return new WP_Error( 'obm_isbn', __( 'Enter at least one ISBN.', 'onix-book-manager' ) );
		}
		update_option( self::RESERVED, $reserved, false );
		/* translators: %d: number of ISBN numbers */
		return sprintf( _n( '%d ISBN was reserved.', '%d ISBNs were reserved.', $count, 'onix-book-manager' ), $count );
	}

	/**
	 * Remove a reservation.
	 *
	 * @since 0.6.0
	 *
	 * @param string $isbn ISBN.
	 * @return string Message to the user.
	 */
	public static function release( string $isbn ): string {
		$reserved = self::reserved();
		unset( $reserved[ $isbn ] );
		update_option( self::RESERVED, $reserved, false );
		/* translators: %s: ISBN */
		return sprintf( __( 'The reservation of %s was removed.', 'onix-book-manager' ), $isbn );
	}
}
