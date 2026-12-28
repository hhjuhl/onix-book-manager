<?php
/**
 * Release plan screen.
 *
 * @package Onix_Book_Manager
 *
 * @var array<int,array{product:WC_Product,date:string}>   $books    Books in the plan.
 * @var array<int,array{prefix:string,valid:bool}>         $series   ISBN series.
 * @var array<int|string,int[]>                            $used     Products by ISBN.
 * @var array<int|string,string>                           $reserved Notes by ISBN.
 */

defined( 'ABSPATH' ) || exit;

$obm_today   = current_time( 'Ymd' );
$obm_columns = array(
	'isbn'        => __( 'ISBN', 'onix-book-manager' ),
	'cover'       => __( 'Cover', 'onix-book-manager' ),
	'bogportalen' => __( 'Bogportalen', 'onix-book-manager' ),
);
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Release plan', 'onix-book-manager' ); ?></h1>
	<a class="page-title-action" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>"><?php esc_html_e( 'Add book', 'onix-book-manager' ); ?></a>
	<hr class="wp-header-end">
	<p>
		<?php
		/* translators: %d: number of days */
		echo esc_html( sprintf( __( 'Forthcoming books, and books published in the last %d days. A draft is shown as soon as its product type is Book.', 'onix-book-manager' ), OBM_Plan::DAYS ) );
		?>
	</p>

	<?php if ( ! $books ) : ?>
		<p><?php esc_html_e( 'No books are planned.', 'onix-book-manager' ); ?></p>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="obm_save_tasks">
			<?php wp_nonce_field( 'obm_save_tasks' ); ?>
			<table class="wp-list-table widefat fixed striped obm-table">
				<thead>
					<tr>
						<th scope="col" class="column-primary"><?php esc_html_e( 'Title', 'onix-book-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Publication date', 'onix-book-manager' ); ?></th>
						<?php foreach ( array_merge( $obm_columns, OBM_Plan::tasks() ) as $obm_label ) : ?>
							<th scope="col"><?php echo esc_html( $obm_label ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $books as $obm_row ) :
						$obm_product = $obm_row['product'];
						$obm_id      = $obm_product->get_id();
						$obm_title   = ( new OBM_Book( $obm_product ) )->title();
						$obm_status  = 'publish' === $obm_product->get_status( 'edit' ) ? null : get_post_status_object( $obm_product->get_status( 'edit' ) );
						$obm_done    = OBM_Plan::done( $obm_product );
						$obm_date    = $obm_row['date'];
						$obm_is_out  = $obm_date && $obm_date <= $obm_today;
						// What is missing after publication is urgent.
						$obm_missing = $obm_is_out ? 'obm-error' : 'obm-warning';
						?>
						<tr>
							<td class="column-primary">
								<a href="<?php echo esc_url( (string) get_edit_post_link( $obm_id, 'raw' ) ); ?>"><strong><?php echo esc_html( '' !== $obm_title ? $obm_title : __( '(no title)', 'onix-book-manager' ) ); ?></strong></a>
								<?php if ( $obm_status ) : ?>
									— <span class="post-state"><?php echo esc_html( (string) $obm_status->label ); ?></span>
								<?php endif; ?>
								<button type="button" class="toggle-row"><span class="screen-reader-text"><?php esc_html_e( 'Show more details', 'onix-book-manager' ); ?></span></button>
							</td>
							<td data-colname="<?php esc_attr_e( 'Publication date', 'onix-book-manager' ); ?>">
								<?php if ( ! $obm_date ) : ?>
									<span class="obm-warning"><?php esc_html_e( 'Missing', 'onix-book-manager' ); ?></span>
								<?php else : ?>
									<?php echo esc_html( date_i18n( wc_date_format(), (int) strtotime( $obm_date ) ) ); ?><br>
									<small>
										<?php
										$obm_days = (int) round( ( (int) strtotime( $obm_date ) - (int) strtotime( $obm_today ) ) / DAY_IN_SECONDS );
										if ( $obm_days > 0 ) {
											/* translators: %d: number of days */
											echo esc_html( sprintf( _n( 'In %d day', 'In %d days', $obm_days, 'onix-book-manager' ), $obm_days ) );
										} else {
											echo esc_html( 0 === $obm_days ? __( 'Today', 'onix-book-manager' ) : __( 'Published', 'onix-book-manager' ) );
										}
										?>
									</small>
								<?php endif; ?>
							</td>
							<?php foreach ( OBM_Plan::checks( $obm_product ) as $obm_key => $obm_check ) : ?>
								<td data-colname="<?php echo esc_attr( $obm_columns[ $obm_key ] ); ?>">
									<?php if ( $obm_check['url'] ) : ?>
										<a class="<?php echo esc_attr( $obm_missing ); ?>" href="<?php echo esc_url( $obm_check['url'] ); ?>"><?php echo esc_html( $obm_check['text'] ); ?></a>
									<?php else : ?>
										<span class="<?php echo $obm_check['done'] ? 'obm-ready' : ''; ?>"><?php echo esc_html( $obm_check['text'] ); ?></span>
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
							<?php foreach ( OBM_Plan::tasks() as $obm_task => $obm_label ) : ?>
								<td data-colname="<?php echo esc_attr( $obm_label ); ?>">
									<input type="hidden" name="before[<?php echo (int) $obm_id; ?>][<?php echo esc_attr( $obm_task ); ?>]" value="<?php echo isset( $obm_done[ $obm_task ] ) ? '1' : '0'; ?>">
									<label>
										<input type="checkbox" name="after[<?php echo (int) $obm_id; ?>][<?php echo esc_attr( $obm_task ); ?>]" value="1" <?php checked( isset( $obm_done[ $obm_task ] ) ); ?>>
										<span class="screen-reader-text"><?php echo esc_html( $obm_title . ': ' . $obm_label ); ?></span>
										<?php echo isset( $obm_done[ $obm_task ] ) ? esc_html( date_i18n( wc_date_format(), (int) strtotime( $obm_done[ $obm_task ] ) ) ) : ''; ?>
									</label>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save plan', 'onix-book-manager' ); ?></button>
				<a href="https://pro.kb.dk/en/legal-deposit/books" target="_blank" rel="noopener"><?php esc_html_e( 'Rules for legal deposit at the Royal Danish Library', 'onix-book-manager' ); ?></a>
			</p>
		</form>
	<?php endif; ?>

	<h2 id="obm-isbn"><?php esc_html_e( 'ISBN numbers', 'onix-book-manager' ); ?></h2>
	<?php if ( ! $series ) : ?>
		<p>
			<?php esc_html_e( 'Enter your ISBN series in the settings to see which numbers are used and free.', 'onix-book-manager' ); ?>
			<a href="<?php echo esc_url( OBM_Settings::url() ); ?>"><?php esc_html_e( 'Open settings', 'onix-book-manager' ); ?></a>
		</p>
	<?php endif; ?>
	<?php
	$obm_next = '';
	foreach ( $series as $obm_series ) :
		if ( ! $obm_series['valid'] ) :
			?>
			<div class="notice notice-warning inline"><p>
				<?php
				/* translators: %s: ISBN series */
				echo esc_html( sprintf( __( 'The ISBN series %s is not valid. It must start with 978 or 979 and have 9 to 11 digits.', 'onix-book-manager' ), $obm_series['prefix'] ) );
				?>
				<a href="<?php echo esc_url( OBM_Settings::url() ); ?>"><?php esc_html_e( 'Open settings', 'onix-book-manager' ); ?></a>
			</p></div>
			<?php
			continue;
		endif;
		$obm_numbers = OBM_Isbn_List::numbers( $obm_series['prefix'] );
		$obm_free    = array_values( array_filter( $obm_numbers, static fn( string $isbn ): bool => ! isset( $used[ $isbn ] ) && ! isset( $reserved[ $isbn ] ) ) );
		$obm_taken   = array_diff( $obm_numbers, $obm_free );
		$obm_suggest = OBM_Isbn_List::next( $obm_free, $obm_taken );
		$obm_next    = '' !== $obm_next ? $obm_next : $obm_suggest;
		?>
		<h3><?php echo esc_html( $obm_series['prefix'] ); ?></h3>
		<p>
			<?php
			/* translators: 1: number of taken ISBN numbers, 2: number of free ISBN numbers */
			echo esc_html( sprintf( __( 'Taken: %1$d. Free: %2$d.', 'onix-book-manager' ), count( $obm_taken ), count( $obm_free ) ) );
			?>
		</p>
		<?php if ( $obm_free ) : ?>
			<details class="obm-free">
				<summary>
					<?php
					/* translators: %s: ISBN */
					echo esc_html( sprintf( __( 'Next free number: %s. Show all free numbers', 'onix-book-manager' ), $obm_suggest ) );
					?>
				</summary>
				<p><?php echo wp_kses( implode( '<br>', $obm_free ), array( 'br' => array() ) ); ?></p>
			</details>
		<?php endif; ?>
		<?php if ( $obm_taken ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="obm_isbn">
				<?php wp_nonce_field( 'obm_isbn' ); ?>
				<table class="widefat striped obm-isbn-table">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'ISBN', 'onix-book-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Used by', 'onix-book-manager' ); ?></th>
					</tr></thead>
					<tbody>
						<?php foreach ( $obm_taken as $obm_isbn ) : ?>
							<tr>
								<td><?php echo esc_html( $obm_isbn ); ?></td>
								<td>
									<?php
									foreach ( $used[ $obm_isbn ] ?? array() as $obm_user ) :
										$obm_post = get_post( $obm_user );
										if ( ! $obm_post ) {
											continue;
										}
										// Trashed products have no edit link.
										$obm_link = (string) get_edit_post_link( $obm_post->post_parent ? $obm_post->post_parent : $obm_user, 'raw' );
										$obm_name = html_entity_decode( $obm_post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
										?>
										<div>
											<?php if ( 'trash' === $obm_post->post_status || '' === $obm_link ) : ?>
												<?php echo esc_html( $obm_name . ( 'trash' === $obm_post->post_status ? ' (' . __( 'in the trash', 'onix-book-manager' ) . ')' : '' ) ); ?>
											<?php else : ?>
												<a href="<?php echo esc_url( $obm_link ); ?>"><?php echo esc_html( $obm_name ); ?></a>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
									<?php if ( isset( $reserved[ $obm_isbn ] ) ) : ?>
										<div>
											<?php
											/* translators: %s: what the ISBN is reserved for */
											echo esc_html( '' !== $reserved[ $obm_isbn ] ? sprintf( __( 'Reserved: %s', 'onix-book-manager' ), $reserved[ $obm_isbn ] ) : __( 'Reserved', 'onix-book-manager' ) );
											?>
											<button type="submit" name="release" value="<?php echo esc_attr( $obm_isbn ); ?>" class="button-link button-link-delete">
												<?php esc_html_e( 'Remove', 'onix-book-manager' ); ?><span class="screen-reader-text"> <?php echo esc_html( $obm_isbn ); ?></span>
											</button>
										</div>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</form>
		<?php endif; ?>
	<?php endforeach; ?>

	<?php if ( '' !== $obm_next ) : ?>
		<h3><?php esc_html_e( 'Reserve ISBN numbers', 'onix-book-manager' ); ?></h3>
		<p><?php esc_html_e( 'Use this for planned books, and for numbers used on books that are not in the shop.', 'onix-book-manager' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="obm-reserve">
			<input type="hidden" name="action" value="obm_isbn">
			<?php wp_nonce_field( 'obm_isbn' ); ?>
			<p>
				<label for="obm-reserve-isbn"><?php esc_html_e( 'ISBN, one on each line', 'onix-book-manager' ); ?></label><br>
				<textarea id="obm-reserve-isbn" name="isbn" rows="3" class="regular-text" required><?php echo esc_textarea( $obm_next ); ?></textarea>
			</p>
			<p>
				<label for="obm-reserve-note"><?php esc_html_e( 'Used for', 'onix-book-manager' ); ?></label><br>
				<input type="text" id="obm-reserve-note" name="note" class="regular-text" required>
			</p>
			<p><button type="submit" class="button"><?php esc_html_e( 'Reserve', 'onix-book-manager' ); ?></button></p>
		</form>
	<?php endif; ?>
</div>
