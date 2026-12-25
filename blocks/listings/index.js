/**
 * Directory Listings block — editor side. The front end is rendered in PHP
 * (PPAuction_Listings_Grid::render_block); the editor previews it with ServerSideRender.
 * Plain ES5 + wp.element so the plugin ships without a build step.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var useSelect = wp.data.useSelect;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var RangeControl = wp.components.RangeControl;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;

	/** Terms of one taxonomy as SelectControl options, "Any" first. */
	function useTermOptions( taxonomy ) {
		var terms = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'taxonomy', taxonomy, { per_page: 100, hide_empty: false } );
		}, [ taxonomy ] );
		var options = [ { label: __( 'Any', 'premiumpress-auction' ), value: '' } ];
		( terms || [] ).forEach( function ( t ) {
			options.push( { label: t.name, value: t.slug } );
		} );
		return options;
	}

	wp.blocks.registerBlockType( 'ppauction/listings', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var categories = useTermOptions( 'listing_category' );
			var locations = useTermOptions( 'listing_location' );

			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Listings', 'premiumpress-auction' ) },
						el( SelectControl, {
							label: __( 'Category', 'premiumpress-auction' ),
							value: a.category,
							options: categories,
							onChange: function ( v ) { set( { category: v } ); }
						} ),
						el( SelectControl, {
							label: __( 'Location', 'premiumpress-auction' ),
							value: a.location,
							options: locations,
							onChange: function ( v ) { set( { location: v } ); }
						} ),
						el( SelectControl, {
							label: __( 'Order', 'premiumpress-auction' ),
							value: a.orderby,
							options: [
								{ label: __( 'Newest first', 'premiumpress-auction' ), value: 'date' },
								{ label: __( 'Title A–Z', 'premiumpress-auction' ), value: 'title' },
								{ label: __( 'Highest rated', 'premiumpress-auction' ), value: 'rating' },
								{ label: __( 'Random', 'premiumpress-auction' ), value: 'rand' }
							],
							onChange: function ( v ) { set( { orderby: v } ); }
						} ),
						el( RangeControl, {
							label: __( 'Number of listings', 'premiumpress-auction' ),
							value: a.number,
							min: 1,
							max: 48,
							onChange: function ( v ) { set( { number: v } ); }
						} ),
						el( RangeControl, {
							label: __( 'Columns', 'premiumpress-auction' ),
							value: a.columns,
							min: 1,
							max: 4,
							onChange: function ( v ) { set( { columns: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'Show short description', 'premiumpress-auction' ),
							checked: a.excerpt,
							onChange: function ( v ) { set( { excerpt: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'Show page numbers', 'premiumpress-auction' ),
							checked: a.pagination,
							onChange: function ( v ) { set( { pagination: v } ); }
						} )
					)
				),
				el( ServerSideRender, { block: 'ppauction/listings', attributes: a } )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
