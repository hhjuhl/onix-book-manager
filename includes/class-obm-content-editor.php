<?php
/**
 * Contents and press quotes in the product editor.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders and saves the table of contents and the press quotes of a book.
 *
 * @since 0.5.0
 */
class OBM_Content_Editor {

	/**
	 * Register hooks.
	 *
	 * @since 0.5.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'obm_after_book_fields', array( __CLASS__, 'render' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
		add_action( 'post_submitbox_misc_actions', array( __CLASS__, 'render_link' ), 11 );
	}

	/**
	 * Render the fields in the "Book data" tab.
	 *
	 * @since 0.5.0
	 *
	 * @param WC_Product $product Product.
	 * @return void
	 */
	public static function render( $product ): void {
		echo '<div class="options_group"><h4 class="obm-heading">' . esc_html__( 'Contents', 'onix-book-manager' ) . '</h4>';
		woocommerce_wp_textarea_input(
			array(
				'id'          => 'obm_contents',
				'label'       => __( 'Table of contents', 'onix-book-manager' ),
				'value'       => (string) $product->get_meta( '_obm_contents' ),
				'rows'        => 8,
				'style'       => 'height:auto',
				'placeholder' => __( 'Title of the article | Author', 'onix-book-manager' ),
				'description' => __( 'One article or chapter on each line. Write the author after a vertical bar.', 'onix-book-manager' ),
			)
		);
		echo '</div>';

		$quotes = $product->get_meta( '_obm_quotes' );
		echo '<div class="options_group obm-repeater"><h4 class="obm-heading">' . esc_html__( 'Press quotes', 'onix-book-manager' ) . '</h4><div class="obm-rows">';
		foreach ( is_array( $quotes ) && $quotes ? $quotes : array( array() ) as $quote ) {
			self::render_quote( $quote );
		}
		echo '</div><template>';
		self::render_quote( array() );
		echo '</template><p class="form-field"><button type="button" class="button obm-add-row">' . esc_html__( 'Add quote', 'onix-book-manager' ) . '</button></p></div>';
	}

	/**
	 * Render one quote.
	 *
	 * @param array $quote Quote.
	 * @return void
	 */
	private static function render_quote( array $quote ): void {
		$text   = __( 'Quote, without quotation marks', 'onix-book-manager' );
		$source = __( 'Reviewer and newspaper', 'onix-book-manager' );
		$url    = __( 'Link to the review', 'onix-book-manager' );
		?>
		<div class="obm-row obm-quote">
			<textarea name="obm_quotes[text][]" rows="2" placeholder="<?php echo esc_attr( $text ); ?>" aria-label="<?php echo esc_attr( $text ); ?>"><?php echo esc_textarea( $quote['text'] ?? '' ); ?></textarea>
			<input type="text" name="obm_quotes[source][]" value="<?php echo esc_attr( $quote['source'] ?? '' ); ?>" placeholder="<?php echo esc_attr( $source ); ?>" aria-label="<?php echo esc_attr( $source ); ?>">
			<input type="url" name="obm_quotes[url][]" value="<?php echo esc_attr( $quote['url'] ?? '' ); ?>" placeholder="<?php echo esc_attr( $url ); ?>" aria-label="<?php echo esc_attr( $url ); ?>">
			<button type="button" class="button-link button-link-delete obm-remove-row"><?php esc_html_e( 'Remove', 'onix-book-manager' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Save the fields. WooCommerce has verified the nonce and capability.
	 *
	 * @since 0.5.0
	 *
	 * @param WC_Product $product Product about to be saved.
	 * @return void
	 */
	public static function save( $product ): void {
		if ( ! OBM_Product_Types::is_book( $product ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in WC_Admin_Meta_Boxes::save_meta_boxes().
		if ( isset( $_POST['obm_contents'] ) && is_string( $_POST['obm_contents'] ) ) {
			$product->update_meta_data( '_obm_contents', sanitize_textarea_field( wp_unslash( $_POST['obm_contents'] ) ) );
		}
		$posted = isset( $_POST['obm_quotes'] ) ? wc_clean( wp_unslash( $_POST['obm_quotes'] ) ) : null;
		// phpcs:enable
		if ( ! is_array( $posted ) ) {
			return;
		}
		$quotes = array();
		foreach ( (array) ( $posted['text'] ?? array() ) as $index => $text ) {
			if ( is_string( $text ) && '' !== $text ) {
				$quotes[] = array(
					'text'   => $text,
					'source' => (string) ( $posted['source'][ $index ] ?? '' ),
					'url'    => esc_url_raw( (string) ( $posted['url'][ $index ] ?? '' ), array( 'http', 'https' ) ),
				);
			}
		}
		$product->update_meta_data( '_obm_quotes', $quotes );
	}

	/**
	 * Link to the press sheet in the publish box.
	 *
	 * @since 0.5.0
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_link( $post ): void {
		$product = 'product' === $post->post_type && 'auto-draft' !== $post->post_status ? wc_get_product( $post->ID ) : null;
		if ( ! $product || ! OBM_Product_Types::is_book( $product ) ) {
			return;
		}
		echo '<div class="misc-pub-section"><a href="' . esc_url( OBM_Press_Sheet::url( $post ) ) . '" target="_blank">' . esc_html__( 'Open press sheet', 'onix-book-manager' ) . '</a></div>';
	}
}
