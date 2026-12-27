( function ( wp ) {
	var el = wp.element.createElement;
	wp.blocks.registerBlockType( 'onexus-turnstile/widget', {
		apiVersion: 3,
		title: 'Onexus Turnstile',
		icon: 'shield',
		category: 'widgets',
		attributes: { form: { type: 'string', default: 'custom' } },
		edit: function ( props ) {
			return el( 'div', wp.blockEditor.useBlockProps(),
				el( wp.components.TextControl, {
					label: 'Turnstile: form name',
					value: props.attributes.form,
					onChange: function ( v ) { props.setAttributes( { form: v } ); }
				} )
			);
		},
		save: function () { return null; }
	} );
}( window.wp ) );
