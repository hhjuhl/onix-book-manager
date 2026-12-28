<?php
/**
 * Release plan and ISBN list.
 *
 * @package Onix_Book_Manager
 */

class OBM_Plan_Test extends OBM_Test_Case {

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		update_option( 'obm_isbn_series', '978-87-94573' );
	}

	private function day( string $offset ): string {
		return current_datetime()->modify( $offset )->format( 'Y-m-d' );
	}

	private function screen(): string {
		ob_start();
		OBM_Plan::render();
		return ob_get_clean();
	}

	private function planned( string $name, string $date, string $status = 'publish' ): int {
		$book = new WC_Product_Book();
		$book->set_name( $name );
		$book->set_status( $status );
		$book->update_meta_data( '_obm_publication_date', $date );
		return $book->save();
	}

	public function test_plan_holds_forthcoming_recent_and_undated_books(): void {
		$this->planned( 'Udateret kladde', '', 'draft' );
		$this->planned( 'Gammel uden dato', '' );
		$this->planned( 'Kommende', $this->day( '+30 days' ), 'draft' );
		$this->planned( 'Nylig', $this->day( '-90 days' ) );
		$this->planned( 'For gammel', $this->day( '-91 days' ) );
		$names = array_map( static fn( array $row ): string => $row['product']->get_name(), OBM_Plan::books() );
		$this->assertSame( array( 'Nylig', 'Kommende', 'Udateret kladde' ), $names );
		$html = $this->screen();
		$this->assertStringContainsString( 'In 30 days', $html );
		$this->assertStringContainsString( 'Draft', $html );
	}

	public function test_checks_follow_the_book(): void {
		$empty = OBM_Plan::checks( wc_get_product( $this->planned( 'Tom', $this->day( '+1 day' ) ) ) );
		$this->assertSame( array( false, false, false ), array_column( $empty, 'done' ) );
		$this->assertStringContainsString( 'things are missing', $empty['bogportalen']['text'] );

		$book  = $this->yearbook();
		$ready = OBM_Plan::checks( $book );
		$this->assertTrue( $ready['isbn']['done'] );
		$this->assertSame( 'Ready to send', $ready['bogportalen']['text'] );

		$edition = OBM_Book::editions( $book )[0];
		$edition->mark_sent( ( new OBM_Onix_Bogportalen() )->hash( $edition ) );
		$this->assertTrue( OBM_Plan::checks( wc_get_product( $book->get_id() ) )['bogportalen']['done'] );

		$book = wc_get_product( $book->get_id() );
		$book->set_regular_price( '300' );
		$book->save();
		$this->assertSame( 'Changed since it was sent', OBM_Plan::checks( $book )['bogportalen']['text'] );
	}

	public function test_ebooks_and_books_without_formats(): void {
		$ebook = $this->yearbook( array( 'form' => 'ED:E101' ) );
		$this->assertNull( OBM_Plan::checks( $ebook )['bogportalen']['done'] );
		$book = new WC_Product_Book_Variable();
		$book->set_name( 'Uden formater' );
		$book->update_meta_data( '_obm_publication_date', $this->day( '+5 days' ) );
		$book->save();
		$this->assertSame( 'No formats', OBM_Plan::checks( $book )['bogportalen']['text'] );
		$this->assertContains( $book->get_id(), array_map( static fn( array $row ): int => $row['product']->get_id(), OBM_Plan::books() ) );
	}

	public function test_only_changed_ticks_are_saved(): void {
		$id = $this->planned( 'Bog', $this->day( '+5 days' ) );
		OBM_Plan::save_tasks( array( $id => array( 'review' => 0, 'deposit' => 0 ) ), array( $id => array( 'review' => 1, 'bad' => 1 ) ) );
		$this->assertSame( array( 'review' => $this->day( 'now' ) ), OBM_Plan::done( wc_get_product( $id ) ) );
		// Another person opened the screen before "review" was ticked.
		OBM_Plan::save_tasks( array( $id => array( 'review' => 0, 'deposit' => 0 ) ), array( $id => array( 'deposit' => 1 ) ) );
		$this->assertSame( array( 'review', 'deposit' ), array_keys( OBM_Plan::done( wc_get_product( $id ) ) ) );
		OBM_Plan::save_tasks( array( $id => array( 'review' => 1, 'deposit' => 1 ) ), array( $id => array( 'deposit' => 1 ) ) );
		$this->assertSame( array( 'deposit' ), array_keys( OBM_Plan::done( wc_get_product( $id ) ) ) );
		$this->assertContains( '_obm_tasks', apply_filters( 'woocommerce_duplicate_product_exclude_meta', array(), array() ) );

		wp_set_current_user( 0 );
		OBM_Plan::save_tasks( array( $id => array( 'deposit' => 1 ) ), array() );
		$this->assertArrayHasKey( 'deposit', OBM_Plan::done( wc_get_product( $id ) ) );
	}

	public function test_numbers_have_correct_check_digits(): void {
		$numbers = OBM_Isbn_List::numbers( '9788794573' );
		$this->assertCount( 100, $numbers );
		$this->assertSame( '9788794573191', $numbers[19] );
		foreach ( $numbers as $number ) {
			$this->assertTrue( OBM_Identifier::is_isbn13( $number ) );
		}
		$this->assertCount( 10, OBM_Isbn_List::numbers( '97887945731' ) );
	}

	public function test_series_are_validated(): void {
		update_option( 'obm_isbn_series', "978-87-94573\n978-87-94573\r\n\n978-87, 9788794573191" );
		$this->assertSame( array( true, false, false ), array_column( OBM_Isbn_List::series(), 'valid' ) );
		$this->assertStringContainsString( '97887 is not valid', $this->screen() );
	}

	public function test_all_products_with_an_isbn_count(): void {
		$book = $this->yearbook();
		$this->anthology();
		wp_trash_post( $book->get_id() );
		$used = OBM_Isbn_List::used();
		$this->assertSame( array( $book->get_id() ), $used['9788794573191'] );
		$this->assertArrayHasKey( '9788794573184', $used, 'SKU of a product that is not converted' );
		$html = $this->screen();
		$this->assertStringContainsString( 'Taken: 3. Free: 97.', $html );
		$this->assertStringContainsString( 'in the trash', $html );
	}

	public function test_reservations(): void {
		$this->yearbook();
		$this->assertWPError( OBM_Isbn_List::reserve( '9788794573191', 'Optaget' ) );
		$this->assertWPError( OBM_Isbn_List::reserve( '9788794573192', 'Forkert ciffer' ) );
		$this->assertWPError( OBM_Isbn_List::reserve( '9788711111116', 'Fremmed serie' ) );
		$this->assertWPError( OBM_Isbn_List::reserve( " \n", '' ) );
		$free = OBM_Isbn_List::numbers( '9788794573' );
		$this->assertWPError( OBM_Isbn_List::reserve( $free[0] . "\n9788794573191", 'Én er optaget' ) );
		$this->assertSame( array(), OBM_Isbn_List::reserved(), 'All or nothing' );

		$this->assertSame( '2 ISBNs were reserved.', OBM_Isbn_List::reserve( "978-87-94573-00-9\n{$free[1]}", 'Critique <2027>' ) );
		$html = $this->screen();
		$this->assertStringContainsString( 'Reserved: Critique &lt;2027&gt;', $html );
		$this->assertStringContainsString( 'Next free number: ' . $free[20], $html, 'After the highest number in use' );
		$this->assertSame( '1', OBM_Isbn_List::next( array( '1' ), array( '2' ) ), 'Gaps are used last' );
		$this->assertSame( '', OBM_Isbn_List::next( array(), array( '2' ) ) );
		OBM_Isbn_List::release( $free[1] );
		$this->assertSame( array( $free[0] ), array_map( 'strval', array_keys( OBM_Isbn_List::reserved() ) ) );
	}
}
