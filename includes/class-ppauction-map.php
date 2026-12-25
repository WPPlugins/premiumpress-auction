<?php
/**
 * Maps: the bundled Leaflet library, the front-end map script and the admin pin
 * picker. Maps are off until the site owner ticks Settings > Maps. Tiles come
 * from OpenStreetMap (filter
 * `ppauction_map_tiles` to use another provider); nothing else is loaded
 * from outside the site.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PPAuction_Map {

	public function register(): void {
		add_action( 'init', array( $this, 'register_assets' ), 5 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
	}

	/** Maps load tiles from an outside server, so they stay off until the site owner turns them on. */
	public static function enabled(): bool {
		return PPAuction_Settings::get()['maps'];
	}

	/** @return array{url:string, attribution:string, maxZoom:int} */
	public static function tiles(): array {
		return (array) apply_filters(
			'ppauction_map_tiles',
			array(
				'url'         => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
				'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
				'maxZoom'     => 19,
			)
		);
	}

	public function register_assets(): void {
		$v = PPAUCTION_URL . 'assets/vendor/leaflet/';
		wp_register_style( 'ppauction-leaflet', $v . 'leaflet.css', array(), '1.9.4' );
		wp_register_script( 'ppauction-leaflet', $v . 'leaflet.js', array(), '1.9.4', true );
		wp_register_script( 'ppauction-map', PPAUCTION_URL . 'assets/js/map.js', array(), PPAUCTION_VERSION, true );
		wp_localize_script(
			'ppauction-map',
			'ppauctionMap',
			array(
				'tiles'  => self::enabled() ? self::tiles() : array(),
				'icons'  => $v . 'images/',
				'labels' => array(
					'locating'  => __( 'Finding you…', 'premiumpress-auction' ),
					'located'   => __( 'Using your location', 'premiumpress-auction' ),
					'locateErr' => __( 'Your location isn\'t available. Check your browser\'s permission, or type a place instead.', 'premiumpress-auction' ),
				),
			)
		);
	}

	/** Load the script behind "Use my location" and the sort menu. */
	public static function enqueue(): void {
		wp_enqueue_script( 'ppauction-map' );
	}

	/** Load Leaflet as well, on a page that really shows a map. It has to come before map.js. */
	private static function enqueue_map(): void {
		$script = wp_scripts()->query( 'ppauction-map', 'registered' );
		if ( $script && ! in_array( 'ppauction-leaflet', $script->deps, true ) ) {
			$script->deps[] = 'ppauction-leaflet';
		}
		wp_enqueue_style( 'ppauction-leaflet' );
		self::enqueue();
	}

	/**
	 * Map container markup. Points: [ { lat, lng, title, url, meta } ].
	 *
	 * @param array<int, array<string, mixed>> $points
	 */
	public static function markup( array $points, string $class = '', string $label = '' ): string {
		if ( ! $points || ! self::enabled() ) {
			return '';
		}
		self::enqueue_map();
		return sprintf(
			'<div class="ppd-map %1$s" data-points="%2$s" role="region" aria-label="%3$s"></div>',
			esc_attr( $class ),
			esc_attr( (string) wp_json_encode( $points ) ),
			esc_attr( '' !== $label ? $label : __( 'Map', 'premiumpress-auction' ) )
		);
	}

	/**
	 * Map point for one listing, or null when it has no coordinates.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function point( int $post_id ): ?array {
		$c = PPAuction_Listing::coords( $post_id );
		if ( ! $c || post_password_required( $post_id ) ) {
			return null;
		}
		return array(
			'lat'   => $c['lat'],
			'lng'   => $c['lng'],
			'title' => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
			'url'   => get_permalink( $post_id ),
			'meta'  => PPAuction_Listing::place( $post_id ),
		);
	}

	/** Pin picker in the Location box. */
	public function admin_assets(): void {
		$screen = get_current_screen();
		$ours = class_exists( 'PPAuction_Admin_Editor' ) && PPAuction_Admin_Editor::is_editor();
		if ( ( ! $ours && ( ! $screen || 'post' !== $screen->base || PPAuction_Post_Types::TYPE !== $screen->post_type ) ) || ! PPAuction_Profiles::has_section( 'location' ) || ! self::enabled() ) {
			return;
		}
		wp_enqueue_style( 'ppauction-leaflet' );
		wp_enqueue_script( 'ppauction-admin-map', PPAUCTION_URL . 'assets/js/admin-map.js', array( 'ppauction-leaflet' ), PPAUCTION_VERSION, true );
		wp_localize_script(
			'ppauction-admin-map',
			'ppauctionAdminMap',
			array(
				'tiles'   => self::tiles(),
				'icons'   => PPAUCTION_URL . 'assets/vendor/leaflet/images/',
				'lookup'  => PPAuction_Geo::lookup_enabled(),
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'action'  => PPAuction_Geo::AJAX_ACTION,
				'nonce'   => wp_create_nonce( PPAuction_Geo::AJAX_ACTION ),
				'labels'  => array(
					'finding' => __( 'Looking up…', 'premiumpress-auction' ),
					'noAddr'  => __( 'Enter an address first.', 'premiumpress-auction' ),
					'failed'  => __( 'Lookup failed. Drag the pin instead.', 'premiumpress-auction' ),
					'find'    => __( 'Find on map from the address', 'premiumpress-auction' ),
					'help'    => __( 'Click the map or drag the pin to set the exact spot.', 'premiumpress-auction' ),
				),
			)
		);
	}
}
