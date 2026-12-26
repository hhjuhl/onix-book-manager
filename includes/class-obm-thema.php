<?php
/**
 * Danish Thema vocabulary.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Looks up Danish descriptions of Thema subject codes.
 *
 * @since 0.1.0
 */
class OBM_Thema {

	/**
	 * Descriptions keyed by code, or null before loading.
	 *
	 * @var array<string,string>|null
	 */
	private static ?array $map = null;

	/**
	 * Load the vocabulary, cached because the source file is several megabytes.
	 *
	 * @return array<string,string>
	 */
	private static function map(): array {
		if ( null !== self::$map ) {
			return self::$map;
		}

		$cached = get_transient( 'obm_thema_map' );
		if ( is_array( $cached ) && OBM_VERSION === ( $cached['version'] ?? '' ) ) {
			self::$map = $cached['data'];
			return self::$map;
		}

		self::$map = array();
		$data      = wp_json_file_decode( OBM_PATH . 'assets/thema_da.json', array( 'associative' => true ) );
		foreach ( $data['CodeList']['ThemaCodes']['Code'] ?? array() as $entry ) {
			if ( isset( $entry['CodeValue'], $entry['CodeDescription'] ) ) {
				self::$map[ strtoupper( trim( (string) $entry['CodeValue'] ) ) ] = (string) $entry['CodeDescription'];
			}
		}

		set_transient(
			'obm_thema_map',
			array(
				'version' => OBM_VERSION,
				'data'    => self::$map,
			),
			MONTH_IN_SECONDS
		);
		return self::$map;
	}

	/**
	 * Get the Danish description of a code.
	 *
	 * @since 0.1.0
	 *
	 * @param string $code Thema code.
	 * @return string|null Null when the code does not exist.
	 */
	public static function subject( string $code ): ?string {
		return self::map()[ strtoupper( trim( $code ) ) ] ?? null;
	}
}
