<?php
/**
 * Front-end add / edit form.
 *
 * Override by copying to yourtheme/ppauction/submit-form.php. Keep the field
 * names: PPAuction_Submit::handle() reads them.
 *
 * @package PremiumPress
 *
 * @var array{post_id:int, action:string} $args
 */

defined( 'ABSPATH' ) || exit;

$ppauction_id      = (int) $args['post_id'];
$ppauction_post    = $ppauction_id ? get_post( $ppauction_id ) : null;
$ppauction_profile = PPAuction_Profiles::current();
$ppauction_one     = mb_strtolower( (string) $ppauction_profile['singular'] );
$ppauction_uid     = wp_unique_id( 'ppd-sub-' );
$ppauction_meta    = static function ( $key ) use ( $ppauction_id ) {
	return $ppauction_id ? (string) get_post_meta( $ppauction_id, $key, true ) : '';
};
$ppauction_term    = static function ( $tax ) use ( $ppauction_id ) {
	$t = $ppauction_id ? wp_get_object_terms( $ppauction_id, $tax ) : false; // The first one is what swap_term() replaces.
	if ( ! $ppauction_id && PPAuction_Post_Types::TAX_LOCATION === $tax ) {
		return PPAuction_Wizard::home_place(); // New listings start in the town picked in setup.
	}
	return is_array( $t ) && $t ? (int) $t[0]->term_id : 0;
};
$ppauction_images  = $ppauction_id ? PPAuction_Listing::image_ids( $ppauction_id ) : array();
$ppauction_terms   = PPAuction_Settings::get()['terms_page'];
?>
<div class="ppd ppd-submit">
	<?php if ( $ppauction_post ) : ?>
		<p class="ppd-submit__status">
			<?php
			$ppauction_status = get_post_status_object( (string) $ppauction_post->post_status );
			/* translators: %s: status, e.g. Pending */
			echo esc_html( sprintf( __( 'Status: %s', 'premiumpress-auction' ), $ppauction_status ? $ppauction_status->label : $ppauction_post->post_status ) );
			if ( 'publish' === $ppauction_post->post_status ) {
				echo ' &middot; <a href="' . esc_url( (string) get_permalink( $ppauction_post ) ) . '">' . esc_html__( 'View', 'premiumpress-auction' ) . '</a>';
			}
			?>
		</p>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="ppd-form">
		<input type="hidden" name="action" value="<?php echo esc_attr( $args['action'] ); ?>">
		<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $ppauction_id ); ?>">
		<?php wp_nonce_field( $args['action'], '_ppd_nonce' ); ?>
		<?php echo PPAuction_Antispam::fields( $args['action'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fields(). ?>

		<fieldset class="ppd-form__group">
			<legend><?php esc_html_e( 'About', 'premiumpress-auction' ); ?></legend>
			<p class="ppd-form__field">
				<label for="<?php echo esc_attr( $ppauction_uid ); ?>-title"><?php esc_html_e( 'Title', 'premiumpress-auction' ); ?> <span class="ppd-req" aria-hidden="true">*</span></label>
				<input type="text" id="<?php echo esc_attr( $ppauction_uid ); ?>-title" name="ppd_title" required maxlength="200" value="<?php echo esc_attr( $ppauction_post ? $ppauction_post->post_title : '' ); ?>">
			</p>
			<p class="ppd-form__field">
				<label for="<?php echo esc_attr( $ppauction_uid ); ?>-desc"><?php esc_html_e( 'Description', 'premiumpress-auction' ); ?></label>
				<textarea id="<?php echo esc_attr( $ppauction_uid ); ?>-desc" name="ppd_description" rows="7"><?php echo esc_textarea( $ppauction_post ? wp_strip_all_tags( (string) $ppauction_post->post_content ) : '' ); ?></textarea>
			</p>
			<div class="ppd-form__row">
				<?php
				foreach ( array(
					'ppd_cat' => array( PPAuction_Post_Types::TAX_CATEGORY, (string) ( $ppauction_profile['cat_label'] ?? __( 'Category', 'premiumpress-auction' ) ) ),
					'ppd_loc' => array( PPAuction_Post_Types::TAX_LOCATION, __( 'Location', 'premiumpress-auction' ) ),
				) as $ppauction_name => $ppauction_tax ) :
					if ( 'ppd_loc' === $ppauction_name && ! PPAuction_Profiles::has_section( 'location' ) ) {
						continue;
					}
					$ppauction_list = get_terms(
						array(
							'taxonomy'   => $ppauction_tax[0],
							'hide_empty' => false,
						)
					);
					if ( ! is_array( $ppauction_list ) || ! $ppauction_list ) {
						continue;
					}
					?>
					<p class="ppd-form__field">
						<label for="<?php echo esc_attr( $ppauction_uid . '-' . $ppauction_name ); ?>"><?php echo esc_html( $ppauction_tax[1] ); ?></label>
						<select id="<?php echo esc_attr( $ppauction_uid . '-' . $ppauction_name ); ?>" name="<?php echo esc_attr( $ppauction_name ); ?>">
							<option value=""><?php esc_html_e( '— Choose —', 'premiumpress-auction' ); ?></option>
							<?php foreach ( $ppauction_list as $ppauction_t ) : ?>
								<option value="<?php echo esc_attr( (string) $ppauction_t->term_id ); ?>" <?php selected( $ppauction_t->term_id, $ppauction_term( $ppauction_tax[0] ) ); ?>><?php echo esc_html( $ppauction_t->name ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<?php if ( PPAuction_Profiles::fields() ) : ?>
			<fieldset class="ppd-form__group">
				<legend><?php esc_html_e( 'Details', 'premiumpress-auction' ); ?></legend>
				<div class="ppd-form__row">
					<?php
					foreach ( PPAuction_Profiles::fields() as $ppauction_key => $ppauction_field ) :
						$ppauction_value = $ppauction_id ? PPAuction_Profiles::get_field( (int) $ppauction_id, $ppauction_key, $ppauction_field ) : '';
						$ppauction_fid   = $ppauction_uid . '-f-' . $ppauction_key;
						$ppauction_type  = (string) ( $ppauction_field['type'] ?? 'text' );
						$ppauction_label = (string) $ppauction_field['label'] . ( ! empty( $ppauction_field['money'] ) ? ' (' . PPAuction_Profiles::currency_symbol() . ')' : '' );
						$ppauction_req   = ! empty( $ppauction_field['required'] );
						?>
						<?php if ( 'title' === $ppauction_type ) : ?>
							<h3 class="ppd-form__caption ppd-form__field--wide"><?php echo esc_html( $ppauction_label ); ?></h3>
						<?php elseif ( 'radio' === $ppauction_type ) : ?>
							<fieldset class="ppd-form__field ppd-form__field--wide">
								<legend><?php echo esc_html( $ppauction_label ); ?><?php echo $ppauction_req ? ' <span class="ppd-req" aria-hidden="true">*</span>' : ''; ?></legend>
								<div class="ppd-form__checks">
									<?php foreach ( (array) $ppauction_field['options'] as $ppauction_opt ) : ?>
										<label><input type="radio" name="ppd_f[<?php echo esc_attr( $ppauction_key ); ?>]" value="<?php echo esc_attr( $ppauction_opt ); ?>" <?php checked( $ppauction_opt, $ppauction_value ); ?><?php echo $ppauction_req ? ' required' : ''; ?>> <?php echo esc_html( $ppauction_opt ); ?></label>
									<?php endforeach; ?>
								</div>
							</fieldset>
						<?php elseif ( 'textarea' === $ppauction_type ) : ?>
							<p class="ppd-form__field ppd-form__field--wide">
								<label for="<?php echo esc_attr( $ppauction_fid ); ?>"><?php echo esc_html( $ppauction_label ); ?><?php echo $ppauction_req ? ' <span class="ppd-req" aria-hidden="true">*</span>' : ''; ?></label>
								<textarea id="<?php echo esc_attr( $ppauction_fid ); ?>" name="ppd_f[<?php echo esc_attr( $ppauction_key ); ?>]" rows="4"<?php echo $ppauction_req ? ' required' : ''; ?>><?php echo esc_textarea( $ppauction_value ); ?></textarea>
								<?php if ( ! empty( $ppauction_field['help'] ) ) : ?>
									<span class="ppd-form__help"><?php echo esc_html( (string) $ppauction_field['help'] ); ?></span>
								<?php endif; ?>
							</p>
						<?php elseif ( 'checkbox' === $ppauction_type ) : ?>
							<fieldset class="ppd-form__field ppd-form__field--wide">
								<legend><?php echo esc_html( $ppauction_label ); ?><?php echo $ppauction_req ? ' <span class="ppd-req" aria-hidden="true">*</span>' : ''; ?></legend>
								<div class="ppd-form__checks">
									<?php foreach ( PPAuction_Profiles::options( $ppauction_field ) as $ppauction_opt => $ppauction_opt_label ) : ?>
										<label><input type="checkbox" name="ppd_f[<?php echo esc_attr( $ppauction_key ); ?>][]" value="<?php echo esc_attr( (string) $ppauction_opt ); ?>" <?php checked( in_array( (string) $ppauction_opt, array_map( 'trim', explode( ',', $ppauction_value ) ), true ) ); ?>> <?php echo esc_html( $ppauction_opt_label ); ?></label>
									<?php endforeach; ?>
								</div>
							</fieldset>
						<?php elseif ( 'select' === $ppauction_type ) : ?>
							<p class="ppd-form__field">
								<label for="<?php echo esc_attr( $ppauction_fid ); ?>"><?php echo esc_html( $ppauction_label ); ?><?php echo $ppauction_req ? ' <span class="ppd-req" aria-hidden="true">*</span>' : ''; ?></label>
								<select id="<?php echo esc_attr( $ppauction_fid ); ?>" name="ppd_f[<?php echo esc_attr( $ppauction_key ); ?>]"<?php echo $ppauction_req ? ' required' : ''; ?>>
									<option value=""><?php esc_html_e( '— Choose —', 'premiumpress-auction' ); ?></option>
									<?php foreach ( PPAuction_Profiles::options( $ppauction_field ) as $ppauction_opt => $ppauction_opt_label ) : ?>
										<option value="<?php echo esc_attr( (string) $ppauction_opt ); ?>" <?php selected( (string) $ppauction_opt, $ppauction_value ); ?>><?php echo esc_html( $ppauction_opt_label ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
						<?php else : ?>
							<p class="ppd-form__field">
								<label for="<?php echo esc_attr( $ppauction_fid ); ?>"><?php echo esc_html( $ppauction_label ); ?><?php echo $ppauction_req ? ' <span class="ppd-req" aria-hidden="true">*</span>' : ''; ?></label>
								<input type="<?php echo esc_attr( in_array( $ppauction_type, array( 'number', 'url', 'date' ), true ) ? $ppauction_type : 'text' ); ?>" id="<?php echo esc_attr( $ppauction_fid ); ?>" name="ppd_f[<?php echo esc_attr( $ppauction_key ); ?>]" value="<?php echo esc_attr( $ppauction_value ); ?>"<?php echo 'number' === $ppauction_type ? ' min="0" step="any"' : ''; ?><?php echo $ppauction_req ? ' required' : ''; ?>>
								<?php if ( ! empty( $ppauction_field['help'] ) ) : ?>
									<span class="ppd-form__help"><?php echo esc_html( (string) $ppauction_field['help'] ); ?></span>
								<?php endif; ?>
							</p>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endif; ?>

		<?php
		$ppauction_groups = array();
		if ( PPAuction_Profiles::has_section( 'contact' ) ) {
			$ppauction_groups[ __( 'Contact', 'premiumpress-auction' ) ] = PPAuction_Meta::contact_fields();
		}
		if ( PPAuction_Profiles::has_section( 'location' ) ) {
			$ppauction_groups[ __( 'Address', 'premiumpress-auction' ) ] = PPAuction_Meta::location_fields();
		}
		foreach ( $ppauction_groups as $ppauction_legend => $ppauction_fields ) :
			?>
			<fieldset class="ppd-form__group">
				<legend><?php echo esc_html( $ppauction_legend ); ?></legend>
				<div class="ppd-form__row">
					<?php foreach ( $ppauction_fields as $ppauction_key => $ppauction_def ) : ?>
						<p class="ppd-form__field">
							<label for="<?php echo esc_attr( $ppauction_uid . '-' . $ppauction_key ); ?>"><?php echo esc_html( $ppauction_def[0] ); ?></label>
							<input type="<?php echo esc_attr( $ppauction_def[1] ); ?>" id="<?php echo esc_attr( $ppauction_uid . '-' . $ppauction_key ); ?>" name="ppd[<?php echo esc_attr( $ppauction_key ); ?>]" value="<?php echo esc_attr( $ppauction_meta( $ppauction_key ) ); ?>" placeholder="<?php echo esc_attr( $ppauction_def[2] ); ?>">
						</p>
					<?php endforeach; ?>
				</div>
				<?php if ( PPAuction_Meta::location_fields() === $ppauction_fields ) : ?>
					<?php echo PPAuction_Submit::pin_picker( $ppauction_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pin_picker(). ?>
				<?php endif; ?>
			</fieldset>
		<?php endforeach; ?>

		<?php if ( PPAuction_Profiles::has_section( 'hours' ) ) : ?>
			<fieldset class="ppd-form__group">
				<legend><?php esc_html_e( 'Opening hours', 'premiumpress-auction' ); ?></legend>
				<table class="ppd-form__hours">
					<tbody>
						<?php
						$ppauction_hours = $ppauction_id ? PPAuction_Meta::hours( $ppauction_id ) : array();
						foreach ( PPAuction_Meta::days() as $ppauction_day => $ppauction_label ) :
							$ppauction_d = $ppauction_hours[ $ppauction_day ] ?? array();
							?>
							<tr>
								<th scope="row"><?php echo esc_html( $ppauction_label ); ?></th>
								<td><label><input type="checkbox" name="ppd_hours[<?php echo esc_attr( $ppauction_day ); ?>][open]" value="1" <?php checked( ! empty( $ppauction_d['open'] ) ); ?>> <?php esc_html_e( 'Open', 'premiumpress-auction' ); ?></label></td>
								<td>
									<?php echo PPAuction_Meta::time_inputs( $ppauction_day, $ppauction_label, (array) ( $ppauction_d['ranges'] ?? array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in time_inputs(). ?>
								</td>
								<td><label><input type="checkbox" name="ppd_hours[<?php echo esc_attr( $ppauction_day ); ?>][h24]" value="1" <?php checked( ! empty( $ppauction_d['h24'] ) ); ?>> <?php esc_html_e( '24 hours', 'premiumpress-auction' ); ?></label></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</fieldset>
		<?php endif; ?>

		<fieldset class="ppd-form__group">
			<legend><?php esc_html_e( 'Photos', 'premiumpress-auction' ); ?></legend>
			<?php if ( $ppauction_images ) : ?>
				<div class="ppd-form__thumbs">
					<?php foreach ( $ppauction_images as $ppauction_img ) : ?>
						<?php echo wp_get_attachment_image( $ppauction_img, 'thumbnail' ); ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php $ppauction_room = PPAuction_Submit::MAX_IMAGES - count( $ppauction_images ); ?>
			<?php if ( $ppauction_room > 0 ) : ?>
				<p class="ppd-form__field">
					<label for="<?php echo esc_attr( $ppauction_uid ); ?>-images"><?php esc_html_e( 'Add photos', 'premiumpress-auction' ); ?></label>
					<input type="file" id="<?php echo esc_attr( $ppauction_uid ); ?>-images" name="ppd_images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
					<?php /* translators: %d: how many more photos can be added */ ?>
					<span class="ppd-form__help"><?php echo esc_html( sprintf( _n( 'You can add %d more photo. JPG, PNG, WebP or GIF, up to 5 MB each. The first becomes the main photo.', 'You can add %d more photos. JPG, PNG, WebP or GIF, up to 5 MB each. The first becomes the main photo.', $ppauction_room, 'premiumpress-auction' ), $ppauction_room ) ); ?></span>
				</p>
			<?php else : ?>
				<p class="ppd-form__help"><?php esc_html_e( 'You\'ve reached the photo limit.', 'premiumpress-auction' ); ?></p>
			<?php endif; ?>
		</fieldset>

		<?php if ( ! $ppauction_id && $ppauction_terms && 'publish' === get_post_status( $ppauction_terms ) ) : ?>
			<p class="ppd-form__terms">
				<label>
					<input type="checkbox" name="ppd_terms" value="1" required>
					<?php
					printf(
						/* translators: %s: link to the terms page */
						esc_html__( 'I agree to the %s', 'premiumpress-auction' ),
						'<a href="' . esc_url( (string) get_permalink( $ppauction_terms ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $ppauction_terms ) ) . '</a>'
					);
					?>
				</label>
			</p>
		<?php endif; ?>

		<p class="ppd-form__actions">
			<button type="submit" class="ppd-button wp-element-button">
				<?php
				if ( $ppauction_id ) {
					esc_html_e( 'Save changes', 'premiumpress-auction' );
				} else {
					/* translators: %s: item name, e.g. listing */
					echo esc_html( sprintf( __( 'Submit %s', 'premiumpress-auction' ), $ppauction_one ) );
				}
				?>
			</button>
			<?php if ( '' !== PPAuction_Pages::url( 'account' ) ) : ?>
				<?php /* translators: %s: plural item name */ ?>
				<a href="<?php echo esc_url( PPAuction_Pages::url( 'account' ) ); ?>"><?php echo esc_html( sprintf( __( 'Back to my %s', 'premiumpress-auction' ), mb_strtolower( (string) $ppauction_profile['plural'] ) ) ); ?></a>
			<?php endif; ?>
		</p>
	</form>
</div>
