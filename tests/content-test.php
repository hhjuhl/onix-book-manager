<?php
/**
 * Contents, press quotes and the press sheet.
 *
 * @package Onix_Book_Manager
 */

class OBM_Content_Test extends OBM_Test_Case {

	private function book(): WC_Product_Book {
		$_POST['obm_contents'] = "Leder\r\nBorgerlig ånd & frihed | Ny Forfatter, A. Skov og B. Holm\r\n\r\n<b>Fane</b>\tC. Lund";
		$_POST['obm_quotes']   = array(
			'text'   => array( 'En \\"stor\\" udgivelse<script>', '', 'Uden link' ),
			'source' => array( 'Kritiker, Avisen', 'Tom', '' ),
			'url'    => array( 'https://avisen.example.org/a?b=1&c=2', '', 'javascript:alert(1)' ),
		);
		$book                  = $this->yearbook();
		OBM_Content_Editor::save( $book );
		$book->save();
		return wc_get_product( $book->get_id() );
	}

	private function sheet( WC_Product $product ): string {
		$this->go_to( add_query_arg( 'obm_press_sheet', '1', $product->get_permalink() ) );
		$template = apply_filters( 'template_include', 'theme.php' );
		$this->assertStringEndsWith( 'views/press-sheet.php', $template );
		ob_start();
		include $template;
		return ob_get_clean();
	}

	public function test_fields_are_cleaned_and_saved(): void {
		$book = new OBM_Book( $this->book() );
		$this->assertSame(
			array(
				array(
					'title'   => 'Leder',
					'authors' => '',
				),
				array(
					'title'   => 'Borgerlig ånd & frihed',
					'authors' => 'Ny Forfatter, A. Skov og B. Holm',
				),
				array(
					'title'   => 'Fane',
					'authors' => 'C. Lund',
				),
			),
			$book->contents()
		);
		$this->assertSame( array( 'En "stor" udgivelse', 'Uden link' ), array_column( $book->quotes(), 'text' ) );
		$this->assertSame( array( 'https://avisen.example.org/a?b=1&c=2', '' ), array_column( $book->quotes(), 'url' ) );
	}

	public function test_tabs_are_shown_only_when_there_is_something_to_show(): void {
		$GLOBALS['product'] = new WC_Product_Book();
		$this->assertSame( array(), OBM_Frontend::add_tabs( array() ) );
		$GLOBALS['product'] = $this->book();
		$tabs               = OBM_Frontend::add_tabs( array() );
		$this->assertSame( array( 'obm_contents', 'obm_press' ), array_keys( $tabs ) );
		ob_start();
		$tabs['obm_contents']['callback']();
		$tabs['obm_press']['callback']();
		$html = ob_get_clean();
		$this->assertStringContainsString( '<li>Borgerlig ånd &amp; frihed<br><em>Ny Forfatter, A. Skov og B. Holm</em></li>', $html );
		$this->assertStringContainsString( '<cite><a href="https://avisen.example.org/a?b=1&#038;c=2">Kritiker, Avisen</a></cite>', $html );
		$this->assertSame( 1, substr_count( $html, '<cite>' ), 'No empty source' );
		unset( $GLOBALS['product'] );
	}

	public function test_articles_are_in_the_structured_data(): void {
		$data = OBM_Schema::enrich( array( '@type' => 'Product' ), $this->book() );
		$this->assertSame( array( 'Article', 'Leder' ), array( $data['hasPart'][0]['@type'], $data['hasPart'][0]['name'] ) );
		$this->assertArrayNotHasKey( 'author', $data['hasPart'][0] );
		$this->assertSame( array( 'Ny Forfatter', 'A. Skov', 'B. Holm' ), array_column( $data['hasPart'][1]['author'], 'name' ) );
		$this->assertArrayNotHasKey( 'review', $data, 'Press quotes are not customer reviews' );
	}

	public function test_contents_do_not_change_the_onix(): void {
		$book = $this->yearbook();
		$old  = OBM_Export::build( array( $book->get_id() ) );
		$book->update_meta_data( '_obm_contents', 'Leder' );
		$book->save();
		$strip = static fn( $xml ) => preg_replace( '/<SentDateTime>.*?</', '<', $xml );
		$this->assertSame( $strip( $old ), $strip( OBM_Export::build( array( $book->get_id() ) ) ) );
	}

	public function test_press_sheet(): void {
		update_option( 'obm_press_contact', "Jens <Hansen>\n12345678" );
		$html = $this->sheet( $this->book() );
		foreach ( array( 'Årsskriftet Critique 2026', '9788794573191', '275', 'Christian Egander Skov', 'Test &amp; Forlag', 'Borgerlig ånd &amp; frihed', 'Kritiker, Avisen', "Jens &lt;Hansen&gt;<br />\n12345678", 'noindex' ) as $expected ) {
			$this->assertStringContainsString( $expected, $html );
		}
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( 'jens@example.org', $html, 'The ONIX contact is not published' );
	}

	public function test_press_sheet_lists_a_price_for_each_enabled_format(): void {
		$id = $this->anthology();
		OBM_Converter::convert( $id );
		$html = $this->sheet( wc_get_product( $id ) );
		$this->assertStringContainsString( '(Paperback), ', $html );
		$this->assertStringContainsString( 'Tænketanken Prospekt', $html );
	}

	public function test_press_sheet_is_only_for_books_that_may_be_seen(): void {
		$product = new WC_Product_Simple();
		$product->set_name( 'Mulepose' );
		$product->set_status( 'publish' );
		$product->save();
		$this->go_to( add_query_arg( 'obm_press_sheet', '1', $product->get_permalink() ) );
		$this->assertSame( 'theme.php', OBM_Press_Sheet::choose_template( 'theme.php' ) );

		$book = $this->yearbook();
		$this->go_to( $book->get_permalink() );
		$this->assertSame( 'theme.php', OBM_Press_Sheet::choose_template( 'theme.php' ) );

		$book->set_status( 'draft' );
		$book->save();
		$post = get_post( $book->get_id() );
		$this->go_to( OBM_Press_Sheet::url( $post ) );
		$this->assertSame( 'theme.php', OBM_Press_Sheet::choose_template( 'theme.php' ), 'Visitors cannot open drafts' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertStringContainsString( 'not published', $this->draft_sheet( $post ) );

		wp_update_post(
			array(
				'ID'            => $post->ID,
				'post_status'   => 'publish',
				'post_password' => 'x',
			)
		);
		$this->go_to( add_query_arg( 'obm_press_sheet', '1', get_permalink( $post->ID ) ) );
		$this->assertSame( 'theme.php', OBM_Press_Sheet::choose_template( 'theme.php' ), 'Password protected' );
		$this->assertSame( '', OBM_Press_Sheet::choose_template( '' ), 'Coming soon page is already shown' );
	}

	private function draft_sheet( WP_Post $post ): string {
		$this->go_to( OBM_Press_Sheet::url( $post ) );
		ob_start();
		include OBM_Press_Sheet::choose_template( 'theme.php' );
		return ob_get_clean();
	}

	public function test_editor_shows_saved_values(): void {
		$book = $this->book();
		ob_start();
		require_once WC_ABSPATH . 'includes/admin/wc-meta-box-functions.php';
		$GLOBALS['post'] = get_post( $book->get_id() );
		OBM_Content_Editor::render( $book );
		OBM_Content_Editor::render_link( $GLOBALS['post'] );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'Borgerlig ånd &amp; frihed | Ny Forfatter', $html );
		$this->assertStringContainsString( 'En &quot;stor&quot; udgivelse', $html );
		$this->assertStringContainsString( 'obm_press_sheet=1', $html );
	}
}
