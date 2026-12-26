<?php
/**
 * Regression tests for saving in the editor and for the export screen.
 *
 * @package Onix_Book_Manager
 */

class OBM_Editor_Test extends OBM_Test_Case {

	public function tear_down(): void {
		$_POST = array();
		parent::tear_down();
	}

	private function save( WC_Product $book, array $authors = array(), array $fields = array() ): WC_Product {
		$_POST = array(
			'obm'              => $fields,
			'obm_contributors' => array(
				'role'  => array_fill( 0, count( $authors ), 'A01' ),
				'first' => array_fill( 0, count( $authors ), '' ),
				'last'  => $authors,
			),
		);
		OBM_Product_Editor::save_product( $book );
		$book->save();
		return wc_get_product( $book->get_id() );
	}

	public function test_sku_follows_the_isbn(): void {
		$book = $this->save( $this->yearbook() );
		$this->assertSame( '9788794573191', $book->get_global_unique_id(), 'Stored without hyphens' );
		$this->assertSame( '9788794573191', $book->get_sku() );

		$book->set_global_unique_id( '978-87-945731-5-3' );
		$book = $this->save( $book );
		$this->assertSame( '9788794573153', $book->get_sku() );

		$book->set_global_unique_id( '' );
		$book = $this->save( $this->save( $book ) );
		$this->assertSame( '', $book->get_global_unique_id(), 'A removed ISBN does not return' );
	}

	public function test_own_sku_is_kept(): void {
		$book = $this->yearbook();
		$book->set_sku( 'CRIT-2026' );
		$book = $this->save( $book );
		$book->set_global_unique_id( '9788794573153' );
		$this->assertSame( 'CRIT-2026', $this->save( $book )->get_sku() );
	}

	public function test_same_isbn_with_hyphens_is_refused(): void {
		$this->save( $this->yearbook() );
		$copy = new WC_Product_Book();
		$copy->set_name( 'Kopi' );
		$copy->set_global_unique_id( '978-87-945731-9-1' );
		$this->assertSame( '', $this->save( $copy )->get_global_unique_id() );
		$this->assertNotEmpty( WC_Admin_Meta_Boxes::$meta_box_errors );
		WC_Admin_Meta_Boxes::$meta_box_errors = array();
	}

	public function test_format_isbn_and_sku_follow(): void {
		$id = $this->anthology();
		OBM_Converter::convert( $id );
		$variation = wc_get_product( wc_get_product( $id )->get_children()[0] );
		$variation->set_global_unique_id( '978-87-945731-5-3' );
		OBM_Product_Editor::save_variation( $variation, 0 );
		$variation->save();
		$this->assertSame( '9788794573153', wc_get_product( $variation->get_id() )->get_sku() );
	}

	public function test_removed_author_leaves_the_shop(): void {
		$book = $this->save( $this->yearbook(), array( 'Platon' ) );
		$this->assertSame( 'Platon', $book->get_attribute( 'pa_forfatter' ) );
		$book = $this->save( $book );
		$this->assertSame( '', $book->get_attribute( 'pa_forfatter' ) );
		$this->assertSame( array(), wc_get_product_terms( $book->get_id(), 'pa_forfatter' ) );
	}

	public function test_author_typed_on_the_attribute_is_kept(): void {
		$book = $this->yearbook( array( 'contributors' => array() ) );
		$book->set_attributes( array( $this->taxonomy_attribute( 'pa_forfatter', array( 'Platon' ), false ) ) );
		$book->save();
		$this->assertSame( 'Platon', $this->save( wc_get_product( $book->get_id() ) )->get_attribute( 'pa_forfatter' ) );
	}

	public function test_changing_the_type_reuses_data(): void {
		$id   = $this->anthology();
		$book = $this->save( new WC_Product_Book_Variable( $id ), array(), array( 'pages' => '' ) );
		$this->assertSame( '67', $book->get_meta( '_obm_pages' ) );
		$this->assertSame( 'Prospekt', $book->get_meta( '_obm_contributors' )[0]['last'] );
		$this->assertSame( 'Tænketanken Prospekt', $book->get_attribute( 'pa_forfatter' ) );
		$this->assertSame( '9788794573184', wc_get_product( $book->get_children()[0] )->get_global_unique_id() );

		// Later saves respect a field that is emptied on purpose.
		$this->assertSame( '', $this->save( $book, array( 'X' ), array( 'pages' => '' ) )->get_meta( '_obm_pages' ) );
	}

	public function test_saving_attributes_first_still_reuses_data(): void {
		$id = $this->anthology();
		add_filter( 'wp_doing_ajax', '__return_true' );
		( new WC_Product_Book_Variable( $id ) )->save();
		remove_filter( 'wp_doing_ajax', '__return_true' );
		$book = $this->save( new WC_Product_Book_Variable( $id ), array(), array( 'pages' => '' ) );
		$this->assertSame( '67', $book->get_meta( '_obm_pages' ) );
		$this->assertSame( '9788794573184', wc_get_product( $book->get_children()[0] )->get_global_unique_id() );
		$this->assertSame( '', $this->save( $book, array( 'X' ), array( 'pages' => '' ) )->get_meta( '_obm_pages' ), 'Only once' );
	}

	public function test_copied_books_get_a_new_sku(): void {
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-duplicate-product.php';
		$duplicator = new WC_Admin_Duplicate_Product();
		$copy       = $duplicator->product_duplicate( $this->save( $this->yearbook() ) );
		$copy->set_global_unique_id( '9788794573153' );
		$this->assertSame( '9788794573153', $this->save( $copy )->get_sku() );

		$id = $this->anthology();
		OBM_Converter::convert( $id );
		$copy = $duplicator->product_duplicate( wc_get_product( $id ) );
		$this->assertSame( '', wc_get_product( $copy->get_children()[0] )->get_sku( 'edit' ) );
	}

	public function test_disabled_formats_are_marked_and_hidden(): void {
		$id = $this->anthology();
		OBM_Converter::convert( $id );
		$variation = wc_get_product( wc_get_product( $id )->get_children()[0] );
		$variation->set_status( 'private' );
		$variation->save();
		$this->assertStringContainsString( 'Format is disabled', $this->screen() );
		$isbns = OBM_Frontend::add_rows( array(), wc_get_product( $id ) )['obm_isbn']['value'];
		$this->assertStringNotContainsString( '9788794573184', $isbns );
		$this->assertStringContainsString( '9788794573177', $isbns );
	}

	public function test_discount_code_is_one_letter(): void {
		$this->assertWPError( OBM_Export::build( array( $this->yearbook( array( 'discount_code' => 'ABC1' ) )->get_id() ) ) );
	}

	public function test_new_format_is_linked(): void {
		$term = wp_insert_term( 'Hæftet', 'pa_format' );
		$this->assertSame( 'BC', get_term_meta( $term['term_id'], 'obm_form', true ) );
	}

	public function test_drafts_are_marked_on_the_export_screen(): void {
		$book = $this->yearbook();
		$this->assertStringContainsString( 'data-unpublished="0"', $this->screen() );
		$book->set_status( 'draft' );
		$book->save();
		$html = $this->screen();
		$this->assertStringContainsString( 'data-unpublished="1"', $html );
		$this->assertStringContainsString( '<span class="post-state">Draft</span>', $html );
	}

	public function test_ebooks_are_not_shown_as_errors(): void {
		$this->yearbook( array( 'form' => 'ED:E101' ) );
		$html = $this->screen();
		$this->assertStringContainsString( 'E-books are not sent', $html );
		$this->assertStringNotContainsString( 'obm-error', $html );
	}

	private function screen(): string {
		ob_start();
		OBM_Export::render();
		return ob_get_clean();
	}
}
