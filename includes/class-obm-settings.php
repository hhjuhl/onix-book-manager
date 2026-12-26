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
		);
	}
}
