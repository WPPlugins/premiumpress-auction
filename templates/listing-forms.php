<?php
/**
 * Contact-the-owner form and "Report this" on a listing page.
 *
 * Override by copying to yourtheme/ppauction/listing-forms.php.
 *
 * @package PremiumPress
 *
 * @var array{post_id:int} $args
 */

defined( 'ABSPATH' ) || exit;

$ppauction_id      = (int) $args['post_id'];
$ppauction_uid     = wp_unique_id( 'ppd-lf-' );
$ppauction_user    = wp_get_current_user();
$ppauction_contact = PPAuction_Profiles::has_section( 'contact' ) && '' !== PPAuction_Engage::contact_email( $ppauction_id )
	&& (int) get_post_field( 'post_author', $ppauction_id ) !== get_current_user_id()
	&& (bool) apply_filters( 'ppauction_show_contact', true, $ppauction_id );
?>
<?php if ( $ppauction_contact ) : ?>
	<section class="ppd-card-box" id="ppd-contact">
		<h2 class="ppd-card-box__title"><?php esc_html_e( 'Send a message', 'premiumpress-auction' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ppd-form ppd-form--compact">
			<input type="hidden" name="action" value="<?php echo esc_attr( PPAuction_Engage::A_CONTACT ); ?>">
			<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $ppauction_id ); ?>">
			<?php wp_nonce_field( PPAuction_Engage::A_CONTACT . '_' . $ppauction_id, '_ppd_nonce' ); ?>
			<?php echo PPAuction_Antispam::fields( PPAuction_Engage::A_CONTACT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fields(). ?>
			<p class="ppd-form__field">
				<label for="<?php echo esc_attr( $ppauction_uid ); ?>-name"><?php esc_html_e( 'Your name', 'premiumpress-auction' ); ?></label>
				<input type="text" id="<?php echo esc_attr( $ppauction_uid ); ?>-name" name="ppd_name" required autocomplete="name" value="<?php echo esc_attr( $ppauction_user->exists() ? $ppauction_user->display_name : '' ); ?>">
			</p>
			<p class="ppd-form__field">
				<label for="<?php echo esc_attr( $ppauction_uid ); ?>-email"><?php esc_html_e( 'Your email', 'premiumpress-auction' ); ?></label>
				<input type="email" id="<?php echo esc_attr( $ppauction_uid ); ?>-email" name="ppd_email" required autocomplete="email" value="<?php echo esc_attr( $ppauction_user->exists() ? $ppauction_user->user_email : '' ); ?>">
			</p>
			<p class="ppd-form__field">
				<label for="<?php echo esc_attr( $ppauction_uid ); ?>-msg"><?php esc_html_e( 'Message', 'premiumpress-auction' ); ?></label>
				<textarea id="<?php echo esc_attr( $ppauction_uid ); ?>-msg" name="ppd_message" rows="4" required minlength="10" maxlength="3000"></textarea>
			</p>
			<p><button type="submit" class="ppd-button wp-element-button"><?php esc_html_e( 'Send', 'premiumpress-auction' ); ?></button></p>
			<p class="ppd-form__help"><?php echo wp_kses_post( PPAuction_Engage::privacy_note( __( 'Your message and email address go straight to the owner by email.', 'premiumpress-auction' ) ) ); ?></p>
		</form>
	</section>
<?php endif; ?>

<details class="ppd-disclosure ppd-report" id="ppd-report">
	<summary><?php esc_html_e( 'Report this', 'premiumpress-auction' ); ?></summary>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ppd-form ppd-form--compact">
		<input type="hidden" name="action" value="<?php echo esc_attr( PPAuction_Engage::A_REPORT ); ?>">
		<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $ppauction_id ); ?>">
		<?php wp_nonce_field( PPAuction_Engage::A_REPORT . '_' . $ppauction_id, '_ppd_nonce' ); ?>
		<?php echo PPAuction_Antispam::fields( PPAuction_Engage::A_REPORT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fields(). ?>
		<fieldset class="ppd-form__field">
			<legend><?php esc_html_e( 'What\'s wrong?', 'premiumpress-auction' ); ?></legend>
			<?php foreach ( PPAuction_Engage::report_reasons() as $ppauction_key => $ppauction_label ) : ?>
				<label class="ppd-form__radio"><input type="radio" name="ppd_reason" value="<?php echo esc_attr( $ppauction_key ); ?>" required> <?php echo esc_html( $ppauction_label ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<p class="ppd-form__field">
			<label for="<?php echo esc_attr( $ppauction_uid ); ?>-note"><?php esc_html_e( 'Details (optional)', 'premiumpress-auction' ); ?></label>
			<textarea id="<?php echo esc_attr( $ppauction_uid ); ?>-note" name="ppd_note" rows="3" maxlength="1000"></textarea>
		</p>
		<p><button type="submit" class="ppd-button ppd-button--ghost"><?php esc_html_e( 'Send report', 'premiumpress-auction' ); ?></button></p>
	</form>
</details>
