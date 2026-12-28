<?php
/**
 * Release plan.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows what is left to do for forthcoming and recent books, and which ISBN numbers are free.
 *
 * @since 0.6.0
 */
class OBM_Plan {

	private const TASKS      = 'obm_save_tasks';
	private const ISBN       = 'obm_isbn';
	private const CAPABILITY = 'edit_others_products';

	/**
	 * Days a book stays in the plan after publication.
	 *
	 * @since 0.6.0
	 */
	public const DAYS = 90;

	/**
	 * Register hooks.
	 *
	 * @since 0.6.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_' . self::TASKS, array( __CLASS__, 'handle_tasks' ) );
		add_action( 'admin_post_' . self::ISBN, array( __CLASS__, 'handle_isbn' ) );
		add_filter( 'woocommerce_duplicate_product_exclude_meta', array( __CLASS__, 'exclude_from_copies' ) );
	}

	/**
	 * Tasks that people tick off themselves.
	 *
	 * @since 0.6.0
	 *
	 * @return array<string,string>
	 */
	public static function tasks(): array {
		return array(
			'review'  => __( 'Review copies sent', 'onix-book-manager' ),
			'deposit' => __( 'Legal deposit', 'onix-book-manager' ),
		);
	}

	/**
	 * The tasks of a copied book are not done.
	 *
	 * @since 0.6.0
	 *
	 * @param string[] $keys Meta keys that are not copied.
	 * @return string[]
	 */
	public static function exclude_from_copies( $keys ) {
		$keys[] = '_obm_tasks';
		return $keys;
	}

	/**
	 * URL of the screen.
	 *
	 * @since 0.6.0
	 *
	 * @return string
	 */
	public static function page_url(): string {
		return admin_url( 'edit.php?post_type=product&page=obm-plan' );
	}

	/**
	 * Add the screen under Products.
	 *
	 * @since 0.6.0
	 *
	 * @return void
	 */
	public static function add_menu(): void {
		$title = __( 'Release plan', 'onix-book-manager' );
		add_submenu_page( 'edit.php?post_type=product', $title, $title, self::CAPABILITY, 'obm-plan', array( __CLASS__, 'render' ) );
	}

	/**
	 * Load the styles.
	 *
	 * @since 0.6.0
	 *
	 * @param string $hook Current screen.
	 * @return void
	 */
	public static function enqueue( $hook ): void {
		if ( 'product_page_obm-plan' === $hook ) {
			wp_enqueue_style( 'obm-admin', OBM_URL . 'assets/css/obm-admin.css', array(), OBM_VERSION );
		}
	}

	/**
	 * Books in the plan by date, with undated books last.
	 *
	 * @since 0.6.0
	 *
	 * @return array<int,array{product:WC_Product,date:string}>
	 */
	public static function books(): array {
		$products = (array) wc_get_products(
			array(
				'type'   => array( OBM_Product_Types::SINGLE, OBM_Product_Types::VARIABLE ),
				'status' => array( 'publish', 'private', 'future', 'draft', 'pending' ),
				'limit'  => -1,
			)
		);
		$oldest   = current_datetime()->modify( '-' . self::DAYS . ' days' )->format( 'Ymd' );
		$books    = array();
		foreach ( $products as $product ) {
			$date = self::date( $product );
			// Old books without a date are already for sale, so there is nothing to plan.
			if ( '' === $date ? 'publish' !== $product->get_status( 'edit' ) : $date >= $oldest ) {
				$books[] = compact( 'product', 'date' );
			}
		}
		usort( $books, static fn( array $a, array $b ): int => strcmp( $a['date'] . '~', $b['date'] . '~' ) );
		return $books;
	}

	/**
	 * First publication date among the formats as YYYYMMDD, or an empty string.
	 *
	 * @param WC_Product $product Book.
	 * @return string
	 */
	private static function date( WC_Product $product ): string {
		$dates = array_map( static fn( OBM_Book $edition ): string => $edition->publication_date(), self::editions( $product ) );
		$dates = array_filter( $dates ? $dates : array( ( new OBM_Book( $product ) )->publication_date() ) );
		return $dates ? min( $dates ) : '';
	}

	/**
	 * Enabled formats.
	 *
	 * @param WC_Product $product Book.
	 * @return OBM_Book[]
	 */
	private static function editions( WC_Product $product ): array {
		return array_values( array_filter( OBM_Book::editions( $product ), static fn( OBM_Book $edition ): bool => $edition->is_enabled() ) );
	}

	/**
	 * What the plugin can check by itself, as column => text. "done" is null when the check does not apply.
	 *
	 * @since 0.6.0
	 *
	 * @param WC_Product $product Book.
	 * @return array<string,array{done:bool|null,text:string,url:string}>
	 */
	public static function checks( WC_Product $product ): array {
		$editions = self::editions( $product );
		$edit     = (string) get_edit_post_link( $product->get_id(), 'raw' );
		$no_isbn  = array_filter( $editions, static fn( OBM_Book $edition ): bool => ! OBM_Identifier::is_ean13( $edition->identifier() ) );
		$no_cover = array_filter( $editions, static fn( OBM_Book $edition ): bool => ! $edition->cover_id() );
		$has_isbn = $editions && ! $no_isbn;
		$cover    = $editions ? ! $no_cover : (bool) $product->get_image_id( 'edit' );
		$missing  = __( 'Missing', 'onix-book-manager' );
		$ready    = __( 'Ready', 'onix-book-manager' );
		return array(
			'isbn'        => array(
				'done' => $has_isbn,
				'text' => $has_isbn ? $ready : $missing,
				'url'  => $has_isbn ? '' : $edit,
			),
			'cover'       => array(
				'done' => $cover,
				'text' => $cover ? $ready : $missing,
				'url'  => $cover ? '' : $edit,
			),
			'bogportalen' => self::check_bogportalen( $editions, $edit ),
		);
	}

	/**
	 * Whether the printed formats have been sent to Bogportalen.
	 *
	 * @param OBM_Book[] $editions Enabled formats.
	 * @param string     $edit     URL of the editor.
	 * @return array{done:bool|null,text:string,url:string}
	 */
	private static function check_bogportalen( array $editions, string $edit ): array {
		$printed = array_filter( $editions, static fn( OBM_Book $edition ): bool => ! OBM_Codes::is_digital( $edition->form() ) );
		if ( $editions && ! $printed ) {
			return array(
				'done' => null,
				'text' => '–',
				'url'  => '',
			);
		}
		$errors  = 0;
		$unsent  = 0;
		$changed = 0;
		foreach ( $printed as $edition ) {
			$sent     = $edition->sent();
			$errors  += count( OBM_Validator::book_errors( $edition ) );
			$unsent  += $sent ? 0 : 1;
			$changed += $sent && ( new OBM_Onix_Bogportalen() )->hash( $edition ) !== $sent['hash'] ? 1 : 0;
		}
		if ( $printed && ! $unsent && ! $changed ) {
			return array(
				'done' => true,
				'text' => __( 'Sent', 'onix-book-manager' ),
				'url'  => '',
			);
		}
		if ( ! $printed || $errors ) {
			return array(
				'done' => false,
				/* translators: %d: number of problems */
				'text' => $printed ? sprintf( _n( '%d thing is missing', '%d things are missing', $errors, 'onix-book-manager' ), $errors ) : __( 'No formats', 'onix-book-manager' ),
				'url'  => $edit,
			);
		}
		return array(
			'done' => false,
			'text' => $unsent ? __( 'Ready to send', 'onix-book-manager' ) : __( 'Changed since it was sent', 'onix-book-manager' ),
			'url'  => OBM_Export::page_url(),
		);
	}

	/**
	 * When each task was done, as task => YYYY-MM-DD.
	 *
	 * @since 0.6.0
	 *
	 * @param WC_Product $product Book.
	 * @return array<string,string>
	 */
	public static function done( WC_Product $product ): array {
		$done = $product->get_meta( '_obm_tasks' );
		return is_array( $done ) ? $done : array();
	}

	/**
	 * Render the screen.
	 *
	 * @since 0.6.0
	 *
	 * @return void
	 */
	public static function render(): void {
		$books    = self::books();
		$series   = OBM_Isbn_List::series();
		$used     = OBM_Isbn_List::used();
		$reserved = OBM_Isbn_List::reserved();
		include __DIR__ . '/views/plan.php';
	}

	/**
	 * Save the ticks that were changed. Ticks another person set in the meantime stay.
	 *
	 * @since 0.6.0
	 *
	 * @param array $before Ticks when the screen was opened, as product ID => task => "1" or "0".
	 * @param array $after  Ticks now, as product ID => task => "1".
	 * @return void
	 */
	public static function save_tasks( array $before, array $after ): void {
		foreach ( $before as $id => $tasks ) {
			$product = wc_get_product( $id );
			if ( ! $product || ! OBM_Product_Types::is_book( $product ) || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$old = self::done( $product );
			$new = $old;
			foreach ( array_keys( self::tasks() ) as $task ) {
				$was = ! empty( $tasks[ $task ] );
				$is  = ! empty( $after[ $id ][ $task ] );
				if ( $is && ! $was && ! isset( $new[ $task ] ) ) {
					$new[ $task ] = current_time( 'Y-m-d' );
				} elseif ( $was && ! $is ) {
					unset( $new[ $task ] );
				}
			}
			if ( $new !== $old ) {
				$product->update_meta_data( '_obm_tasks', $new );
				$product->save_meta_data();
			}
		}
	}

	/**
	 * Handle the form with the tasks.
	 *
	 * @since 0.6.0
	 *
	 * @return void
	 */
	public static function handle_tasks(): void {
		self::check_access( self::TASKS );
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified above. Cleaned by map_deep().
		$before = isset( $_POST['before'] ) ? map_deep( wp_unslash( (array) $_POST['before'] ), 'absint' ) : array();
		$after  = isset( $_POST['after'] ) ? map_deep( wp_unslash( (array) $_POST['after'] ), 'absint' ) : array();
		// phpcs:enable
		self::save_tasks( $before, $after );
		OBM_Export::redirect( self::page_url(), __( 'The release plan was saved.', 'onix-book-manager' ) );
	}

	/**
	 * Handle the forms that reserve and release ISBN numbers.
	 *
	 * @since 0.6.0
	 *
	 * @return void
	 */
	public static function handle_isbn(): void {
		self::check_access( self::ISBN );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		if ( isset( $_POST['release'] ) ) {
			$result = OBM_Isbn_List::release( sanitize_text_field( wp_unslash( $_POST['release'] ) ) );
		} else {
			$isbn   = isset( $_POST['isbn'] ) ? sanitize_textarea_field( wp_unslash( $_POST['isbn'] ) ) : '';
			$note   = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';
			$result = OBM_Isbn_List::reserve( $isbn, $note );
		}
		// phpcs:enable
		OBM_Export::redirect( self::page_url() . '#obm-isbn', $result );
	}

	/**
	 * Stop requests that were not sent from the screen by someone who may use it.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private static function check_access( string $action ): void {
		check_admin_referer( $action );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to change the release plan.', 'onix-book-manager' ), '', array( 'response' => 403 ) );
		}
	}
}
