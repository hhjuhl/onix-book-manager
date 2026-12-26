<?php
/**
 * Client for DBK's API.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Signs in to Bogportalen and delivers ONIX files.
 *
 * DBK's guide names /onix/document/export/v3.1 for delivery, but DBK's Postman collection uses that address to
 * fetch data and /onix/document/import/v3.1/file to deliver it. The collection is followed here.
 *
 * @since 0.3.0
 */
class OBM_Bogportalen_Api {

	/**
	 * The most products DBK accepts in one request.
	 */
	public const MAX_PRODUCTS = 2000;

	private const LIVE_URL    = 'https://bogportalen.dk';
	private const LOGIN_PATH  = '/dwapi/users/authenticate';
	private const IMPORT_PATH = '/onix/document/import/v3.1/file';

	/**
	 * Whether a username and password are saved.
	 *
	 * @since 0.3.0
	 *
	 * @return bool
	 */
	public static function is_configured(): bool {
		return '' !== OBM_Settings::get( 'api_user' ) && '' !== OBM_Settings::api_password();
	}

	/**
	 * Address of Bogportalen. DBK's test site can be set in wp-config.php.
	 *
	 * @since 0.3.1
	 *
	 * @return string
	 */
	public static function url(): string {
		return defined( 'OBM_BOGPORTALEN_URL' ) ? untrailingslashit( OBM_BOGPORTALEN_URL ) : self::LIVE_URL;
	}

	/**
	 * Whether another site than the real Bogportalen is used.
	 *
	 * @since 0.3.1
	 *
	 * @return bool
	 */
	public static function is_test(): bool {
		return self::LIVE_URL !== self::url();
	}

	/**
	 * Sign in.
	 *
	 * @since 0.3.0
	 *
	 * @return string|WP_Error Token, or the reason it was refused.
	 */
	public static function login() {
		if ( ! self::is_configured() ) {
			return new WP_Error( 'obm_api_settings', __( 'Enter the API username and password from DBK in the settings.', 'onix-book-manager' ) );
		}
		$body = self::post(
			self::LOGIN_PATH,
			array( 'Content-Type' => 'application/json' ),
			(string) wp_json_encode(
				array(
					'username'            => OBM_Settings::get( 'api_user' ),
					'password'            => OBM_Settings::api_password(),
					'expirationInSeconds' => 600,
				)
			),
			__( 'Sign-in to Bogportalen failed.', 'onix-book-manager' )
		);
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		$data  = json_decode( $body, true );
		$token = is_array( $data ) ? ( array_change_key_case( $data )['token'] ?? '' ) : $data;
		if ( ! is_string( $token ) || ! preg_match( '/^[\w.~+\/=-]+$/', $token ) ) {
			return new WP_Error( 'obm_api_token', __( 'Bogportalen answered the sign-in without a token.', 'onix-book-manager' ) );
		}
		return $token;
	}

	/**
	 * Deliver an ONIX file.
	 *
	 * @since 0.3.0
	 *
	 * @param string $xml ONIX file.
	 * @return string|WP_Error Reply from DBK, often empty, or the reason the file was refused.
	 */
	public static function send( string $xml ) {
		$token = self::login();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$boundary = 'obm-' . wp_generate_password( 32, false );
		$body     = "--$boundary\r\n"
			. "Content-Disposition: form-data; name=\"xml\"; filename=\"onix.xml\"\r\n"
			. "Content-Type: application/xml\r\n\r\n"
			. $xml . "\r\n--$boundary--\r\n";

		$reply = self::post(
			self::IMPORT_PATH,
			array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'multipart/form-data; boundary=' . $boundary,
			),
			$body,
			__( 'Bogportalen did not accept the file.', 'onix-book-manager' )
		);
		return is_wp_error( $reply ) ? $reply : self::describe( $reply );
	}

	/**
	 * Make a request.
	 *
	 * @param string               $path    Path at Bogportalen.
	 * @param array<string,string> $headers Headers.
	 * @param string               $body    Body.
	 * @param string               $failure Message to begin an error with.
	 * @return string|WP_Error Response body, or an error.
	 */
	private static function post( string $path, array $headers, string $body, string $failure ) {
		$response = wp_remote_post(
			self::url() . $path,
			array(
				'headers'     => $headers,
				'body'        => $body,
				'timeout'     => 60,
				'redirection' => 0,
			)
		);

		$logger = wc_get_logger();
		$source = array( 'source' => 'onix-book-manager' );
		if ( is_wp_error( $response ) ) {
			$logger->error( $path . ': ' . $response->get_error_message(), $source );
			return new WP_Error( 'obm_api_connection', $failure . ' ' . $response->get_error_message() );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$reply  = wp_remote_retrieve_body( $response );
		if ( $status >= 200 && $status < 300 ) {
			// The reply is left out, because the sign-in returns a token.
			$logger->info( $path . ': ' . $status, $source );
			return $reply;
		}
		$reason = self::describe( $reply );
		$logger->error( $path . ': ' . $status . ' ' . $reason, $source );
		/* translators: %d: HTTP status code */
		return new WP_Error( 'obm_api_status', trim( $failure . ' ' . sprintf( __( 'Error code %d.', 'onix-book-manager' ), $status ) . ' ' . $reason ) );
	}

	/**
	 * Shorten a reply from DBK to readable text.
	 *
	 * @param string $reply Response body.
	 * @return string
	 */
	private static function describe( string $reply ): string {
		$data = json_decode( $reply, true );
		if ( is_array( $data ) ) {
			$texts = array_intersect_key( $data, array_flip( array( 'title', 'detail', 'message', 'errors' ) ) );
			$parts = array();
			array_walk_recursive(
				$texts,
				static function ( $text ) use ( &$parts ): void {
					$parts[] = (string) $text;
				}
			);
			$reply = $parts ? implode( ' ', $parts ) : $reply;
		} elseif ( is_string( $data ) ) {
			$reply = $data;
		}
		return wp_html_excerpt( trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $reply ) ) ), 500, '…' );
	}
}
