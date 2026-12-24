/**
 * Panel: elegir o quitar la imagen para teléfono de un slide.
 */
( () => {
	const caja = document.querySelector( '[data-zautoz-movil]' );
	if ( ! caja ) {
		return;
	}
	const campo = caja.querySelector( 'input' );
	const foto = caja.querySelector( 'img' );
	const quitar = caja.querySelector( '[data-quitar]' );
	const poner = ( id, url ) => {
		campo.value = id;
		foto.src = url;
		foto.hidden = quitar.hidden = ! id;
	};
	let marco;
	caja.querySelector( '[data-elegir]' ).addEventListener( 'click', () => {
		if ( ! marco ) {
			marco = window.wp.media( { library: { type: 'image' }, multiple: false } );
			marco.on( 'select', () => {
				const { id, url, sizes } = marco.state().get( 'selection' ).first().toJSON();
				poner( id, sizes?.medium?.url || url );
			} );
		}
		marco.open();
	} );
	quitar.addEventListener( 'click', () => poner( 0, '' ) );
} )();
