<?php
/**
 * This plugin's sample content, added by the setup wizard or Settings.
 * Read by PPAuction_Sample::items(). Each sample auction ends `ends_in_hours` after it is added.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

return array(
	array(
		'title'         => __( 'Mid-century teak coffee table', 'premiumpress-auction' ),
		'image'         => 'teak-table',
		'content'       => __( 'A tapered-leg teak coffee table with its warm original finish and only light wear. Collection from Islington, or the seller can arrange a courier.', 'premiumpress-auction' ),
		'category'      => __( 'Furniture', 'premiumpress-auction' ),
		'ends_in_hours' => 96,
		'meta'          => array(
			'address'                           => '22 Upper Street',
			'city'                              => 'London',
			'postcode'                          => 'N1 0PQ',
			'lat'                               => '51.53800',
			'lng'                               => '-0.10300',
			PPAuction_Auctions::START_META   => '120',
			PPAuction_Auctions::LENGTH_META  => '604800',
			PPAuction_Auctions::RESERVE_META => '250',
		),
	),
	array(
		'title'         => __( 'Vintage steel racing bicycle', 'premiumpress-auction' ),
		'image'         => 'racing-bike',
		'content'       => __( 'A steel-framed road bike with period components, recently serviced with new cables and bar tape. A 56 cm frame, ready to ride.', 'premiumpress-auction' ),
		'category'      => __( 'Sporting', 'premiumpress-auction' ),
		'ends_in_hours' => 30,
		'meta'          => array(
			'address'                           => '5 Lavender Hill',
			'city'                              => 'London',
			'postcode'                          => 'SW11 5QL',
			'lat'                               => '51.46400',
			'lng'                               => '-0.16300',
			PPAuction_Auctions::START_META   => '150',
			PPAuction_Auctions::LENGTH_META  => '604800',
			PPAuction_Auctions::BUY_NOW_META => '480',
		),
	),
	array(
		'title'         => __( 'Gold signet ring, hallmarked', 'premiumpress-auction' ),
		'image'         => 'signet-ring',
		'content'       => __( 'A heavy 9ct gold signet ring with a clear hallmark and a plain, uncut face, ready to engrave. UK size R.', 'premiumpress-auction' ),
		'category'      => __( 'Jewelry & watches', 'premiumpress-auction' ),
		'ends_in_hours' => 52,
		'meta'          => array(
			'address'                             => '14 Hatton Garden',
			'city'                                => 'London',
			'postcode'                            => 'EC1N 8AT',
			'lat'                                 => '51.52000',
			'lng'                                 => '-0.10800',
			PPAuction_Auctions::START_META     => '180',
			PPAuction_Auctions::LENGTH_META    => '604800',
			PPAuction_Auctions::RESERVE_META   => '300',
			PPAuction_Auctions::INCREMENT_META => '10',
		),
	),
	array(
		'title'         => __( 'Digital camera and lens bundle', 'premiumpress-auction' ),
		'image'         => 'camera-bundle',
		'content'       => __( 'A digital camera body with two lenses, a shoulder bag and two spare batteries. Fully working, with a low shutter count.', 'premiumpress-auction' ),
		'category'      => __( 'Electronics', 'premiumpress-auction' ),
		'ends_in_hours' => 120,
		'meta'          => array(
			'address'                           => '88 Tottenham Court Road',
			'city'                              => 'London',
			'postcode'                          => 'W1T 4TE',
			'lat'                               => '51.52200',
			'lng'                               => '-0.13400',
			PPAuction_Auctions::START_META   => '250',
			PPAuction_Auctions::LENGTH_META  => '604800',
			PPAuction_Auctions::BUY_NOW_META => '520',
		),
	),
	array(
		'title'         => __( 'Leather club armchair', 'premiumpress-auction' ),
		'image'         => 'club-armchair',
		'content'       => __( 'A tan leather club chair with a lovely patina and a sound frame. The cushion has been re-sprung.', 'premiumpress-auction' ),
		'category'      => __( 'Furniture', 'premiumpress-auction' ),
		'ends_in_hours' => 8,
		'meta'          => array(
			'address'                           => '3 Church Street',
			'city'                              => 'London',
			'postcode'                          => 'NW8 8EE',
			'lat'                               => '51.52500',
			'lng'                               => '-0.16900',
			PPAuction_Auctions::START_META   => '300',
			PPAuction_Auctions::LENGTH_META  => '604800',
			PPAuction_Auctions::RESERVE_META => '450',
		),
	),
	array(
		'title'         => __( 'Record collection, rock and soul', 'premiumpress-auction' ),
		'image'         => 'record-collection',
		'content'       => __( 'Around eighty LPs in playable condition, sleeves mostly clean. A good mix of 1960s and 1970s rock and soul.', 'premiumpress-auction' ),
		'category'      => __( 'Vinyl records', 'premiumpress-auction' ),
		'ends_in_hours' => 70,
		'meta'          => array(
			'address'                             => '120 Brick Lane',
			'city'                                => 'London',
			'postcode'                            => 'E1 6RL',
			'lat'                                 => '51.52100',
			'lng'                                 => '-0.07200',
			PPAuction_Auctions::START_META     => '80',
			PPAuction_Auctions::LENGTH_META    => '604800',
			PPAuction_Auctions::INCREMENT_META => '5',
		),
	),
);
