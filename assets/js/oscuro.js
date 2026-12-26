/**
 * Botón del modo oscuro. El modo guardado lo pone un script en la cabecera, antes de pintar la página.
 */
( () => {
	const raiz = document.documentElement;
	const botones = document.querySelectorAll( '.cambiar-tema' );
	const pintar = () => botones.forEach( ( boton ) => boton.setAttribute( 'aria-pressed', String( 'oscuro' === raiz.dataset.tema ) ) );

	botones.forEach( ( boton ) => boton.addEventListener( 'click', () => {
		raiz.dataset.tema = 'oscuro' === raiz.dataset.tema ? 'claro' : 'oscuro';
		try {
			localStorage.setItem( 'zautoz-tema', raiz.dataset.tema );
		} catch {
			// Sin almacenamiento, el cambio dura lo que dure la página.
		}
		pintar();
	} ) );
	pintar();
} )();
