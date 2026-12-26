<?php
/**
 * ONIX export screen.
 *
 * @package Onix_Book_Manager
 *
 * @var string[]   $settings_errors Problems with the settings.
 * @var OBM_Book[] $editions        Editions.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap">
	<h1><?php esc_html_e( 'ONIX export to Bogportalen', 'onix-book-manager' ); ?></h1>

	<?php if ( OBM_Bogportalen_Api::is_test() ) : ?>
		<div class="notice notice-info inline"><p><?php echo esc_html( OBM_Export::test_message() ); ?></p></div>
	<?php endif; ?>

	<?php if ( $settings_errors ) : ?>
		<div class="notice notice-warning inline">
			<p><strong><?php esc_html_e( 'Finish the settings before you export:', 'onix-book-manager' ); ?></strong></p>
			<ul class="obm-problems">
				<?php foreach ( $settings_errors as $settings_error ) : ?>
					<li><?php echo esc_html( $settings_error ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p><a class="button" href="<?php echo esc_url( OBM_Settings::url() ); ?>"><?php esc_html_e( 'Open settings', 'onix-book-manager' ); ?></a></p>
		</div>
	<?php endif; ?>

	<?php if ( ! $editions ) : ?>
		<p><?php esc_html_e( 'There are no books yet. Select products in the product list and choose "Convert to book", or add a product of the type Book.', 'onix-book-manager' ); ?></p>
	<?php else : ?>
		<form id="obm-export" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="obm_export">
			<?php wp_nonce_field( 'obm_export' ); ?>
			<table class="wp-list-table widefat fixed striped obm-table">
				<thead>
					<tr>
						<td class="manage-column check-column"><input type="checkbox" aria-label="<?php esc_attr_e( 'Select all', 'onix-book-manager' ); ?>"></td>
						<th scope="col" class="column-primary"><?php esc_html_e( 'Title', 'onix-book-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Format', 'onix-book-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'ISBN', 'onix-book-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Price without VAT', 'onix-book-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'onix-book-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Last sent', 'onix-book-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $editions as $edition ) : ?>
						<tr>
							<th scope="row" class="check-column">
								<input type="checkbox" name="ids[]" data-unpublished="<?php echo esc_attr( '' === $edition->unpublished_label() ? '0' : '1' ); ?>" value="<?php echo esc_attr( (string) $edition->id() ); ?>" aria-label="<?php echo esc_attr( $edition->title() . ' ' . $edition->format_name() ); ?>" <?php disabled( (bool) OBM_Validator::book_errors( $edition ) ); ?>>
							</th>
							<td class="column-primary">
								<a class="row-title" href="<?php echo esc_url( (string) get_edit_post_link( $edition->edit_id() ) ); ?>"><?php echo esc_html( $edition->title() ); ?></a>
								<?php if ( '' !== $edition->unpublished_label() ) : ?>
									— <span class="post-state"><?php echo esc_html( $edition->unpublished_label() ); ?></span>
								<?php endif; ?>
								<button type="button" class="toggle-row"><span class="screen-reader-text"><?php esc_html_e( 'Show more details', 'onix-book-manager' ); ?></span></button>
							</td>
							<td data-colname="<?php esc_attr_e( 'Format', 'onix-book-manager' ); ?>"><?php echo esc_html( $edition->format_name() ); ?></td>
							<td data-colname="<?php esc_attr_e( 'ISBN', 'onix-book-manager' ); ?>"><?php echo esc_html( $edition->identifier() ); ?></td>
							<td data-colname="<?php esc_attr_e( 'Price without VAT', 'onix-book-manager' ); ?>"><?php echo '' === $edition->price_excluding_vat() ? '–' : wp_kses_post( wc_price( (float) $edition->price_excluding_vat() ) ); ?></td>
							<td data-colname="<?php esc_attr_e( 'Status', 'onix-book-manager' ); ?>"><?php OBM_Export::render_result( $edition ); ?></td>
							<td data-colname="<?php esc_attr_e( 'Last sent', 'onix-book-manager' ); ?>"><?php OBM_Export::render_sent( $edition ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p>
				<button type="submit" name="destination" value="bogportalen" class="button button-primary" <?php disabled( $settings_errors || ! OBM_Bogportalen_Api::is_configured() ); ?>><?php esc_html_e( 'Send to Bogportalen', 'onix-book-manager' ); ?></button>
				<button type="submit" name="destination" value="file" class="button" <?php disabled( (bool) $settings_errors ); ?>><?php esc_html_e( 'Download ONIX file', 'onix-book-manager' ); ?></button>
			</p>
			<?php if ( ! OBM_Bogportalen_Api::is_configured() ) : ?>
				<p><a href="<?php echo esc_url( OBM_Settings::url() ); ?>"><?php esc_html_e( 'Enter the API login from DBK to send books directly.', 'onix-book-manager' ); ?></a></p>
			<?php endif; ?>
		</form>
	<?php endif; ?>
</div>
