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
	private const TEST       = 'obm_test_connection';
	private const NOTICE     = 'obm_notice_';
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
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_' . self::TEST, array( __CLASS__, 'test_connection' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_notice' ) );
		add_filter( 'woocommerce_duplicate_product_exclude_meta', array( __CLASS__, 'exclude_from_copies' ) );
		add_action( 'woocommerce_product_duplicate_before_save', array( __CLASS__, 'clear_copied_sku' ), 10, 2 );
	}

	/**
	 * A copied book has not been sent.
	 *
	 * @since 0.3.0
	 *
	 * @param string[] $keys Meta keys that are not copied.
	 * @return string[]
	 */
	public static function exclude_from_copies( $keys ) {
		return array_merge( $keys, array( '_obm_sent', '_obm_sent_test' ) );
	}

	/**
	 * Empty the SKU of a copied book when it came from the ISBN, so it can follow the new ISBN.
	 *
	 * @since 0.3.2
	 *
	 * @param WC_Product $copy     Copy about to be saved.
	 * @param WC_Product $original Product that is copied.
	 * @return void
	 */
	public static function clear_copied_sku( $copy, $original ): void {
		$isbn = OBM_Identifier::normalize( (string) $original->get_global_unique_id( 'edit' ) );
		if ( '' !== $isbn && OBM_Identifier::normalize( (string) $original->get_sku( 'edit' ) ) === $isbn && OBM_Book::editions( $original ) ) {
			$copy->set_sku( '' );
		}
	}

	/**
	 * URL that tests the connection.
	 *
	 * @since 0.3.0
	 *
	 * @return string
	 */
	public static function test_url(): string {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::TEST ), self::TEST );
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
	 * Load styles and scripts.
	 *
	 * @since 0.2.0
	 *
	 * @param string $hook Current screen.
	 * @return void
	 */
	public static function enqueue( $hook ): void {
		if ( 'product_page_obm-export' === $hook ) {
			wp_enqueue_style( 'obm-admin', OBM_URL . 'assets/css/obm-admin.css', array(), OBM_VERSION );
			self::enqueue_script(
				array(
					/* translators: %d: number of books */
					'confirm'     => __( 'Books to send to Bogportalen: %d. Continue?', 'onix-book-manager' ),
					/* translators: %d: number of books */
					'unpublished' => __( 'Not published in the shop: %d.', 'onix-book-manager' ),
					'sending'     => __( 'Sending…', 'onix-book-manager' ),
				)
			);
		} elseif ( 'plugins.php' === $hook && self::has_variable_books() ) {
			self::enqueue_script(
				array(
					'plugin'     => plugin_basename( OBM_FILE ),
					'deactivate' => __( 'Books with several formats are sold without a choice of format while the plugin is off. Your data is kept. Deactivate anyway?', 'onix-book-manager' ),
				)
			);
		}
	}

	/**
	 * Load the script with the texts it needs.
	 *
	 * @param array<string,string> $texts Texts.
	 * @return void
	 */
	private static function enqueue_script( array $texts ): void {
		wp_enqueue_script( 'obm-admin', OBM_URL . 'assets/js/obm-admin.js', array(), OBM_VERSION, true );
		wp_localize_script( 'obm-admin', 'obmAdmin', $texts );
	}

	/**
	 * Whether any book has several formats.
	 *
	 * @return bool
	 */
	private static function has_variable_books(): bool {
		return array() !== wc_get_products(
			array(
				'type'   => OBM_Product_Types::VARIABLE,
				'limit'  => 1,
				'return' => 'ids',
			)
		);
	}

	/**
	 * Tell that another site than the real Bogportalen is used.
	 *
	 * @since 0.3.1
	 *
	 * @return string
	 */
	public static function test_message(): string {
		/* translators: %s: web address */
		return sprintf( __( 'Test mode: books are sent to %s and not to the real Bogportalen.', 'onix-book-manager' ), OBM_Bogportalen_Api::url() );
	}

	/**
	 * Get editions of all books, newest first.
	 *
	 * @return OBM_Book[]
	 */
	private static function all_editions(): array {
		$books = (array) wc_get_products(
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
		include __DIR__ . '/views/export.php';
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
		if ( OBM_Codes::is_digital( $book->form() ) ) {
			// Nothing is wrong with an e-book, so it is not shown as an error.
			echo esc_html( implode( ' ', $errors ) );
			return;
		}
		if ( ! $errors ) {
			echo '<span class="obm-ready">' . esc_html__( 'Ready', 'onix-book-manager' ) . '</span>';
		}
		$warnings = OBM_Validator::book_warnings( $book );
		if ( $errors || $warnings ) {
			echo '<ul class="obm-problems">';
			foreach ( $errors as $error ) {
				echo '<li class="obm-error">' . esc_html( $error ) . '</li>';
			}
			foreach ( $warnings as $warning ) {
				/* translators: %s: a problem that does not stop the export */
				echo '<li class="obm-warning">' . esc_html( sprintf( __( 'Note: %s', 'onix-book-manager' ), $warning ) ) . '</li>';
			}
			echo '</ul>';
		}
	}

	/**
	 * Get the chosen editions when all of them can be exported.
	 *
	 * @param int[] $ids Product or variation IDs.
	 * @return OBM_Book[]|WP_Error Editions, or the reason they cannot be exported.
	 */
	private static function collect( array $ids ) {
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
		return $books;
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
		$books = self::collect( $ids );
		return is_wp_error( $books ) ? $books : ( new OBM_Onix_Bogportalen() )->build( $books );
	}

	/**
	 * Send the chosen editions to Bogportalen and remember what was sent.
	 *
	 * @since 0.3.0
	 *
	 * @param int[] $ids Product or variation IDs.
	 * @return string|WP_Error Message to the user, or the reason nothing was sent.
	 */
	public static function send( array $ids ) {
		$books = self::collect( $ids );
		if ( is_wp_error( $books ) ) {
			return $books;
		}
		if ( count( $books ) > OBM_Bogportalen_Api::MAX_PRODUCTS ) {
			/* translators: %d: number of books */
			return new WP_Error( 'obm_too_many', sprintf( __( 'Bogportalen accepts at most %d books at a time.', 'onix-book-manager' ), OBM_Bogportalen_Api::MAX_PRODUCTS ) );
		}

		$onix  = new OBM_Onix_Bogportalen();
		$reply = OBM_Bogportalen_Api::send( $onix->build( $books ) );
		if ( is_wp_error( $reply ) ) {
			return $reply;
		}
		foreach ( $books as $book ) {
			$book->mark_sent( $onix->hash( $book ) );
		}
		$message = sprintf(
			/* translators: %d: number of books */
			_n( 'Bogportalen received %d book.', 'Bogportalen received %d books.', count( $books ), 'onix-book-manager' ),
			count( $books )
		);
		/* translators: %s: reply from DBK */
		return '' === $reply ? $message : $message . ' ' . sprintf( __( 'Reply from DBK: %s', 'onix-book-manager' ), $reply );
	}

	/**
	 * Render when the edition was sent and whether it has changed since.
	 *
	 * @since 0.3.0
	 *
	 * @param OBM_Book $book Edition.
	 * @return void
	 */
	public static function render_sent( OBM_Book $book ): void {
		$sent = $book->sent();
		if ( ! $sent ) {
			echo '–';
			return;
		}
		echo esc_html( (string) wp_date( wc_date_format() . ' ' . wc_time_format(), $sent['time'] ) );
		if ( ( new OBM_Onix_Bogportalen() )->hash( $book ) !== $sent['hash'] ) {
			echo '<div class="obm-warning">' . esc_html__( 'Changed since', 'onix-book-manager' ) . '</div>';
		}
	}

	/**
	 * Test the login and return to the settings.
	 *
	 * @since 0.3.0
	 *
	 * @return void
	 */
	public static function test_connection(): void {
		check_admin_referer( self::TEST );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to change the settings.', 'onix-book-manager' ), '', array( 'response' => 403 ) );
		}
		$token = OBM_Bogportalen_Api::login();
		self::redirect( OBM_Settings::url(), is_wp_error( $token ) ? $token : __( 'The connection to Bogportalen works.', 'onix-book-manager' ) );
	}

	/**
	 * Go to a screen and show a message there.
	 *
	 * @since 0.3.0
	 *
	 * @param string          $url    Screen.
	 * @param string|WP_Error $result Success message or error.
	 * @return void
	 */
	public static function redirect( string $url, $result ): void {
		$notice = array(
			'type'    => is_wp_error( $result ) ? 'error' : 'success',
			'message' => is_wp_error( $result ) ? $result->get_error_message() : $result,
		);
		set_transient( self::NOTICE . get_current_user_id(), $notice, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Show the message from the last action once.
	 *
	 * @since 0.3.0
	 *
	 * @return void
	 */
	public static function render_notice(): void {
		$notice = get_transient( self::NOTICE . get_current_user_id() );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( self::NOTICE . get_current_user_id() );
		echo '<div class="notice notice-' . esc_attr( $notice['type'] ) . ' is-dismissible"><p>' . esc_html( $notice['message'] ) . '</p></div>';
	}

	/**
	 * Send the chosen books to Bogportalen or to the browser as a file.
	 *
	 * @since 0.3.0
	 *
	 * @return void
	 */
	public static function handle(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to export books.', 'onix-book-manager' ), '', array( 'response' => 403 ) );
		}

		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
		if ( isset( $_POST['destination'] ) && 'bogportalen' === $_POST['destination'] ) {
			self::redirect( self::page_url(), self::send( $ids ) );
		}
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
