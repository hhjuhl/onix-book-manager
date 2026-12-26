<?php
/**
 * First-time setup and format terms.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates the "Format" and "Forfatter" attributes and links formats to ONIX codes.
 *
 * @since 0.2.0
 */
class OBM_Setup {

	/**
	 * ONIX forms for common format names, keyed by lower-case letters only.
	 */
	private const KNOWN_FORMATS = array(
		'paperback' => 'BC',
		'softcover' => 'BC',
		'hæftet'    => 'BC',
		'hardback'  => 'BB',
		'hardcover' => 'BB',
		'indbundet' => 'BB',
		'spiralryg' => 'BE',
		'papbog'    => 'BH',
		'ebog'      => 'ED:E101',
		'ebook'     => 'ED:E101',
	);

	/**
	 * Register hooks.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'maybe_run' ) );
		add_action( 'pa_format_add_form_fields', array( __CLASS__, 'render_add_field' ) );
		add_action( 'pa_format_edit_form_fields', array( __CLASS__, 'render_edit_field' ) );
		add_action( 'created_pa_format', array( __CLASS__, 'save_field' ) );
		add_action( 'created_pa_format', array( __CLASS__, 'link_new_format' ), 20 );
		add_action( 'edited_pa_format', array( __CLASS__, 'save_field' ) );
	}

	/**
	 * Run setup once per plugin version.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function maybe_run(): void {
		if ( OBM_VERSION !== get_option( 'obm_version' ) && current_user_can( 'manage_woocommerce' ) ) {
			self::run();
			update_option( 'obm_version', OBM_VERSION );
		}
	}

	/**
	 * Create missing attributes, default formats and format links. Existing terms are kept.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function run(): void {
		self::create_attribute( 'Format', 'format', false );
		self::create_attribute( 'Forfatter', 'forfatter', true );

		$terms = get_terms(
			array(
				'taxonomy'   => 'pa_format',
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return;
		}
		if ( ! $terms ) {
			foreach ( array( 'Paperback', 'Hardback', 'E-bog' ) as $name ) {
				$term = wp_insert_term( $name, 'pa_format' );
				if ( ! is_wp_error( $term ) ) {
					$terms[] = get_term( $term['term_id'], 'pa_format' );
				}
			}
		}
		foreach ( $terms as $term ) {
			if ( $term instanceof WP_Term ) {
				self::link_known_format( $term );
			}
		}
	}

	/**
	 * Create a global attribute unless it exists.
	 *
	 * @param string $name     Name.
	 * @param string $slug     Slug.
	 * @param bool   $archives Whether shoppers can browse by the attribute.
	 * @return void
	 */
	private static function create_attribute( string $name, string $slug, bool $archives ): void {
		if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
			wc_create_attribute(
				array(
					'name'         => $name,
					'slug'         => $slug,
					'has_archives' => $archives,
				)
			);
		}
		// WooCommerce registers new attributes on the next request, but the terms are needed now.
		if ( ! taxonomy_exists( 'pa_' . $slug ) ) {
			register_taxonomy( 'pa_' . sanitize_key( $slug ), array( 'product' ) );
		}
	}

	/**
	 * Link a format to its ONIX form when the name is known and no form is chosen.
	 *
	 * @param WP_Term $term Format term.
	 * @return void
	 */
	private static function link_known_format( WP_Term $term ): void {
		$name = (string) preg_replace( '/[^\p{L}]/u', '', mb_strtolower( $term->name ) );
		if ( isset( self::KNOWN_FORMATS[ $name ] ) && ! get_term_meta( $term->term_id, 'obm_form', true ) ) {
			update_term_meta( $term->term_id, 'obm_form', self::KNOWN_FORMATS[ $name ] );
		}
	}

	/**
	 * Link a new format when the name is known, also when it is added from the product editor.
	 *
	 * @since 0.3.1
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	public static function link_new_format( $term_id ): void {
		$term = get_term( $term_id, 'pa_format' );
		if ( $term instanceof WP_Term ) {
			self::link_known_format( $term );
		}
	}

	/**
	 * Render the field when adding a format.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function render_add_field(): void {
		echo '<div class="form-field"><label for="obm_form">' . esc_html__( 'ONIX format', 'onix-book-manager' ) . '</label>';
		self::render_select( '' );
		echo '</div>';
	}

	/**
	 * Render the field when editing a format.
	 *
	 * @since 0.2.0
	 *
	 * @param WP_Term $term Format term.
	 * @return void
	 */
	public static function render_edit_field( $term ): void {
		echo '<tr class="form-field"><th scope="row"><label for="obm_form">' . esc_html__( 'ONIX format', 'onix-book-manager' ) . '</label></th><td>';
		self::render_select( (string) get_term_meta( $term->term_id, 'obm_form', true ) );
		echo '</td></tr>';
	}

	/**
	 * Render the dropdown and its nonce.
	 *
	 * @param string $selected Selected form.
	 * @return void
	 */
	private static function render_select( string $selected ): void {
		wp_nonce_field( 'obm_save_format', 'obm_format_nonce' );
		echo '<select name="obm_form" id="obm_form"><option value="">' . esc_html__( 'Choose…', 'onix-book-manager' ) . '</option>';
		foreach ( OBM_Codes::forms() as $form => $label ) {
			echo '<option value="' . esc_attr( $form ) . '"' . selected( $selected, $form, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'Used when books are exported to Bogportalen.', 'onix-book-manager' ) . '</p>';
	}

	/**
	 * Save the ONIX form of a format.
	 *
	 * @since 0.2.0
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	public static function save_field( $term_id ): void {
		$nonce = isset( $_POST['obm_format_nonce'] ) ? sanitize_key( $_POST['obm_format_nonce'] ) : '';
		if ( ! wp_verify_nonce( $nonce, 'obm_save_format' ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$form = isset( $_POST['obm_form'] ) ? sanitize_text_field( wp_unslash( $_POST['obm_form'] ) ) : '';
		update_term_meta( $term_id, 'obm_form', isset( OBM_Codes::forms()[ $form ] ) ? $form : '' );
	}
}
