<?php
/**
 * A member's own items, plus the items they have saved.
 *
 * Override by copying to yourtheme/ppauction/my-listings.php.
 *
 * @package PremiumPress
 *
 * @var array{user_id:int} $args
 */

defined( 'ABSPATH' ) || exit;

$ppauction_profile = PPAuction_Profiles::current();
$ppauction_submit  = PPAuction_Pages::url( 'submit' );
$ppauction_items   = get_posts(
	array(
		'post_type'      => PPAuction_Post_Types::TYPE,
		'post_status'    => array( 'publish', 'pending', 'draft' ),
		'author'         => (int) $args['user_id'],
		'posts_per_page' => 100,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);
$ppauction_saved = PPAuction_Engage::favourite_ids( (int) $args['user_id'] );
?>
<div class="ppd ppd-account">
	<div class="ppd-account__head">
		<?php /* translators: %s: plural item name, e.g. Listings */ ?>
		<h2 class="ppd-account__title"><?php echo esc_html( sprintf( __( 'Your %s', 'premiumpress-auction' ), mb_strtolower( (string) $ppauction_profile['plural'] ) ) ); ?></h2>
		<?php if ( '' !== $ppauction_submit ) : ?>
			<?php /* translators: %s: item name */ ?>
			<a class="ppd-button wp-element-button" href="<?php echo esc_url( $ppauction_submit ); ?>"><?php echo esc_html( isset( $ppauction_profile['add_title'] ) ? (string) $ppauction_profile['add_title'] : sprintf( __( 'Add a %s', 'premiumpress-auction' ), mb_strtolower( (string) $ppauction_profile['singular'] ) ) ); ?></a>
		<?php endif; ?>
	</div>

	<?php if ( ! $ppauction_items ) : ?>
		<?php /* translators: %s: plural item name */ ?>
		<p class="ppd-empty"><?php echo esc_html( sprintf( __( 'You haven\'t added any %s yet.', 'premiumpress-auction' ), mb_strtolower( (string) $ppauction_profile['plural'] ) ) ); ?></p>
	<?php else : ?>
		<ul class="ppd-account__list">
			<?php
			foreach ( $ppauction_items as $ppauction_item ) :
				$ppauction_id      = (int) $ppauction_item->ID;
				$ppauction_expired = PPAuction_Lifecycle::is_expired( $ppauction_id );
				$ppauction_exp     = PPAuction_Lifecycle::expires( $ppauction_id );
				if ( $ppauction_expired ) {
					$ppauction_state = array( 'expired', __( 'Expired', 'premiumpress-auction' ) );
				} elseif ( 'pending' === $ppauction_item->post_status ) {
					$ppauction_state = array( 'pending', __( 'Waiting for approval', 'premiumpress-auction' ) );
				} elseif ( 'draft' === $ppauction_item->post_status ) {
					$ppauction_state = array( 'draft', __( 'Draft', 'premiumpress-auction' ) );
				} else {
					$ppauction_state = (array) apply_filters( 'ppauction_account_state', array(), $ppauction_id );
				}
				if ( ! $ppauction_state ) {
					$ppauction_state = array( 'live', __( 'Live', 'premiumpress-auction' ) );
				}
				$ppauction_img = PPAuction_Listing::primary_image_id( $ppauction_id );
				?>
				<li class="ppd-account__item">
					<span class="ppd-account__thumb"><?php echo $ppauction_img ? wp_get_attachment_image( $ppauction_img, 'thumbnail' ) : ''; ?></span>
					<span class="ppd-account__main">
						<strong><?php echo esc_html( get_the_title( $ppauction_item ) ); ?></strong>
						<span class="ppd-account__meta">
							<span class="ppd-status ppd-status--<?php echo esc_attr( $ppauction_state[0] ); ?>"><?php echo esc_html( $ppauction_state[1] ); ?></span>
							<?php if ( $ppauction_exp && ! $ppauction_expired ) : ?>
								<?php /* translators: %s: date */ ?>
								<span><?php echo esc_html( sprintf( __( 'Expires %s', 'premiumpress-auction' ), wp_date( (string) get_option( 'date_format' ), $ppauction_exp ) ) ); ?></span>
							<?php endif; ?>
						</span>
					</span>
					<span class="ppd-account__actions">
						<?php if ( 'publish' === $ppauction_item->post_status ) : ?>
							<a href="<?php echo esc_url( (string) get_permalink( $ppauction_item ) ); ?>"><?php esc_html_e( 'View', 'premiumpress-auction' ); ?></a>
						<?php endif; ?>
						<?php if ( '' !== $ppauction_submit ) : ?>
							<a href="<?php echo esc_url( add_query_arg( 'edit', $ppauction_id, $ppauction_submit ) ); ?>"><?php esc_html_e( 'Edit', 'premiumpress-auction' ); ?></a>
						<?php endif; ?>
						<?php do_action( 'ppauction_account_item_actions', $ppauction_id, $ppauction_item ); ?>
						<?php if ( $ppauction_expired ) : ?>
							<a href="<?php echo esc_url( PPAuction_Submit::item_url( $ppauction_id, 'renew' ) ); ?>"><?php esc_html_e( 'Renew', 'premiumpress-auction' ); ?></a>
						<?php endif; ?>
						<?php /* translators: %s: item title */ ?>
						<a class="ppd-account__delete" href="<?php echo esc_url( PPAuction_Submit::item_url( $ppauction_id, 'delete' ) ); ?>" data-ppd-confirm="<?php echo esc_attr( sprintf( __( 'Delete "%s"? This can\'t be undone from here.', 'premiumpress-auction' ), get_the_title( $ppauction_item ) ) ); ?>"><?php esc_html_e( 'Delete', 'premiumpress-auction' ); ?></a>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php do_action( 'ppauction_account_after_items', (int) $args['user_id'] ); ?>

	<h2 class="ppd-account__title ppd-account__title--saved"><?php esc_html_e( 'Saved', 'premiumpress-auction' ); ?></h2>
	<?php
	// Saved items that are no longer published (deleted, expired, waiting for approval) are left out by the
	// query, so show the hint whenever nothing is left to list, not only when nothing was saved.
	$ppauction_q = $ppauction_saved
		? new WP_Query(
			array(
				'post_type'      => PPAuction_Post_Types::TYPE,
				'post_status'    => 'publish',
				'post__in'       => $ppauction_saved,
				'orderby'        => 'post__in',
				'posts_per_page' => 48,
			)
		)
		: null;
	?>
	<?php if ( ! $ppauction_q || ! $ppauction_q->have_posts() ) : ?>
		<p class="ppd-empty"><?php esc_html_e( 'Tap the heart on anything you like to save it here.', 'premiumpress-auction' ); ?></p>
	<?php else : ?>
		<?php echo PPAuction_Listings_Grid::cards( $ppauction_q, false, 3 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates escape. ?>
	<?php endif; ?>
</div>
