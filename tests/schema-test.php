<?php
/**
 * Structured data.
 *
 * @package Onix_Book_Manager
 */

class OBM_Schema_Test extends OBM_Test_Case {

	/**
	 * Markup as WooCommerce prints it.
	 */
	private function woocommerce_markup( WC_Product $product ): array {
		if ( $product instanceof WC_Product_Variable ) {
			WC_Product_Variable::sync( $product );
			$product = wc_get_product( $product->get_id() );
		}
		$this->go_to( $product->get_permalink() );
		$structured_data = new WC_Structured_Data();
		$structured_data->generate_product_data( $product );
		return $structured_data->get_structured_data( array( 'product' ) );
	}

	public function test_yearbook_is_a_product_and_a_book(): void {
		$data = $this->woocommerce_markup( $this->yearbook() );
		$this->assertSame( array( 'Product', 'Book' ), $data['@type'] );
		$this->assertSame( 'Årsskriftet Critique 2026', $data['name'] );
		$this->assertSame( '9788794573191', $data['isbn'] );
		$this->assertSame( 'https://schema.org/Paperback', $data['bookFormat'] );
		$this->assertSame( 199, $data['numberOfPages'] );
		$this->assertSame( '2026-09-24', $data['datePublished'] );
		$this->assertSame( 'da', $data['inLanguage'] );
		$this->assertSame( 'Test & Forlag', $data['publisher']['name'] );
		$this->assertSame(
			array(
				array(
					'@type' => 'Person',
					'name'  => 'Christian Egander Skov',
				),
			),
			$data['editor']
		);
		$this->assertSame( array( 'Periodical', '1903-4180', '19' ), array( $data['isPartOf']['@type'], $data['isPartOf']['issn'], $data['position'] ) );
		$this->assertSame( array( 'JP', 'QD', '1DND' ), array_column( $data['about'], 'termCode' ) );
		$this->assertNotEmpty( $data['offers'], 'The price is kept' );
		$this->assertArrayNotHasKey( 'workExample', $data );
		$this->assertArrayNotHasKey( 'bookEdition', $data, 'Empty fields are left out' );
	}

	public function test_formats_have_their_own_isbn_and_price(): void {
		$id = $this->anthology();
		OBM_Converter::convert( $id );
		$book = wc_get_product( $id );
		$book->update_meta_data(
			'_obm_contributors',
			array(
				array(
					'role'  => 'A01',
					'first' => '',
					'last'  => 'Tænketanken Prospekt',
				),
				array(
					'role'  => 'A36',
					'first' => '',
					'last'  => 'Platon',
				),
			)
		);
		$book->save();
		$data = $this->woocommerce_markup( wc_get_product( $id ) );
		$this->assertArrayNotHasKey( 'isbn', $data );
		$this->assertSame( array( '9788794573184', '9788794573177' ), array_column( $data['workExample'], 'isbn' ) );
		$this->assertSame( array( 'https://schema.org/Paperback', 'https://schema.org/EBook' ), array_column( $data['workExample'], 'bookFormat' ) );
		$this->assertEquals( array( 175, 0 ), array_column( array_column( $data['workExample'], 'offers' ), 'price' ) );
		$this->assertSame( 'Organization', $data['author'][0]['@type'] );
		$this->assertSame( 'Person', $data['contributor'][0]['@type'] );

		$variation = wc_get_product( wc_get_product( $id )->get_children()[1] );
		$variation->set_status( 'private' );
		$variation->save();
		$data = $this->woocommerce_markup( wc_get_product( $id ) );
		$this->assertSame( '9788794573184', $data['isbn'], 'A disabled format is left out' );
		$this->assertArrayNotHasKey( 'workExample', $data );
	}

	public function test_rank_math_product_is_enriched_and_cleaned(): void {
		$entities = array(
			'WebPage'     => array( '@type' => 'ItemPage' ),
			'richSnippet' => array(
				'@type'              => 'Product',
				'name'               => 'SEO title | Shop',
				'height'             => array(
					'@type'    => 'QuantitativeValue',
					'unitCode' => 'MMT',
					'value'    => '',
				),
				'gtin'               => '978-87-945731-9-1',
				'width'              => array( 'value' => '150' ),
				'offers'             => array( 'price' => '275.00' ),
				'additionalProperty' => array(
					array(
						'name'  => 'isbn',
						'value' => '978-87-945731-9-1',
					),
					array(
						'name'  => 'pa_forfatter',
						'value' => 'Kept, because the book has no author',
					),
					array(
						'name'  => 'papir',
						'value' => 'Munken',
					),
				),
			),
		);

		$book = $this->yearbook();
		$this->assertSame( $entities, OBM_Schema::enrich_rank_math( $entities ), 'Not on other pages' );
		$this->go_to( $book->get_permalink() );
		$data = apply_filters( 'rank_math/json_ld', $entities, null );
		$this->assertSame( $entities['WebPage'], $data['WebPage'] );
		$product = $data['richSnippet'];
		$this->assertSame( array( 'Product', 'Book' ), $product['@type'] );
		$this->assertSame( 'Årsskriftet Critique 2026', $product['name'] );
		$this->assertSame( '275.00', $product['offers']['price'] );
		$this->assertSame( '9788794573191', $product['gtin'] );
		$this->assertArrayNotHasKey( 'height', $product );
		$this->assertArrayHasKey( 'width', $product );
		$this->assertSame( array( 'pa_forfatter', 'papir' ), array_column( $product['additionalProperty'], 'name' ) );
	}

	public function test_other_products_are_left_alone(): void {
		$product = new WC_Product_Simple();
		$product->set_name( 'Mulepose' );
		$product->set_status( 'publish' );
		$product->set_regular_price( '50' );
		$product->save();
		$this->assertSame( 'Product', $this->woocommerce_markup( $product )['@type'] );
	}
}
