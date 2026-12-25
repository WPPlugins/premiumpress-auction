<?php
/**
 * Auction rules: a starting price, an optional hidden reserve, an optional Buy It Now
 * price, the bid step, the auction length, bidding, the 5-minute late-bid extension,
 * and what happens when an auction ends (Sold, with an email to the winner and the seller).
 *
 * The plugin takes no payments: the winner and the seller are emailed each other's
 * details and arrange payment and delivery themselves.
 *
 * Everything is stored the way the PremiumPress Auction theme stores it, so a site
 * that upgrades keeps its auctions and bids exactly as they are:
 * - post meta     auction_starting_bid, auction_current_bid, auction_reserve_price,
 *                 auction_buy_now_price, auction_bid_increment, auction_end_time (unix),
 *                 auction_bid_count, auction_status (open | sold | reserve_not_met | closed),
 *                 auction_winner_id, auction_run_length (seconds), auction_bidding_type (timed)
 * - price         the current bid (or the starting price before any bid), mirrored into
 *                 `price` so price search and sorting work as on the theme
 * - bids          rows of the theme's own table {prefix}ppt_at_bids
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PPAuction_Auctions {

	const START_META     = 'auction_starting_bid';
	const CURRENT_META   = 'auction_current_bid';
	const RESERVE_META   = 'auction_reserve_price';
	const BUY_NOW_META   = 'auction_buy_now_price';
	const INCREMENT_META = 'auction_bid_increment';
	const END_META       = 'auction_end_time';
	const COUNT_META     = 'auction_bid_count';
	const STATUS_META    = 'auction_status';
	const WINNER_META    = 'auction_winner_id';
	const LENGTH_META    = 'auction_run_length';
	const TYPE_META      = 'auction_bidding_type';

	/** Our own helpers (not read by the theme). */
	const LENGTH_USED = '_ppauction_auction_length_used';
	const LOCKED      = '_ppauction_auction_locked';
	const SORT_META   = '_ppauction_auction_ends';
	/** Seconds that were left when a running auction was taken down; set only while it is down. */
	const PAUSED_META = '_ppauction_auction_left';
	/** '1' when the winner was emailed the seller's details, '0' when no email went out. */
	const TOLD_META   = '_ppauction_auction_told';

	const DB_OPT = 'ppauction_auction_db';
	const DB_VER = '1';

	/** A bid in the last 5 minutes moves the end to 5 minutes from that bid. */
	const LATE_WINDOW = 300;
	/** The most the theme's bids table can hold (decimal 10,2). */
	const MAX_AMOUNT  = 99999999.99;
	const DEFAULT_LENGTH = 604800; // 7 days.

	const A_BID  = 'ppauction_bid';
	const CLOSE  = 'ppauction_auction_close';
	const SWEEP  = 'ppauction_auction_sweep';

	/** Fields a seller can't change once someone has bid. */
	const LOCKED_FIELDS = array( self::START_META, self::RESERVE_META, self::BUY_NOW_META, self::INCREMENT_META, self::LENGTH_META );

	public function register(): void {
		add_action( 'admin_init', array( __CLASS__, 'install' ) );
		add_action( 'ppauction_field_saved', array( $this, 'apply_rules' ), 10, 3 );
		add_action( 'transition_post_status', array( $this, 'on_status' ), 10, 3 );
		add_action( 'save_post_' . PPAuction_Post_Types::TYPE, array( $this, 'on_save' ), 40 );
		add_action( 'ppauction_sample_added', array( __CLASS__, 'sample_added' ), 10, 2 );
		add_filter( 'ppauction_display_field', array( $this, 'display' ), 10, 3 );
		add_filter( 'ppauction_card_badge', array( $this, 'badge' ), 10, 2 );
		add_filter( 'ppauction_show_contact', array( $this, 'show_contact' ), 10, 2 );
		add_filter( 'ppauction_account_state', array( $this, 'account_state' ), 10, 2 );
		add_action( 'ppauction_single_after_content', array( $this, 'single_box' ) );
		add_action( 'ppauction_account_after_items', array( $this, 'account_bids' ) );
		add_filter( 'ppauction_admin_nav', array( $this, 'admin_nav' ) );
		add_filter( 'ppauction_admin_pages', array( $this, 'admin_pages' ) );
		add_action( 'admin_menu', array( $this, 'admin_page' ) );
		add_action( 'add_meta_boxes_' . PPAuction_Post_Types::TYPE, array( $this, 'status_box' ) );
		add_action( 'admin_post_' . self::A_BID, array( $this, 'handle_bid' ) );
		add_action( 'admin_post_nopriv_' . self::A_BID, array( $this, 'handle_bid' ) );
		add_action( self::CLOSE, array( __CLASS__, 'close' ) );
		add_action( 'wp', array( __CLASS__, 'close_on_view' ) );
		add_action( 'init', array( __CLASS__, 'sweep' ), 30 );
		add_action( 'before_delete_post', array( $this, 'on_delete' ), 10, 2 );
		add_action( 'rest_after_insert_' . PPAuction_Post_Types::TYPE, array( $this, 'on_rest_save' ) );
		add_action( 'deleted_user', array( __CLASS__, 'forget_bidder' ) );
		add_action( 'remove_user_from_blog', array( __CLASS__, 'forget_bidder' ) );
		// The terms stay fixed after the first bid whichever way a change arrives.
		add_filter( 'update_post_metadata', array( $this, 'guard_write' ), 10, 4 );
		add_filter( 'add_post_metadata', array( $this, 'guard_write' ), 10, 4 );
		add_filter( 'delete_post_metadata', array( $this, 'guard_delete' ), 10, 3 );
		add_filter( 'update_post_metadata_by_mid', array( $this, 'guard_write_by_id' ), 10, 3 );
		add_filter( 'delete_post_metadata_by_mid', array( $this, 'guard_delete_by_id' ), 10, 2 );
		// The auction's own running values are never typed in by a seller.
		foreach ( array( self::CURRENT_META, self::END_META, self::COUNT_META, self::STATUS_META, self::WINNER_META, self::TYPE_META ) as $key ) {
			add_filter( 'auth_post_meta_' . $key . '_for_' . PPAuction_Post_Types::TYPE, array( 'PPAuction_Meta', 'staff_only' ), 20, 4 );
		}
	}

	/* ===== The bids table (the theme's own) ===== */

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'ppt_at_bids';
	}

	public static function activate(): void {
		self::install();
		// Listings already on the site (e.g. from another PremiumPress plugin) sort after live auctions.
		$ids = get_posts(
			array(
				'post_type'      => PPAuction_Post_Types::TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 2000,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => self::SORT_META,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			self::sync( (int) $id );
		}
	}

	/**
	 * Every listing gets an "ends" value, so "Ending soonest" lists live auctions first
	 * even when something was added without auction details (an import, say).
	 *
	 * @param int $post_id
	 */
	public function on_save( $post_id ): void {
		if ( ! wp_is_post_revision( (int) $post_id ) && '' === (string) get_post_meta( (int) $post_id, self::SORT_META, true ) ) {
			self::sync( (int) $post_id );
		}
	}

	public static function deactivate(): void {
		wp_unschedule_hook( self::CLOSE );
	}

	/** Create the bids table, the same columns as the Auction theme's. */
	public static function install(): void {
		if ( get_option( self::DB_OPT ) === self::DB_VER ) {
			return;
		}
		global $wpdb;
		$table   = self::table();
		$collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  lot_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  amount decimal(10,2) NOT NULL DEFAULT 0.00,
  max_amount decimal(10,2) NOT NULL DEFAULT 0.00,
  is_buy_now tinyint(1) unsigned NOT NULL DEFAULT 0,
  is_auto tinyint(1) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY lot_id (lot_id),
  KEY user_id (user_id)
) {$collate};"
		);
		update_option( self::DB_OPT, self::DB_VER, false );
	}

	/* ===== Reading an auction ===== */

	private static function money_meta( int $id, string $key ): ?float {
		$raw = get_post_meta( $id, $key, true );
		return ( '' !== $raw && is_numeric( $raw ) ) ? (float) $raw : null;
	}

	public static function start( int $id ): ?float {
		return self::money_meta( $id, self::START_META );
	}

	public static function reserve( int $id ): ?float {
		$r = self::money_meta( $id, self::RESERVE_META );
		return null !== $r && $r > 0 ? $r : null;
	}

	public static function bids( int $id ): int {
		return max( 0, (int) get_post_meta( $id, self::COUNT_META, true ) );
	}

	/** The highest bid, or the starting price before anyone has bid. */
	public static function current( int $id ): ?float {
		$c = self::money_meta( $id, self::CURRENT_META );
		return null !== $c ? $c : self::start( $id );
	}

	public static function status( int $id ): string {
		$s = (string) get_post_meta( $id, self::STATUS_META, true );
		return '' !== $s ? $s : 'open';
	}

	/** The end time. While an auction is off the site its clock is stopped, so the end moves with it. */
	public static function ends( int $id ): int {
		$left = get_post_meta( $id, self::PAUSED_META, true );
		return '' !== $left ? time() + max( 0, (int) $left ) : (int) get_post_meta( $id, self::END_META, true );
	}

	/** Set a new end time (and let a stopped clock run again). */
	private static function set_end( int $id, int $end ): void {
		delete_post_meta( $id, self::PAUSED_META );
		update_post_meta( $id, self::END_META, (string) $end );
	}

	public static function winner( int $id ): int {
		return (int) get_post_meta( $id, self::WINNER_META, true );
	}

	public static function reserve_met( int $id ): bool {
		$r = self::reserve( $id );
		return null === $r || ( self::bids( $id ) > 0 && (float) self::current( $id ) >= $r );
	}

	/**
	 * The step between bids: the auction's own, or one that grows with the price.
	 */
	public static function increment( int $id ): float {
		$own = self::money_meta( $id, self::INCREMENT_META );
		if ( null !== $own && $own > 0 ) {
			return $own;
		}
		return self::band_increment( (float) self::current( $id ) );
	}

	public static function band_increment( float $price ): float {
		$bands = array(
			100    => 1,
			500    => 5,
			1000   => 10,
			5000   => 25,
			25000  => 100,
		);
		foreach ( $bands as $below => $step ) {
			if ( $price < $below ) {
				return (float) $step;
			}
		}
		return 250.0;
	}

	/** The lowest bid that will be accepted now. */
	public static function min_bid( int $id ): float {
		if ( self::bids( $id ) <= 0 ) {
			return (float) self::start( $id );
		}
		return round( (float) self::current( $id ) + self::increment( $id ), 2 );
	}

	/** The Buy It Now price on offer: set, at least the starting and reserve prices, and no bids yet. */
	public static function buy_now( int $id ): ?float {
		$price = self::money_meta( $id, self::BUY_NOW_META );
		if ( null === $price || $price <= 0 || $price > self::MAX_AMOUNT || self::bids( $id ) > 0 ) {
			return null;
		}
		if ( $price < max( (float) self::start( $id ), (float) self::reserve( $id ) ) ) {
			return null;
		}
		return $price;
	}

	/** Live, has a starting price and an end time in the future. */
	public static function is_open( int $id ): bool {
		return 'publish' === get_post_status( $id ) && 'open' === self::status( $id ) && null !== self::start( $id ) && self::ends( $id ) > time();
	}

	public static function has_ended( int $id ): bool {
		return 'open' !== self::status( $id ) || ( self::ends( $id ) > 0 && self::ends( $id ) <= time() );
	}

	/** @return array<int, string> seconds => label */
	public static function lengths(): array {
		$out = array();
		foreach ( array( 1, 3, 5, 7, 10, 14 ) as $d ) {
			/* translators: %d: number of days */
			$out[ $d * DAY_IN_SECONDS ] = sprintf( _n( '%d day', '%d days', $d, 'premiumpress-auction' ), $d );
		}
		return $out;
	}

	private static function length( int $id ): int {
		$len = (int) get_post_meta( $id, self::LENGTH_META, true );
		return isset( self::lengths()[ $len ] ) ? $len : self::DEFAULT_LENGTH;
	}

	public static function money( float $amount ): string {
		return PPAuction_Profiles::currency_symbol() . number_format_i18n( $amount, fmod( $amount, 1.0 ) === 0.0 ? 0 : 2 );
	}

	/** "2 days 4 hours", "3 hours 10 minutes", "45 seconds". */
	public static function time_left( int $id ): string {
		$left = self::ends( $id ) - time();
		if ( $left <= 0 ) {
			return '';
		}
		$d = intdiv( $left, DAY_IN_SECONDS );
		$h = intdiv( $left % DAY_IN_SECONDS, HOUR_IN_SECONDS );
		$m = intdiv( $left % HOUR_IN_SECONDS, MINUTE_IN_SECONDS );
		/* translators: %d: number of days */
		$days = sprintf( _n( '%d day', '%d days', $d, 'premiumpress-auction' ), $d );
		/* translators: %d: number of hours */
		$hours = sprintf( _n( '%d hour', '%d hours', $h, 'premiumpress-auction' ), $h );
		/* translators: %d: number of minutes */
		$mins = sprintf( _n( '%d minute', '%d minutes', $m, 'premiumpress-auction' ), $m );
		if ( $d > 0 ) {
			return $h > 0 ? $days . ' ' . $hours : $days;
		}
		if ( $h > 0 ) {
			return $m > 0 ? $hours . ' ' . $mins : $hours;
		}
		if ( $m > 0 ) {
			return $mins;
		}
		/* translators: %d: number of seconds */
		return sprintf( _n( '%d second', '%d seconds', $left, 'premiumpress-auction' ), $left );
	}

	/** "Ends 14 Dec 2026, 6:30 pm" in the site's time zone. */
	public static function end_text( int $id ): string {
		$end = self::ends( $id );
		return $end > 0 ? wp_date( (string) get_option( 'date_format' ) . ', ' . (string) get_option( 'time_format' ), $end ) : '';
	}

	/* ===== Saving an auction ===== */

	/** Keep `price` (search and sorting) and the "ending soonest" order up to date. */
	public static function sync( int $id ): void {
		// Only auctions write `price`; any other listing keeps its own price untouched.
		$price = self::current( $id );
		if ( null !== $price ) {
			update_post_meta( $id, 'price', (string) $price );
		}
		// Ended auctions sort after live ones under "Ending soonest".
		$end = self::ends( $id );
		update_post_meta( $id, self::SORT_META, ( 'open' === self::status( $id ) && $end > 0 ) ? (string) $end : '9999999999' );
	}

	/** Start the clock: the end is the auction length from now. */
	private static function start_clock( int $id ): void {
		$len = self::length( $id );
		self::set_end( $id, time() + $len );
		update_post_meta( $id, self::LENGTH_USED, (string) $len );
		update_post_meta( $id, self::STATUS_META, 'open' );
		update_post_meta( $id, self::TYPE_META, 'timed' );
		self::schedule( $id );
	}

	public static function schedule( int $id ): void {
		wp_clear_scheduled_hook( self::CLOSE, array( $id ) );
		$end = self::ends( $id );
		if ( $end > 0 && 'open' === self::status( $id ) && 'publish' === get_post_status( $id ) ) {
			wp_schedule_single_event( $end + 1, self::CLOSE, array( $id ) );
		}
	}

	/**
	 * A detail was saved (admin or front end).
	 *
	 * @param int    $post_id
	 * @param string $key
	 * @param string $value
	 */
	public function apply_rules( $post_id, $key, $value ): void {
		$id  = (int) $post_id;
		$key = (string) $key;
		if ( ! in_array( $key, self::LOCKED_FIELDS, true ) ) {
			return;
		}
		// Once someone has bid, the terms of the auction stay as they were.
		$locked = get_post_meta( $id, self::LOCKED, true );
		if ( is_array( $locked ) && array_key_exists( $key, $locked ) ) {
			if ( '' === (string) $locked[ $key ] ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, (string) $locked[ $key ] );
			}
			return;
		}
		if ( self::BUY_NOW_META === $key && '' !== (string) $value && (float) $value < max( (float) self::start( $id ), (float) self::reserve( $id ) ) ) {
			// A Buy It Now price below the starting or reserve price would sell for less than asked.
			delete_post_meta( $id, self::BUY_NOW_META );
		}
		if ( self::LENGTH_META === $key && 'publish' === get_post_status( $id ) && 'open' === self::status( $id ) && self::bids( $id ) <= 0 ) {
			$used = (int) get_post_meta( $id, self::LENGTH_USED, true );
			if ( self::ends( $id ) <= 0 || self::length( $id ) !== $used ) {
				self::start_clock( $id );
			}
		}
		self::sync( $id );
	}

	/**
	 * The clock starts when the auction goes live (after approval, if moderated), stops
	 * whenever it is taken down (edited and waiting for approval, unpublished, binned),
	 * and carries on with the time that was left when it is live again.
	 *
	 * @param string  $new
	 * @param string  $old
	 * @param WP_Post $post
	 */
	public function on_status( $new, $old, $post ): void {
		if ( ! $post instanceof WP_Post || PPAuction_Post_Types::TYPE !== $post->post_type || $new === $old || ( 'publish' !== $new && 'publish' !== $old ) ) {
			return;
		}
		$id = (int) $post->ID;
		if ( null === self::start( $id ) || 'open' !== self::status( $id ) ) {
			return;
		}
		if ( 'publish' === $old ) {
			$end = self::ends( $id );
			if ( $end > 0 ) {
				update_post_meta( $id, self::PAUSED_META, (string) max( 0, $end - time() ) );
			}
			wp_clear_scheduled_hook( self::CLOSE, array( $id ) );
			return;
		}
		$paused = get_post_meta( $id, self::PAUSED_META, true );
		$fresh  = self::ends( $id ) <= time() || ( '' !== $paused && self::length( $id ) !== (int) get_post_meta( $id, self::LENGTH_USED, true ) );
		if ( $fresh && self::bids( $id ) <= 0 ) {
			self::start_clock( $id );
		} elseif ( '' !== $paused ) {
			// At least 5 minutes, so nobody is caught out by an auction coming back for its last seconds.
			self::set_end( $id, time() + ( (int) $paused > 0 ? max( self::LATE_WINDOW, (int) $paused ) : 0 ) );
			self::schedule( $id );
		} else {
			self::schedule( $id );
		}
		self::sync( $id );
	}

	/**
	 * Saved through the REST API, where the details arrive after the status change.
	 *
	 * @param WP_Post $post
	 */
	public function on_rest_save( $post ): void {
		$id = (int) $post->ID;
		if ( null !== self::start( $id ) && 'publish' === get_post_status( $id ) && 'open' === self::status( $id ) && self::bids( $id ) <= 0
			&& ( self::ends( $id ) <= 0 || self::length( $id ) !== (int) get_post_meta( $id, self::LENGTH_USED, true ) ) ) {
			self::start_clock( $id );
		}
		self::sync( $id );
	}

	/** The value a term of this auction was fixed at by the first bid, or null when it can still change. */
	private static function fixed( int $id, string $key ): ?string {
		if ( $id <= 0 || ! in_array( $key, self::LOCKED_FIELDS, true ) ) {
			return null;
		}
		$locked = get_post_meta( $id, self::LOCKED, true );
		return is_array( $locked ) && array_key_exists( $key, $locked ) ? (string) $locked[ $key ] : null;
	}

	/**
	 * @param mixed  $check
	 * @param int    $id
	 * @param string $key
	 * @param mixed  $value
	 * @return mixed
	 */
	public function guard_write( $check, $id, $key, $value ) {
		$fixed = self::fixed( (int) $id, (string) $key );
		return null !== $fixed && ( ! is_scalar( $value ) || $fixed !== (string) $value ) ? false : $check;
	}

	/**
	 * @param mixed  $check
	 * @param int    $id
	 * @param string $key
	 * @return mixed
	 */
	public function guard_delete( $check, $id, $key ) {
		return '' !== (string) self::fixed( (int) $id, (string) $key ) ? false : $check;
	}

	/**
	 * @param mixed $check
	 * @param int   $mid
	 * @param mixed $value
	 * @return mixed
	 */
	public function guard_write_by_id( $check, $mid, $value ) {
		$row = get_metadata_by_mid( 'post', (int) $mid );
		return $row ? $this->guard_write( $check, (int) $row->post_id, (string) $row->meta_key, $value ) : $check;
	}

	/**
	 * @param mixed $check
	 * @param int   $mid
	 * @return mixed
	 */
	public function guard_delete_by_id( $check, $mid ) {
		$row = get_metadata_by_mid( 'post', (int) $mid );
		return $row ? $this->guard_delete( $check, (int) $row->post_id, (string) $row->meta_key ) : $check;
	}

	/**
	 * Sample auctions end a few days from now, so they are live when you look.
	 *
	 * @param array<string, mixed> $item
	 */
	public static function sample_added( int $post_id, array $item ): void {
		$hours = (int) ( $item['ends_in_hours'] ?? 72 );
		update_post_meta( $post_id, self::STATUS_META, 'open' );
		update_post_meta( $post_id, self::TYPE_META, 'timed' );
		self::set_end( $post_id, time() + $hours * HOUR_IN_SECONDS );
		update_post_meta( $post_id, self::LENGTH_USED, (string) self::length( $post_id ) );
		self::schedule( $post_id );
		self::sync( $post_id );
	}

	/* ===== Bidding ===== */

	/** Why this member can't bid, or '' when they can. */
	public static function why_cannot_bid( int $id, int $user_id ): string {
		$post = get_post( $id );
		if ( ! $post || PPAuction_Post_Types::TYPE !== $post->post_type || 'publish' !== $post->post_status || null === self::start( $id ) ) {
			return __( 'This auction is not open for bids.', 'premiumpress-auction' );
		}
		if ( ! self::is_open( $id ) ) {
			return __( 'This auction has ended.', 'premiumpress-auction' );
		}
		if ( $user_id <= 0 ) {
			return __( 'Sign in to bid.', 'premiumpress-auction' );
		}
		if ( (int) $post->post_author === $user_id ) {
			return __( 'This is your own auction, so you can\'t bid on it.', 'premiumpress-auction' );
		}
		return '';
	}

	/** One bid at a time per auction, across every visitor. */
	private static function lock( int $id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a database lock, never cached.
		return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', 'ppauction_bid_' . $id, 5 ) );
	}

	private static function unlock( int $id ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a database lock, never cached.
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', 'ppauction_bid_' . $id ) );
	}

	/**
	 * Place a bid, or buy at the Buy It Now price.
	 *
	 * @return string A result code: bid, high, bought, low, max, closed, own, failed.
	 */
	public static function place( int $id, int $user_id, float $amount, bool $buy_now = false ): string {
		if ( ! self::lock( $id ) ) {
			return 'failed';
		}
		try {
			clean_post_cache( $id );
			if ( '' !== self::why_cannot_bid( $id, $user_id ) ) {
				if ( $buy_now && 'sold' === self::status( $id ) && self::winner( $id ) === $user_id ) {
					return 'bought'; // The button was pressed twice: the first press bought it.
				}
				return (int) get_post_field( 'post_author', $id ) === $user_id ? 'own' : 'closed';
			}
			if ( $buy_now ) {
				$price = self::buy_now( $id );
				if ( null === $price ) {
					return 'closed';
				}
				self::freeze( $id );
				self::record( $id, $user_id, $price, true );
				update_post_meta( $id, self::CURRENT_META, (string) $price );
				update_post_meta( $id, self::COUNT_META, (string) ( self::bids( $id ) + 1 ) );
				self::set_end( $id, time() );
				self::mark_sold( $id, $user_id, $price );
				return 'bought';
			}
			$amount = round( $amount, 2 );
			if ( $amount > self::MAX_AMOUNT ) {
				return 'max';
			}
			if ( $amount < self::min_bid( $id ) ) {
				if ( self::bids( $id ) > 0 && round( (float) self::current( $id ), 2 ) === $amount && self::top_bidder( $id ) === $user_id ) {
					return self::reserve_met( $id ) ? 'bid' : 'high'; // The same bid sent twice.
				}
				return 'low';
			}
			if ( self::bids( $id ) <= 0 ) {
				self::freeze( $id );
			}
			self::record( $id, $user_id, $amount, false );
			update_post_meta( $id, self::CURRENT_META, (string) $amount );
			update_post_meta( $id, self::COUNT_META, (string) ( self::bids( $id ) + 1 ) );
			// A late bid gives everyone else 5 minutes to answer it.
			if ( self::ends( $id ) - time() < self::LATE_WINDOW ) {
				self::set_end( $id, time() + self::LATE_WINDOW );
				self::schedule( $id );
			}
			self::sync( $id );
			/**
			 * A bid was placed.
			 *
			 * @param int   $id
			 * @param int   $user_id
			 * @param float $amount
			 */
			do_action( 'ppauction_bid_placed', $id, $user_id, $amount );
			return self::reserve_met( $id ) ? 'bid' : 'high';
		} finally {
			self::unlock( $id );
		}
	}

	/** The first bid fixes the auction's terms. */
	private static function freeze( int $id ): void {
		$keep = array();
		foreach ( self::LOCKED_FIELDS as $key ) {
			$keep[ $key ] = (string) get_post_meta( $id, $key, true );
		}
		update_post_meta( $id, self::LOCKED, $keep );
	}

	private static function record( int $id, int $user_id, float $amount, bool $buy_now ): void {
		global $wpdb;
		self::install();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- the theme's own bids table.
		$wpdb->insert(
			self::table(),
			array(
				'lot_id'     => $id,
				'user_id'    => $user_id,
				'amount'     => $amount,
				'max_amount' => $amount,
				'is_buy_now' => $buy_now ? 1 : 0,
				'is_auto'    => 0,
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%f', '%f', '%d', '%d', '%s' )
		);
	}

	/**
	 * The bids on one auction, highest first.
	 *
	 * @return array<int, object>
	 */
	public static function history( int $id, int $limit = 10 ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the theme's own bids table; every value is prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, amount, is_buy_now, created_at FROM {$wpdb->prefix}ppt_at_bids WHERE lot_id = %d ORDER BY amount DESC, id ASC LIMIT %d", $id, $limit ) );
		return is_array( $rows ) ? $rows : array();
	}

	private static function top_bidder( int $id ): int {
		$top = self::history( $id, 1 );
		return $top ? (int) $top[0]->user_id : 0;
	}

	/**
	 * A member's account was deleted: their bids on running auctions go with them, and the
	 * next highest bid leads. Finished auctions keep their history.
	 *
	 * @param int $user_id
	 */
	public static function forget_bidder( $user_id ): void {
		global $wpdb;
		if ( (int) $user_id <= 0 || get_option( self::DB_OPT ) !== self::DB_VER ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the theme's own bids table; every value is prepared.
		$lots = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT lot_id FROM {$wpdb->prefix}ppt_at_bids WHERE user_id = %d", (int) $user_id ) );
		foreach ( $lots as $lot ) {
			$lot = (int) $lot;
			if ( 'open' !== self::status( $lot ) || ! self::lock( $lot ) ) {
				continue;
			}
			try {
				clean_post_cache( $lot );
				if ( 'open' === self::status( $lot ) ) {
					self::remove_bids( $lot, (int) $user_id );
				}
			} finally {
				self::unlock( $lot );
			}
		}
	}

	/** Take one bidder's bids off an auction and work out where it now stands. Call with the lock held. */
	private static function remove_bids( int $id, int $user_id ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the theme's own bids table.
		$wpdb->delete( self::table(), array( 'lot_id' => $id, 'user_id' => $user_id ), array( '%d', '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the theme's own bids table; every value is prepared.
		$n   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}ppt_at_bids WHERE lot_id = %d", $id ) );
		$top = self::history( $id, 1 );
		update_post_meta( $id, self::COUNT_META, (string) $n );
		if ( $top ) {
			update_post_meta( $id, self::CURRENT_META, (string) (float) $top[0]->amount );
		} else {
			// Nobody has bid any more, so the seller can change the terms again.
			delete_post_meta( $id, self::CURRENT_META );
			delete_post_meta( $id, self::LOCKED );
		}
		self::sync( $id );
	}

	/** "J***n": enough to recognise your own bid, not enough to identify anyone. */
	public static function masked( int $user_id ): string {
		$u    = get_userdata( $user_id );
		$name = $u ? (string) $u->display_name : '';
		if ( '' === $name || is_email( $name ) ) {
			return __( 'A bidder', 'premiumpress-auction' );
		}
		$len = mb_strlen( $name );
		return $len <= 2 ? mb_substr( $name, 0, 1 ) . '*' : mb_substr( $name, 0, 1 ) . str_repeat( '*', 3 ) . mb_substr( $name, -1 );
	}

	public function handle_bid(): void {
		$id = isset( $_POST['auction_id'] ) ? absint( $_POST['auction_id'] ) : 0;
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( $id ? (string) get_permalink( $id ) : home_url( '/' ) ) );
			exit;
		}
		$nonce = isset( $_POST['_ppd_nonce'] ) ? sanitize_key( wp_unslash( $_POST['_ppd_nonce'] ) ) : '';
		if ( ! $id || ! wp_verify_nonce( $nonce, self::A_BID . '_' . $id ) ) {
			self::back( $id, 'failed' );
		}
		$buy    = ! empty( $_POST['ppd_buy_now'] );
		$raw    = isset( $_POST['ppd_amount'] ) ? str_replace( array( ',', ' ' ), '', sanitize_text_field( wp_unslash( $_POST['ppd_amount'] ) ) ) : '';
		$amount = is_numeric( $raw ) ? (float) $raw : 0.0;
		if ( ! $buy && $amount <= 0 ) {
			self::back( $id, 'low' );
		}
		self::back( $id, self::place( $id, get_current_user_id(), $amount, $buy ) );
	}

	/** Back to the auction page with a result code. */
	private static function back( int $id, string $code ): void {
		$url = $id > 0 ? (string) get_permalink( $id ) : home_url( '/' );
		wp_safe_redirect( add_query_arg( 'ppd_bid', $code, $url ) . '#ppd-bid' );
		exit;
	}

	/* ===== Ending ===== */

	/**
	 * Close an auction whose time is up (scheduled, or noticed when someone looks).
	 * Only a live one: something taken down must never sell.
	 */
	public static function close( $id ): void {
		$id = (int) $id;
		if ( 'publish' !== get_post_status( $id ) || 'open' !== self::status( $id ) || self::ends( $id ) <= 0 || self::ends( $id ) > time() ) {
			return;
		}
		if ( ! self::lock( $id ) ) {
			return;
		}
		try {
			clean_post_cache( $id );
			if ( 'publish' !== get_post_status( $id ) || 'open' !== self::status( $id ) || self::ends( $id ) > time() ) {
				return;
			}
			// A bidder whose account is gone can't win.
			while ( self::bids( $id ) > 0 ) {
				$lead = self::top_bidder( $id );
				if ( $lead <= 0 || get_userdata( $lead ) ) {
					break;
				}
				self::remove_bids( $id, $lead );
			}
			if ( self::bids( $id ) <= 0 ) {
				update_post_meta( $id, self::STATUS_META, 'closed' );
			} elseif ( ! self::reserve_met( $id ) ) {
				update_post_meta( $id, self::STATUS_META, 'reserve_not_met' );
			} else {
				self::mark_sold( $id, self::top_bidder( $id ), (float) self::current( $id ) );
				return;
			}
			self::sync( $id );
		} finally {
			self::unlock( $id );
		}
	}

	private static function mark_sold( int $id, int $winner, float $amount ): void {
		update_post_meta( $id, self::STATUS_META, 'sold' );
		update_post_meta( $id, self::WINNER_META, (string) $winner );
		wp_clear_scheduled_hook( self::CLOSE, array( $id ) );
		self::sync( $id );
		update_post_meta( $id, self::TOLD_META, self::notify( $id, $winner, $amount ) ? '1' : '0' );
		/**
		 * An auction was sold (to the highest bidder, or at the Buy It Now price).
		 *
		 * @param int   $id
		 * @param int   $winner
		 * @param float $amount
		 */
		do_action( 'ppauction_auction_sold', $id, $winner, $amount );
	}

	public static function close_on_view(): void {
		if ( is_singular( PPAuction_Post_Types::TYPE ) ) {
			self::close( (int) get_queried_object_id() );
		}
	}

	/** If the site's scheduled tasks are late, close up to 5 overdue auctions a minute. */
	public static function sweep(): void {
		if ( get_transient( self::SWEEP ) ) {
			return;
		}
		set_transient( self::SWEEP, 1, MINUTE_IN_SECONDS );
		$ids = get_posts(
			array(
				'post_type'      => PPAuction_Post_Types::TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 5,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'AND',
					array(
						'key'   => self::STATUS_META,
						'value' => 'open',
					),
					array(
						'key'     => self::END_META,
						'value'   => time(),
						'compare' => '<',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			self::close( (int) $id );
		}
	}

	/** The winner and the seller get each other's details. True when the winner's email went out. */
	private static function notify( int $id, int $winner_id, float $amount ): bool {
		if ( ! PPAuction_Settings::get()['emails'] || ! apply_filters( 'ppauction_send_email', true, 'auction_sold', $id ) ) {
			return false;
		}
		$winner = get_userdata( $winner_id );
		$seller = get_userdata( (int) get_post_field( 'post_author', $id ) );
		if ( ! $winner || ! $seller ) {
			return false;
		}
		$told  = false;
		$site  = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		$title = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		$price = self::money( $amount );
		$link  = (string) get_permalink( $id );
		$foot  = "\n\n— " . $site . "\n" . home_url( '/' ) . "\n";

		if ( is_email( $winner->user_email ) ) {
			/* translators: %s: item title */
			$subject = sprintf( __( 'You won: %s', 'premiumpress-auction' ), $title );
			/* translators: 1: item title, 2: price, 3: site name */
			$body  = sprintf( __( 'Congratulations, you won "%1$s" for %2$s on %3$s.', 'premiumpress-auction' ), $title, $price, $site ) . "\n\n";
			$body .= __( 'Please contact the seller to arrange payment and delivery or collection:', 'premiumpress-auction' ) . "\n";
			$body .= $seller->display_name . "\n" . $seller->user_email . "\n\n" . $link . $foot;
			$told  = wp_mail( $winner->user_email, $subject, $body, array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $seller->display_name . ' <' . $seller->user_email . '>' ) );
		}
		if ( is_email( $seller->user_email ) ) {
			/* translators: %s: item title */
			$subject = sprintf( __( 'Sold: %s', 'premiumpress-auction' ), $title );
			/* translators: 1: item title, 2: price, 3: site name */
			$body  = sprintf( __( '"%1$s" has sold for %2$s on %3$s.', 'premiumpress-auction' ), $title, $price, $site ) . "\n\n";
			$body .= __( 'The buyer has your email address. You can also contact them here to arrange payment and delivery or collection:', 'premiumpress-auction' ) . "\n";
			$body .= $winner->display_name . "\n" . $winner->user_email . "\n\n" . $link . $foot;
			wp_mail( $seller->user_email, $subject, $body, array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $winner->display_name . ' <' . $winner->user_email . '>' ) );
		}
		return (bool) $told;
	}

	/* ===== Showing an auction ===== */

	/**
	 * The price line on cards and under the title: "£150 · 4 bids · 2 days left".
	 *
	 * @param string $text
	 * @param string $key
	 * @param int    $post_id
	 */
	public function display( $text, $key, $post_id ): string {
		if ( self::START_META !== $key ) {
			return (string) $text;
		}
		$id = (int) $post_id;
		if ( null === self::start( $id ) ) {
			return '';
		}
		$status = self::status( $id );
		if ( 'sold' === $status ) {
			/* translators: %s: price */
			return sprintf( __( 'Sold for %s', 'premiumpress-auction' ), self::money( (float) self::current( $id ) ) );
		}
		$n     = self::bids( $id );
		$parts = array( self::money( (float) self::current( $id ) ) );
		/* translators: %s: number of bids */
		$parts[] = $n > 0 ? sprintf( _n( '%s bid', '%s bids', $n, 'premiumpress-auction' ), number_format_i18n( $n ) ) : __( 'No bids yet', 'premiumpress-auction' );
		if ( self::is_open( $id ) ) {
			/* translators: %s: time left, e.g. "2 days 4 hours" */
			$parts[] = sprintf( __( '%s left', 'premiumpress-auction' ), self::time_left( $id ) );
		}
		return implode( ' · ', $parts );
	}

	/**
	 * @param string $badge
	 * @param int    $post_id
	 */
	public function badge( $badge, $post_id ): string {
		$id = (int) $post_id;
		if ( null === self::start( $id ) ) {
			return (string) $badge;
		}
		if ( 'sold' === self::status( $id ) ) {
			return __( 'Sold', 'premiumpress-auction' );
		}
		if ( self::has_ended( $id ) ) {
			return __( 'Ended', 'premiumpress-auction' );
		}
		if ( self::ends( $id ) - time() < DAY_IN_SECONDS ) {
			return __( 'Ending soon', 'premiumpress-auction' );
		}
		return (string) $badge;
	}

	/**
	 * Questions to the seller while the auction runs; not once it has sold, except for a
	 * winner who was not emailed the seller's details and needs a way to reach them.
	 *
	 * @param bool $show
	 * @param int  $post_id
	 */
	public function show_contact( $show, $post_id ): bool {
		$id = (int) $post_id;
		if ( 'sold' !== self::status( $id ) ) {
			return (bool) $show;
		}
		return (bool) $show && ! self::winner_told( $id ) && is_user_logged_in() && self::winner( $id ) === get_current_user_id();
	}

	private static function winner_told( int $id ): bool {
		return '0' !== (string) get_post_meta( $id, self::TOLD_META, true );
	}

	/** What the winner is told to do next: only mentions an email when one was sent. */
	private static function winner_next( int $id ): string {
		if ( self::winner_told( $id ) ) {
			return __( 'We\'ve emailed you the seller\'s details so you can arrange payment and delivery.', 'premiumpress-auction' );
		}
		return PPAuction_Profiles::has_section( 'contact' ) && '' !== PPAuction_Engage::contact_email( $id )
			? __( 'Send the seller a message on this page to arrange payment and delivery.', 'premiumpress-auction' )
			: '';
	}

	/**
	 * @param array $state
	 * @param int   $post_id
	 */
	public function account_state( $state, $post_id ): array {
		$id = (int) $post_id;
		if ( 'sold' === self::status( $id ) ) {
			return array( 'sold', __( 'Sold', 'premiumpress-auction' ) );
		}
		if ( null !== self::start( $id ) && self::has_ended( $id ) ) {
			return array( 'expired', __( 'Ended', 'premiumpress-auction' ) );
		}
		return (array) $state;
	}

	/** The bid box under the description. */
	public function single_box( $post_id ): void {
		$id = (int) $post_id;
		if ( null === self::start( $id ) ) {
			return;
		}
		$user_id = get_current_user_id();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$code   = isset( $_GET['ppd_bid'] ) ? sanitize_key( wp_unslash( $_GET['ppd_bid'] ) ) : '';
		$msgs   = array(
			'bid'    => array( 'success', __( 'Thanks, your bid is in. You are the highest bidder.', 'premiumpress-auction' ) ),
			'high'   => array( 'success', __( 'Thanks, your bid is in. You are the highest bidder, but the reserve price has not been reached yet.', 'premiumpress-auction' ) ),
			'bought' => array( 'success', trim( __( 'It\'s yours!', 'premiumpress-auction' ) . ' ' . self::winner_next( $id ) ) ),
			/* translators: %s: lowest bid accepted */
			'low'    => array( 'error', sprintf( __( 'Please bid at least %s.', 'premiumpress-auction' ), self::money( self::min_bid( $id ) ) ) ),
			/* translators: %s: highest bid accepted */
			'max'    => array( 'error', sprintf( __( 'Please bid %s or less.', 'premiumpress-auction' ), self::money( self::MAX_AMOUNT ) ) ),
			'closed' => array( 'error', __( 'Sorry, this auction has ended.', 'premiumpress-auction' ) ),
			'own'    => array( 'error', __( 'This is your own auction, so you can\'t bid on it.', 'premiumpress-auction' ) ),
			'failed' => array( 'error', __( 'Something went wrong. Please try again.', 'premiumpress-auction' ) ),
		);
		$status = self::status( $id );
		$open   = self::is_open( $id );
		$n      = self::bids( $id );

		echo '<section class="ppd-card-box ppd-bid" id="ppd-bid">';
		echo '<h2 class="ppd-card-box__title">' . esc_html( $open ? __( 'Place a bid', 'premiumpress-auction' ) : ( self::has_ended( $id ) ? __( 'Auction ended', 'premiumpress-auction' ) : __( 'Auction', 'premiumpress-auction' ) ) ) . '</h2>';
		if ( isset( $msgs[ $code ] ) ) {
			echo '<div class="ppd-alert ppd-alert--' . esc_attr( $msgs[ $code ][0] ) . '" role="' . esc_attr( 'error' === $msgs[ $code ][0] ? 'alert' : 'status' ) . '">' . esc_html( $msgs[ $code ][1] ) . '</div>';
		}

		echo '<dl class="ppd-bid__facts">';
		if ( 'sold' === $status ) {
			echo '<div><dt>' . esc_html__( 'Sold for', 'premiumpress-auction' ) . '</dt><dd class="ppd-bid__price">' . esc_html( self::money( (float) self::current( $id ) ) ) . '</dd></div>';
		} else {
			echo '<div><dt>' . esc_html( $n > 0 ? __( 'Current bid', 'premiumpress-auction' ) : __( 'Starting price', 'premiumpress-auction' ) ) . '</dt><dd class="ppd-bid__price">' . esc_html( self::money( (float) self::current( $id ) ) ) . '</dd></div>';
		}
		/* translators: %s: number of bids */
		echo '<div><dt>' . esc_html__( 'Bids', 'premiumpress-auction' ) . '</dt><dd>' . esc_html( number_format_i18n( $n ) ) . '</dd></div>';
		if ( $open ) {
			echo '<div><dt>' . esc_html__( 'Time left', 'premiumpress-auction' ) . '</dt><dd>' . esc_html( self::time_left( $id ) ) . '<small>' . esc_html( self::end_text( $id ) ) . '</small></dd></div>';
		} elseif ( self::has_ended( $id ) && self::ends( $id ) > 0 ) {
			echo '<div><dt>' . esc_html__( 'Ended', 'premiumpress-auction' ) . '</dt><dd>' . esc_html( self::end_text( $id ) ) . '</dd></div>';
		}
		echo '</dl>';

		if ( null !== self::reserve( $id ) && 'sold' !== $status ) {
			echo '<p class="ppd-bid__reserve ' . ( self::reserve_met( $id ) ? 'is-met' : 'is-not-met' ) . '">' . esc_html( self::reserve_met( $id ) ? __( 'Reserve met', 'premiumpress-auction' ) : __( 'Reserve not met', 'premiumpress-auction' ) ) . '</p>';
		}

		if ( ! $open ) {
			if ( 'sold' === $status && $user_id > 0 && self::winner( $id ) === $user_id ) {
				echo '<p class="ppd-notice">' . esc_html( trim( __( 'You won this auction.', 'premiumpress-auction' ) . ' ' . self::winner_next( $id ) ) ) . '</p>';
			} elseif ( 'reserve_not_met' === $status ) {
				echo '<p class="ppd-notice">' . esc_html__( 'Bidding ended below the reserve price, so this item did not sell.', 'premiumpress-auction' ) . '</p>';
			} elseif ( 'closed' === $status || ( 'open' === $status && self::has_ended( $id ) ) ) {
				echo '<p class="ppd-notice">' . esc_html__( 'This auction ended without any bids.', 'premiumpress-auction' ) . '</p>';
			} elseif ( 'open' === $status ) {
				echo '<p class="ppd-notice">' . esc_html__( 'This auction is not open for bids.', 'premiumpress-auction' ) . '</p>';
			}
		} else {
			$why = self::why_cannot_bid( $id, $user_id );
			if ( '' !== $why ) {
				echo '<p class="ppd-notice">' . esc_html( $why ) . '</p>';
				if ( $user_id <= 0 ) {
					$here = (string) get_permalink( $id ) . '#ppd-bid';
					echo '<p><a class="ppd-button wp-element-button" href="' . esc_url( wp_login_url( $here ) ) . '">' . esc_html__( 'Log in', 'premiumpress-auction' ) . '</a>';
					if ( get_option( 'users_can_register' ) ) {
						echo ' <a class="ppd-button ppd-button--ghost" href="' . esc_url( add_query_arg( 'redirect_to', rawurlencode( $here ), wp_registration_url() ) ) . '">' . esc_html__( 'Create an account', 'premiumpress-auction' ) . '</a>';
					}
					echo '</p>';
				}
			} else {
				$uid = wp_unique_id( 'ppd-bid-' );
				$min = self::min_bid( $id );
				$top = $n > 0 && self::top_bidder( $id ) === $user_id;
				if ( $top && ! in_array( $code, array( 'bid', 'high' ), true ) ) {
					echo '<p class="ppd-bid__you">' . esc_html__( 'You are the highest bidder.', 'premiumpress-auction' ) . '</p>';
				}
				?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ppd-form ppd-bid__form">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::A_BID ); ?>">
					<input type="hidden" name="auction_id" value="<?php echo esc_attr( (string) $id ); ?>">
					<?php wp_nonce_field( self::A_BID . '_' . $id, '_ppd_nonce' ); ?>
					<p class="ppd-form__field">
						<?php /* translators: %s: currency symbol */ ?>
						<label for="<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( sprintf( __( 'Your bid (%s)', 'premiumpress-auction' ), PPAuction_Profiles::currency_symbol() ) ); ?></label>
						<input type="number" id="<?php echo esc_attr( $uid ); ?>" name="ppd_amount" min="<?php echo esc_attr( (string) $min ); ?>" step="any" value="<?php echo esc_attr( (string) $min ); ?>" required inputmode="decimal">
						<?php /* translators: %s: lowest bid accepted */ ?>
						<span class="ppd-form__help"><?php echo esc_html( sprintf( __( 'Enter %s or more.', 'premiumpress-auction' ), self::money( $min ) ) ); ?></span>
					</p>
					<p><button type="submit" class="ppd-button wp-element-button"><?php esc_html_e( 'Place bid', 'premiumpress-auction' ); ?></button></p>
				</form>
				<?php
				$bin = self::buy_now( $id );
				if ( null !== $bin ) {
					?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ppd-bid__buy">
						<input type="hidden" name="action" value="<?php echo esc_attr( self::A_BID ); ?>">
						<input type="hidden" name="auction_id" value="<?php echo esc_attr( (string) $id ); ?>">
						<input type="hidden" name="ppd_buy_now" value="1">
						<?php wp_nonce_field( self::A_BID . '_' . $id, '_ppd_nonce' ); ?>
						<?php /* translators: %s: price */ ?>
						<p><button type="submit" class="ppd-button ppd-button--ghost"><?php echo esc_html( sprintf( __( 'Buy It Now for %s', 'premiumpress-auction' ), self::money( $bin ) ) ); ?></button>
						<span class="ppd-form__help"><?php esc_html_e( 'Ends the auction straight away. Available until the first bid.', 'premiumpress-auction' ); ?></span></p>
					</form>
					<?php
				}
			}
		}

		$rows = self::history( $id, 10 );
		if ( $rows ) {
			echo '<h3 class="ppd-bid__history-title">' . esc_html__( 'Bid history', 'premiumpress-auction' ) . '</h3><ol class="ppd-bid__history">';
			foreach ( $rows as $row ) {
				$when = (int) strtotime( (string) $row->created_at . ' UTC' );
				echo '<li><span>' . esc_html( (int) $row->user_id === $user_id && $user_id > 0 ? __( 'You', 'premiumpress-auction' ) : self::masked( (int) $row->user_id ) ) . '</span>';
				echo '<strong>' . esc_html( self::money( (float) $row->amount ) ) . ( (int) $row->is_buy_now ? ' ' . esc_html__( '(Buy It Now)', 'premiumpress-auction' ) : '' ) . '</strong>';
				echo '<time datetime="' . esc_attr( gmdate( 'c', $when ) ) . '">' . esc_html( wp_date( (string) get_option( 'date_format' ) . ', ' . (string) get_option( 'time_format' ), $when ) ) . '</time></li>';
			}
			echo '</ol>';
		}
		echo '</section>';
	}

	/* ===== My account: auctions you've bid on ===== */

	/** @param int $user_id */
	public function account_bids( $user_id ): void {
		global $wpdb;
		$user_id = (int) $user_id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the theme's own bids table; every value is prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT lot_id, MAX(amount) AS mine, MAX(created_at) AS last_bid FROM {$wpdb->prefix}ppt_at_bids WHERE user_id = %d GROUP BY lot_id ORDER BY last_bid DESC LIMIT 100", $user_id ) );
		if ( ! $rows ) {
			return;
		}
		echo '<h2 class="ppd-account__title ppd-account__title--saved" id="ppd-my-bids">' . esc_html__( 'Your bids', 'premiumpress-auction' ) . '</h2><ul class="ppd-account__list">';
		foreach ( $rows as $row ) {
			$id = (int) $row->lot_id;
			if ( ! get_post( $id ) ) {
				continue;
			}
			self::close( $id );
			$status = self::status( $id );
			if ( 'sold' === $status ) {
				$state = self::winner( $id ) === $user_id ? __( 'You won', 'premiumpress-auction' ) : __( 'Sold to another bidder', 'premiumpress-auction' );
			} elseif ( self::has_ended( $id ) ) {
				$state = __( 'Ended, not sold', 'premiumpress-auction' );
			} elseif ( 'publish' !== get_post_status( $id ) ) {
				$state = __( 'Not open for bids at the moment', 'premiumpress-auction' );
			} else {
				$state = self::top_bidder( $id ) === $user_id ? __( 'You are winning', 'premiumpress-auction' ) : __( 'Outbid', 'premiumpress-auction' );
			}
			echo '<li class="ppd-account__item"><span class="ppd-account__main"><strong>';
			if ( 'publish' === get_post_status( $id ) ) {
				echo '<a href="' . esc_url( (string) get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>';
			} else {
				echo esc_html( get_the_title( $id ) );
			}
			echo '</strong><span class="ppd-account__meta">';
			/* translators: %s: amount */
			echo '<span>' . esc_html( sprintf( __( 'Your highest bid: %s', 'premiumpress-auction' ), self::money( (float) $row->mine ) ) ) . '</span> ';
			/* translators: %s: amount */
			echo '<span>' . esc_html( sprintf( __( 'Current: %s', 'premiumpress-auction' ), self::money( (float) self::current( $id ) ) ) ) . '</span> ';
			echo '<span class="ppd-chip ppd-chip--status">' . esc_html( $state ) . '</span>';
			echo '</span></span></li>';
		}
		echo '</ul>';
	}

	/* ===== Admin: every bid on the site, and an Auction box on the edit screen ===== */

	public function admin_page(): void {
		add_submenu_page(
			'edit.php?post_type=' . PPAuction_Post_Types::TYPE,
			__( 'Bids', 'premiumpress-auction' ),
			__( 'Bids', 'premiumpress-auction' ),
			'manage_options',
			'ppauction-bids',
			array( $this, 'render_admin_page' )
		);
	}

	public function render_admin_page(): void {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the theme's own bids table; every value is prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, lot_id, user_id, amount, is_buy_now, created_at FROM {$wpdb->prefix}ppt_at_bids WHERE id > %d ORDER BY id DESC LIMIT 300", 0 ) );
		PPAuction_Admin_UI::open( 'bids', __( 'Bids', 'premiumpress-auction' ), __( 'Every bid placed on the site, newest first.', 'premiumpress-auction' ) );
		echo '<section class="ppd-a-card">';
		if ( ! $rows ) {
			echo '<div class="ppd-a-empty ppd-a-empty--big"><strong>' . esc_html__( 'No bids yet', 'premiumpress-auction' ) . '</strong><span>' . esc_html__( 'When someone bids on an auction, the bid appears here.', 'premiumpress-auction' ) . '</span></div></section>';
			PPAuction_Admin_UI::close();
			return;
		}
		echo '<div class="ppd-a-tablewrap"><table class="ppd-a-table"><thead><tr><th>' . esc_html__( 'Bidder', 'premiumpress-auction' ) . '</th><th>' . esc_html__( 'Auction', 'premiumpress-auction' ) . '</th><th>' . esc_html__( 'Bid', 'premiumpress-auction' ) . '</th><th>' . esc_html__( 'Placed', 'premiumpress-auction' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$who  = get_userdata( (int) $row->user_id );
			$name = $who ? (string) $who->display_name : __( 'Deleted member', 'premiumpress-auction' );
			$when = (int) strtotime( (string) $row->created_at . ' UTC' );
			echo '<tr><td><div class="ppd-a-who"><span class="ppd-a-av">' . esc_html( PPAuction_Admin_UI::initials( $name ) ) . '</span><span><strong>' . esc_html( $name ) . '</strong>' . ( $who ? '<small>' . esc_html( $who->user_email ) . '</small>' : '' ) . '</span></div></td>';
			echo '<td><a class="ppd-a-itemname" href="' . esc_url( PPAuction_Admin_Editor::url( (int) $row->lot_id ) ) . '">' . esc_html( get_the_title( (int) $row->lot_id ) ) . '</a></td>';
			echo '<td class="ppd-a-nowrap">' . esc_html( self::money( (float) $row->amount ) ) . ( (int) $row->is_buy_now ? ' <small>' . esc_html__( 'Buy It Now', 'premiumpress-auction' ) . '</small>' : '' ) . '</td>';
			echo '<td class="ppd-a-nowrap">' . esc_html( wp_date( 'j M Y, H:i', $when ) ) . '</td></tr>';
		}
		echo '</tbody></table></div></section>';
		PPAuction_Admin_UI::close();
	}

	/** @param array $rows */
	public function admin_nav( $rows ): array {
		$rows = (array) $rows;
		if ( ! current_user_can( 'manage_options' ) ) {
			return $rows;
		}
		$out = array();
		foreach ( $rows as $key => $row ) {
			$out[ $key ] = $row;
			if ( 'listings' === $key ) {
				$out['bids'] = array( __( 'Bids', 'premiumpress-auction' ), PPAuction_Admin_UI::url( 'ppauction-bids' ), 'gavel', 0 );
			}
		}
		return $out;
	}

	/** @param array $pages */
	public function admin_pages( $pages ): array {
		$pages   = (array) $pages;
		$pages[] = 'ppauction-bids';
		return $pages;
	}

	public function status_box(): void {
		add_meta_box( 'ppauction-lot', __( 'Auction', 'premiumpress-auction' ), array( $this, 'render_status_box' ), PPAuction_Post_Types::TYPE, 'side' );
	}

	/** @param WP_Post $post */
	public function render_status_box( $post ): void {
		$id = (int) $post->ID;
		if ( null === self::start( $id ) ) {
			echo '<p>' . esc_html__( 'Add a starting price under Details to make this an auction.', 'premiumpress-auction' ) . '</p>';
			return;
		}
		$labels = array(
			'open'            => __( 'Open for bids', 'premiumpress-auction' ),
			'sold'            => __( 'Sold', 'premiumpress-auction' ),
			'reserve_not_met' => __( 'Ended, reserve not met', 'premiumpress-auction' ),
			'closed'          => __( 'Ended, no bids', 'premiumpress-auction' ),
		);
		$status = self::status( $id );
		echo '<p><strong>' . esc_html( $labels[ $status ] ?? $status ) . '</strong></p><ul>';
		/* translators: %s: amount */
		echo '<li>' . esc_html( sprintf( __( 'Current: %s', 'premiumpress-auction' ), self::money( (float) self::current( $id ) ) ) ) . '</li>';
		/* translators: %s: number of bids */
		echo '<li>' . esc_html( sprintf( __( 'Bids: %s', 'premiumpress-auction' ), number_format_i18n( self::bids( $id ) ) ) ) . '</li>';
		if ( '' !== (string) get_post_meta( $id, self::PAUSED_META, true ) ) {
			/* translators: %s: time left, e.g. "2 days 4 hours" */
			echo '<li>' . esc_html( sprintf( __( 'The clock is stopped with %s left. It carries on when this is published again.', 'premiumpress-auction' ), self::time_left( $id ) ) ) . '</li>';
		} elseif ( self::ends( $id ) > 0 ) {
			/* translators: %s: date and time */
			echo '<li>' . esc_html( sprintf( __( 'Ends: %s', 'premiumpress-auction' ), self::end_text( $id ) ) ) . '</li>';
		} elseif ( 'publish' !== $post->post_status ) {
			echo '<li>' . esc_html__( 'The clock starts when it is published.', 'premiumpress-auction' ) . '</li>';
		}
		$winner = get_userdata( self::winner( $id ) );
		if ( 'sold' === $status && $winner ) {
			/* translators: 1: name, 2: email */
			echo '<li>' . esc_html( sprintf( __( 'Winner: %1$s (%2$s)', 'premiumpress-auction' ), $winner->display_name, $winner->user_email ) ) . '</li>';
		}
		echo '</ul>';
		if ( self::bids( $id ) > 0 ) {
			echo '<p class="description">' . esc_html__( 'Someone has bid, so the prices and the auction length can no longer be changed.', 'premiumpress-auction' ) . '</p>';
		}
	}

	/* ===== Clean-up ===== */

	/**
	 * A deleted auction takes its bids with it.
	 *
	 * @param int          $post_id
	 * @param WP_Post|null $post
	 */
	public function on_delete( $post_id, $post = null ): void {
		global $wpdb;
		$post = $post instanceof WP_Post ? $post : get_post( (int) $post_id );
		if ( ! $post || PPAuction_Post_Types::TYPE !== $post->post_type ) {
			return;
		}
		wp_clear_scheduled_hook( self::CLOSE, array( (int) $post->ID ) );
		delete_post_meta( (int) $post->ID, self::LOCKED ); // Nothing is fixed any more, so every detail can go.
		if ( get_option( self::DB_OPT ) === self::DB_VER ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the theme's own bids table.
			$wpdb->delete( self::table(), array( 'lot_id' => (int) $post->ID ), array( '%d' ) );
		}
	}
}
