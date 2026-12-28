<?php
/**
 * Structured data for books.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds bibliographic data to the schema.org product that WooCommerce or an SEO plugin prints.
 *
 * WooCommerce's own markup is also what shops with The SEO Framework use. Rank Math replaces it.
 *
 * @since 0.4.0
 */
class OBM_Schema {

	/**
	 * Schema.org properties of the contributor roles. Other roles become "contributor".
	 */
	private const ROLES = array(
		'A01' => 'author',
		'B11' => 'editor',
		'B06' => 'translator',
		'A12' => 'illustrator',
	);

	/**
	 * Language tags of the ONIX languages.
	 */
	private const LANGUAGES = array(
		'dan' => 'da',
		'eng' => 'en',
		'ger' => 'de',
		'nor' => 'no',
		'swe' => 'sv',
	);

	/**
	 * Shop attributes that Rank Math lists as loose text, and the properties that say the same.
	 */
	private const REPLACED = array(
		'forfatter'      => 'author',
		'format'         => 'bookFormat',
		'isbn'           => 'isbn',
		'sider'          => 'numberOfPages',
		'sideantal'      => 'numberOfPages',
		'udgivelsesdato' => 'datePublished',
	);

	/**
	 * Schema.org types of a book for sale.
	 */
	private const TYPES = array( 'Product', 'Book' );

	/**
	 * IDs of the entities that are books.
	 *
	 * @var string[]
	 */
	private static array $books = array();

	/**
	 * Register hooks.
	 *
	 * @since 0.4.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_filter( 'woocommerce_structured_data_product', array( __CLASS__, 'enrich' ), 10, 2 );
		add_filter( 'woocommerce_structured_data_context', array( __CLASS__, 'add_type' ), 10, 4 );
		// Rank Math finishes its data at 99 and expects a single type until then.
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'enrich_rank_math' ), 110 );
	}

	/**
	 * Mark a book as both product and book when WooCommerce prints it.
	 *
	 * WooCommerce 10.5 stops with a fatal error when a product has two types before this point. The values returned here
	 * replace those of the product.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed  $context Context to add.
	 * @param array  $data    All data, by type.
	 * @param string $type    Type in lower case.
	 * @param mixed  $value   Entities of the type.
	 * @return mixed
	 */
	public static function add_type( $context, $data = array(), $type = '', $value = array() ) {
		if ( is_array( $context ) && 'product' === $type && is_array( $value ) && 1 === count( $value ) && in_array( $value[0]['@id'] ?? '', self::$books, true ) ) {
			$context['@type'] = self::TYPES;
		}
		return $context;
	}

	/**
	 * Add book data to the product in Rank Math's data.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $data Entities.
	 * @return mixed
	 */
	public static function enrich_rank_math( $data ) {
		if ( ! is_array( $data ) || ! is_singular( 'product' ) ) {
			return $data;
		}
		foreach ( $data as $key => $entity ) {
			if ( is_array( $entity ) && 'Product' === ( $entity['@type'] ?? '' ) ) {
				$product = wc_get_product( get_queried_object_id() );
				if ( $product && OBM_Product_Types::is_book( $product ) ) {
					$data[ $key ] = array_merge( self::enrich( $entity, $product ), array( '@type' => self::TYPES ) );
				}
				break;
			}
		}
		return $data;
	}

	/**
	 * Add book data to a schema.org product. Price, stock and images are left as they are.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed                 $entity  Product data.
	 * @param WC_Product|false|null $product Product.
	 * @return mixed
	 */
	public static function enrich( $entity, $product ) {
		if ( ! is_array( $entity ) || ! $product instanceof WC_Product || ! OBM_Product_Types::is_book( $product ) ) {
			return $entity;
		}

		$editions = array_values( array_filter( OBM_Book::editions( $product ), static fn( OBM_Book $edition ): bool => $edition->is_enabled() ) );
		$book     = 1 === count( $editions ) ? $editions[0] : new OBM_Book( $product );
		$data     = array_merge( self::shared( $book ), self::edition( $book ) );
		if ( count( $editions ) > 1 ) {
			// The ISBN and format belong to each format, not to the book.
			unset( $data['isbn'], $data['bookFormat'] );
			$data['workExample'] = array_map( array( __CLASS__, 'example' ), $editions );
		}

		if ( isset( $entity['gtin'] ) ) {
			// Older products can have hyphens in the number.
			$data['gtin'] = $book->identifier();
		}
		self::$books[] = $entity['@id'] ?? '';
		return self::without_noise( array_merge( $entity, $data ) );
	}

	/**
	 * Data shared by all formats.
	 *
	 * @param OBM_Book $book Book.
	 * @return array<string,mixed>
	 */
	private static function shared( OBM_Book $book ): array {
		$subtitle  = $book->get( 'subtitle' );
		$language  = $book->get( 'language' );
		$publisher = OBM_Settings::get( 'publisher' );
		$data      = array(
			'name'        => $book->title() . ( '' !== $subtitle ? ': ' . $subtitle : '' ),
			'inLanguage'  => self::LANGUAGES[ '' !== $language ? $language : 'dan' ] ?? '',
			'bookEdition' => $book->get( 'edition' ),
			'keywords'    => implode( ', ', $book->keywords() ),
		);

		foreach ( $book->contributors() as $contributor ) {
			$data[ self::ROLES[ $contributor['role'] ] ?? 'contributor' ][] = self::filled( self::contributor( $contributor ) + array( 'url' => $book->contributor_url( $contributor ) ) );
		}
		if ( '' !== $publisher ) {
			$data['publisher'] = array(
				'@type' => 'Organization',
				'name'  => $publisher,
			);
		}
		foreach ( array( $book->get( 'thema_main' ), ...$book->extra_thema() ) as $code ) {
			$subject = '' !== $code ? OBM_Thema::subject( $code ) : null;
			if ( null !== $subject ) {
				$data['about'][] = array(
					'@type'            => 'DefinedTerm',
					'name'             => $subject,
					'termCode'         => $code,
					'inDefinedTermSet' => 'https://www.editeur.org/151/Thema/',
				);
			}
		}
		if ( '' !== $book->get( 'series_title' ) ) {
			// Only periodicals and numbered series such as yearbooks have an ISSN.
			$issn             = $book->get( 'series_issn' );
			$data['isPartOf'] = self::filled(
				array(
					'@type' => '' !== $issn ? 'Periodical' : 'BookSeries',
					'name'  => $book->get( 'series_title' ),
					'issn'  => $issn,
				)
			);
			$data['position'] = $book->get( 'series_number' );
		}
		foreach ( $book->contents() as $part ) {
			$authors           = (array) preg_split( '/\s*[,;&]\s*|\s+(?:og|and)\s+/u', $part['authors'], -1, PREG_SPLIT_NO_EMPTY );
			$data['hasPart'][] = self::filled(
				array(
					'@type'  => '' !== $book->get( 'series_issn' ) ? 'Article' : 'Chapter',
					'name'   => $part['title'],
					'author' => array_map(
						static fn( $name ): array => array(
							'@type' => 'Person',
							'name'  => (string) $name,
						),
						$authors
					),
				)
			);
		}
		return self::filled( $data );
	}

	/**
	 * Data that can differ between formats.
	 *
	 * @param OBM_Book $book Book or format.
	 * @return array<string,mixed>
	 */
	private static function edition( OBM_Book $book ): array {
		$isbn = $book->identifier();
		return self::filled(
			array(
				'isbn'          => preg_match( '/^97[89]\d{10}$/', $isbn ) ? $isbn : '',
				'bookFormat'    => self::book_format( $book->form() ),
				'numberOfPages' => (int) $book->get( 'pages' ),
				'datePublished' => $book->get( 'publication_date' ),
			)
		);
	}

	/**
	 * One of several formats, with its own ISBN and price.
	 *
	 * @param OBM_Book $edition Format.
	 * @return array<string,mixed>
	 */
	private static function example( OBM_Book $edition ): array {
		$product = $edition->product();
		$data    = array(
			'@type' => 'Book',
			'name'  => $edition->title() . ' (' . $edition->format_name() . ')',
			'url'   => $product->get_permalink(),
		) + self::edition( $edition );
		if ( '' !== $product->get_price() ) {
			$stock          = $product->is_on_backorder() ? 'BackOrder' : 'InStock';
			$data['offers'] = array(
				'@type'         => 'Offer',
				'price'         => wc_format_decimal( wc_get_price_to_display( $product ), wc_get_price_decimals() ),
				'priceCurrency' => get_woocommerce_currency(),
				'availability'  => 'https://schema.org/' . ( $product->is_in_stock() ? $stock : 'OutOfStock' ),
				'url'           => $product->get_permalink(),
			);
		}
		return $data;
	}

	/**
	 * A person, or an organization when the whole name of several words is in the last name.
	 *
	 * @param array{role:string,first:string,last:string} $contributor Contributor.
	 * @return array<string,string>
	 */
	private static function contributor( array $contributor ): array {
		$is_organization = '' === $contributor['first'] && str_contains( $contributor['last'], ' ' );
		return array(
			'@type' => $is_organization ? 'Organization' : 'Person',
			'name'  => trim( $contributor['first'] . ' ' . $contributor['last'] ),
		);
	}

	/**
	 * Schema.org book format. Schema.org has none for booklets, spirals and board books.
	 *
	 * @param string $form ONIX form key.
	 * @return string
	 */
	private static function book_format( string $form ): string {
		if ( OBM_Codes::is_digital( $form ) ) {
			return 'https://schema.org/EBook';
		}
		$formats = array(
			'BC' => 'https://schema.org/Paperback',
			'BB' => 'https://schema.org/Hardcover',
		);
		return $formats[ substr( $form, 0, 2 ) ] ?? '';
	}

	/**
	 * Remove measures without a value and loose attributes that the book data now covers.
	 *
	 * @param array<string,mixed> $entity Product data.
	 * @return array<string,mixed>
	 */
	private static function without_noise( array $entity ): array {
		foreach ( array( 'height', 'width', 'depth', 'weight' ) as $measure ) {
			if ( is_array( $entity[ $measure ] ?? null ) && '' === (string) ( $entity[ $measure ]['value'] ?? '' ) ) {
				unset( $entity[ $measure ] );
			}
		}
		if ( is_array( $entity['additionalProperty'] ?? null ) ) {
			$covered                      = $entity + ( $entity['workExample'][0] ?? array() );
			$entity['additionalProperty'] = array_values(
				array_filter(
					$entity['additionalProperty'],
					static function ( $property ) use ( $covered ): bool {
						$name = (string) preg_replace( '/^pa_/', '', (string) ( $property['name'] ?? '' ) );
						return ! isset( self::REPLACED[ $name ], $covered[ self::REPLACED[ $name ] ] );
					}
				)
			);
			if ( ! $entity['additionalProperty'] ) {
				unset( $entity['additionalProperty'] );
			}
		}
		return $entity;
	}

	/**
	 * Leave out empty values.
	 *
	 * @param array<string,mixed> $data Data.
	 * @return array<string,mixed>
	 */
	private static function filled( array $data ): array {
		return array_filter( $data, static fn( $value ): bool => ! in_array( $value, array( '', 0, array() ), true ) );
	}
}
