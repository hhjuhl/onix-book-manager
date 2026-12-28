<?php
/**
 * Publisher settings.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds a "Books and ONIX" section under WooCommerce > Settings > Products.
 *
 * @since 0.2.0
 */
class OBM_Settings {

	private const DEFAULTS = array(
		'publisher'     => '',
		'imprint'       => '',
		'contact'       => '',
		'email'         => '',
		'dbk_customer'  => '',
		'supplier'      => '01',
		'discount_code' => '',
		'returns'       => '03',
		'untaxed_price' => '',
		'api_user'      => '',
		'press_contact' => '',
		'isbn_series'   => '',
	);

	/**
	 * Register hooks.
	 *
	 * @since 0.2.0
	 *
	 * @return void
	 */
	public static function init(): void {
		add_filter( 'woocommerce_get_sections_products', array( __CLASS__, 'add_section' ) );
		add_filter( 'woocommerce_get_settings_products', array( __CLASS__, 'add_settings' ), 10, 2 );
		add_filter( 'woocommerce_settings-products', array( __CLASS__, 'hide_password_from_rest' ), 99 );
		add_filter( 'woocommerce_admin_settings_sanitize_option_obm_api_user', array( __CLASS__, 'sanitize_api_user' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_obm_api_password', array( __CLASS__, 'sanitize_api_password' ), 10, 3 );
	}

	/**
	 * Keep the password out of WooCommerce's REST API, which returns the saved value of every setting.
	 *
	 * @since 0.3.2
	 *
	 * @param array $settings Settings offered through the REST API.
	 * @return array
	 */
	public static function hide_password_from_rest( $settings ) {
		return array_values( array_filter( $settings, static fn( $setting ): bool => 'obm_api_password' !== ( $setting['id'] ?? '' ) ) );
	}

	/**
	 * Password for DBK's API. A constant in wp-config.php keeps it out of the database.
	 *
	 * @since 0.3.0
	 *
	 * @return string
	 */
	public static function api_password(): string {
		return defined( 'OBM_BOGPORTALEN_PASSWORD' ) ? (string) OBM_BOGPORTALEN_PASSWORD : (string) get_option( 'obm_api_password', '' );
	}

	/**
	 * Forget the password when the username is removed.
	 *
	 * @since 0.3.0
	 *
	 * @param string|null $value Cleaned username.
	 * @return string
	 */
	public static function sanitize_api_user( $value ): string {
		$value = (string) $value;
		if ( '' === $value ) {
			delete_option( 'obm_api_password' );
		}
		return $value;
	}

	/**
	 * Keep the saved password when the field is empty, and keep characters that WooCommerce would strip.
	 *
	 * @since 0.3.0
	 *
	 * @param string|null $value  Cleaned value.
	 * @param array       $option Field.
	 * @param string|null $raw    Value as typed.
	 * @return string
	 */
	public static function sanitize_api_password( $value, $option, $raw ): string {
		$raw = is_string( $raw ) ? $raw : '';
		return '' === $raw ? (string) get_option( 'obm_api_password', '' ) : $raw;
	}

	/**
	 * Get a setting.
	 *
	 * @since 0.2.0
	 *
	 * @param string $key Setting key without prefix.
	 * @return string
	 */
	public static function get( string $key ): string {
		$value = trim( (string) get_option( 'obm_' . $key, self::DEFAULTS[ $key ] ) );
		if ( '' === $value && 'publisher' === $key ) {
			return get_bloginfo( 'name', 'raw' );
		}
		return '' === $value && 'imprint' === $key ? self::get( 'publisher' ) : $value;
	}

	/**
	 * URL of the settings section.
	 *
	 * @since 0.2.0
	 *
	 * @return string
	 */
	public static function url(): string {
		return admin_url( 'admin.php?page=wc-settings&tab=products&section=obm' );
	}

	/**
	 * Add the section link.
	 *
	 * @since 0.2.0
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function add_section( $sections ) {
		$sections['obm'] = __( 'Books and ONIX', 'onix-book-manager' );
		return $sections;
	}

	/**
	 * Define the fields. WooCommerce renders, verifies and saves them.
	 *
	 * @since 0.2.0
	 *
	 * @param array  $settings Settings of the current section.
	 * @param string $section  Section ID.
	 * @return array
	 */
	public static function add_settings( $settings, $section ) {
		if ( 'obm' !== $section ) {
			return $settings;
		}

		return array(
			array(
				'title' => __( 'Publisher', 'onix-book-manager' ),
				'type'  => 'title',
				'id'    => 'obm_publisher_section',
			),
			array(
				'title'       => __( 'Publisher name', 'onix-book-manager' ),
				'id'          => 'obm_publisher',
				'type'        => 'text',
				'placeholder' => get_bloginfo( 'name', 'raw' ),
			),
			array(
				'title'    => __( 'Imprint', 'onix-book-manager' ),
				'desc'     => __( 'The name shown on the books. Leave empty to use the publisher name.', 'onix-book-manager' ),
				'desc_tip' => true,
				'id'       => 'obm_imprint',
				'type'     => 'text',
			),
			array(
				'title' => __( 'Contact person', 'onix-book-manager' ),
				'id'    => 'obm_contact',
				'type'  => 'text',
			),
			array(
				'title' => __( 'Contact email', 'onix-book-manager' ),
				'id'    => 'obm_email',
				'type'  => 'email',
			),
			array(
				'title' => __( 'Press contact', 'onix-book-manager' ),
				'desc'  => __( 'Shown on the press sheets, which anyone with the link can open. For example name, phone and email.', 'onix-book-manager' ),
				'id'    => 'obm_press_contact',
				'type'  => 'textarea',
				'css'   => 'min-width:300px;height:75px',
			),
			array(
				'title'       => __( 'ISBN series', 'onix-book-manager' ),
				'desc'        => __( 'The digits that all your ISBN numbers start with, without the title number and the check digit. One series on each line.', 'onix-book-manager' ),
				'id'          => 'obm_isbn_series',
				'type'        => 'textarea',
				'placeholder' => '978-87-12345',
				'css'         => 'min-width:300px;height:75px',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'obm_publisher_section',
			),
			array(
				'title' => __( 'Bogportalen (DBK)', 'onix-book-manager' ),
				'type'  => 'title',
				'id'    => 'obm_dbk_section',
			),
			array(
				'title' => __( 'DBK customer number', 'onix-book-manager' ),
				'id'    => 'obm_dbk_customer',
				'type'  => 'text',
			),
			array(
				'title'   => __( 'Orders are shipped by', 'onix-book-manager' ),
				'id'      => 'obm_supplier',
				'type'    => 'select',
				'default' => self::DEFAULTS['supplier'],
				'options' => array(
					'01' => __( 'DBK', 'onix-book-manager' ),
					'02' => __( 'Dafolo', 'onix-book-manager' ),
					'03' => __( 'The publisher', 'onix-book-manager' ),
				),
			),
			array(
				'title'    => __( 'Discount code', 'onix-book-manager' ),
				'desc'     => __( 'The letter agreed with DBK. It can be changed on each book.', 'onix-book-manager' ),
				'desc_tip' => true,
				'id'       => 'obm_discount_code',
				'type'     => 'text',
				'css'      => 'width:6em',
			),
			array(
				'title'   => __( 'Returns from bookshops', 'onix-book-manager' ),
				'id'      => 'obm_returns',
				'type'    => 'select',
				'default' => self::DEFAULTS['returns'],
				'options' => array(
					'03' => __( 'Can be returned', 'onix-book-manager' ),
					'02' => __( 'Cannot be returned', 'onix-book-manager' ),
					'06' => __( 'Return of covers', 'onix-book-manager' ),
				),
			),
			array(
				'title'    => __( 'Prices when WooCommerce taxes are off', 'onix-book-manager' ),
				'desc'     => __( 'Bogportalen needs prices without VAT. When WooCommerce calculates taxes, its tax rates are used instead.', 'onix-book-manager' ),
				'desc_tip' => true,
				'id'       => 'obm_untaxed_price',
				'type'     => 'select',
				'default'  => self::DEFAULTS['untaxed_price'],
				'options'  => array(
					''     => __( 'Choose…', 'onix-book-manager' ),
					'incl' => __( 'My prices include 25% VAT', 'onix-book-manager' ),
					'excl' => __( 'My prices are without VAT', 'onix-book-manager' ),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'obm_dbk_section',
			),
			array(
				'title' => __( 'Access to Bogportalen', 'onix-book-manager' ),
				'desc'  => self::access_description(),
				'type'  => 'title',
				'id'    => 'obm_api_section',
			),
			array(
				'title'             => __( 'API username', 'onix-book-manager' ),
				'id'                => 'obm_api_user',
				'type'              => 'text',
				'autoload'          => false,
				'custom_attributes' => array( 'autocomplete' => 'off' ),
			),
			array(
				'title'             => __( 'API password', 'onix-book-manager' ),
				'id'                => 'obm_api_password',
				'type'              => 'password',
				// The saved password is never printed on the page.
				'value'             => '',
				'placeholder'       => '' === self::api_password() ? '' : __( 'Saved. Type to replace it.', 'onix-book-manager' ),
				'autoload'          => false,
				'custom_attributes' => array( 'autocomplete' => 'new-password' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'obm_api_section',
			),
		);
	}

	/**
	 * Explain the login and offer a test once it is saved.
	 *
	 * @return string
	 */
	private static function access_description(): string {
		$text = esc_html__( 'DBK hands out the username and password for the API. They may differ from your own login to Bogportalen.', 'onix-book-manager' );
		if ( class_exists( 'OBM_Export' ) && OBM_Bogportalen_Api::is_test() ) {
			$text .= '</p><p><strong>' . esc_html( OBM_Export::test_message() ) . '</strong>';
		}
		if ( class_exists( 'OBM_Export' ) && OBM_Bogportalen_Api::is_configured() ) {
			$text .= '</p><p><a class="button" href="' . esc_url( OBM_Export::test_url() ) . '">' . esc_html__( 'Test the connection', 'onix-book-manager' ) . '</a>';
		}
		return $text;
	}
}
