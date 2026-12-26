/**
 * Textos visibles que no llegan a 4,5:1 sobre el fondo sólido que tienen detrás.
 * No mide el texto que va sobre una foto o un degradado.
 *
 * @param {import('@playwright/test').Page} page Página ya abierta.
 * @return {Promise<string[]>} Un renglón por fallo.
 */
module.exports = ( page ) => page.evaluate( () => {
	const lienzo = document.createElement( 'canvas' ).getContext( '2d', { willReadFrequently: true } );
	const leer = ( color ) => {
		lienzo.clearRect( 0, 0, 1, 1 );
		lienzo.fillStyle = color;
		lienzo.fillRect( 0, 0, 1, 1 );
		return [ ...lienzo.getImageData( 0, 0, 1, 1 ).data ];
	};
	const luz = ( color ) => {
		const [ r, g, b ] = color.map( ( v ) => ( v /= 255 ) <= 0.04045 ? v / 12.92 : ( ( v + 0.055 ) / 1.055 ) ** 2.4 );
		return 0.2126 * r + 0.7152 * g + 0.0722 * b + 0.05;
	};
	const fallos = new Set();
	for ( const nodo of document.querySelectorAll( 'body *' ) ) {
		const texto = [ ...nodo.childNodes ].filter( ( n ) => 3 === n.nodeType ).map( ( n ) => n.textContent.trim() ).join( '' );
		if ( ! texto || nodo.closest( 'script, style, noscript, .screen-reader-text, .slide--foto' ) || ! nodo.checkVisibility( { opacityProperty: true, visibilityProperty: true } ) || nodo.getBoundingClientRect().width < 3 ) {
			continue;
		}
		let fondo = [ 255, 255, 255 ];
		for ( let padre = nodo; padre; padre = padre.parentElement ) {
			const color = leer( getComputedStyle( padre ).backgroundColor );
			if ( color[ 3 ] > 128 ) {
				fondo = color;
				break;
			}
		}
		const par = [ luz( leer( getComputedStyle( nodo ).color ).slice( 0, 3 ) ), luz( fondo.slice( 0, 3 ) ) ];
		const contraste = Math.max( ...par ) / Math.min( ...par );
		if ( contraste < 4.5 ) {
			fallos.add( `${ contraste.toFixed( 2 ) } ${ nodo.tagName }.${ nodo.className } "${ texto.slice( 0, 30 ) }"` );
		}
	}
	return [ ...fallos ];
} );
