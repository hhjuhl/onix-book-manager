<?php
/**
 * Shared fixtures.
 *
 * @package Onix_Book_Manager
 */

/**
 * Creates books like the ones the plugin was made for.
 */
abstract class OBM_Test_Case extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		OBM_Setup::run();
		$settings = array(
			'woocommerce_currency'       => 'DKK',
			'woocommerce_dimension_unit' => 'mm',
			'woocommerce_weight_unit'    => 'kg',
			'woocommerce_calc_taxes'     => 'no',
			'obm_publisher'              => 'Test & Forlag',
			'obm_contact'                => 'Jens Hansen',
			'obm_email'                  => 'jens@example.org',
			'obm_dbk_customer'           => '123456',
			'obm_discount_code'          => 'a',
			'obm_untaxed_price'          => 'incl',
		);
		foreach ( $settings as $key => $value ) {
			update_option( $key, $value );
		}
	}

	protected function yearbook( array $meta = array() ): WC_Product_Book {
		$book = new WC_Product_Book();
		$book->set_name( 'Årsskriftet Critique 2026 (løssalg)' );
		$book->set_status( 'publish' );
		$book->set_description( "Kultur & idéer.\n\n<h2>Tema</h2> <script>alert(1)</script>" );
		$book->set_global_unique_id( '978-87-945731-9-1' );
		$book->set_regular_price( '275' );
		$book->set_length( '15' );
		$book->set_width( '150' );
		$book->set_height( '228' );
		$defaults = array(
			'title'            => 'Årsskriftet Critique 2026',
			'form'             => 'BC',
			'pages'            => '199',
			'publication_date' => '2026-09-24',
			'series_title'     => 'Årsskriftet Critique',
			'series_number'    => '19',
			'series_issn'      => '1903-4180',
			'thema_main'       => 'JP',
			'thema_extra'      => 'QD, 1DND',
			'keywords'         => 'borgerlighed, ånd',
			'contributors'     => array(
				array(
					'role'  => 'B11',
					'first' => 'Christian Egander',
					'last'  => 'Skov',
				),
			),
		);
		foreach ( array_merge( $defaults, $meta ) as $key => $value ) {
			$book->update_meta_data( '_obm_' . $key, $value );
		}
		$book->save();
		return wc_get_product( $book->get_id() );
	}

	/**
	 * A plain variable product as it exists in the shop before conversion.
	 */
	protected function anthology(): int {
		$product    = new WC_Product_Variable();
		$attributes = array(
			$this->taxonomy_attribute( 'pa_format', array( 'Paperback', 'E-bog' ), true ),
			$this->taxonomy_attribute( 'pa_forfatter', array( 'Tænketanken Prospekt' ), false ),
			$this->text_attribute( 'Sider', '67' ),
			$this->text_attribute( 'Udgivelsesdato', '8. juni 2026' ),
		);
		$product->set_name( 'I forvalterens perspektiv' );
		$product->set_status( 'publish' );
		$product->set_description( 'Antologi' );
		$product->set_attributes( $attributes );
		$product->save();
		foreach ( array( array( 'paperback', '9788794573184', '175' ), array( 'e-bog', '9788794573177', '0' ) ) as list( $format, $sku, $price ) ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $product->get_id() );
			$variation->set_attributes( array( 'pa_format' => $format ) );
			$variation->set_sku( $sku );
			$variation->set_regular_price( $price );
			$variation->save();
		}
		return $product->get_id();
	}

	protected function text_attribute( string $name, string $value ): WC_Product_Attribute {
		$attribute = new WC_Product_Attribute();
		$attribute->set_name( $name );
		$attribute->set_options( array( $value ) );
		$attribute->set_visible( true );
		return $attribute;
	}

	protected function taxonomy_attribute( string $taxonomy, array $names, bool $variation ): WC_Product_Attribute {
		$ids = array();
		foreach ( $names as $name ) {
			$term  = term_exists( $name, $taxonomy );
			$term  = $term ? $term : wp_insert_term( $name, $taxonomy );
			$ids[] = (int) $term['term_id'];
		}
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
		$attribute->set_name( $taxonomy );
		$attribute->set_options( $ids );
		$attribute->set_visible( true );
		$attribute->set_variation( $variation );
		return $attribute;
	}

	/**
	 * Validate against the official schema and return an XPath object with the prefix "o".
	 */
	protected function assert_valid_onix( $xml ): DOMXPath {
		$this->assertIsString( $xml, is_wp_error( $xml ) ? $xml->get_error_message() : '' );
		$document = new DOMDocument();
		$document->loadXML( $xml );
		libxml_use_internal_errors( true );
		$valid  = $document->schemaValidate( __DIR__ . '/tmp/xsd/ONIX_BookProduct_3.1_reference.xsd' );
		$errors = array_map( static fn( $error ) => $error->line . ': ' . trim( $error->message ), libxml_get_errors() );
		libxml_clear_errors();
		libxml_use_internal_errors( false );
		$this->assertTrue( $valid, implode( "\n", $errors ) . "\n" . $xml );
		$xpath = new DOMXPath( $document );
		$xpath->registerNamespace( 'o', 'http://ns.editeur.org/onix/3.1/reference' );
		return $xpath;
	}
}
