<?php
/**
 * One listing card in a grid.
 *
 * Override by copying to yourtheme/ppauction/card.php.
 *
 * @package PremiumPress
 *
 * @var array{post_id:int, excerpt:bool, distance?:string} $args
 */

defined( 'ABSPATH' ) || exit;

$ppauction_id    = (int) $args['post_id'];
$ppauction_link  = get_permalink( $ppauction_id );
$ppauction_img   = PPAuction_Listing::primary_image_id( $ppauction_id );
$ppauction_cat   = PPAuction_Listing::category( $ppauction_id );
$ppauction_place = PPAuction_Listing::place( $ppauction_id );
$ppauction_open  = PPAuction_Profiles::has_section( 'hours' ) ? PPAuction_Listing::open_now( $ppauction_id ) : null;

// A password-protected item shows its title only until the password is given.
$ppauction_locked = post_password_required( $ppauction_id );
if ( $ppauction_locked ) {
	$ppauction_place = '';
}

// Profile fields marked for cards, e.g. Price and Condition on a classifieds site.
$ppauction_facts = array();
foreach ( PPAuction_Profiles::fields() as $ppauction_key => $ppauction_field ) {
	if ( ! empty( $ppauction_field['card'] ) && ! $ppauction_locked ) {
		$ppauction_value = PPAuction_Profiles::display( (int) $ppauction_id, $ppauction_key, $ppauction_field );
		if ( '' !== $ppauction_value ) {
			$ppauction_facts[] = $ppauction_value;
		}
	}
}

// Built-in design: the PremiumPress Directory theme's card.
if ( PPAuction_Design::is_builtin() ) :
	$ppauction_stats = PPAuction_Engage::stats( $ppauction_id );
	?>
	<article class="ppd-card ppd-card--theme">
		<a class="ppd-card__media" href="<?php echo esc_url( (string) $ppauction_link ); ?>" tabindex="-1" aria-hidden="true">
			<?php if ( $ppauction_img ) : ?>
				<?php echo wp_get_attachment_image( $ppauction_img, 'medium_large', false, array( 'loading' => 'lazy' ) ); ?>
			<?php else : ?>
				<span class="ppd-card__placeholder"><svg viewBox="0 0 24 24" width="40" height="40" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg></span>
			<?php endif; ?>
			<?php if ( PPAuction_Lifecycle::is_featured( $ppauction_id ) ) : ?>
				<span class="ppd-pill ppd-pill--featured"><?php esc_html_e( 'Featured', 'premiumpress-auction' ); ?></span>
			<?php elseif ( $ppauction_cat ) : ?>
				<span class="ppd-pill"><?php echo esc_html( $ppauction_cat->name ); ?></span>
			<?php endif; ?>
			<?php if ( null !== $ppauction_open ) : ?>
				<span class="ppd-badge ppd-card__open <?php echo $ppauction_open ? 'is-open' : 'is-closed'; ?>"><?php echo $ppauction_open ? esc_html__( 'Open now', 'premiumpress-auction' ) : esc_html__( 'Closed', 'premiumpress-auction' ); ?></span>
			<?php endif; ?>
		</a>
		<?php echo PPAuction_Engage::fav_button( $ppauction_id, 'ppd-fav-form--card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fav_button(). ?>
		<div class="ppd-card__body">
			<div class="ppd-card__head">
				<h3 class="ppd-card__title"><a href="<?php echo esc_url( (string) $ppauction_link ); ?>"><?php echo esc_html( get_the_title( $ppauction_id ) ); ?></a></h3>
				<?php if ( $ppauction_stats['count'] ) : ?>
					<?php /* translators: %s: average rating */ ?>
					<span class="ppd-card__rating" aria-label="<?php echo esc_attr( sprintf( __( 'Rated %s out of 5', 'premiumpress-auction' ), number_format_i18n( $ppauction_stats['avg'], 1 ) ) ); ?>">&#9733; <?php echo esc_html( number_format_i18n( $ppauction_stats['avg'], 1 ) ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( ! empty( $args['excerpt'] ) && ! $ppauction_locked ) : ?>
				<p class="ppd-card__excerpt"><?php echo esc_html( wp_trim_words( has_excerpt( $ppauction_id ) ? get_the_excerpt( $ppauction_id ) : wp_strip_all_tags( (string) get_post_field( 'post_content', $ppauction_id ) ), 16 ) ); ?></p>
			<?php endif; ?>
			<div class="ppd-card__foot">
				<?php if ( $ppauction_facts ) : ?>
					<span class="ppd-card__price"><?php echo esc_html( implode( ' · ', $ppauction_facts ) ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $ppauction_place || ! empty( $args['distance'] ) ) : ?>
					<span class="ppd-card__place"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" d="M12 21s-7-6.3-7-12a7 7 0 0 1 14 0c0 5.7-7 12-7 12Z"/><circle cx="12" cy="9" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/></svg><?php echo esc_html( $ppauction_place ); ?><?php echo ! empty( $args['distance'] ) ? ' &middot; ' . esc_html( (string) $args['distance'] ) : ''; ?></span>
				<?php endif; ?>
				<a class="ppd-card__more" href="<?php echo esc_url( (string) $ppauction_link ); ?>"><?php esc_html_e( 'View details', 'premiumpress-auction' ); ?> &rarr;<span class="screen-reader-text"> <?php echo esc_html( get_the_title( $ppauction_id ) ); ?></span></a>
			</div>
		</div>
	</article>
	<?php
	return;
endif;
?>
<article class="ppd-card">
	<a class="ppd-card__media" href="<?php echo esc_url( (string) $ppauction_link ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $ppauction_img ) : ?>
			<?php echo wp_get_attachment_image( $ppauction_img, 'medium_large', false, array( 'loading' => 'lazy' ) ); ?>
		<?php else : ?>
			<span class="ppd-card__placeholder">
				<svg viewBox="0 0 24 24" width="40" height="40" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>
			</span>
		<?php endif; ?>
		<?php
		$ppauction_badge = (string) apply_filters( 'ppauction_card_badge', '', $ppauction_id );
		if ( '' !== $ppauction_badge ) :
			?>
			<span class="ppd-badge ppd-badge--status"><?php echo esc_html( $ppauction_badge ); ?></span>
		<?php elseif ( PPAuction_Lifecycle::is_featured( $ppauction_id ) ) : ?>
			<span class="ppd-badge ppd-badge--featured"><?php esc_html_e( 'Featured', 'premiumpress-auction' ); ?></span>
		<?php elseif ( null !== $ppauction_open ) : ?>
			<span class="ppd-badge <?php echo $ppauction_open ? 'is-open' : 'is-closed'; ?>"><?php echo $ppauction_open ? esc_html__( 'Open now', 'premiumpress-auction' ) : esc_html__( 'Closed', 'premiumpress-auction' ); ?></span>
		<?php endif; ?>
	</a>
	<?php echo PPAuction_Engage::fav_button( $ppauction_id, 'ppd-fav-form--card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fav_button(). ?>
	<div class="ppd-card__body">
		<?php if ( $ppauction_cat ) : ?>
			<p class="ppd-card__cat"><?php echo esc_html( $ppauction_cat->name ); ?></p>
		<?php endif; ?>
		<h3 class="ppd-card__title"><a href="<?php echo esc_url( (string) $ppauction_link ); ?>"><?php echo esc_html( get_the_title( $ppauction_id ) ); ?></a></h3>
		<?php if ( $ppauction_facts ) : ?>
			<p class="ppd-card__facts"><?php echo esc_html( implode( ' · ', $ppauction_facts ) ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $ppauction_place || ! empty( $args['distance'] ) ) : ?>
			<p class="ppd-card__place">
				<?php echo esc_html( $ppauction_place ); ?>
				<?php if ( ! empty( $args['distance'] ) ) : ?>
					<span class="ppd-card__distance"><?php echo esc_html( (string) $args['distance'] ); ?></span>
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<?php if ( ! empty( $args['excerpt'] ) && ! $ppauction_locked ) : ?>
			<p class="ppd-card__excerpt"><?php echo esc_html( wp_trim_words( has_excerpt( $ppauction_id ) ? get_the_excerpt( $ppauction_id ) : wp_strip_all_tags( (string) get_post_field( 'post_content', $ppauction_id ) ), 18 ) ); ?></p>
		<?php endif; ?>
	</div>
</article>
