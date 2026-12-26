<?php
/**
 * ONIX export screen.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lists every edition with its problems and delivers the ONIX file.
 *
 * @since 0.1.0
 */
class OBM_Export {

	private const ACTION     = 'obm_export';
	private const CAPABILITY = 'edit_others_products';

	/**
	 * Register hooks.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'download' ) );
	}

	/**
	 * URL of the export screen.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public static function page_url(): string {
		return admin_url( 'edit.php?post_type=product&page=obm-export' );
	}

	/**
	 * Add the screen under Products.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	public static function add_menu(): void {
		$title = __( 'ONIX export', 'onix-book-manager' );
		add_submenu_page( 'edit.php?post_type=product', $title, $title, self::CAPABILITY, 'obm-export', array( __CLASS__, 'render' ) );
	}

	/**
	 * Load styles.
	 *
	 * @since 0.2.0
	 *
	 * @param string $hook Current screen.
	 * @return void
	 */
	public static function enqueue( $hook ): void {
		if ( 'product_page_obm-export' === $hook ) {
			wp_enqueue_style( 'obm-admin', OBM_URL . 'assets/css/obm-admin.css', array(), OBM_VERSION );
		}
	}

	/**
	 * Get editions of all books, newest first.
	 *
	 * @return OBM_Book[]
	 */
	private static function all_editions(): array {
		$books = wc_get_products(
			array(
				'type'   => array( OBM_Product_Types::SINGLE, OBM_Product_Types::VARIABLE ),
				'status' => array( 'publish', 'private', 'future', 'draft', 'pending' ),
				'limit'  => -1,
			)
		);
		return array_merge( array(), ...array_map( array( OBM_Book::class, 'editions' ), $books ) );
	}

	/**
	 * Render the screen.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	public static function render(): void {
		$settings_errors = OBM_Validator::settings_errors();
		$editions        = self::all_editions();
		include OBM_PATH . 'includes/views/export.php';
	}

	/**
	 * Render "Ready" or the problems of an edition.
	 *
	 * @since 0.2.0
	 *
	 * @param OBM_Book $book Edition.
	 * @return void
	 */
	public static function render_result( OBM_Book $book ): void {
		$errors = OBM_Validator::book_errors( $book );
		if ( ! $errors ) {
			echo '<span class="obm-ready">' . esc_html__( 'Ready', 'onix-book-manager' ) . '</span>';
		}
		$warnings = OBM_Codes::is_digital( $book->form() ) ? array() : OBM_Validator::book_warnings( $book );
		if ( $errors || $warnings ) {
			echo '<ul class="obm-problems">';
			foreach ( $errors as $error ) {
				echo '<li class="obm-error">' . esc_html( $error ) . '</li>';
			}
			foreach ( $warnings as $warning ) {
				echo '<li class="obm-warning">' . esc_html( $warning ) . '</li>';
			}
			echo '</ul>';
		}
	}

	/**
	 * Build the file for the chosen editions.
	 *
	 * @since 0.2.0
	 *
	 * @param int[] $ids Product or variation IDs.
	 * @return string|WP_Error XML, or the reason it cannot be built.
	 */
	public static function build( array $ids ) {
		if ( OBM_Validator::settings_errors() ) {
			return new WP_Error( 'obm_settings', implode( ' ', OBM_Validator::settings_errors() ) );
		}
		$books = array();
		foreach ( array_unique( $ids ) as $id ) {
			foreach ( OBM_Book::editions( wc_get_product( $id ) ) as $book ) {
				$errors = OBM_Validator::book_errors( $book );
				if ( $errors ) {
					return new WP_Error( 'obm_book', $book->title() . ': ' . implode( ' ', $errors ) );
				}
				$books[] = $book;
			}
		}
		if ( ! $books ) {
			return new WP_Error( 'obm_empty', __( 'Choose at least one book.', 'onix-book-manager' ) );
		}
		return ( new OBM_Onix_Bogportalen() )->build( $books );
	}

	/**
	 * Send the file to the browser.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function download(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to export books.', 'onix-book-manager' ), '', array( 'response' => 403 ) );
		}

		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
		$xml = self::build( $ids );
		if ( is_wp_error( $xml ) ) {
			wp_die(
				esc_html( $xml->get_error_message() ),
				esc_html__( 'ONIX export', 'onix-book-manager' ),
				array(
					'back_link' => true,
					'response'  => 400,
				)
			);
		}

		nocache_headers();
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="onix-bogportalen-' . current_time( 'Ymd-His' ) . '.xml"' );
		echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- XML file escaped by XMLWriter.
		exit;
	}
}
