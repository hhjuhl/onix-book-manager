<?php
/**
 * Book fields in the product editor.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders and saves the "Book data" tab and the fields on each format.
 *
 * @since 0.2.0
 */
class OBM_Product_Editor {

	/**
	 * Product types that are books.
	 */
	private const BOOK_TYPES = array( OBM_Product_Types::SINGLE, OBM_Product_Types::VARIABLE );

	/**
	 * Fields that a format can override.
	 */
	private const FORMAT_FIELDS = array( 'pages', 'publication_date', 'reprint', 'lifecycle' );

	/**
	 * Register hooks.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'render_panel' ) );
		add_action( 'woocommerce_variation_options_dimensions', array( __CLASS__, 'render_variation' ), 10, 3 );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_admin_process_variation_object', array( __CLASS__, 'save_variation' ), 10, 2 );
		add_action( 'woocommerce_product_type_changed', array( __CLASS__, 'remember_type_change' ), 10, 3 );
		add_action( 'post_submitbox_misc_actions', array( __CLASS__, 'render_status' ) );
	}

	/**
	 * Load the script and styles on the product screen.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->id ) {
			return;
		}
		wp_enqueue_style( 'obm-admin', OBM_URL . 'assets/css/obm-admin.css', array(), OBM_VERSION );
		wp_enqueue_script( 'obm-product-editor', OBM_URL . 'assets/js/obm-product-editor.js', array( 'jquery', 'wc-admin-product-meta-boxes' ), OBM_VERSION, true );
		wp_localize_script( 'obm-product-editor', 'obmProductEditor', array( 'isbn' => __( 'ISBN-13', 'onix-book-manager' ) ) );
	}

	/**
	 * Fields of the book, grouped by heading.
	 *
	 * @return array<string,array<string,array>>
	 */
	private static function fields(): array {
		$choose  = array( '' => __( 'Choose…', 'onix-book-manager' ) );
		$inherit = array( '' => __( 'Same as the settings', 'onix-book-manager' ) );
		return array(
			__( 'Title', 'onix-book-manager' )    => array(
				'title'    => array(
					'label'       => __( 'Title for bookshops', 'onix-book-manager' ),
					'description' => __( 'Only needed when the product name differs from the title of the book.', 'onix-book-manager' ),
				),
				'subtitle' => array( 'label' => __( 'Subtitle', 'onix-book-manager' ) ),
			),
			__( 'Edition', 'onix-book-manager' )  => array(
				'form'              => array(
					'label'         => __( 'Format', 'onix-book-manager' ),
					'options'       => $choose + OBM_Codes::forms(),
					'wrapper_class' => 'show_if_book',
				),
				'pages'             => array(
					'label' => __( 'Number of pages', 'onix-book-manager' ),
					'type'  => 'number',
				),
				'publication_date'  => array(
					'label' => __( 'Publication date', 'onix-book-manager' ),
					'type'  => 'date',
				),
				'edition'           => array(
					'label'       => __( 'Edition number', 'onix-book-manager' ),
					'type'        => 'number',
					'placeholder' => '1',
				),
				'reprint'           => array(
					'label'       => __( 'Print run number', 'onix-book-manager' ),
					'type'        => 'number',
					'placeholder' => '1',
				),
				'language'          => array(
					'label'   => __( 'Language', 'onix-book-manager' ),
					'options' => OBM_Codes::languages(),
				),
				'original_language' => array(
					'label'   => __( 'Translated from', 'onix-book-manager' ),
					'options' => array( '' => __( 'Not a translation', 'onix-book-manager' ) ) + OBM_Codes::languages(),
				),
			),
			__( 'Series or yearbook', 'onix-book-manager' ) => array(
				'series_title'  => array( 'label' => __( 'Series title', 'onix-book-manager' ) ),
				'series_number' => array( 'label' => __( 'Number in the series', 'onix-book-manager' ) ),
				'series_issn'   => array(
					'label'       => __( 'ISSN', 'onix-book-manager' ),
					'placeholder' => '1234-5678',
				),
			),
			__( 'Subjects', 'onix-book-manager' ) => array(
				'thema_main'  => array(
					'label'       => __( 'Main Thema code', 'onix-book-manager' ),
					'description' => '<a href="https://ns.editeur.org/thema/da" target="_blank" rel="noopener">' . __( 'Find Thema codes', 'onix-book-manager' ) . '</a>',
				),
				'thema_extra' => array(
					'label'       => __( 'More Thema codes', 'onix-book-manager' ),
					'description' => __( 'Separate codes with commas.', 'onix-book-manager' ),
				),
				'keywords'    => array(
					'label'       => __( 'Keywords', 'onix-book-manager' ),
					'description' => __( 'Separate keywords with commas.', 'onix-book-manager' ),
				),
				'trade_group' => array( 'label' => __( 'Trade group (varegruppe)', 'onix-book-manager' ) ),
			),
			__( 'Sales', 'onix-book-manager' )    => array(
				'lifecycle'     => array(
					'label'   => __( 'Status', 'onix-book-manager' ),
					'options' => array( '' => __( 'Automatic, from the publication date', 'onix-book-manager' ) ) + OBM_Codes::lifecycles(),
				),
				'discount_code' => array(
					'label'       => __( 'Discount code', 'onix-book-manager' ),
					'placeholder' => OBM_Settings::get( 'discount_code' ) ? OBM_Settings::get( 'discount_code' ) : $inherit[''],
				),
			),
		);
	}

	/**
	 * Add the tab.
	 *
	 * @since 0.2.0
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function add_tab( $tabs ) {
		$tabs['obm_book'] = array(
			'label'    => __( 'Book data', 'onix-book-manager' ),
			'target'   => 'obm_book_data',
			'class'    => array( 'show_if_book', 'show_if_book_variable' ),
			'priority' => 11,
		);
		return $tabs;
	}

	/**
	 * Render the tab.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function render_panel(): void {
		global $product_object;
		echo '<div id="obm_book_data" class="panel woocommerce_options_panel hidden">';
		$first = true;
		foreach ( self::fields() as $heading => $fields ) {
			echo '<div class="options_group"><h4 class="obm-heading">' . esc_html( $heading ) . '</h4>';
			foreach ( $fields as $key => $field ) {
				self::render_field( $field, 'obm_' . $key, 'obm[' . $key . ']', (string) $product_object->get_meta( '_obm_' . $key ) );
			}
			echo '</div>';
			if ( $first ) {
				self::render_contributors( $product_object );
				$first = false;
			}
		}
		/**
		 * Fires after the fields in the "Book data" tab.
		 *
		 * @since 0.5.0
		 *
		 * @param WC_Product $product Product.
		 */
		do_action( 'obm_after_book_fields', $product_object );
		echo '</div>';
	}

	/**
	 * Render a field with WooCommerce's own components.
	 *
	 * @param array  $field Field definition.
	 * @param string $id    Element ID.
	 * @param string $name  Input name.
	 * @param string $value Current value.
	 * @return void
	 */
	private static function render_field( array $field, string $id, string $name, string $value ): void {
		$field['id']    = $id;
		$field['name']  = $name;
		$field['value'] = $value;
		if ( 'number' === ( $field['type'] ?? '' ) ) {
			$field['custom_attributes'] = array(
				'min'  => '1',
				'step' => '1',
			);
		}
		if ( isset( $field['options'] ) ) {
			woocommerce_wp_select( $field );
		} else {
			woocommerce_wp_text_input( $field );
		}
	}

	/**
	 * Render the contributor rows.
	 *
	 * @param WC_Product $product Product.
	 * @return void
	 */
	private static function render_contributors( WC_Product $product ): void {
		$contributors = $product->get_meta( '_obm_contributors' );
		$contributors = is_array( $contributors ) ? $contributors : array();
		echo '<div class="options_group obm-repeater"><h4 class="obm-heading">' . esc_html__( 'Authors and editors', 'onix-book-manager' ) . '</h4><div class="obm-rows">';
		foreach ( $contributors ? $contributors : array( array() ) as $contributor ) {
			self::render_contributor( $contributor );
		}
		echo '</div><template>';
		self::render_contributor( array() );
		echo '</template><p class="form-field"><button type="button" class="button obm-add-row">' . esc_html__( 'Add person', 'onix-book-manager' ) . '</button></p></div>';
	}

	/**
	 * Render one contributor row.
	 *
	 * @param array $contributor Contributor.
	 * @return void
	 */
	private static function render_contributor( array $contributor ): void {
		$first = __( 'First name', 'onix-book-manager' );
		$last  = __( 'Last name or organisation', 'onix-book-manager' );
		?>
		<div class="obm-row obm-contributor">
			<select name="obm_contributors[role][]" aria-label="<?php esc_attr_e( 'Role', 'onix-book-manager' ); ?>">
				<?php foreach ( OBM_Codes::roles() as $role => $label ) : ?>
					<option value="<?php echo esc_attr( $role ); ?>" <?php selected( $contributor['role'] ?? 'A01', $role ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="text" name="obm_contributors[first][]" value="<?php echo esc_attr( $contributor['first'] ?? '' ); ?>" placeholder="<?php echo esc_attr( $first ); ?>" aria-label="<?php echo esc_attr( $first ); ?>">
			<input type="text" name="obm_contributors[last][]" value="<?php echo esc_attr( $contributor['last'] ?? '' ); ?>" placeholder="<?php echo esc_attr( $last ); ?>" aria-label="<?php echo esc_attr( $last ); ?>">
			<button type="button" class="button-link button-link-delete obm-remove-row"><?php esc_html_e( 'Remove', 'onix-book-manager' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Render the fields of a format.
	 *
	 * @since 0.2.0
	 *
	 * @param int     $loop           Row number.
	 * @param array   $variation_data Variation data.
	 * @param WP_Post $variation      Variation post.
	 * @return void
	 */
	public static function render_variation( $loop, $variation_data, $variation ): void {
		if ( OBM_Product_Types::VARIABLE !== WC_Product_Factory::get_product_type( $variation->post_parent ) ) {
			return;
		}
		$product = wc_get_product( $variation->ID );
		if ( ! $product ) {
			return;
		}
		$fields  = array_merge( ...array_values( self::fields() ) );
		$inherit = __( 'Same as the book', 'onix-book-manager' );
		echo '<div class="obm-variation">';
		foreach ( self::FORMAT_FIELDS as $index => $key ) {
			$field                  = $fields[ $key ];
			$field['placeholder']   = $inherit;
			$field['wrapper_class'] = 'form-row ' . ( $index % 2 ? 'form-row-last' : 'form-row-first' );
			if ( isset( $field['options'] ) ) {
				$field['options'][''] = $inherit;
			}
			self::render_field( $field, 'obm_variation_' . $key . '_' . $loop, 'obm_variation[' . $loop . '][' . $key . ']', (string) $product->get_meta( '_obm_' . $key ) );
		}
		echo '</div>';
	}

	/**
	 * "Save attributes" stores the new product type before the book itself is saved. Remember to reuse the data then.
	 *
	 * @since 0.3.2
	 *
	 * @param WC_Product $product Product.
	 * @param string     $from    Previous type.
	 * @param string     $to      New type.
	 * @return void
	 */
	public static function remember_type_change( $product, $from, $to ): void {
		if ( wp_doing_ajax() && in_array( $to, self::BOOK_TYPES, true ) && ! in_array( $from, self::BOOK_TYPES, true ) ) {
			update_post_meta( $product->get_id(), '_obm_prefill', '1' );
		}
	}

	/**
	 * Save the book. WooCommerce has verified the nonce and capability.
	 *
	 * @since 0.2.0
	 *
	 * @param WC_Product $product Product about to be saved.
	 * @return void
	 */
	public static function save_product( $product ): void {
		if ( ! OBM_Product_Types::is_book( $product ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in WC_Admin_Meta_Boxes::save_meta_boxes().
		$posted = isset( $_POST['obm'] ) ? wc_clean( wp_unslash( $_POST['obm'] ) ) : array();
		$people = isset( $_POST['obm_contributors'] ) ? wc_clean( wp_unslash( $_POST['obm_contributors'] ) ) : array();
		// phpcs:enable
		self::save_fields( $product, (array) $posted, array_merge( ...array_values( self::fields() ) ) );

		$contributors = array();
		foreach ( (array) ( $people['last'] ?? array() ) as $index => $last ) {
			$first = (string) ( $people['first'][ $index ] ?? '' );
			$role  = (string) ( $people['role'][ $index ] ?? '' );
			if ( '' === $last ) {
				// A single name still needs to be the key name.
				list( $first, $last ) = array( '', $first );
			}
			if ( '' !== $last && isset( OBM_Codes::roles()[ $role ] ) ) {
				$contributors[] = compact( 'role', 'first', 'last' );
			}
		}
		$previous = $product->get_meta( '_obm_contributors' );
		$product->update_meta_data( '_obm_contributors', $contributors );

		// Choosing a book type for an existing product reuses its data, like the bulk action does.
		if ( ! in_array( WC_Product_Factory::get_product_type( $product->get_id() ), self::BOOK_TYPES, true ) || $product->get_meta( '_obm_prefill' ) ) {
			$product->delete_meta_data( '_obm_prefill' );
			OBM_Converter::prefill( $product );
			OBM_Converter::prefill_formats( $product );
		}
		self::sync_authors( $product, is_array( $previous ) ? $previous : array() );

		if ( $product instanceof WC_Product_Book ) {
			self::sync_identifiers( $product );
		}
	}

	/**
	 * Save a format. WooCommerce has verified the nonce and capability.
	 *
	 * @since 0.2.0
	 *
	 * @param WC_Product_Variation $variation Variation about to be saved.
	 * @param int                  $loop      Row number.
	 * @return void
	 */
	public static function save_variation( $variation, $loop ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce before the hook.
		$posted = isset( $_POST['obm_variation'][ $loop ] ) ? wc_clean( wp_unslash( $_POST['obm_variation'][ $loop ] ) ) : null;
		if ( is_array( $posted ) ) {
			$fields = array_merge( ...array_values( self::fields() ) );
			self::save_fields( $variation, $posted, array_intersect_key( $fields, array_flip( self::FORMAT_FIELDS ) ) );
		}
		if ( OBM_Product_Types::VARIABLE === WC_Product_Factory::get_product_type( $variation->get_parent_id() ) ) {
			self::sync_identifiers( $variation );
		}
	}

	/**
	 * Validate and store posted fields.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $posted  Cleaned input.
	 * @param array      $fields  Allowed fields.
	 * @return void
	 */
	private static function save_fields( WC_Product $product, array $posted, array $fields ): void {
		foreach ( $fields as $key => $field ) {
			if ( ! isset( $posted[ $key ] ) || ! is_string( $posted[ $key ] ) ) {
				continue;
			}
			$value = trim( $posted[ $key ] );
			if ( isset( $field['options'] ) && ! isset( $field['options'][ $value ] ) ) {
				$value = '';
			} elseif ( 'number' === ( $field['type'] ?? '' ) ) {
				$value = absint( $value ) ? (string) absint( $value ) : '';
			} elseif ( 'date' === ( $field['type'] ?? '' ) ) {
				$value = OBM_Converter::parse_date( $value );
			} elseif ( str_starts_with( $key, 'thema' ) || 'discount_code' === $key ) {
				$value = strtoupper( $value );
			}
			$product->update_meta_data( '_obm_' . $key, $value );
		}
	}

	/**
	 * Store the ISBN without hyphens, and let the SKU follow it unless the SKU is the shop's own.
	 *
	 * @param WC_Product $product Book or format.
	 * @return void
	 */
	private static function sync_identifiers( WC_Product $product ): void {
		// get_data() holds the values from before this save.
		$saved = (string) $product->get_data()['global_unique_id'];
		$old   = OBM_Identifier::normalize( $saved );
		if ( '' === $old ) {
			OBM_Converter::isbn_from_sku( $product );
		}
		$isbn = OBM_Identifier::normalize( (string) $product->get_global_unique_id( 'edit' ) );
		$sku  = (string) $product->get_sku( 'edit' );
		try {
			if ( OBM_Identifier::is_ean13( $isbn ) && $isbn !== $product->get_global_unique_id( 'edit' ) ) {
				// WooCommerce only finds duplicates that are written the same way.
				$product->set_global_unique_id( $isbn );
			}
			if ( '' === $sku || ( '' !== $old && OBM_Identifier::normalize( $sku ) === $old ) ) {
				$product->set_sku( $isbn );
			}
		} catch ( WC_Data_Exception $e ) {
			WC_Admin_Meta_Boxes::add_error( $e->getMessage() );
			if ( 'product_invalid_global_unique_id' === $e->getErrorCode() ) {
				$product->set_global_unique_id( $saved );
			}
		}
	}

	/**
	 * Mirror authors in the "Forfatter" attribute, so shoppers can browse by author.
	 *
	 * Editors stay when the book already is on their page. They are not added, because themes show the attribute as the
	 * author of the book.
	 *
	 * @param WC_Product $product  Book.
	 * @param array      $previous Contributors before this save.
	 * @return void
	 */
	private static function sync_authors( WC_Product $product, array $previous ): void {
		if ( ! taxonomy_exists( 'pa_forfatter' ) ) {
			return;
		}
		$attributes   = $product->get_attributes( 'edit' );
		$contributors = $product->get_meta( '_obm_contributors' );
		$own          = array();
		foreach ( isset( $attributes['pa_forfatter'] ) ? $attributes['pa_forfatter']->get_options() : array() as $id ) {
			$term = get_term( (int) $id, 'pa_forfatter' );
			if ( $term instanceof WP_Term ) {
				$own[ OBM_Book::without_editor_mark( $term->name ) ] = $term->term_id;
			}
		}
		if ( ! in_array( 'A01', array_column( array_merge( $previous, $contributors ), 'role' ), true ) ) {
			// Names typed directly on the attribute stay.
			return;
		}
		$ids = array();
		foreach ( $contributors as $contributor ) {
			$name = trim( $contributor['first'] . ' ' . $contributor['last'] );
			if ( isset( $own[ $name ] ) && in_array( $contributor['role'], array( 'A01', 'B11' ), true ) ) {
				$ids[] = $own[ $name ];
				continue;
			}
			if ( 'A01' !== $contributor['role'] ) {
				continue;
			}
			$term = term_exists( $name, 'pa_forfatter' );
			$term = $term ? $term : wp_insert_term( $name, 'pa_forfatter' );
			if ( ! is_wp_error( $term ) ) {
				$ids[] = (int) $term['term_id'];
			}
		}
		if ( ! $ids ) {
			// Names that came from the book data go.
			unset( $attributes['pa_forfatter'] );
			$product->set_attributes( $attributes );
			return;
		}
		// WooCommerce does not see changes to the object it already holds.
		$attribute = $attributes['pa_forfatter'] ?? null;
		$attribute = $attribute instanceof WC_Product_Attribute ? clone $attribute : new WC_Product_Attribute();
		if ( ! $attribute->get_id() ) {
			$attribute->set_id( wc_attribute_taxonomy_id_by_name( 'pa_forfatter' ) );
			$attribute->set_name( 'pa_forfatter' );
			$attribute->set_visible( true );
			$attribute->set_position( count( $attributes ) );
		}
		$attribute->set_options( array_values( array_unique( $ids ) ) );
		$attributes['pa_forfatter'] = $attribute;
		$product->set_attributes( $attributes );
	}

	/**
	 * Show in the publish box whether the book is ready for Bogportalen.
	 *
	 * @since 0.2.0
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_status( $post ): void {
		$editions = 'product' === $post->post_type ? OBM_Book::editions( wc_get_product( $post->ID ) ) : array();
		if ( ! $editions || 'auto-draft' === $post->post_status ) {
			return;
		}
		echo '<div class="misc-pub-section obm-status"><strong>' . esc_html__( 'Bogportalen', 'onix-book-manager' ) . '</strong>';
		foreach ( $editions as $edition ) {
			echo '<div>' . esc_html( $edition->format_name() ) . ' ';
			OBM_Export::render_result( $edition );
			echo '</div>';
		}
		echo '<a href="' . esc_url( OBM_Export::page_url() ) . '">' . esc_html__( 'Go to ONIX export', 'onix-book-manager' ) . '</a></div>';
	}
}
