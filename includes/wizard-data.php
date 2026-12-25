<?php
/**
 * Setup wizard data: the theme's niches (label, one line, categories it adds)
 * and the niches the sample content suits. Pictures: assets/niches/<key>.webp.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

return array(
	'niches'      => array(
		'generalauction' => array(
			'label' => __( 'General auctions', 'premiumpress-auction' ),
			'text'  => __( 'Furniture, tools, sporting and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Furniture', 'premiumpress-auction' ), __( 'Tools', 'premiumpress-auction' ), __( 'Sporting', 'premiumpress-auction' ), __( 'Jewelry & watches', 'premiumpress-auction' ), __( 'Homeware', 'premiumpress-auction' ), __( 'Electronics', 'premiumpress-auction' ), __( 'Textiles', 'premiumpress-auction' ), __( 'Garden', 'premiumpress-auction' ), __( 'Collectibles', 'premiumpress-auction' ), __( 'Silver', 'premiumpress-auction' ) ),
		),
		'boatswatercraft' => array(
			'label' => __( 'Boats and watercraft', 'premiumpress-auction' ),
			'text'  => __( 'Motorboats, personal watercraft, sailing and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Motorboats', 'premiumpress-auction' ), __( 'Personal watercraft', 'premiumpress-auction' ), __( 'Sailing', 'premiumpress-auction' ), __( 'Inland craft', 'premiumpress-auction' ), __( 'Commercial', 'premiumpress-auction' ), __( 'Classic boats', 'premiumpress-auction' ), __( 'Engines & parts', 'premiumpress-auction' ) ),
		),
		'booksmanuscripts' => array(
			'label' => __( 'Books and manuscripts', 'premiumpress-auction' ),
			'text'  => __( 'Manuscripts, maps & atlases, first editions and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Manuscripts', 'premiumpress-auction' ), __( 'Maps & atlases', 'premiumpress-auction' ), __( 'First editions', 'premiumpress-auction' ), __( 'Ephemera', 'premiumpress-auction' ), __( 'Prints', 'premiumpress-auction' ), __( 'Collectibles', 'premiumpress-auction' ) ),
		),
		'charityauctions' => array(
			'label' => __( 'Charity and fundraiser auctions', 'premiumpress-auction' ),
			'text'  => __( 'Sporting, collectibles, lifestyle and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Sporting', 'premiumpress-auction' ), __( 'Collectibles', 'premiumpress-auction' ), __( 'Lifestyle', 'premiumpress-auction' ), __( 'Homeware', 'premiumpress-auction' ), __( 'Experiences', 'premiumpress-auction' ), __( 'Fashion', 'premiumpress-auction' ), __( 'Jewelry & watches', 'premiumpress-auction' ), __( 'Wine & spirits', 'premiumpress-auction' ) ),
		),
		'classiccars' => array(
			'label' => __( 'Classic and collector cars', 'premiumpress-auction' ),
			'text'  => __( 'Automobilia, classic cars, motorcycles and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Automobilia', 'premiumpress-auction' ), __( 'Classic cars', 'premiumpress-auction' ), __( 'Motorcycles', 'premiumpress-auction' ), __( 'Parts & projects', 'premiumpress-auction' ), __( 'Projects', 'premiumpress-auction' ) ),
		),
		'classiccollectibles' => array(
			'label' => __( 'Cards, comics and music', 'premiumpress-auction' ),
			'text'  => __( 'Graded cards, trading card games, comics and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Graded cards', 'premiumpress-auction' ), __( 'Trading card games', 'premiumpress-auction' ), __( 'Comics', 'premiumpress-auction' ), __( 'Graded slabs', 'premiumpress-auction' ), __( 'Vinyl records', 'premiumpress-auction' ), __( 'Music media', 'premiumpress-auction' ), __( 'Print collectibles', 'premiumpress-auction' ), __( 'Gaming', 'premiumpress-auction' ), __( 'Toys', 'premiumpress-auction' ), __( 'Posters', 'premiumpress-auction' ) ),
		),
		'electronicstech' => array(
			'label' => __( 'Electronics and tech', 'premiumpress-auction' ),
			'text'  => __( 'Audio, cameras, drones and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Audio', 'premiumpress-auction' ), __( 'Cameras', 'premiumpress-auction' ), __( 'Drones', 'premiumpress-auction' ), __( 'Computing', 'premiumpress-auction' ), __( 'Mobile', 'premiumpress-auction' ), __( 'Salvage & untested', 'premiumpress-auction' ), __( 'Gaming', 'premiumpress-auction' ), __( 'Smart home', 'premiumpress-auction' ), __( 'Studio gear', 'premiumpress-auction' ) ),
		),
		'farmindustrial' => array(
			'label' => __( 'Farm and industrial equipment', 'premiumpress-auction' ),
			'text'  => __( 'Heavy machinery, farm tractors, cranes & lifts and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Heavy machinery', 'premiumpress-auction' ), __( 'Farm tractors', 'premiumpress-auction' ), __( 'Cranes & lifts', 'premiumpress-auction' ), __( 'Trailers', 'premiumpress-auction' ) ),
		),
		'fineartauctions' => array(
			'label' => __( 'Fine art', 'premiumpress-auction' ),
			'text'  => __( 'Paintings, prints & editions, sculpture and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Paintings', 'premiumpress-auction' ), __( 'Prints & editions', 'premiumpress-auction' ), __( 'Sculpture', 'premiumpress-auction' ), __( 'Drawings', 'premiumpress-auction' ), __( 'Ceramics', 'premiumpress-auction' ), __( 'Photography', 'premiumpress-auction' ) ),
		),
		'livestockbloodstock' => array(
			'label' => __( 'Livestock and bloodstock', 'premiumpress-auction' ),
			'text'  => __( 'Cattle, sheep, horses & bloodstock and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Cattle', 'premiumpress-auction' ), __( 'Sheep', 'premiumpress-auction' ), __( 'Horses & bloodstock', 'premiumpress-auction' ), __( 'Pigs', 'premiumpress-auction' ), __( 'Working dogs', 'premiumpress-auction' ), __( 'Poultry', 'premiumpress-auction' ) ),
		),
		'musicalinstruments' => array(
			'label' => __( 'Musical instruments', 'premiumpress-auction' ),
			'text'  => __( 'Strings, keys, studio gear and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Strings', 'premiumpress-auction' ), __( 'Keys', 'premiumpress-auction' ), __( 'Studio gear', 'premiumpress-auction' ), __( 'DJ equipment', 'premiumpress-auction' ), __( 'Amps', 'premiumpress-auction' ), __( 'Brass', 'premiumpress-auction' ), __( 'Guitars', 'premiumpress-auction' ), __( 'Woodwind', 'premiumpress-auction' ), __( 'Percussion', 'premiumpress-auction' ), __( 'Folk', 'premiumpress-auction' ) ),
		),
		'realestateauctions' => array(
			'label' => __( 'Real estate', 'premiumpress-auction' ),
			'text'  => __( 'Residential, commercial, land & plots and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Residential', 'premiumpress-auction' ), __( 'Commercial', 'premiumpress-auction' ), __( 'Land & plots', 'premiumpress-auction' ), __( 'Investment', 'premiumpress-auction' ) ),
		),
		'sportsmemorabilia' => array(
			'label' => __( 'Sports memorabilia', 'premiumpress-auction' ),
			'text'  => __( 'Signed memorabilia, trading cards, game-worn kit and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Signed memorabilia', 'premiumpress-auction' ), __( 'Trading cards', 'premiumpress-auction' ), __( 'Game-worn kit', 'premiumpress-auction' ), __( 'Footwear', 'premiumpress-auction' ), __( 'Collectibles', 'premiumpress-auction' ) ),
		),
		'vintageantiques' => array(
			'label' => __( 'Vintage and antiques', 'premiumpress-auction' ),
			'text'  => __( 'Collectibles, textiles, paper & ephemera and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Collectibles', 'premiumpress-auction' ), __( 'Textiles', 'premiumpress-auction' ), __( 'Paper & ephemera', 'premiumpress-auction' ), __( 'Furniture', 'premiumpress-auction' ), __( 'Ceramics', 'premiumpress-auction' ), __( 'Lighting', 'premiumpress-auction' ), __( 'Kitchenalia', 'premiumpress-auction' ), __( 'Silver', 'premiumpress-auction' ), __( 'Glass', 'premiumpress-auction' ) ),
		),
		'watchesjewelry' => array(
			'label' => __( 'Watches and jewelry', 'premiumpress-auction' ),
			'text'  => __( 'Vintage watches, sport watches, dress watches and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Vintage watches', 'premiumpress-auction' ), __( 'Sport watches', 'premiumpress-auction' ), __( 'Dress watches', 'premiumpress-auction' ), __( 'Pocket watches', 'premiumpress-auction' ), __( 'Fine jewelry', 'premiumpress-auction' ), __( 'Estate jewelry', 'premiumpress-auction' ), __( 'Loose gemstones', 'premiumpress-auction' ) ),
		),
		'winespirits' => array(
			'label' => __( 'Wine and spirits', 'premiumpress-auction' ),
			'text'  => __( 'Bordeaux, burgundy, champagne and more.', 'premiumpress-auction' ),
			'cats'  => array( __( 'Bordeaux', 'premiumpress-auction' ), __( 'Burgundy', 'premiumpress-auction' ), __( 'Champagne', 'premiumpress-auction' ), __( 'Spirits', 'premiumpress-auction' ), __( 'Whisky', 'premiumpress-auction' ), __( 'Fine wine', 'premiumpress-auction' ), __( 'Fortified', 'premiumpress-auction' ), __( 'Dessert wine', 'premiumpress-auction' ) ),
		),
	),
	'samples_fit' => array( 'generalauction' ),
);
