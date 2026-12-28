<?php
/**
 * Remove plugin settings. Book data stays on the products. ISBN reservations also stay, because a number must never be
 * used twice.
 *
 * @package Onix_Book_Manager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'version', 'publisher', 'imprint', 'contact', 'email', 'dbk_customer', 'supplier', 'discount_code', 'returns', 'untaxed_price', 'api_user', 'press_contact', 'isbn_series', 'api_password' ) as $obm_option ) {
	delete_option( 'obm_' . $obm_option );
}
delete_transient( 'obm_thema_map' );
