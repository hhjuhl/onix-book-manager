<?php
/**
 * Press sheet, a complete page without the theme.
 *
 * @package Onix_Book_Manager
 */

defined( 'ABSPATH' ) || exit;

$obm_product = wc_get_product( get_queried_object_id() );
if ( ! $obm_product ) {
	return;
}
$obm_book    = new OBM_Book( $obm_product );
$obm_cover   = $obm_book->cover_id();
$obm_file    = $obm_cover ? wp_get_original_image_url( $obm_cover ) : false;
$obm_contact = OBM_Settings::get( 'press_contact' );
$obm_public  = 'publish' === $obm_product->get_status();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?php echo esc_html( $obm_book->title() . ' – ' . __( 'Press sheet', 'onix-book-manager' ) ); ?></title>
	<style>
		body { margin: 0; color: #1d1d1d; background: #fff; font: 16px/1.5 Georgia, "Times New Roman", serif; }
		main { max-width: 800px; margin: 0 auto; padding: 24px; }
		h1 { margin: 0; font-size: 32px; line-height: 1.2; }
		h2 { margin: 28px 0 8px; font-size: 20px; break-after: avoid; }
		a { color: inherit; }
		.subtitle { margin: 4px 0 0; font-size: 20px; }
		.actions, table, .contact { font-family: system-ui, sans-serif; font-size: 14px; }
		.actions { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 24px; }
		.actions button { padding: 8px 14px; font: inherit; cursor: pointer; }
		.top { display: grid; grid-template-columns: 240px 1fr; gap: 28px; margin-top: 20px; }
		.top img { display: block; width: 100%; height: auto; }
		table { width: 100%; border-collapse: collapse; }
		th, td { padding: 6px 0; border-bottom: 1px solid #ddd; text-align: left; vertical-align: top; }
		th { width: 9em; padding-right: 12px; font-weight: 600; }
		blockquote { margin: 0 0 16px; break-inside: avoid; }
		blockquote p { margin: 0; font-style: italic; }
		ul { margin: 0; padding: 0; list-style: none; }
		li { margin-bottom: 6px; break-inside: avoid; }
		.contact { margin-top: 28px; padding-top: 12px; border-top: 2px solid #1d1d1d; break-inside: avoid; }
		@media (max-width: 600px) { .top { grid-template-columns: 1fr; } .top img { max-width: 240px; } }
		@media print { @page { margin: 18mm; } main { max-width: none; padding: 0; } .actions { display: none; } body { font-size: 11pt; } }
	</style>
</head>
<body>
<main>
	<div class="actions">
		<button type="button" onclick="window.print()"><?php esc_html_e( 'Print or save as PDF', 'onix-book-manager' ); ?></button>
		<?php if ( $obm_file ) : ?>
			<a href="<?php echo esc_url( $obm_file ); ?>" download><?php esc_html_e( 'Download the cover', 'onix-book-manager' ); ?></a>
		<?php endif; ?>
		<?php if ( ! $obm_public ) : ?>
			<span><?php esc_html_e( 'The book is not published. Send this sheet as a PDF, because others cannot open the link yet.', 'onix-book-manager' ); ?></span>
		<?php endif; ?>
	</div>

	<h1><?php echo esc_html( $obm_book->title() ); ?></h1>
	<?php if ( '' !== $obm_book->get( 'subtitle' ) ) : ?>
		<p class="subtitle"><?php echo esc_html( $obm_book->get( 'subtitle' ) ); ?></p>
	<?php endif; ?>

	<div class="top">
		<div><?php echo wp_get_attachment_image( $obm_cover, 'large', false, array( 'loading' => 'eager' ) ); ?></div>
		<table>
			<?php foreach ( OBM_Press_Sheet::facts( $obm_product ) as $obm_fact ) : ?>
				<tr><th scope="row"><?php echo wp_kses_post( $obm_fact['label'] ); ?></th><td><?php echo wp_kses_post( $obm_fact['value'] ); ?></td></tr>
			<?php endforeach; ?>
		</table>
	</div>

	<?php if ( '' !== $obm_book->description() ) : ?>
		<h2><?php esc_html_e( 'About the book', 'onix-book-manager' ); ?></h2>
		<?php echo wp_kses_post( $obm_book->description() ); ?>
	<?php endif; ?>

	<?php if ( $obm_book->quotes() ) : ?>
		<h2><?php esc_html_e( 'In the press', 'onix-book-manager' ); ?></h2>
		<?php OBM_Frontend::render_quotes( $obm_book ); ?>
	<?php endif; ?>

	<?php if ( $obm_book->contents() ) : ?>
		<h2><?php esc_html_e( 'Contents', 'onix-book-manager' ); ?></h2>
		<?php OBM_Frontend::render_contents( $obm_book ); ?>
	<?php endif; ?>

	<div class="contact">
		<?php if ( '' !== $obm_contact ) : ?>
			<strong><?php esc_html_e( 'Press contact', 'onix-book-manager' ); ?></strong><br>
			<?php echo nl2br( esc_html( $obm_contact ) ); ?><br>
		<?php endif; ?>
		<?php if ( $obm_public ) : ?>
			<a href="<?php echo esc_url( $obm_product->get_permalink() ); ?>"><?php echo esc_html( $obm_product->get_permalink() ); ?></a>
		<?php endif; ?>
	</div>
</main>
</body>
</html>
