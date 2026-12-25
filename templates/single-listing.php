<?php
/**
 * Single listing, laid out like the PremiumPress Directory theme's listing page:
 * a top bar (where you are, Save / Review / Share / Report), the main photo and
 * title on the left with numbered sections under them, a contact card on the
 * right (map, address, Send a message, Get directions), then related listings.
 *
 * On block themes the plugin's own template leaves the title and main photo to
 * this file ($args['full']); on classic themes the theme shows them itself.
 *
 * Override by copying to yourtheme/ppauction/single-listing.php.
 *
 * @package PremiumPress
 *
 * @var array{post_id:int, content:string, full?:bool} $args
 */

defined( 'ABSPATH' ) || exit;

$ppauction_id      = (int) $args['post_id'];
$ppauction_full    = ! empty( $args['full'] );
$ppauction_p       = PPAuction_Profiles::current();
$ppauction_images  = PPAuction_Listing::image_ids( $ppauction_id );
$ppauction_address = PPAuction_Profiles::has_section( 'location' ) ? PPAuction_Listing::address( $ppauction_id ) : '';
$ppauction_contact = PPAuction_Profiles::has_section( 'contact' );
$ppauction_phone   = $ppauction_contact ? (string) get_post_meta( $ppauction_id, 'phone', true ) : '';
$ppauction_email   = $ppauction_contact ? (string) get_post_meta( $ppauction_id, 'email', true ) : '';
$ppauction_website = $ppauction_contact ? (string) get_post_meta( $ppauction_id, 'website', true ) : '';
$ppauction_canmsg  = $ppauction_contact && '' !== PPAuction_Engage::contact_email( $ppauction_id ) && (int) get_post_field( 'post_author', $ppauction_id ) !== get_current_user_id()
	&& (bool) apply_filters( 'ppauction_show_contact', true, $ppauction_id );

// The active profile's own fields that have a value, e.g. Price range, Parking.
$ppauction_details = array();
$ppauction_catids  = wp_get_object_terms( $ppauction_id, PPAuction_Post_Types::TAX_CATEGORY, array( 'fields' => 'ids' ) );
$ppauction_catids  = is_array( $ppauction_catids ) ? array_map( 'intval', $ppauction_catids ) : array();
foreach ( PPAuction_Profiles::fields() as $ppauction_key => $ppauction_field ) {
	if ( ! PPAuction_Fields::applies( (array) $ppauction_field, $ppauction_catids ) ) {
		continue;
	}
	// Private fields (an auction's reserve) and fields shown elsewhere stay out of the list.
	if ( ! empty( $ppauction_field['private'] ) || ( isset( $ppauction_field['detail'] ) && ! $ppauction_field['detail'] ) ) {
		continue;
	}
	$ppauction_value = PPAuction_Profiles::display( (int) $ppauction_id, $ppauction_key, $ppauction_field );
	if ( '' !== $ppauction_value ) {
		$ppauction_details[ (string) $ppauction_field['label'] ] = $ppauction_value;
	}
}
$ppauction_hours  = PPAuction_Profiles::has_section( 'hours' ) ? PPAuction_Meta::hours( $ppauction_id ) : array();
$ppauction_open   = PPAuction_Listing::open_now( $ppauction_id );
$ppauction_cats   = get_the_terms( $ppauction_id, PPAuction_Post_Types::TAX_CATEGORY );
$ppauction_cats   = is_array( $ppauction_cats ) ? $ppauction_cats : array();
$ppauction_locs   = get_the_terms( $ppauction_id, PPAuction_Post_Types::TAX_LOCATION );
$ppauction_locs   = is_array( $ppauction_locs ) ? $ppauction_locs : array();
$ppauction_point  = PPAuction_Profiles::has_section( 'location' ) ? PPAuction_Map::point( $ppauction_id ) : null;
$ppauction_rating = PPAuction_Engage::stats( $ppauction_id );
$ppauction_place  = PPAuction_Listing::place( $ppauction_id );
$ppauction_dir    = PPAuction_Pages::url( 'directory' );

// Main photo: on block themes this page shows it; on classic themes the theme does.
$ppauction_featured = (int) get_post_thumbnail_id( $ppauction_id );
$ppauction_hero     = $ppauction_full ? ( $ppauction_featured ? $ppauction_featured : (int) ( $ppauction_images[0] ?? 0 ) ) : $ppauction_featured;
$ppauction_gallery  = array_values(
	array_filter(
		$ppauction_images,
		static function ( $id ) use ( $ppauction_hero ) {
			return (int) $id !== $ppauction_hero;
		}
	)
);

// Related: others in the same category, newest first.
$ppauction_related = array();
if ( $ppauction_catids ) {
	$ppauction_related = get_posts(
		array(
			'post_type'           => PPAuction_Post_Types::TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => 4,
			'post__not_in'        => array( $ppauction_id ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- one id, four rows.
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => PPAuction_Post_Types::TAX_CATEGORY,
					'terms'    => $ppauction_catids,
				),
			),
		)
	);
}

$ppauction_icon = static function ( string $name ): string {
	$paths = array(
		'pin'    => 'M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z',
		'phone'  => 'M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1L6.6 10.8Z',
		'mail'   => 'M4 5h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Zm0 2v.5l8 5 8-5V7H4Zm16 2.85-7.47 4.67a1 1 0 0 1-1.06 0L4 9.85V17h16V9.85Z',
		'globe'  => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm6.93 6h-2.95a15.6 15.6 0 0 0-1.38-3.56A8.03 8.03 0 0 1 18.93 8ZM12 4.04c.83 1.2 1.48 2.53 1.91 3.96h-3.82c.43-1.43 1.08-2.76 1.91-3.96ZM4.26 14a8.2 8.2 0 0 1 0-4h3.38a16.5 16.5 0 0 0 0 4H4.26Zm.81 2h2.95c.32 1.25.78 2.45 1.38 3.56A8 8 0 0 1 5.07 16Zm2.95-8H5.07a8 8 0 0 1 4.33-3.56A15.6 15.6 0 0 0 8.02 8ZM12 19.96A14.1 14.1 0 0 1 10.09 16h3.82A14.1 14.1 0 0 1 12 19.96ZM14.34 14H9.66a14.7 14.7 0 0 1 0-4h4.68a14.7 14.7 0 0 1 0 4Zm.26 5.56c.6-1.11 1.06-2.31 1.38-3.56h2.95a8.03 8.03 0 0 1-4.33 3.56ZM16.36 14a16.5 16.5 0 0 0 0-4h3.38a8.2 8.2 0 0 1 0 4h-3.38Z',
		'chat'   => 'M4 4h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H8l-4 4V6a2 2 0 0 1 2-2Zm0 2v11.17L7.17 16H20V6H4Z',
		'nav'    => 'M21 3 3 10.53v.98l6.84 2.65L12.48 21h.98L21 3Z',
		'star'   => 'M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21 12 17.27Z',
		'share'  => 'M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7a3.3 3.3 0 0 0 0-1.39l7.05-4.11A3 3 0 1 0 15 5c0 .24.04.47.09.7L8.04 9.81a3 3 0 1 0 0 4.38l7.12 4.16c-.05.21-.08.43-.08.65A2.92 2.92 0 1 0 18 16.08Z',
		'flag'   => 'M14.4 6 14 4H5v17h2v-7h5.6l.4 2h7V6h-5.6Z',
		'pencil' => 'M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25Zm17.71-10.21a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83Z',
	);
	return '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . esc_attr( $paths[ $name ] ?? '' ) . '"/></svg>';
};
$ppauction_svg = array(
	'svg'  => array(
		'viewbox'     => true,
		'width'       => true,
		'height'      => true,
		'aria-hidden' => true,
		'focusable'   => true,
	),
	'path' => array(
		'fill' => true,
		'd'    => true,
	),
);
?>
<div class="ppd ppd-single<?php echo $ppauction_full ? ' is-full' : ''; ?>">
	<?php echo PPAuction_Engage::flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in flash(). ?>

	<div class="ppd-single__top">
		<nav class="ppd-crumbs" aria-label="<?php esc_attr_e( 'You are here', 'premiumpress-auction' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'premiumpress-auction' ); ?></a>
			<?php if ( '' !== $ppauction_dir ) : ?>
				<span aria-hidden="true">&rsaquo;</span><a href="<?php echo esc_url( $ppauction_dir ); ?>"><?php echo esc_html( (string) $ppauction_p['menu'] ); ?></a>
			<?php endif; ?>
			<?php if ( $ppauction_cats ) : ?>
				<span aria-hidden="true">&rsaquo;</span><a href="<?php echo esc_url( (string) get_term_link( $ppauction_cats[0] ) ); ?>"><?php echo esc_html( $ppauction_cats[0]->name ); ?></a>
			<?php endif; ?>
			<span aria-hidden="true">&rsaquo;</span><span aria-current="page"><?php echo esc_html( get_the_title( $ppauction_id ) ); ?></span>
		</nav>
		<div class="ppd-actions">
			<?php echo PPAuction_Engage::fav_button( $ppauction_id, 'ppd-fav-form--single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fav_button(). ?>
			<?php if ( PPAuction_Engage::reviews_on() ) : ?>
				<a class="ppd-action" href="#ppd-reviews"><?php echo wp_kses( $ppauction_icon( 'pencil' ), $ppauction_svg ); ?><span><?php esc_html_e( 'Review', 'premiumpress-auction' ); ?></span></a>
			<?php endif; ?>
			<button type="button" class="ppd-action" data-ppd-share data-url="<?php echo esc_url( (string) get_permalink( $ppauction_id ) ); ?>" data-title="<?php echo esc_attr( get_the_title( $ppauction_id ) ); ?>" data-done="<?php esc_attr_e( 'Link copied', 'premiumpress-auction' ); ?>"><?php echo wp_kses( $ppauction_icon( 'share' ), $ppauction_svg ); ?><span><?php esc_html_e( 'Share', 'premiumpress-auction' ); ?></span></button>
			<a class="ppd-action" href="#ppd-report" data-ppd-open-report><?php echo wp_kses( $ppauction_icon( 'flag' ), $ppauction_svg ); ?><span><?php esc_html_e( 'Report', 'premiumpress-auction' ); ?></span></a>
		</div>
	</div>

	<div class="ppd-single__layout">
		<?php if ( $ppauction_hero && $ppauction_full ) : ?>
			<figure class="ppd-single__hero">
				<?php echo wp_get_attachment_image( $ppauction_hero, 'large', false, array( 'fetchpriority' => 'high' ) ); ?>
			</figure>
		<?php endif; ?>

		<div class="ppd-single__head">
			<?php if ( $ppauction_gallery ) : ?>
				<div class="ppd-gallery">
					<?php foreach ( $ppauction_gallery as $ppauction_img ) : ?>
						<a class="ppd-gallery__item" href="<?php echo esc_url( (string) wp_get_attachment_image_url( $ppauction_img, 'large' ) ); ?>">
							<?php echo wp_get_attachment_image( $ppauction_img, 'medium_large', false, array( 'loading' => 'lazy' ) ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $ppauction_full ) : ?>
				<h1 class="ppd-single__title"><?php echo esc_html( get_the_title( $ppauction_id ) ); ?></h1>
			<?php endif; ?>
			<?php
			// The price (or salary) under the title, for site types that have one on their cards.
			$ppauction_price = '';
			foreach ( PPAuction_Profiles::fields() as $ppauction_key => $ppauction_field ) {
				if ( ! empty( $ppauction_field['money'] ) && ! empty( $ppauction_field['card'] ) ) {
					$ppauction_price = PPAuction_Profiles::display( (int) $ppauction_id, (string) $ppauction_key, (array) $ppauction_field );
					break;
				}
			}
			?>
			<?php if ( '' !== $ppauction_price ) : ?>
				<p class="ppd-single__price"><?php echo esc_html( $ppauction_price ); ?></p>
			<?php endif; ?>
			<ul class="ppd-single__meta">
				<?php $ppauction_badge = (string) apply_filters( 'ppauction_card_badge', '', $ppauction_id ); ?>
				<?php if ( '' !== $ppauction_badge ) : ?>
					<li><span class="ppd-chip ppd-chip--status"><?php echo esc_html( $ppauction_badge ); ?></span></li>
				<?php endif; ?>
				<?php if ( PPAuction_Lifecycle::is_featured( $ppauction_id ) ) : ?>
					<li><span class="ppd-chip ppd-chip--featured"><?php esc_html_e( 'Featured', 'premiumpress-auction' ); ?></span></li>
				<?php endif; ?>
				<?php if ( $ppauction_rating['count'] ) : ?>
					<li><a class="ppd-single__rating" href="#ppd-reviews"><?php echo wp_kses( $ppauction_icon( 'star' ), $ppauction_svg ); ?> <strong><?php echo esc_html( number_format_i18n( $ppauction_rating['avg'], 1 ) ); ?></strong> (<?php echo esc_html( number_format_i18n( $ppauction_rating['count'] ) ); ?>)</a></li>
				<?php endif; ?>
				<?php foreach ( $ppauction_cats as $ppauction_term ) : ?>
					<li><a href="<?php echo esc_url( (string) get_term_link( $ppauction_term ) ); ?>"><?php echo esc_html( $ppauction_term->name ); ?></a></li>
				<?php endforeach; ?>
				<?php foreach ( $ppauction_locs as $ppauction_term ) : ?>
					<li><a href="<?php echo esc_url( (string) get_term_link( $ppauction_term ) ); ?>"><?php echo wp_kses( $ppauction_icon( 'pin' ), $ppauction_svg ); ?> <?php echo esc_html( $ppauction_term->name ); ?></a></li>
				<?php endforeach; ?>
				<?php if ( null !== $ppauction_open ) : ?>
					<li><span class="ppd-badge <?php echo $ppauction_open ? 'is-open' : 'is-closed'; ?>"><?php echo $ppauction_open ? esc_html__( 'Open now', 'premiumpress-auction' ) : esc_html__( 'Closed now', 'premiumpress-auction' ); ?></span></li>
				<?php endif; ?>
				<?php /* translators: %s: date */ ?>
				<li class="ppd-single__date"><?php echo esc_html( sprintf( __( 'Listed %s', 'premiumpress-auction' ), get_the_date( '', $ppauction_id ) ) ); ?></li>
			</ul>
		</div>

		<aside class="ppd-single__side">
			<div class="ppd-sidecard">
				<?php if ( $ppauction_point ) : ?>
					<?php echo PPAuction_Map::markup( array( $ppauction_point ), 'ppd-map--single', __( 'Location map', 'premiumpress-auction' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in markup(). ?>
				<?php endif; ?>
				<?php if ( $ppauction_address || $ppauction_phone || $ppauction_email || $ppauction_website || '' !== $ppauction_place ) : ?>
					<ul class="ppd-sidecard__rows">
						<?php if ( $ppauction_address || '' !== $ppauction_place ) : ?>
							<li><?php echo wp_kses( $ppauction_icon( 'pin' ), $ppauction_svg ); ?><span><?php echo esc_html( $ppauction_address ? $ppauction_address : $ppauction_place ); ?></span></li>
						<?php endif; ?>
						<?php if ( $ppauction_phone ) : ?>
							<li><?php echo wp_kses( $ppauction_icon( 'phone' ), $ppauction_svg ); ?><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $ppauction_phone ) ); ?>"><?php echo esc_html( $ppauction_phone ); ?></a></li>
						<?php endif; ?>
						<?php if ( $ppauction_email ) : ?>
							<li><?php echo wp_kses( $ppauction_icon( 'mail' ), $ppauction_svg ); ?><a href="<?php echo esc_url( 'mailto:' . antispambot( sanitize_email( $ppauction_email ) ) ); ?>"><?php echo esc_html( antispambot( sanitize_email( $ppauction_email ) ) ); ?></a></li>
						<?php endif; ?>
						<?php if ( $ppauction_website ) : ?>
							<li><?php echo wp_kses( $ppauction_icon( 'globe' ), $ppauction_svg ); ?><a href="<?php echo esc_url( $ppauction_website ); ?>" rel="nofollow ugc noopener" target="_blank"><?php echo esc_html( (string) preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $ppauction_website ) ) ); ?></a></li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>
				<div class="ppd-sidecard__buttons">
					<?php if ( $ppauction_canmsg ) : ?>
						<a class="ppd-button wp-element-button ppd-button--block" href="#ppd-contact"><?php echo wp_kses( $ppauction_icon( 'chat' ), $ppauction_svg ); ?> <?php esc_html_e( 'Send a message', 'premiumpress-auction' ); ?></a>
					<?php endif; ?>
					<?php if ( $ppauction_point || $ppauction_address ) : ?>
						<?php $ppauction_to = $ppauction_point ? $ppauction_point['lat'] . ',' . $ppauction_point['lng'] : $ppauction_address; ?>
						<a class="ppd-button ppd-button--ghost ppd-button--block" href="<?php echo esc_url( 'https://www.openstreetmap.org/directions?to=' . rawurlencode( (string) $ppauction_to ) ); ?>" target="_blank" rel="noopener nofollow"><?php echo wp_kses( $ppauction_icon( 'nav' ), $ppauction_svg ); ?> <?php esc_html_e( 'Get directions', 'premiumpress-auction' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</aside>

		<div class="ppd-single__body">
			<section class="ppd-sec">
				<h2 class="ppd-sec__title"><?php esc_html_e( 'Overview', 'premiumpress-auction' ); ?></h2>
				<div class="ppd-sec__box ppd-single__content">
					<?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already-filtered post content. ?>
				</div>
			</section>

			<?php if ( $ppauction_details ) : ?>
				<section class="ppd-sec">
					<h2 class="ppd-sec__title"><?php esc_html_e( 'Details', 'premiumpress-auction' ); ?></h2>
					<dl class="ppd-facts">
						<?php foreach ( $ppauction_details as $ppauction_label => $ppauction_value ) : ?>
							<div class="ppd-fact"><dt><?php echo esc_html( $ppauction_label ); ?></dt><dd><?php echo esc_html( $ppauction_value ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
				</section>
			<?php endif; ?>

			<?php if ( $ppauction_hours ) : ?>
				<section class="ppd-sec">
					<h2 class="ppd-sec__title"><?php esc_html_e( 'Opening hours', 'premiumpress-auction' ); ?></h2>
					<div class="ppd-sec__box">
						<table class="ppd-hours-table">
							<tbody>
								<?php
								$ppauction_today = strtolower( current_datetime()->format( 'D' ) );
								foreach ( PPAuction_Meta::days() as $ppauction_day => $ppauction_label ) :
									$ppauction_d = $ppauction_hours[ $ppauction_day ] ?? array();
									?>
									<tr<?php echo $ppauction_day === $ppauction_today ? ' class="is-today"' : ''; ?>>
										<th scope="row"><?php echo esc_html( $ppauction_label ); ?></th>
										<td>
											<?php
											if ( empty( $ppauction_d['open'] ) ) {
												esc_html_e( 'Closed', 'premiumpress-auction' );
											} elseif ( ! empty( $ppauction_d['h24'] ) ) {
												esc_html_e( 'Open 24 hours', 'premiumpress-auction' );
											} else {
												echo esc_html( implode( ', ', array_map( array( 'PPAuction_Listing', 'format_range' ), $ppauction_d['ranges'] ) ) );
											}
											?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</section>
			<?php endif; ?>

			<?php echo PPAuction_Engage::reviews_html( $ppauction_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes. ?>

			<?php do_action( 'ppauction_single_after_content', $ppauction_id ); ?>

			<?php echo PPAuction_Frontend::template( 'listing-forms', array( 'post_id' => $ppauction_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes. ?>
		</div>
	</div>

	<?php if ( $ppauction_related ) : ?>
		<section class="ppd-related">
			<?php /* translators: %s: plural item name, lowercase */ ?>
			<h2 class="ppd-related__title"><?php echo esc_html( sprintf( __( 'Related %s', 'premiumpress-auction' ), mb_strtolower( (string) $ppauction_p['plural'] ) ) ); ?></h2>
			<div class="ppd-grid-list" style="--ppd-cols:4">
				<?php foreach ( $ppauction_related as $ppauction_rel ) : ?>
					<?php
					echo PPAuction_Frontend::template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes.
						'card',
						array(
							'post_id' => (int) $ppauction_rel->ID,
							'excerpt' => true,
						)
					);
					?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
</div>
