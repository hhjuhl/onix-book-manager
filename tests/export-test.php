<?php
/**
 * Export and validation tests.
 *
 * @package Onix_Book_Manager
 */

class OBM_Export_Test extends OBM_Test_Case {

	public function test_yearbook_is_valid_onix_with_expected_values(): void {
		$x        = $this->assert_valid_onix( OBM_Export::build( array( $this->yearbook()->get_id() ) ) );
		$expected = array(
			'//o:SenderName'                                                  => 'Test & Forlag',
			'//o:RecordReference'                                             => '9788794573191',
			'//o:ProductIdentifier[o:ProductIDType="15"]/o:IDValue'           => '9788794573191',
			'//o:ProductIdentifier[o:ProductIDType="01"]/o:IDValue'           => '',
			'//o:PublisherIdentifier/o:IDValue'                               => '123456',
			'//o:DescriptiveDetail/o:TitleDetail//o:TitleText'                => 'Årsskriftet Critique 2026',
			'//o:Collection/o:CollectionIdentifier/o:IDValue'                 => '19034180',
			'//o:Collection//o:CollectionSequenceNumber'                      => '19',
			'//o:Contributor[o:ContributorRole="B11"]/o:KeyNames'             => 'Skov',
			'//o:Measure[o:MeasureType="01"]/o:Measurement'                   => '228',
			'//o:Measure[o:MeasureType="03"]/o:Measurement'                   => '15',
			'//o:Subject[o:MainSubject]/o:SubjectCode'                        => 'JP',
			'//o:Subject[o:SubjectSchemeIdentifier="94"]/o:SubjectCode'       => '1DND',
			'//o:Subject[o:SubjectSchemeIdentifier="20"][1]/o:SubjectHeadingText' => 'borgerlighed',
			'//o:Subject[o:SubjectSchemeIdentifier="20"][2]/o:SubjectHeadingText' => 'ånd',
			'//o:Price/o:PriceType'                                           => '01',
			'//o:Price/o:PriceAmount'                                         => '220.00',
			'//o:DiscountCode'                                                => 'A',
		);
		foreach ( $expected as $path => $value ) {
			$this->assertSame( $value, $x->evaluate( "string($path)" ), $path );
		}
		$text = $x->evaluate( 'string(//o:Text)' );
		$this->assertStringContainsString( '<p>Kultur &amp; idéer.</p>', $text );
		$this->assertStringNotContainsString( '<script', $text );
		$this->assertStringNotContainsString( '<h2', $text );
	}

	public function test_control_characters_are_removed(): void {
		$book = $this->yearbook( array( 'subtitle' => "Fra\x0BWord" ) );
		$x    = $this->assert_valid_onix( OBM_Export::build( array( $book->get_id() ) ) );
		$this->assertSame( 'FraWord', $x->evaluate( 'string(//o:DescriptiveDetail/o:TitleDetail//o:Subtitle)' ) );
	}

	public function test_minimal_book_without_people_or_series_is_valid(): void {
		$book = $this->yearbook(
			array(
				'contributors'  => array(),
				'series_title'  => '',
				'series_number' => '',
				'series_issn'   => '',
				'thema_extra'   => '',
				'keywords'      => '',
			)
		);
		$x    = $this->assert_valid_onix( OBM_Export::build( array( $book->get_id() ) ) );
		$this->assertSame( 1.0, $x->evaluate( 'count(//o:NoContributor)' ) );
	}

	public function test_every_form_and_lifecycle_is_valid_onix(): void {
		$forms = array_values( array_filter( array_keys( OBM_Codes::forms() ), static fn( $form ) => ! OBM_Codes::is_digital( $form ) ) );
		foreach ( array_keys( OBM_Codes::lifecycles() ) as $index => $lifecycle ) {
			$book = $this->yearbook(
				array(
					'lifecycle' => $lifecycle,
					'form'      => $forms[ $index % count( $forms ) ],
				)
			);
			$this->assert_valid_onix( OBM_Export::build( array( $book->get_id() ) ) );
			$book->delete( true );
		}
	}

	public function test_forthcoming_follows_publication_date(): void {
		$book = $this->yearbook( array( 'publication_date' => gmdate( 'Y-m-d', time() + MONTH_IN_SECONDS ) ) );
		$this->assertSame( '02:10', OBM_Book::editions( $book )[0]->lifecycle() );
	}

	public function test_price_uses_woocommerce_tax_and_ignores_sale(): void {
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_prices_include_tax', 'yes' );
		update_option( 'woocommerce_default_country', 'DK' );
		$book = $this->yearbook();
		$book->set_sale_price( '100' );
		$book->save();

		$edition = OBM_Book::editions( $book )[0];
		$this->assertSame( '', $edition->price_excluding_vat(), 'No tax rate must not export a price including VAT' );
		$this->assertNotEmpty( OBM_Validator::book_errors( $edition ) );

		WC_Tax::_insert_tax_rate(
			array(
				'tax_rate_country' => 'DK',
				'tax_rate'         => '25.0000',
				'tax_rate_name'    => 'Moms',
				'tax_rate_class'   => '',
			)
		);
		WC_Cache_Helper::invalidate_cache_group( 'taxes' );
		$this->assertSame( '220.00', $edition->price_excluding_vat() );
	}

	/**
	 * @dataProvider invalid_data
	 */
	public function test_incomplete_books_are_refused( array $meta ): void {
		$this->assertWPError( OBM_Export::build( array( $this->yearbook( $meta )->get_id() ) ) );
	}

	public function invalid_data(): array {
		return array(
			'pages'           => array( array( 'pages' => '' ) ),
			'date'            => array( array( 'publication_date' => '' ) ),
			'form'            => array( array( 'form' => '' ) ),
			'e-book'          => array( array( 'form' => 'ED:E101' ) ),
			'issn'            => array( array( 'series_issn' => '1903-4181' ) ),
			'unknown thema'   => array( array( 'thema_main' => 'ZZZZ' ) ),
			'broad thema'     => array( array( 'thema_main' => 'J' ) ),
			'thema qualifier' => array( array( 'thema_main' => '1DND' ) ),
		);
	}

	public function test_missing_settings_stop_the_export(): void {
		update_option( 'obm_dbk_customer', '' );
		$this->assertWPError( OBM_Export::build( array( $this->yearbook()->get_id() ) ) );
	}

	public function test_products_that_are_not_books_are_refused(): void {
		$product = new WC_Product_Simple();
		$product->set_name( 'Kaffekop' );
		$product->save();
		$this->assertWPError( OBM_Export::build( array( $product->get_id() ) ) );
	}

	public function test_implausible_measures_are_left_out(): void {
		$book = $this->yearbook();
		$book->set_length( '20' );
		$book->set_width( '12.5' );
		$book->set_height( '0.75' );
		$book->save();
		$x = $this->assert_valid_onix( OBM_Export::build( array( $book->get_id() ) ) );
		$this->assertSame( 0.0, $x->evaluate( 'count(//o:Measure)' ) );
	}

	public function test_download_requires_nonce_and_capability(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assert_download_dies();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'obm_export' );
		$this->assert_download_dies();
		unset( $_REQUEST['_wpnonce'] );
	}

	private function assert_download_dies(): void {
		try {
			OBM_Export::handle();
		} catch ( WPDieException $e ) {
			$this->addToAssertionCount( 1 );
			return;
		}
		$this->fail( 'Export was not refused.' );
	}
}
