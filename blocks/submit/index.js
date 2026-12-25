/**
 * Editor side of the ppauction/submit block: a server-rendered preview.
 * Plain ES5, no build step.
 */
( function ( wp ) {
	wp.blocks.registerBlockType( 'ppauction/submit', {
		edit: function () {
			return wp.element.createElement(
				'div',
				wp.blockEditor.useBlockProps(),
				wp.element.createElement( wp.serverSideRender, { block: 'ppauction/submit' } )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
