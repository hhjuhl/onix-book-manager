<?php
/**
 * Tests of the delivery to Bogportalen against simulated replies.
 *
 * @package Onix_Book_Manager
 */

class OBM_Api_Test extends OBM_Test_Case {

	private array $requests = array();
	private array $replies  = array();

	public function set_up(): void {
		parent::set_up();
		update_option( 'obm_api_user', 'forlag' );
		update_option( 'obm_api_password', 'p<a>%41"ss' );
		add_filter( 'pre_http_request', array( $this, 'reply' ), 10, 3 );
	}

	public function reply( $pre, $args, $url ) {
		$this->requests[] = array( $url, $args );
		$reply            = array_shift( $this->replies );
		return is_wp_error( $reply ) ? $reply : array(
			'headers'  => array(),
			'body'     => $reply[1],
			'response' => array(
				'code'    => $reply[0],
				'message' => '',
			),
			'cookies'  => array(),
		);
	}

	public function test_file_is_delivered_as_dbk_describes(): void {
		$this->replies = array( array( 200, '{"token":"abc.def-1"}' ), array( 200, '' ) );
		$id            = $this->yearbook()->get_id();
		$this->assertSame( 'Bogportalen received 1 book.', OBM_Export::send( array( $id ) ) );

		list( $login, $import ) = $this->requests;
		$this->assertSame( 'https://bogportalen.dk/dwapi/users/authenticate', $login[0] );
		$credentials = json_decode( $login[1]['body'], true );
		$this->assertSame( array( 'forlag', 'p<a>%41"ss' ), array( $credentials['username'], $credentials['password'] ) );

		$this->assertSame( 'https://bogportalen.dk/onix/document/import/v3.1/file', $import[0] );
		$this->assertSame( 'Bearer abc.def-1', $import[1]['headers']['Authorization'] );
		$this->assertSame( 0, $import[1]['redirection'] );
		preg_match( '/boundary=(.+)$/', $import[1]['headers']['Content-Type'], $boundary );
		$parts = explode( '--' . $boundary[1], $import[1]['body'] );
		$this->assertCount( 3, $parts );
		$this->assertStringContainsString( 'name="xml"; filename=', $parts[1] );
		$this->assert_valid_onix( trim( explode( "\r\n\r\n", $parts[1], 2 )[1] ) );
	}

	public function test_sent_books_show_later_changes(): void {
		$this->replies = array( array( 200, '"abc"' ), array( 200, '{"message":"Queued"}' ) );
		$book          = $this->yearbook();
		$this->assertStringContainsString( 'Queued', OBM_Export::send( array( $book->get_id() ) ) );
		$this->assertStringNotContainsString( 'Changed', $this->sent_column( $book->get_id() ) );

		$book = wc_get_product( $book->get_id() );
		$book->set_regular_price( '300' );
		$book->save();
		$this->assertStringContainsString( 'Changed', $this->sent_column( $book->get_id() ) );
	}

	/**
	 * @dataProvider failures
	 */
	public function test_failures_are_explained_and_not_recorded( array $replies, string $expected ): void {
		$this->replies = array_map( static fn( $reply ) => 'timeout' === $reply ? new WP_Error( 'http', 'Timed out' ) : $reply, $replies );
		$id            = $this->yearbook()->get_id();
		$result        = OBM_Export::send( array( $id ) );
		$this->assertWPError( $result );
		$this->assertStringContainsString( $expected, $result->get_error_message() );
		$this->assertSame( '–', $this->sent_column( $id ) );
	}

	public function failures(): array {
		$login = array( 200, '{"token":"abc"}' );
		return array(
			'wrong password' => array( array( array( 401, '' ) ), 'Error code 401.' ),
			'no token'       => array( array( array( 200, '<html>One moment</html>' ) ), 'without a token' ),
			'other customer' => array( array( $login, array( 401, '{"title":"Publisher Id in request does not match","status":401}' ) ), '401. Publisher Id in request does not match' ),
			'redirect'       => array( array( $login, array( 302, '' ) ), 'Error code 302.' ),
			'timeout'        => array( array( $login, 'timeout' ), 'Timed out' ),
		);
	}

	public function test_incomplete_books_are_not_sent(): void {
		$this->assertWPError( OBM_Export::send( array( $this->yearbook( array( 'pages' => '' ) )->get_id() ) ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_nothing_is_sent_without_login(): void {
		update_option( 'obm_api_password', '' );
		$this->assertWPError( OBM_Export::send( array( $this->yearbook()->get_id() ) ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_password_is_kept_but_never_shown(): void {
		$fields = OBM_Settings::add_settings( array(), 'obm' );
		$this->assertStringNotContainsString( 'p<a>', wp_json_encode( $fields ) );
		$this->assertSame( 'p<a>%41"ss', OBM_Settings::sanitize_api_password( '', array(), '' ) );
		$this->assertSame( 'n<b>y', OBM_Settings::sanitize_api_password( 'ny', array(), 'n<b>y' ) );
		OBM_Settings::sanitize_api_user( '' );
		$this->assertFalse( get_option( 'obm_api_password' ) );
	}

	public function test_password_is_not_in_the_rest_api(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$settings = rest_do_request( new WP_REST_Request( 'GET', '/wc/v3/settings/products' ) )->get_data();
		$this->assertContains( 'obm_publisher', array_column( $settings, 'id' ) );
		$this->assertStringNotContainsString( 'p<a>', wp_json_encode( $settings, JSON_UNESCAPED_SLASHES ) );
		$this->assertSame( 404, rest_do_request( new WP_REST_Request( 'GET', '/wc/v3/settings/products/obm_api_password' ) )->get_status() );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_test_deliveries_do_not_count_as_sent(): void {
		$book = $this->yearbook();
		define( 'OBM_BOGPORTALEN_URL', 'https://test.example.org/' );
		$this->replies = array( array( 200, '"abc"' ), array( 200, '' ) );
		$this->assertIsString( OBM_Export::send( array( $book->get_id() ) ) );
		$book = wc_get_product( $book->get_id() );
		$this->assertSame( 'https://test.example.org/dwapi/users/authenticate', $this->requests[0][0] );
		$this->assertFalse( $book->meta_exists( '_obm_sent' ) );
		$this->assertTrue( $book->meta_exists( '_obm_sent_test' ) );
	}

	public function test_copies_are_not_marked_as_sent(): void {
		$this->assertContains( '_obm_sent_test', apply_filters( 'woocommerce_duplicate_product_exclude_meta', array(), array() ) );
	}

	private function sent_column( int $id ): string {
		ob_start();
		OBM_Export::render_sent( OBM_Book::editions( wc_get_product( $id ) )[0] );
		return ob_get_clean();
	}
}
