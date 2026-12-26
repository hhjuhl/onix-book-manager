<?php
/**
 * Product type, conversion and editor tests.
 *
 * @package Onix_Book_Manager
 */

class OBM_Product_Test extends OBM_Test_Case {

	public function tear_down(): void {
		$_POST = array();
		parent::tear_down();
	}

	public function test_single_book_behaves_like_a_simple_product(): void {
		$book = $this->yearbook();
		$this->assertInstanceOf( WC_Product_Book::class, $book );
		$this->assertTrue( $book->is_type( 'simple' ) );
		$this->assertTrue( $book->is_type( array( 'grouped', 'book' ) ) );
		$this->assertFalse( $book->is_type( 'variable' ) );
		$this->assertTrue( $book->is_purchasable() );
		$book->save();
		$this->assertSame( '275', wc_get_product( $book->get_id() )->get_regular_price() );
	}

	public function test_conversion_of_a_multi_format_book(): void {
		$id = $this->anthology();
		$this->assertTrue( OBM_Converter::convert( $id ) );
		$this->assertFalse( OBM_Converter::convert( $id ), 'Books are not converted twice' );

		$book = wc_get_product( $id );
		$this->assertInstanceOf( WC_Product_Book_Variable::class, $book );
		$this->assertCount( 2, $book->get_available_variations() );
		$this->assertSame( 0, (int) $book->get_variation_price( 'min' ) );

		list( $paperback, $ebook ) = OBM_Book::editions( $book );
		$this->assertSame( '9788794573184', $paperback->identifier() );
		$this->assertSame( 'BC', $paperback->form() );
		$this->assertSame( '67', $paperback->get( 'pages' ) );
		$this->assertSame( '20260608', $paperback->publication_date() );
		$this->assertSame( 'Prospekt', $paperback->contributors()[0]['last'] );
		$this->assertTrue( OBM_Codes::is_digital( $ebook->form() ) );

		$book->update_meta_data( '_obm_thema_main', 'RN' );
		$book->save();
		$x = $this->assert_valid_onix( OBM_Export::build( array( $paperback->id() ) ) );
		$this->assertSame( '140.00', $x->evaluate( 'string(//o:PriceAmount)' ) );
		$this->assertSame( 'I forvalterens perspektiv', $x->evaluate( 'string(//o:TitleText)' ) );
	}

	public function test_conversion_of_a_simple_product(): void {
		$product = new WC_Product_Simple();
		$product->set_name( 'Et borgerligt Danmark' );
		$product->set_sku( '9788794573153' );
		$product->set_regular_price( '250' );
		$product->set_attributes(
			array(
				$this->taxonomy_attribute( 'pa_format', array( 'Paperback' ), false ),
				$this->taxonomy_attribute( 'pa_forfatter', array( 'Martin Kyed' ), false ),
				$this->text_attribute( 'Sideantal', '287 sider' ),
			)
		);
		$product->save();
		$this->assertTrue( OBM_Converter::convert( $product->get_id() ) );
		$book = OBM_Book::editions( wc_get_product( $product->get_id() ) )[0];
		$this->assertSame( array( '9788794573153', 'BC', '287' ), array( $book->identifier(), $book->form(), $book->get( 'pages' ) ) );
		$this->assertSame(
			array(
				'role'  => 'A01',
				'first' => 'Martin',
				'last'  => 'Kyed',
			),
			$book->contributors()[0]
		);

		$existing = array(
			'attribute_sideantal' => array(
				'label' => 'Number of pages',
				'value' => '287 sider',
			),
		);
		$rows     = OBM_Frontend::add_rows( $existing, wc_get_product( $product->get_id() ) );
		$this->assertArrayNotHasKey( 'obm_pages', $rows, 'Existing rows are not repeated' );
		$this->assertSame( '9788794573153', $rows['obm_isbn']['value'] );
	}

	public function test_shop_rows_use_data_shared_by_all_formats(): void {
		$id = $this->anthology();
		OBM_Converter::convert( $id );
		$variation = wc_get_product( wc_get_product( $id )->get_children()[0] );
		$variation->update_meta_data( '_obm_pages', '70' );
		$variation->save();
		$rows = OBM_Frontend::add_rows( array(), wc_get_product( $id ) );
		$this->assertSame( '67', $rows['obm_pages']['value'] );
		$this->assertStringContainsString( '9788794573184 (Paperback)', $rows['obm_isbn']['value'] );
		$rows = OBM_Frontend::add_rows( array( 'sider' => array( 'label' => 'Sider' ) ), wc_get_product( $id ) );
		$this->assertArrayNotHasKey( 'obm_pages', $rows );
	}

	public function test_adding_a_format_to_the_cart(): void {
		$id = $this->anthology();
		OBM_Converter::convert( $id );
		$book = wc_get_product( $id );
		$this->assertSame( 'variable', apply_filters( 'woocommerce_add_to_cart_handler', $book->get_type(), $book ) );
		wc_load_cart();
		WC()->cart->empty_cart();
		$this->assertNotFalse( WC()->cart->add_to_cart( $id, 1, $book->get_children()[0], array( 'attribute_pa_format' => 'paperback' ) ) );
		$this->assertEquals( 175, WC()->cart->get_cart_contents_total() );
	}

	public function test_variations_follow_the_product_type(): void {
		$id = $this->anthology();
		OBM_Converter::convert( $id );
		$children = wc_get_product( $id )->get_children();
		( new WC_Product_Variable( $id ) )->save();
		$this->assertNotNull( get_post( $children[0] ), 'Kept between variable types' );
		( new WC_Product_Book_Variable( $id ) )->save();
		( new WC_Product_Book( $id ) )->save();
		$this->assertNull( get_post( $children[0] ), 'Removed for single books' );
	}

	public function test_editor_cleans_and_saves(): void {
		$_POST['obm']              = array(
			'pages'            => '-12',
			'publication_date' => 'nonsense',
			'language'         => 'xxx',
			'thema_main'       => 'jp',
			'subtitle'         => "<b>O\\'Neill</b>",
			'unknown'          => 'x',
		);
		$_POST['obm_contributors'] = array(
			'role'  => array( 'A01', 'BAD', 'B11', 'A01' ),
			'first' => array( 'Ny', 'A', '', 'Platon' ),
			'last'  => array( 'Forfatter', 'B', '', '' ),
		);

		$book = new WC_Product_Book();
		$book->set_name( 'Ny bog' );
		$book->set_global_unique_id( '9788794573160' );
		OBM_Product_Editor::save_product( $book );
		$book->save();
		$book = wc_get_product( $book->get_id() );

		$this->assertSame( '12', $book->get_meta( '_obm_pages' ) );
		$this->assertSame( '', $book->get_meta( '_obm_publication_date' ) );
		$this->assertSame( '', $book->get_meta( '_obm_language' ) );
		$this->assertSame( 'JP', $book->get_meta( '_obm_thema_main' ) );
		$this->assertSame( "O'Neill", $book->get_meta( '_obm_subtitle' ) );
		$this->assertFalse( $book->meta_exists( '_obm_unknown' ) );
		$this->assertSame( array( 'Forfatter', 'Platon' ), array_column( $book->get_meta( '_obm_contributors' ), 'last' ) );
		$this->assertSame( '9788794573160', $book->get_sku(), 'SKU inherits the ISBN' );
		$this->assertSame( 'Ny Forfatter, Platon', $book->get_attribute( 'pa_forfatter' ) );
	}

	public function test_other_products_are_untouched_by_the_editor(): void {
		$_POST['obm'] = array( 'pages' => '5' );
		$product      = new WC_Product_Simple();
		OBM_Product_Editor::save_product( $product );
		$this->assertFalse( $product->meta_exists( '_obm_pages' ) );
	}

	public function test_export_screen_renders(): void {
		$this->yearbook();
		ob_start();
		OBM_Export::render();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'Årsskriftet Critique 2026', $html );
		$this->assertStringContainsString( 'Ready', $html );
	}
}
