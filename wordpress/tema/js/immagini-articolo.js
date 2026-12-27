/* Editor degli articoli: stile "Senza bordo" per le immagini e la stessa scelta per l'immagine in evidenza. */
( function ( wp ) {
	var el = wp.element.createElement;

	wp.domReady( function () {
		wp.blocks.registerBlockStyle( 'core/image', { name: 'senza-bordo', label: 'Senza bordo' } );
	} );

	function SceltaBordo() {
		var articolo = wp.data.useSelect( function ( select ) {
			var editor = select( 'core/editor' );
			return {
				tipo: editor.getCurrentPostType(),
				foto: editor.getEditedPostAttribute( 'featured_media' ),
			};
		}, [] );
		var campi = wp.coreData.useEntityProp( 'postType', articolo.tipo, 'meta' );
		var meta = campi[ 0 ];
		var salva = campi[ 1 ];

		if ( 'post' !== articolo.tipo || ! articolo.foto || ! meta ) {
			return null;
		}
		return el( 'div', { style: { marginTop: '16px' } }, el( wp.components.ToggleControl, {
			label: 'Senza bordo',
			help: "Toglie la riga nera attorno all'immagine in cima all'articolo.",
			checked: !! meta.ffr_copertina_senza_bordo,
			onChange: function ( valore ) {
				salva( Object.assign( {}, meta, { ffr_copertina_senza_bordo: valore } ) );
			},
			__nextHasNoMarginBottom: true,
		} ) );
	}

	wp.hooks.addFilter( 'editor.PostFeaturedImage', 'ffradiologica/senza-bordo', function ( Originale ) {
		return function ( props ) {
			return el( wp.element.Fragment, null, el( Originale, props ), el( SceltaBordo ) );
		};
	} );
} )( window.wp );
