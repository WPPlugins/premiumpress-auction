<?php
/**
 * Uninstall: remove the plugin's own options only.
 *
 * Listings, terms, reviews and favourites are deliberately kept — they are the
 * site owner's content, and a PremiumPress theme reads the same data.
 *
 * @package PremiumPress
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ppauction_settings' );
delete_option( 'ppauction_rewrite_version' );
delete_option( 'ppauction_pages' );
delete_option( 'ppauction_setup_done' );
delete_option( 'ppauction_switch_failed' );
delete_option( 'ppauction_switch_now' );
delete_option( 'ppauction_import_failed_photos' );
delete_option( 'ppauction_design' );
delete_option( 'ppauction_brand' );
delete_option( 'ppauction_niche' );
delete_option( 'ppauction_niche_terms' );
delete_option( 'ppauction_home_place' );
delete_option( 'ppauction_home_answered' );
delete_option( 'ppauction_fields_handed' );
delete_metadata( 'user', 0, 'ppauction_setup_box_closed', '', true );
// Custom field definitions (ppauction_fields) are kept: they describe the owner's listing details.
wp_clear_scheduled_hook( 'ppauction_daily' );
