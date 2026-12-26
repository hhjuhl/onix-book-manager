<?php
/**
 * ONIX 3.1 for Bogportalen.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Writes an ONIX 3.1 message following DBK's "ONIX in" specification 1.5.
 *
 * The order of elements is fixed by the ONIX schema.
 *
 * @since 0.2.0
 * @link https://dbk.dk/guides/metadata-til-dbk-i-onix-2/
 */
class OBM_Onix_Bogportalen {

	private const DBK_SCHEME = 'FondenDBK ID';

	/**
	 * XML writer.
	 *
	 * @var XMLWriter
	 */
	private XMLWriter $xml;

	/**
	 * Build a message.
	 *
	 * @since 0.2.0
	 *
	 * @param OBM_Book[] $books Valid editions.
	 * @return string
	 */
	public function build( array $books ): string {
		$this->xml = new XMLWriter();
		$this->xml->openMemory();
		$this->xml->setIndent( true );
		$this->xml->startDocument( '1.0', 'UTF-8' );
		$this->xml->startElement( 'ONIXMessage' );
		$this->xml->writeAttribute( 'release', '3.1' );
		$this->xml->writeAttribute( 'xmlns', 'http://ns.editeur.org/onix/3.1/reference' );

		$this->group(
			'Header',
			function (): void {
				$this->group(
					'Sender',
					function (): void {
						$this->element( 'SenderName', OBM_Settings::get( 'publisher' ) );
						$this->element( 'ContactName', OBM_Settings::get( 'contact' ) );
						$this->element( 'EmailAddress', OBM_Settings::get( 'email' ) );
					}
				);
				$this->element( 'SentDateTime', current_time( 'Ymd' ) );
				$this->element( 'DefaultLanguageOfText', 'dan' );
			}
		);

		foreach ( $books as $book ) {
			$this->group( 'Product', fn() => $this->product( $book ) );
		}

		$this->xml->endElement();
		$this->xml->endDocument();
		return $this->xml->outputMemory();
	}

	/**
	 * Fingerprint of a product record. It ignores the header, which holds the time of export.
	 *
	 * @since 0.3.0
	 *
	 * @param OBM_Book $book Edition.
	 * @return string
	 */
	public function hash( OBM_Book $book ): string {
		return md5( (string) strstr( $this->build( array( $book ) ), '<Product>' ) );
	}

	/**
	 * Write a product record.
	 *
	 * @param OBM_Book $book Edition.
	 * @return void
	 */
	private function product( OBM_Book $book ): void {
		$id = $book->identifier();
		$this->element( 'RecordReference', $id );
		$this->element( 'NotificationType', str_starts_with( $book->lifecycle(), '02' ) ? '02' : '03' );
		$this->element( 'RecordSourceType', '01' );
		$this->element( 'RecordSourceName', OBM_Settings::get( 'publisher' ) );

		$this->identifier( 'ProductIdentifier', 'ProductIDType', '01', OBM_Settings::get( 'dbk_customer' ), self::DBK_SCHEME );
		$this->identifier( 'ProductIdentifier', 'ProductIDType', '03', $id );
		if ( OBM_Identifier::is_isbn13( $id ) ) {
			$this->identifier( 'ProductIdentifier', 'ProductIDType', '15', $id );
		}

		$this->group( 'DescriptiveDetail', fn() => $this->descriptive_detail( $book ) );
		$this->group( 'CollateralDetail', fn() => $this->collateral_detail( $book ) );
		$this->group( 'PublishingDetail', fn() => $this->publishing_detail( $book ) );
		$this->group( 'ProductSupply', fn() => $this->product_supply( $book ) );
	}

	/**
	 * Write form, titles, contributors, language, extent and subjects.
	 *
	 * @param OBM_Book $book Edition.
	 * @return void
	 */
	private function descriptive_detail( OBM_Book $book ): void {
		$form = explode( ':', $book->form() );
		$this->element( 'ProductComposition', '00' );
		$this->element( 'ProductForm', $form[0] );
		$this->element( 'ProductFormDetail', $form[1] ?? '' );

		foreach ( $book->has_plausible_measures() ? $book->measures() : array() as $type => $value ) {
			$this->group(
				'Measure',
				function () use ( $type, $value ): void {
					$this->element( 'MeasureType', $type );
					$this->element( 'Measurement', (string) $value );
					$this->element( 'MeasureUnitCode', '08' === $type ? 'gr' : 'mm' );
				}
			);
		}

		$this->collection( $book );
		$this->title( '01', '01', $book->title(), $book->get( 'subtitle' ) );
		$this->contributors( $book->contributors() );
		$this->element( 'EditionNumber', $book->get( 'edition' ) ? $book->get( 'edition' ) : '1' );

		$language = $book->get( 'language' ) ? $book->get( 'language' ) : 'dan';
		$this->language( '01', $language );
		$this->language( '02', $book->get( 'original_language' ) ? $book->get( 'original_language' ) : $language );

		$this->group(
			'Extent',
			function () use ( $book ): void {
				$this->element( 'ExtentType', '00' );
				$this->element( 'ExtentValue', $book->get( 'pages' ) );
				$this->element( 'ExtentUnit', '03' );
			}
		);

		$this->subjects( $book );
	}

	/**
	 * Write the series, such as the yearbook an issue belongs to.
	 *
	 * @param OBM_Book $book Edition.
	 * @return void
	 */
	private function collection( OBM_Book $book ): void {
		$title = $book->get( 'series_title' );
		if ( '' === $title ) {
			return;
		}
		$this->group(
			'Collection',
			function () use ( $book, $title ): void {
				$this->element( 'CollectionType', '10' );
				if ( '' !== $book->get( 'series_issn' ) ) {
					$this->identifier( 'CollectionIdentifier', 'CollectionIDType', '02', OBM_Identifier::normalize( $book->get( 'series_issn' ) ) );
				}
				$number = $book->get( 'series_number' );
				if ( '' !== $number ) {
					$this->group(
						'CollectionSequence',
						function () use ( $number ): void {
							$this->element( 'CollectionSequenceType', '02' );
							$this->element( 'CollectionSequenceNumber', $number );
						}
					);
				}
				$this->title( '01', '02', $title );
			}
		);
	}

	/**
	 * Write contributors, or state that there are none.
	 *
	 * @param array $contributors Contributors.
	 * @return void
	 */
	private function contributors( array $contributors ): void {
		if ( ! $contributors ) {
			$this->xml->writeElement( 'NoContributor' );
			return;
		}
		foreach ( array_values( $contributors ) as $index => $contributor ) {
			$this->group(
				'Contributor',
				function () use ( $index, $contributor ): void {
					$this->element( 'SequenceNumber', (string) ( $index + 1 ) );
					$this->element( 'ContributorRole', $contributor['role'] );
					$this->element( 'NamesBeforeKey', $contributor['first'] );
					$this->element( 'KeyNames', $contributor['last'] );
				}
			);
		}
	}

	/**
	 * Write Thema codes, keywords and trade group.
	 *
	 * @param OBM_Book $book Edition.
	 * @return void
	 */
	private function subjects( OBM_Book $book ): void {
		$main = $book->get( 'thema_main' );
		$this->group(
			'Subject',
			function () use ( $main ): void {
				$this->xml->writeElement( 'MainSubject' );
				$this->element( 'SubjectSchemeIdentifier', '93' );
				$this->element( 'SubjectCode', $main );
			}
		);
		foreach ( $book->extra_thema() as $code ) {
			$this->group(
				'Subject',
				function () use ( $code ): void {
					$this->element( 'SubjectSchemeIdentifier', OBM_Codes::thema_scheme( $code ) );
					$this->element( 'SubjectCode', $code );
				}
			);
		}
		if ( '' !== $book->get( 'keywords' ) ) {
			$this->group(
				'Subject',
				function () use ( $book ): void {
					$this->element( 'SubjectSchemeIdentifier', '20' );
					$this->element( 'SubjectHeadingText', implode( '; ', array_filter( array_map( 'trim', (array) preg_split( '/[;,]/', $book->get( 'keywords' ) ) ) ) ) );
				}
			);
		}
		if ( '' !== $book->get( 'trade_group' ) ) {
			$this->group(
				'Subject',
				function () use ( $book ): void {
					$this->element( 'SubjectSchemeIdentifier', '24' );
					$this->element( 'SubjectSchemeName', 'BookStoreClassification' );
					$this->element( 'SubjectCode', $book->get( 'trade_group' ) );
				}
			);
		}
	}

	/**
	 * Write description and cover.
	 *
	 * @param OBM_Book $book Edition.
	 * @return void
	 */
	private function collateral_detail( OBM_Book $book ): void {
		$this->group(
			'TextContent',
			function () use ( $book ): void {
				$this->element( 'TextType', '03' );
				$this->element( 'ContentAudience', '00' );
				$this->xml->startElement( 'Text' );
				$this->xml->writeCdata( str_replace( ']]>', ']]&gt;', $this->clean( $book->description() ) ) );
				$this->xml->endElement();
			}
		);

		$cover = $book->cover_id();
		$url   = $cover ? wp_get_attachment_url( $cover ) : false;
		if ( ! $url ) {
			return;
		}
		$this->group(
			'SupportingResource',
			function () use ( $cover, $url ): void {
				$this->element( 'ResourceContentType', '01' );
				$this->element( 'ContentAudience', '00' );
				$this->element( 'ResourceMode', '03' );
				$this->group(
					'ResourceVersion',
					function () use ( $cover, $url ): void {
						$this->element( 'ResourceForm', '02' );
						$this->element( 'ResourceLink', $url );
						$this->group(
							'ContentDate',
							function () use ( $cover ): void {
								$this->element( 'ContentDateRole', '17' );
								$this->date( '14', (string) get_post_modified_time( 'Ymd\THis', false, $cover ) );
							}
						);
					}
				);
			}
		);
	}

	/**
	 * Write imprint, publisher and publication date.
	 *
	 * @param OBM_Book $book Edition.
	 * @return void
	 */
	private function publishing_detail( OBM_Book $book ): void {
		$this->group( 'Imprint', fn() => $this->element( 'ImprintName', OBM_Settings::get( 'imprint' ) ) );
		$this->group(
			'Publisher',
			function (): void {
				$this->element( 'PublishingRole', '01' );
				$this->identifier( 'PublisherIdentifier', 'PublisherIDType', '01', OBM_Settings::get( 'dbk_customer' ), self::DBK_SCHEME );
				$this->element( 'PublisherName', OBM_Settings::get( 'publisher' ) );
			}
		);
		$this->group(
			'PublishingDate',
			function () use ( $book ): void {
				$this->element( 'PublishingDateRole', '01' );
				$this->date( '00', $book->publication_date() );
			}
		);
		$this->element( 'LatestReprintNumber', $book->get( 'reprint' ) ? $book->get( 'reprint' ) : '1' );
	}

	/**
	 * Write status, supplier, returns and price.
	 *
	 * @param OBM_Book $book Edition.
	 * @return void
	 */
	private function product_supply( OBM_Book $book ): void {
		list( $status, $availability ) = explode( ':', $book->lifecycle() );

		$this->group( 'MarketPublishingDetail', fn() => $this->element( 'MarketPublishingStatus', $status ) );
		$this->group(
			'SupplyDetail',
			function () use ( $book, $availability ): void {
				$this->group(
					'Supplier',
					function (): void {
						$this->element( 'SupplierRole', '06' );
						$this->element( 'SupplierName', OBM_Settings::get( 'supplier' ) );
					}
				);
				$this->group(
					'ReturnsConditions',
					function (): void {
						$this->element( 'ReturnsCodeType', '04' );
						$this->element( 'ReturnsCode', OBM_Settings::get( 'returns' ) );
					}
				);
				$this->element( 'ProductAvailability', $availability );
				$this->group(
					'Price',
					function () use ( $book ): void {
						$discount = $book->get( 'discount_code' ) ? $book->get( 'discount_code' ) : OBM_Settings::get( 'discount_code' );
						$this->element( 'PriceType', '01' );
						$this->group(
							'DiscountCoded',
							function () use ( $discount ): void {
								$this->element( 'DiscountCodeType', '02' );
								$this->element( 'DiscountCode', strtoupper( $discount ) );
							}
						);
						$this->element( 'PriceAmount', $book->price_excluding_vat() );
						$this->element( 'CurrencyCode', 'DKK' );
					}
				);
			}
		);
	}

	/**
	 * Write a title.
	 *
	 * @param string $type     Title type.
	 * @param string $level    Title element level.
	 * @param string $title    Title.
	 * @param string $subtitle Subtitle.
	 * @return void
	 */
	private function title( string $type, string $level, string $title, string $subtitle = '' ): void {
		$this->group(
			'TitleDetail',
			function () use ( $type, $level, $title, $subtitle ): void {
				$this->element( 'TitleType', $type );
				$this->group(
					'TitleElement',
					function () use ( $level, $title, $subtitle ): void {
						$this->element( 'TitleElementLevel', $level );
						$this->element( 'TitleText', $title );
						$this->element( 'Subtitle', $subtitle );
					}
				);
			}
		);
	}

	/**
	 * Write a language.
	 *
	 * @param string $role Language role.
	 * @param string $code Language code.
	 * @return void
	 */
	private function language( string $role, string $code ): void {
		$this->group(
			'Language',
			function () use ( $role, $code ): void {
				$this->element( 'LanguageRole', $role );
				$this->element( 'LanguageCode', $code );
			}
		);
	}

	/**
	 * Write an identifier composite.
	 *
	 * @param string $name     Composite name.
	 * @param string $type_tag Name of the type element.
	 * @param string $type     Type code.
	 * @param string $value    Identifier.
	 * @param string $scheme   Name of a proprietary scheme.
	 * @return void
	 */
	private function identifier( string $name, string $type_tag, string $type, string $value, string $scheme = '' ): void {
		$this->group(
			$name,
			function () use ( $type_tag, $type, $value, $scheme ): void {
				$this->element( $type_tag, $type );
				$this->element( 'IDTypeName', $scheme );
				$this->element( 'IDValue', $value );
			}
		);
	}

	/**
	 * Write a date.
	 *
	 * @param string $format ONIX date format.
	 * @param string $value  Date.
	 * @return void
	 */
	private function date( string $format, string $value ): void {
		$this->xml->startElement( 'Date' );
		$this->xml->writeAttribute( 'dateformat', $format );
		$this->xml->text( $value );
		$this->xml->endElement();
	}

	/**
	 * Write a composite.
	 *
	 * @param string   $name    Element name.
	 * @param callable $content Writes the children.
	 * @return void
	 */
	private function group( string $name, callable $content ): void {
		$this->xml->startElement( $name );
		$content();
		$this->xml->endElement();
	}

	/**
	 * Write a text element. Empty elements are invalid in ONIX and are left out.
	 *
	 * @param string $name  Element name.
	 * @param string $value Text.
	 * @return void
	 */
	private function element( string $name, string $value ): void {
		$value = trim( $this->clean( $value ) );
		if ( '' !== $value ) {
			$this->xml->writeElement( $name, $value );
		}
	}

	/**
	 * Remove characters that are not allowed in XML, often left by copying from Word or PDF.
	 *
	 * @param string $value Text.
	 * @return string
	 */
	private function clean( string $value ): string {
		return (string) preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value );
	}
}
