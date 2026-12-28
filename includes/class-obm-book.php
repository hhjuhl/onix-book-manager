<?php
/**
 * One sellable book edition.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads bibliographic data from a single-format book or one format of a multi-format book.
 *
 * Fields missing on a format are inherited from the book.
 *
 * @since 0.2.0
 */
class OBM_Book {

	/**
	 * Danish VAT rate, used only when WooCommerce does not calculate taxes.
	 */
	private const VAT = 0.25;

	/**
	 * The book product that holds shared data.
	 *
	 * @var WC_Product
	 */
	private WC_Product $parent;

	/**
	 * Constructor.
	 *
	 * @since 0.2.0
	 *
	 * @param WC_Product      $product Single-format book or variation.
	 * @param WC_Product|null $book    Book that a variation belongs to.
	 */
	public function __construct( private WC_Product $product, ?WC_Product $book = null ) {
		$this->parent = $book ?? $product;
	}

	/**
	 * Get every edition of a product. Returns an empty list for products that are not books.
	 *
	 * @since 0.2.0
	 *
	 * @param WC_Product|false|null $product Book or variation of a book.
	 * @return OBM_Book[]
	 */
	public static function editions( $product ): array {
		if ( $product instanceof WC_Product_Book ) {
			return array( new self( $product ) );
		}
		if ( $product instanceof WC_Product_Variation ) {
			$parent = wc_get_product( $product->get_parent_id() );
			return $parent instanceof WC_Product_Book_Variable ? array( new self( $product, $parent ) ) : array();
		}
		$editions = array();
		if ( $product instanceof WC_Product_Book_Variable ) {
			foreach ( $product->get_children() as $id ) {
				$variation = wc_get_product( $id );
				if ( $variation ) {
					$editions[] = new self( $variation, $product );
				}
			}
		}
		return $editions;
	}

	/**
	 * Get a stored field, inherited from the book when the format has none.
	 *
	 * @since 0.2.0
	 *
	 * @param string $key Field key without the "_obm_" prefix.
	 * @return string
	 */
	public function get( string $key ): string {
		$value = trim( (string) $this->product->get_meta( '_obm_' . $key ) );
		return '' !== $value ? $value : trim( (string) $this->parent->get_meta( '_obm_' . $key ) );
	}

	/**
	 * Product or variation of the edition.
	 *
	 * @since 0.4.0
	 *
	 * @return WC_Product
	 */
	public function product(): WC_Product {
		return $this->product;
	}

	/**
	 * Product ID of the edition.
	 *
	 * @since 0.2.0
	 *
	 * @return int
	 */
	public function id(): int {
		return $this->product->get_id();
	}

	/**
	 * Product ID to open in the editor.
	 *
	 * @since 0.2.0
	 *
	 * @return int
	 */
	public function edit_id(): int {
		return $this->parent->get_id();
	}

	/**
	 * Label of the shop status, such as "Draft", or an empty string when the book is published.
	 *
	 * @since 0.3.1
	 *
	 * @return string
	 */
	public function unpublished_label(): string {
		$status = $this->parent->get_status( 'edit' );
		$object = 'publish' === $status ? null : get_post_status_object( $status );
		if ( $object ) {
			return (string) $object->label;
		}
		return $this->is_enabled() ? '' : __( 'Format is disabled', 'onix-book-manager' );
	}

	/**
	 * Whether the format is enabled. A book with one format always is.
	 *
	 * @since 0.3.2
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		return $this->product === $this->parent || 'publish' === $this->product->get_status( 'edit' );
	}

	/**
	 * Title.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public function title(): string {
		// The shop name may carry words that do not belong to the title, such as "(single copy)".
		$title = $this->parent->get_meta( '_obm_title' );
		return $this->plain( $title ? $title : $this->parent->get_name( 'edit' ) );
	}

	/**
	 * ISBN-13 or EAN-13 without hyphens.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public function identifier(): string {
		return OBM_Identifier::normalize( (string) $this->product->get_global_unique_id( 'edit' ) );
	}

	/**
	 * ONIX form key, see OBM_Codes::forms(). Formats take it from their "Format" term.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public function form(): string {
		if ( $this->product === $this->parent ) {
			return $this->get( 'form' );
		}
		$slug = $this->product->get_attributes()['pa_format'] ?? '';
		$term = $slug ? get_term_by( 'slug', $slug, 'pa_format' ) : false;
		return $term ? (string) get_term_meta( $term->term_id, 'obm_form', true ) : '';
	}

	/**
	 * Name of the format.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public function format_name(): string {
		if ( $this->product !== $this->parent ) {
			return $this->plain( $this->product->get_attribute( 'pa_format' ) );
		}
		return OBM_Codes::forms()[ $this->form() ] ?? '';
	}

	/**
	 * Contributors in order.
	 *
	 * @since 0.2.0
	 *
	 * @return array<int,array{role:string,first:string,last:string}>
	 */
	public function contributors(): array {
		$contributors = $this->parent->get_meta( '_obm_contributors' );
		return is_array( $contributors ) ? $contributors : array();
	}

	/**
	 * Remove a mark such as "(red.)" after a name.
	 *
	 * @since 0.6.1
	 *
	 * @param string $name Name as it is written in the shop.
	 * @return string
	 */
	public static function without_editor_mark( string $name ): string {
		$name = html_entity_decode( $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( (string) preg_replace( '/(?:\s*[(\[]\s*(?:red|redaktør|eds?)\.?\s*[)\]]|,\s*red\.?)\s*$/iu', '', $name ) );
	}

	/**
	 * Address of the person's page, which lists their books in the shop.
	 *
	 * @since 0.6.1
	 *
	 * @param array{role:string,first:string,last:string} $contributor Contributor.
	 * @return string An empty string when the person has no page.
	 */
	public function contributor_url( array $contributor ): string {
		if ( ! is_taxonomy_viewable( 'pa_forfatter' ) ) {
			return '';
		}
		$name = trim( $contributor['first'] . ' ' . $contributor['last'] );
		$term = get_term_by( 'name', $name, 'pa_forfatter' );
		foreach ( wc_get_product_terms( $this->parent->get_id(), 'pa_forfatter' ) as $own ) {
			if ( self::without_editor_mark( $own->name ) === $name ) {
				$term = $own;
				break;
			}
		}
		// A page without books is empty.
		$url = $term instanceof WP_Term && $term->count ? get_term_link( $term ) : '';
		return is_string( $url ) ? $url : '';
	}

	/**
	 * Additional Thema codes.
	 *
	 * @since 0.2.0
	 *
	 * @return string[]
	 */
	public function extra_thema(): array {
		return array_values( array_filter( (array) preg_split( '/[\s,;]+/', strtoupper( $this->get( 'thema_extra' ) ) ) ) );
	}

	/**
	 * Keywords. DBK wants each of them on its own.
	 *
	 * @since 0.3.2
	 *
	 * @return string[]
	 */
	public function keywords(): array {
		$keywords = array_map( 'trim', explode( ',', str_replace( ';', ',', $this->get( 'keywords' ) ) ) );
		return array_values( array_unique( array_diff( $keywords, array( '' ) ) ) );
	}

	/**
	 * Articles or chapters. Each line holds a title and, after a vertical bar or a tab, the authors.
	 *
	 * @since 0.5.0
	 *
	 * @return array<int,array{title:string,authors:string}>
	 */
	public function contents(): array {
		$contents = array();
		foreach ( explode( "\n", (string) $this->parent->get_meta( '_obm_contents' ) ) as $line ) {
			$parts = explode( '|', str_replace( "\t", '|', trim( $line ) ), 2 );
			$title = trim( $parts[0] );
			if ( '' !== $title ) {
				$contents[] = array(
					'title'   => $title,
					'authors' => trim( $parts[1] ?? '', ' |' ),
				);
			}
		}
		return $contents;
	}

	/**
	 * Quotes from reviews.
	 *
	 * @since 0.5.0
	 *
	 * @return array<int,array{text:string,source:string,url:string}>
	 */
	public function quotes(): array {
		$quotes = $this->parent->get_meta( '_obm_quotes' );
		return is_array( $quotes ) ? $quotes : array();
	}

	/**
	 * Publication date as YYYYMMDD, or an empty string.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public function publication_date(): string {
		return str_replace( '-', '', $this->get( 'publication_date' ) );
	}

	/**
	 * Life cycle key, see OBM_Codes::lifecycles(). Follows the publication date unless set.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public function lifecycle(): string {
		$lifecycle = $this->get( 'lifecycle' );
		if ( '' !== $lifecycle ) {
			return $lifecycle;
		}
		return $this->publication_date() > current_time( 'Ymd' ) ? '02:10' : '04:20';
	}

	/**
	 * Description as simple HTML that ONIX allows.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public function description(): string {
		$text = $this->parent->get_description( 'edit' );
		if ( '' === trim( $text ) ) {
			$text = $this->parent->get_short_description( 'edit' );
		}
		$text = strip_shortcodes( (string) preg_replace( '/<!--.*?-->/s', '', $text ) );
		$tags = array_fill_keys( array( 'p', 'br', 'em', 'strong', 'i', 'b', 'ul', 'ol', 'li' ), array() );
		return trim( wp_kses( wpautop( $text ), $tags ) );
	}

	/**
	 * Attachment ID of the cover.
	 *
	 * @since 0.2.0
	 *
	 * @return int
	 */
	public function cover_id(): int {
		$cover = (int) $this->product->get_image_id( 'edit' );
		return $cover ? $cover : (int) $this->parent->get_image_id( 'edit' );
	}

	/**
	 * When the edition was last sent to Bogportalen.
	 *
	 * @since 0.3.0
	 *
	 * @return array{time:int,hash:string}|null
	 */
	public function sent(): ?array {
		$sent = $this->product->get_meta( self::sent_key() );
		return is_array( $sent ) && isset( $sent['time'], $sent['hash'] ) ? $sent : null;
	}

	/**
	 * Meta key of the last delivery. Deliveries to a test site do not count as sent to Bogportalen.
	 *
	 * @return string
	 */
	private static function sent_key(): string {
		return OBM_Bogportalen_Api::is_test() ? '_obm_sent_test' : '_obm_sent';
	}

	/**
	 * Remember that the edition was sent.
	 *
	 * @since 0.3.0
	 *
	 * @param string $hash Fingerprint of the data that was sent.
	 * @return void
	 */
	public function mark_sent( string $hash ): void {
		$this->product->update_meta_data(
			self::sent_key(),
			array(
				'time' => time(),
				'hash' => $hash,
			)
		);
		$this->product->save_meta_data();
	}

	/**
	 * Physical measures as ONIX type => value, in millimetres and grams.
	 *
	 * Shops enter books both lying flat (length first) and standing (thickness first). The width is in the
	 * middle either way, so the smaller of the outer two is the thickness.
	 *
	 * @since 0.2.0
	 *
	 * @return array<string,int>
	 */
	public function measures(): array {
		$outer = array(
			(float) wc_get_dimension( (float) $this->product->get_length(), 'mm' ),
			(float) wc_get_dimension( (float) $this->product->get_height(), 'mm' ),
		);

		$measures = array(
			'01' => max( $outer ),
			'02' => (float) wc_get_dimension( (float) $this->product->get_width(), 'mm' ),
			'03' => min( $outer ),
			'08' => (float) wc_get_weight( (float) $this->product->get_weight(), 'g' ),
		);
		return array_filter( array_map( static fn( float $value ): int => (int) round( $value ), $measures ) );
	}

	/**
	 * Whether the measures could belong to a book. Catches centimetres typed as millimetres.
	 *
	 * @since 0.2.0
	 *
	 * @return bool
	 */
	public function has_plausible_measures(): bool {
		$measures = $this->measures();
		foreach ( array( '01', '02' ) as $side ) {
			if ( isset( $measures[ $side ] ) && ( $measures[ $side ] < 50 || $measures[ $side ] > 1000 ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether the price without VAT can be worked out.
	 *
	 * @since 0.2.0
	 *
	 * @return bool
	 */
	public function has_known_vat(): bool {
		if ( ! wc_tax_enabled() ) {
			return '' !== OBM_Settings::get( 'untaxed_price' );
		}
		// Without a rate WooCommerce would silently report the price including VAT as the price without it.
		return ! $this->product->is_taxable()
			|| ! wc_prices_include_tax()
			|| array() !== WC_Tax::get_base_tax_rates( $this->product->get_tax_class() );
	}

	/**
	 * Recommended retail price without VAT, or an empty string. Sale prices are ignored.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public function price_excluding_vat(): string {
		$price = $this->product->get_regular_price( 'edit' );
		if ( '' === $price || (float) $price <= 0 || ! $this->has_known_vat() ) {
			return '';
		}
		if ( wc_tax_enabled() ) {
			$net = (float) wc_get_price_excluding_tax( $this->product, array( 'price' => $price ) );
		} else {
			$net = 'incl' === OBM_Settings::get( 'untaxed_price' ) ? (float) $price / ( 1 + self::VAT ) : (float) $price;
		}
		return number_format( $net, 2, '.', '' );
	}

	/**
	 * Strip markup and decode entities.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function plain( string $text ): string {
		return trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}
}
