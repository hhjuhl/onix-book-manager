<?php
/**
 * Authors, editors and their pages.
 *
 * @package Onix_Book_Manager
 */

class OBM_Author_Test extends OBM_Test_Case {

	/**
	 * Product as it is in the shop before conversion.
	 */
	private function convert( array $names, string $subtitle = '' ): WC_Product {
		$product = new WC_Product_Simple();
		$product->set_name( 'Familien herfra' );
		$product->set_status( 'publish' );
		$product->set_regular_price( '200' );
		$product->set_attributes( array( $this->taxonomy_attribute( 'pa_forfatter', $names, false ) ) );
		$product->update_meta_data( 'pswc_subtitle', $subtitle );
		$product->save();
		$this->assertTrue( OBM_Converter::convert( $product->get_id() ) );
		return wc_get_product( $product->get_id() );
	}

	/**
	 * Save as the editor does, with contributors as role => name.
	 */
	private function save( WC_Product $book, array $people ): WC_Product {
		$_POST['obm_contributors'] = array(
			'role'  => array_column( $people, 0 ),
			'first' => array_column( $people, 1 ),
			'last'  => array_column( $people, 2 ),
		);
		OBM_Product_Editor::save_product( $book );
		$book->save();
		unset( $_POST['obm_contributors'] );
		return wc_get_product( $book->get_id() );
	}

	private function pages( WC_Product $book ): array {
		return wc_get_product_terms( $book->get_id(), 'pa_forfatter', array( 'fields' => 'names' ) );
	}

	public function test_editor_mark_is_recognised(): void {
		foreach ( array( 'Signe Wolff (red.)', 'Signe Wolff (Red)', 'Signe Wolff [red.]', 'Signe Wolff, red.', 'Signe Wolff (redaktør)' ) as $name ) {
			$this->assertSame( 'Signe Wolff', OBM_Book::without_editor_mark( $name ), $name );
		}
		foreach ( array( 'Alfred', 'Manfred Red', 'Ed Sheeran', 'Forlaget (Danmark)' ) as $name ) {
			$this->assertSame( $name, OBM_Book::without_editor_mark( $name ) );
		}
	}

	public function test_converted_editor_keeps_the_page(): void {
		$book = $this->convert( array( 'Signe Wolff Ravneberg (red.)' ) );
		$this->assertSame(
			array(
				array(
					'role'  => 'B11',
					'first' => 'Signe Wolff',
					'last'  => 'Ravneberg',
				),
			),
			$book->get_meta( '_obm_contributors' )
		);
		$book = $this->save( $book, array( array( 'B11', 'Signe Wolff', 'Ravneberg' ) ) );
		$this->assertSame( array( 'Signe Wolff Ravneberg (red.)' ), $this->pages( $book ) );
		// A new author is added next to the editor.
		$book = $this->save( $book, array( array( 'B11', 'Signe Wolff', 'Ravneberg' ), array( 'A01', 'Martin', 'Kyed' ) ) );
		$this->assertEqualsCanonicalizing( array( 'Martin Kyed', 'Signe Wolff Ravneberg (red.)' ), $this->pages( $book ) );
		$this->assertNull( term_exists( 'Signe Wolff Ravneberg', 'pa_forfatter' ), 'No second page for the same person' );
	}

	public function test_author_who_becomes_editor_keeps_the_page(): void {
		$book = $this->save( $this->convert( array( 'Martin Kyed' ) ), array( array( 'B11', 'Martin', 'Kyed' ) ) );
		$this->assertSame( array( 'Martin Kyed' ), $this->pages( $book ) );
	}

	public function test_new_editor_is_not_shown_as_author(): void {
		$book = $this->save( $this->yearbook(), array( array( 'B11', 'Christian Egander', 'Skov' ), array( 'A01', 'Martin', 'Kyed' ) ) );
		$this->assertSame( array( 'Martin Kyed' ), $this->pages( $book ) );
	}

	public function test_rows_name_editors_once_and_link_to_the_page(): void {
		$book = $this->convert( array( 'Signe Wolff Ravneberg (red.)', 'Martin Kyed' ) );
		$url  = get_term_link( get_term_by( 'name', 'Signe Wolff Ravneberg (red.)', 'pa_forfatter' ) );
		$rows = OBM_Frontend::add_rows(
			array(
				'attribute_pa_forfatter' => array(
					'label' => 'Forfatter',
					'value' => '<p>begge</p>',
				),
			),
			$book
		);
		$this->assertStringContainsString( 'Martin Kyed</a>', $rows['attribute_pa_forfatter']['value'] );
		$this->assertStringNotContainsString( 'Signe', $rows['attribute_pa_forfatter']['value'] );
		$this->assertSame( '<a href="' . esc_url( $url ) . '">Signe Wolff Ravneberg</a>', $rows['obm_role_b11']['value'] );

		$only = array( 'attribute_pa_forfatter' => array( 'label' => 'Forfatter', 'value' => 'x' ) ); // phpcs:ignore WordPress.Arrays
		$rows = OBM_Frontend::add_rows( $only, $this->convert( array( 'Signe Wolff Ravneberg (red.)' ) ) );
		$this->assertArrayNotHasKey( 'attribute_pa_forfatter', $rows );
	}

	public function test_structured_data_links_to_the_page(): void {
		$data = OBM_Schema::enrich( array( '@type' => 'Product' ), $this->convert( array( 'Martin Kyed' ) ) );
		$this->assertSame( get_term_link( 'martin-kyed', 'pa_forfatter' ), $data['author'][0]['url'] );
		$data = OBM_Schema::enrich( array( '@type' => 'Product' ), $this->yearbook() );
		$this->assertArrayNotHasKey( 'url', $data['editor'][0], 'No page' );
	}

	public function test_subtitle_is_reused(): void {
		$book = $this->convert( array(), ' <em>Kultur</em> &amp; kampplads ' );
		$this->assertSame( 'Kultur & kampplads', $book->get_meta( '_obm_subtitle' ) );
		$this->assertFalse( $this->convert( array() )->meta_exists( '_obm_subtitle' ) );

		$own = $this->yearbook( array( 'subtitle' => 'Egen' ) );
		$own->update_meta_data( 'pswc_subtitle', 'Anden' );
		OBM_Converter::prefill( $own );
		$this->assertSame( 'Egen', $own->get_meta( '_obm_subtitle' ) );
	}
}
