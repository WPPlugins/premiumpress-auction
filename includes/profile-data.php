<?php
/**
 * This plugin's site types: labels, fields, filters and sorts.
 * Read by PPAuction_Profiles::all().
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

return array(
	'auction' => array(
		'label'       => __( 'Auctions', 'premiumpress-auction' ),
		'description' => __( 'Items sold to the highest bidder, with a starting price, an end time and optional reserve and Buy It Now prices.', 'premiumpress-auction' ),
		'singular'    => __( 'Auction', 'premiumpress-auction' ),
		'plural'      => __( 'Auctions', 'premiumpress-auction' ),
		'menu'        => __( 'Auctions', 'premiumpress-auction' ),
		'add_title'   => __( 'Start an auction', 'premiumpress-auction' ),
		'noun'        => __( 'auction site', 'premiumpress-auction' ),
		'a_singular'  => __( 'an auction', 'premiumpress-auction' ),
		'sample_note' => __( 'Examples with photos, starting prices and end times, so you can see how your auction site looks before you have real auctions.', 'premiumpress-auction' ),
		/* translators: %d: number of sample items */
		'sample_wizard' => _n_noop( 'See how everything looks with %d example auction, complete with photo, starting price and end time.', 'See how everything looks with %d example auctions, complete with photos, starting prices and end times.', 'premiumpress-auction' ),
		'theme_name'  => __( 'Auction theme', 'premiumpress-auction' ),
		'theme_url'   => 'https://www.premiumpress.com/wordpress-auction-theme/',
		'sections'    => array( 'contact', 'location' ),
		'schema'      => '',
		'reviews'     => false,
		'filters'     => array(
			array(
				'field' => 'price',
				'type'  => 'range',
			),
		),
		'upgrade_lead' => __( 'A more powerful, business-ready version of your auction site with modern designs, payments, automatic bidding and advanced seller tools.', 'premiumpress-auction' ),
		/* translators: %s: theme name */
		'upgrade_cta'  => __( 'Upgrade to the %s and start building a more powerful auction site today.', 'premiumpress-auction' ),
		'upgrade_rows' => array(
			array( 'tag', __( 'Auctions & bidding', 'premiumpress-auction' ), __( 'Run timed auctions with reserve and Buy It Now prices, and a 5-minute late-bid extension.', 'premiumpress-auction' ), true ),
			array( 'map', __( 'Search & maps', 'premiumpress-auction' ), __( 'Search by keyword, category, price, location and distance with maps.', 'premiumpress-auction' ), true ),
			array( 'monitor', __( 'Ready-made designs', 'premiumpress-auction' ), __( 'Launch faster with professional auction homepage designs.', 'premiumpress-auction' ), false ),
			array( 'layers', __( 'Checkout & payments', 'premiumpress-auction' ), __( 'Winners pay on your site, with shipping, invoices and seller payouts.', 'premiumpress-auction' ), false ),
			array( 'refresh', __( 'Automatic bidding', 'premiumpress-auction' ), __( 'Bidders set a maximum and the site bids for them, with outbid emails.', 'premiumpress-auction' ), false ),
			array( 'users', __( 'Seller tools', 'premiumpress-auction' ), __( 'Seller profiles, fixed-price listings, offers, relisting and feedback.', 'premiumpress-auction' ), false ),
			array( 'clock', __( 'Live and penny auctions', 'premiumpress-auction' ), __( 'Run fast live auctions or bid-credit penny auctions as well as timed ones.', 'premiumpress-auction' ), false ),
			array( 'sparkle', __( 'AI site generator', 'premiumpress-auction' ), __( 'Get a head start with an AI-powered site setup for your auction site.', 'premiumpress-auction' ), false ),
		),
		'sorts'       => array(
			'ending'     => array(
				'label' => __( 'Ending soonest', 'premiumpress-auction' ),
				'meta'  => PPAuction_Auctions::SORT_META,
				'order' => 'ASC',
			),
			'price_asc'  => array(
				'label' => __( 'Price: low to high', 'premiumpress-auction' ),
				'meta'  => 'price',
				'order' => 'ASC',
			),
			'price_desc' => array(
				'label' => __( 'Price: high to low', 'premiumpress-auction' ),
				'meta'  => 'price',
				'order' => 'DESC',
			),
			'bids'       => array(
				'label' => __( 'Most bids', 'premiumpress-auction' ),
				'meta'  => PPAuction_Auctions::COUNT_META,
				'order' => 'DESC',
			),
		),
		'fields'      => array(
			PPAuction_Auctions::START_META     => array(
				'label'    => __( 'Starting price', 'premiumpress-auction' ),
				'type'     => 'number',
				'money'    => true,
				'card'     => true,
				'detail'   => false,
				'required' => true,
				'help'     => __( 'The first bid must be at least this much.', 'premiumpress-auction' ),
			),
			PPAuction_Auctions::RESERVE_META   => array(
				'label'   => __( 'Reserve price (optional)', 'premiumpress-auction' ),
				'type'    => 'number',
				'money'   => true,
				'private' => true,
				'help'    => __( 'Hidden from bidders. The item only sells if bidding reaches it.', 'premiumpress-auction' ),
			),
			PPAuction_Auctions::BUY_NOW_META   => array(
				'label'  => __( 'Buy It Now price (optional)', 'premiumpress-auction' ),
				'type'   => 'number',
				'money'  => true,
				'detail' => false,
				'help'   => __( 'Anyone can buy at this price until the first bid. It must be at least the starting and reserve prices.', 'premiumpress-auction' ),
			),
			PPAuction_Auctions::INCREMENT_META => array(
				'label'  => __( 'Bid increment (optional)', 'premiumpress-auction' ),
				'type'   => 'number',
				'money'  => true,
				'detail' => false,
				'help'   => __( 'The smallest step between bids. Leave empty for steps that grow with the price.', 'premiumpress-auction' ),
			),
			PPAuction_Auctions::LENGTH_META    => array(
				'label'    => __( 'Auction length', 'premiumpress-auction' ),
				'type'     => 'select',
				'options'  => PPAuction_Auctions::lengths(),
				'detail'   => false,
				'required' => true,
				'help'     => __( 'The clock starts when the auction goes live. Once someone bids, the prices and length can\'t be changed.', 'premiumpress-auction' ),
			),
		),
	),
);
