<?php
/**
 * Plugin Name:       PremiumPress Auction – Online Auctions & Bidding
 * Plugin URI:        https://www.premiumpress.com/plugin/premiumpress-auction/
 * Description:       Run online auctions on any WordPress site: timed auctions with bidding, reserve and Buy It Now prices, a late-bid extension, search, a map and front-end listing.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            PremiumPress
 * Author URI:        https://www.premiumpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       premiumpress-auction
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

define( 'PPAUCTION_VERSION', '1.0.0' );
define( 'PPAUCTION_NAME', 'PremiumPress Auction' );
define( 'PPAUCTION_PROFILE', 'auction' );
define( 'PPAUCTION_UTM', 'auction-plugin' );
define( 'PPAUCTION_MODULES', array( 'PPAuction_Auctions' ) );
define( 'PPAUCTION_FILE', __FILE__ );
define( 'PPAUCTION_DIR', plugin_dir_path( __FILE__ ) );
define( 'PPAUCTION_URL', plugin_dir_url( __FILE__ ) );

require_once PPAUCTION_DIR . 'includes/class-ppauction-compat.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-profiles.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-post-types.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-meta.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-settings.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-fields.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-admin-ui.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-admin-editor.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-admin-reviews.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-admin-listings.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-listing.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-frontend.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-design.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-listings-grid.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-geo.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-map.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-search.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-pages.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-antispam.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-emails.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-lifecycle.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-submit.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-engage.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-sample.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-wizard.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-porting.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-switch.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-auctions.php';
require_once PPAUCTION_DIR . 'includes/class-ppauction-plugin.php';

register_activation_hook( __FILE__, array( 'PPAuction_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PPAuction_Plugin', 'deactivate' ) );

PPAuction_Plugin::instance();
