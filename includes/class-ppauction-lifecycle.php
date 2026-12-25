<?php
/**
 * Listing lifecycle: expiry and renewal, the "Featured" flag, and the admin
 * signals (pending-count bubble, list columns).
 *
 * Expiry and the featured flag are stored with the listing, in the same format
 * as the PremiumPress themes, so they carry over.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PPAuction_Lifecycle {

	const EXPIRES_META  = 'ppt_listing_plan_expires';
	const EXPIRED_FLAG  = 'ppt_listing_expired';
	const REMINDED_META = '_ppauction_reminded';
	const FEATURED_META = 'featured';
	const CRON          = 'ppauction_daily';
	const REMIND_DAYS   = 7;
	const NONCE         = 'ppauction_listing_options';
	/** On photos this plugin put in the Media Library itself: only those are deleted with their listing. */
	const PHOTO_META    = '_ppauction_added';

	/** @var array<int, bool> Items given a new expiry date in this request, by going live. */
	private static $fresh = array();

	public function register(): void {
		add_action( 'transition_post_status', array( $this, 'on_publish' ), 20, 3 );
		add_action( self::CRON, array( __CLASS__, 'run_daily' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'add_meta_boxes_' . PPAuction_Post_Types::TYPE, array( $this, 'meta_box' ) );
		add_action( 'save_post_' . PPAuction_Post_Types::TYPE, array( $this, 'save_box' ), 15, 2 );
		add_action( 'admin_menu', array( $this, 'pending_bubble' ), 99 );
		add_filter( 'manage_' . PPAuction_Post_Types::TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . PPAuction_Post_Types::TYPE . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'posts_clauses', array( $this, 'featured_first' ), 20, 2 );
		add_action( 'before_delete_post', array( $this, 'delete_photos' ) );
	}

	/**
	 * Featured items first, keeping the query's own order after that. Only for
	 * queries that ask for it with `ppauction_featured_first`.
	 *
	 * @param array<string, string> $clauses
	 * @param WP_Query              $query
	 * @return array<string, string>
	 */
	public function featured_first( $clauses, $query ): array {
		if ( ! $query instanceof WP_Query || ! $query->get( 'ppauction_featured_first' ) ) {
			return (array) $clauses;
		}
		global $wpdb;
		$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} ppdft ON (ppdft.post_id = {$wpdb->posts}.ID AND ppdft.meta_key = %s)", self::FEATURED_META );
		$clauses['orderby'] = "(ppdft.meta_value = '1') DESC" . ( '' !== $clauses['orderby'] ? ', ' . $clauses['orderby'] : '' );
		return $clauses;
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::CRON );
	}

	/** Days a new item stays live (0 = never expires). */
	public static function duration(): int {
		return PPAuction_Settings::get()['duration'];
	}

	public static function is_featured( int $post_id ): bool {
		return '1' === (string) get_post_meta( $post_id, self::FEATURED_META, true );
	}

	public static function is_expired( int $post_id ): bool {
		return '1' === (string) get_post_meta( $post_id, self::EXPIRED_FLAG, true );
	}

	/** Expiry as a unix time, 0 when it never expires. */
	public static function expires( int $post_id ): int {
		return (int) get_post_meta( $post_id, self::EXPIRES_META, true );
	}

	/**
	 * Going live starts a fresh period — unless a future expiry is already set, so
	 * routine edits and re-approvals don't keep pushing it out.
	 *
	 * @param string  $new
	 * @param string  $old
	 * @param WP_Post $post
	 */
	public function on_publish( $new, $old, $post ): void {
		if ( 'publish' !== $new || 'publish' === $old || ! $post instanceof WP_Post || PPAuction_Post_Types::TYPE !== $post->post_type ) {
			return;
		}
		$id = (int) $post->ID;
		delete_post_meta( $id, self::EXPIRED_FLAG );
		$days = self::duration();
		$cur  = self::expires( $id );
		if ( $days > 0 && ( $cur <= 0 || $cur <= time() ) ) {
			update_post_meta( $id, self::EXPIRES_META, (string) ( time() + $days * DAY_IN_SECONDS ) );
			self::$fresh[ $id ] = true;
		}
	}

	/** Renew for another full period (owner action from My listings). */
	public static function renew( int $post_id ): void {
		$days = self::duration();
		delete_post_meta( $post_id, self::EXPIRED_FLAG );
		delete_post_meta( $post_id, self::REMINDED_META );
		if ( $days > 0 ) {
			update_post_meta( $post_id, self::EXPIRES_META, (string) ( time() + $days * DAY_IN_SECONDS ) );
		} else {
			delete_post_meta( $post_id, self::EXPIRES_META );
		}
		// With approval on, a member's renewed item is checked again before it shows.
		$check = PPAuction_Settings::get()['moderate'] && ! current_user_can( 'publish_posts' );
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => $check ? 'pending' : 'publish',
			)
		);
	}

	/** Daily: remind owners a week before, then take lapsed items down (to draft). */
	public static function run_daily(): void {
		$now = time();

		$soon = get_posts(
			array(
				'post_type'        => PPAuction_Post_Types::TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 200,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => self::EXPIRES_META,
						'value'   => array( $now, $now + self::REMIND_DAYS * DAY_IN_SECONDS ),
						'compare' => 'BETWEEN',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		foreach ( $soon as $id ) {
			$exp = self::expires( (int) $id );
			// One reminder per expiry date; renewing sets a new date and re-arms it.
			if ( (string) $exp !== (string) get_post_meta( (int) $id, self::REMINDED_META, true ) ) {
				PPAuction_Emails::send( 'expiring', (int) $id );
				update_post_meta( (int) $id, self::REMINDED_META, (string) $exp );
			}
		}

		$lapsed = get_posts(
			array(
				'post_type'        => PPAuction_Post_Types::TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 200,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => self::EXPIRES_META,
						'value'   => $now,
						'compare' => '<',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		foreach ( $lapsed as $id ) {
			update_post_meta( (int) $id, self::EXPIRED_FLAG, '1' );
			wp_update_post(
				array(
					'ID'          => (int) $id,
					'post_status' => 'draft',
				)
			);
			PPAuction_Emails::send( 'expired', (int) $id );
		}
	}

	public function meta_box(): void {
		add_meta_box( 'ppd-options', sprintf( /* translators: %s: singular item name, capitalised, e.g. Listing */ __( '%s options', 'premiumpress-auction' ), PPAuction_Profiles::one( true ) ), array( $this, 'render_box' ), null, 'side', 'default' );
	}

	/** @param WP_Post $post */
	public function render_box( $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE );
		$exp = self::expires( $post->ID );
		printf(
			'<p><label><input type="checkbox" name="ppd_featured" value="1" %1$s> %2$s</label></p>',
			checked( self::is_featured( $post->ID ), true, false ),
			esc_html__( 'Featured (shown first, with a badge)', 'premiumpress-auction' )
		);
		printf(
			'<p><label for="ppd-expires"><strong>%1$s</strong></label><br><input type="date" id="ppd-expires" name="ppd_expires" value="%2$s"><br><span class="description">%3$s</span></p>',
			esc_html__( 'Expires on', 'premiumpress-auction' ),
			esc_attr( $exp ? wp_date( 'Y-m-d', $exp ) : '' ),
			esc_html__( 'Leave empty to never expire.', 'premiumpress-auction' )
		);
		if ( self::is_expired( $post->ID ) ) {
			echo '<p><strong>' . esc_html__( 'Expired.', 'premiumpress-auction' ) . '</strong> ' . esc_html__( 'Set a new date and publish to bring it back.', 'premiumpress-auction' ) . '</p>';
		}
	}

	/**
	 * @param int     $post_id
	 * @param WP_Post $post
	 */
	public function save_box( $post_id, $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// Featured and the expiry date are the site's decision, not the author's.
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		if ( ! empty( $_POST['ppd_featured'] ) ) {
			update_post_meta( $post_id, self::FEATURED_META, '1' );
		} else {
			delete_post_meta( $post_id, self::FEATURED_META );
		}

		$date = isset( $_POST['ppd_expires'] ) ? sanitize_text_field( wp_unslash( $_POST['ppd_expires'] ) ) : '';
		// Approving an item has just set its date; the form still holds the empty or past one from before.
		if ( ! empty( self::$fresh[ (int) $post_id ] ) && $date <= wp_date( 'Y-m-d' ) ) {
			return;
		}
		$when = '' !== $date ? DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() ) : false;
		if ( $when ) {
			// End of that day, site time.
			$ts = $when->setTime( 23, 59, 59 )->getTimestamp();
			if ( (string) $ts !== (string) get_post_meta( $post_id, self::EXPIRES_META, true ) ) {
				update_post_meta( $post_id, self::EXPIRES_META, (string) $ts );
				delete_post_meta( $post_id, self::REMINDED_META );
				if ( $ts > time() ) {
					delete_post_meta( $post_id, self::EXPIRED_FLAG );
				}
			}
		} elseif ( '' === $date ) {
			delete_post_meta( $post_id, self::EXPIRES_META );
		}
	}

	/**
	 * When a listing is deleted for good (not just moved to the bin), delete the
	 * photos the plugin added for it, so removed listings don't leave files behind.
	 * Photos picked from the Media Library stay there: other pages may use them.
	 *
	 * @param int $post_id
	 */
	public function delete_photos( $post_id ): void {
		$post_id = (int) $post_id;
		if ( PPAuction_Post_Types::TYPE !== get_post_type( $post_id ) ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'any',
				'post_parent'    => $post_id,
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		foreach ( $ids as $aid ) {
			$ours = get_post_meta( (int) $aid, self::PHOTO_META, true ) || get_post_meta( (int) $aid, PPAuction_Porting::PHOTO_URL_META, true ) || get_post_meta( (int) $aid, PPAuction_Sample::FLAG, true );
			if ( $ours && ! self::main_photo_elsewhere( (int) $aid, $post_id ) ) {
				wp_delete_attachment( (int) $aid, true );
			}
		}
	}

	/** Is this photo the main photo of anything other than $post_id? */
	private static function main_photo_elsewhere( int $aid, int $post_id ): bool {
		return (bool) get_posts(
			array(
				'post_type'      => array_values( get_post_types() ), // 'any' leaves out types hidden from search, and the bin.
				'post_status'    => array_values( get_post_stati() ),
				'post__not_in'   => array( $post_id ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- one post, on delete only.
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => (string) $aid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
	}

	/** "Directory (3)" style count of items waiting for approval. */
	public function pending_bubble(): void {
		global $menu;
		$count = (int) wp_count_posts( PPAuction_Post_Types::TYPE )->pending;
		if ( $count < 1 || ! is_array( $menu ) || ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=' . PPAuction_Post_Types::TYPE === $item[2] ) {
				/* translators: %s: number of items waiting for approval */
				$label           = sprintf( _n( '%s waiting for approval', '%s waiting for approval', $count, 'premiumpress-auction' ), number_format_i18n( $count ) );
				$menu[ $i ][0] .= ' <span class="awaiting-mod count-' . $count . '"><span class="pending-count" aria-hidden="true">' . number_format_i18n( $count ) . '</span><span class="screen-reader-text">' . esc_html( $label ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				break;
			}
		}
	}

	/**
	 * @param array<string, string> $cols
	 * @return array<string, string>
	 */
	public function columns( $cols ): array {
		$out = array();
		foreach ( $cols as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'title' === $k ) {
				$out['ppd_featured'] = '<span class="dashicons dashicons-star-filled" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Featured', 'premiumpress-auction' ) . '</span>';
				$out['ppd_expires']  = esc_html__( 'Expires', 'premiumpress-auction' );
			}
		}
		return $out;
	}

	/**
	 * @param string $col
	 * @param int    $post_id
	 */
	public function column( $col, $post_id ): void {
		if ( 'ppd_featured' === $col ) {
			echo self::is_featured( (int) $post_id ) ? '<span class="dashicons dashicons-star-filled" title="' . esc_attr__( 'Featured', 'premiumpress-auction' ) . '"></span>' : '';
		} elseif ( 'ppd_expires' === $col ) {
			$exp = self::expires( (int) $post_id );
			if ( self::is_expired( (int) $post_id ) ) {
				echo '<strong>' . esc_html__( 'Expired', 'premiumpress-auction' ) . '</strong>';
			} else {
				echo $exp ? esc_html( wp_date( (string) get_option( 'date_format' ), $exp ) ) : '&mdash;';
			}
		}
	}
}
