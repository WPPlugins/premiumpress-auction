<?php
/**
 * Bootstrap. Decides once the theme has loaded whether to run or stand aside.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PPAuction_Plugin {

	/** Bump to force a one-time rewrite flush after the rules change. */
	const FLUSH_VERSION = '1';
	const FLUSH_OPT     = 'ppauction_rewrite_version';

	/** @var PPAuction_Plugin|null */
	private static $instance = null;

	/** @var bool True once this plugin has taken charge of the site's listings. */
	private static $running = false;

	public static function running(): bool {
		return self::$running;
	}

	public static function instance(): PPAuction_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'after_setup_theme', array( $this, 'boot' ), 1 );
	}

	public function boot(): void {
		if ( PPAuction_Compat::theme_active() ) {
			PPAuction_Compat::register_paused_notice();
			// The theme now runs the site: give it this site's custom field list, once.
			add_action( 'admin_init', array( 'PPAuction_Fields', 'hand_to_theme' ) );
			return;
		}
		// Only one PremiumPress listings plugin can run at a time: they share the same
		// listings, so the first one loaded stays in charge and the others stand aside.
		if ( PPAuction_Compat::sibling_active() ) {
			PPAuction_Compat::register_sibling_notice();
			return;
		}
		self::$running = true;

		( new PPAuction_Post_Types() )->register();
		( new PPAuction_Meta() )->register();
		( new PPAuction_Settings() )->register();
		if ( is_admin() ) {
			( new PPAuction_Admin_UI() )->register();
			( new PPAuction_Admin_Listings() )->register();
			( new PPAuction_Fields() )->register();
			( new PPAuction_Admin_Editor() )->register();
			( new PPAuction_Admin_Reviews() )->register();
		}
		( new PPAuction_Frontend() )->register();
		( new PPAuction_Design() )->register();
		( new PPAuction_Listings_Grid() )->register();
		( new PPAuction_Geo() )->register();
		( new PPAuction_Map() )->register();
		( new PPAuction_Search() )->register();
		( new PPAuction_Emails() )->register();
		( new PPAuction_Lifecycle() )->register();
		( new PPAuction_Submit() )->register();
		( new PPAuction_Engage() )->register();
		( new PPAuction_Wizard() )->register();
		( new PPAuction_Porting() )->register();
		( new PPAuction_Switch() )->register();
		// This plugin's own features (e.g. ad types, job applications).
		foreach ( self::modules() as $module ) {
			( new $module() )->register();
		}

		add_action( 'init', array( $this, 'maybe_flush' ), 999 );
		// Sites that had the plugin before profiles existed record theirs too.
		add_action( 'admin_init', array( 'PPAuction_Profiles', 'remember_single' ) );
		// Coming back from a PremiumPress theme: our rules need rebuilding.
		add_action( 'after_switch_theme', array( __CLASS__, 'request_flush' ) );
	}

	/** @return array<int, string> This plugin's own feature classes, set in the main plugin file. */
	public static function modules(): array {
		return array_values( array_filter( (array) PPAUCTION_MODULES, 'class_exists' ) );
	}

	public function maybe_flush(): void {
		if ( get_option( self::FLUSH_OPT ) === self::FLUSH_VERSION ) {
			return;
		}
		flush_rewrite_rules( false );
		update_option( self::FLUSH_OPT, self::FLUSH_VERSION );
	}

	public static function request_flush(): void {
		delete_option( self::FLUSH_OPT );
	}

	public static function activate(): void {
		self::request_flush();
		// Only when this plugin will be in charge: no PremiumPress theme and no other
		// PremiumPress listings plugin already running.
		if ( ! PPAuction_Compat::theme_active() && ! PPAuction_Compat::sibling_active() ) {
			foreach ( self::modules() as $module ) {
				if ( method_exists( $module, 'activate' ) ) {
					$module::activate();
				}
			}
			PPAuction_Profiles::remember_single();
			PPAuction_Pages::ensure();
			PPAuction_Lifecycle::schedule();
			set_transient( PPAuction_Settings::REDIRECT_T, 1, MINUTE_IN_SECONDS );
		}
	}

	public static function deactivate(): void {
		// Listings stay in the database (a PremiumPress theme can use them); only our
		// URLs go, so drop the rules that pointed at them.
		delete_option( self::FLUSH_OPT );
		flush_rewrite_rules( false );
		PPAuction_Lifecycle::unschedule();
		foreach ( self::modules() as $module ) {
			if ( method_exists( $module, 'deactivate' ) ) {
				$module::deactivate();
			}
		}
	}
}
