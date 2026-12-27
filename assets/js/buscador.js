/**
 * Encabezado: sugerencias del buscador y menú de categorías.
 * Sin este archivo el buscador funciona igual, sin sugerencias, y el menú se abre al pasar el ratón.
 */
( () => {
	const { url, nonce, textos } = window.zautozBuscador;

	const crear = ( etiqueta, clase, texto ) => {
		const nodo = document.createElement( etiqueta );
		nodo.className = clase;
		if ( texto ) {
			nodo.textContent = texto;
		}
		return nodo;
	};

	const preparar = ( formulario ) => {
		if ( formulario.querySelector( '.sugerencias' ) ) {
			return;
		}
		const campo = formulario.querySelector( '[type="search"]' );
		const lista = crear( 'ul', 'sugerencias' );
		const estado = crear( 'p', 'screen-reader-text' );
		let espera;
		let peticion;
		let activa = -1;

		lista.id = `${ campo.id }-lista`;
		lista.hidden = true;
		lista.setAttribute( 'role', 'listbox' );
		lista.setAttribute( 'aria-label', textos.sugerencias );
		estado.setAttribute( 'role', 'status' );
		formulario.append( lista, estado );
		campo.setAttribute( 'role', 'combobox' );
		campo.setAttribute( 'aria-autocomplete', 'list' );
		campo.setAttribute( 'aria-controls', lista.id );
		campo.setAttribute( 'aria-expanded', 'false' );

		const marcar = ( indice ) => {
			activa = indice;
			[ ...lista.children ].forEach( ( opcion, i ) => opcion.setAttribute( 'aria-selected', String( i === indice ) ) );
			if ( indice < 0 ) {
				campo.removeAttribute( 'aria-activedescendant' );
			} else {
				campo.setAttribute( 'aria-activedescendant', lista.children[ indice ].id );
				lista.children[ indice ].scrollIntoView( { block: 'nearest' } );
			}
		};
		const abrir = ( si ) => {
			lista.hidden = ! si;
			campo.setAttribute( 'aria-expanded', String( si ) );
			marcar( -1 );
		};
		const opcion = ( destino, hijos ) => {
			const li = crear( 'li', 'sugerencia' );
			const enlace = crear( 'a', 'sugerencia__enlace' );
			li.id = `${ lista.id }-${ lista.children.length }`;
			li.setAttribute( 'role', 'option' );
			enlace.href = destino;
			enlace.tabIndex = -1;
			enlace.append( ...hijos );
			li.append( enlace );
			lista.append( li );
		};
		const pintar = ( { productos, total }, texto ) => {
			lista.replaceChildren();
			productos.forEach( ( p ) => {
				const foto = crear( 'span', 'sugerencia__foto' );
				if ( p.imagen ) {
					const img = crear( 'img', '' );
					img.src = p.imagen;
					img.alt = '';
					img.width = img.height = 48;
					foto.append( img );
				}
				const datos = crear( 'span', 'sugerencia__datos' );
				datos.append(
					crear( 'span', 'sugerencia__nombre', p.nombre ),
					crear( 'span', 'sugerencia__codigo', [ p.codigo && `${ textos.codigo } ${ p.codigo }`, ! p.disponible && textos.agotado ].filter( Boolean ).join( ', ' ) )
				);
				opcion( p.url, [ foto, datos, crear( 'span', 'sugerencia__precio', p.precio ) ] );
			} );
			if ( total > productos.length ) {
				const destino = new URL( formulario.action );
				destino.search = new URLSearchParams( { s: texto, post_type: 'product' } );
				opcion( destino.href, [ crear( 'span', 'sugerencia__todos', textos.todos.replace( '%d', total ) ) ] );
			}
			estado.textContent = total ? textos.cantidad.replace( '%d', total ) : textos.nada;
			abrir( productos.length > 0 );
		};
		const buscar = async () => {
			const texto = campo.value.trim();
			peticion?.abort();
			if ( texto.length < 2 ) {
				abrir( false );
				return;
			}
			const propia = new AbortController();
			peticion = propia;
			try {
				const destino = new URL( url );
				destino.searchParams.set( 'q', texto );
				const respuesta = await fetch( destino, {
					signal: propia.signal,
					headers: nonce ? { 'X-WP-Nonce': nonce } : {},
				} );
				if ( respuesta.ok ) {
					const datos = await respuesta.json();
					if ( ! propia.signal.aborted ) {
						pintar( datos, texto );
					}
				}
			} catch {
				// Cancelada o sin conexión: queda la búsqueda normal con Intro.
			}
		};

		campo.addEventListener( 'input', () => {
			clearTimeout( espera );
			espera = setTimeout( buscar, 200 );
		} );
		campo.addEventListener( 'focus', () => {
			if ( lista.children.length && campo.value.trim().length > 1 ) {
				abrir( true );
			}
		} );
		campo.addEventListener( 'keydown', ( e ) => {
			const cuantas = lista.children.length;
			if ( lista.hidden || ! cuantas ) {
				return;
			}
			if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				e.preventDefault();
				const paso = e.key === 'ArrowDown' ? 1 : -1;
				marcar( activa < 0 && paso < 0 ? cuantas - 1 : ( activa + paso + cuantas ) % cuantas );
			} else if ( e.key === 'Enter' && activa >= 0 ) {
				e.preventDefault();
				lista.children[ activa ].firstChild.click();
			} else if ( e.key === 'Escape' ) {
				e.preventDefault();
				abrir( false );
			}
		} );
		formulario.addEventListener( 'submit', () => {
			clearTimeout( espera );
			peticion?.abort();
		} );
		document.addEventListener( 'pointerdown', ( e ) => {
			if ( ! formulario.contains( e.target ) ) {
				abrir( false );
			}
		} );
		formulario.addEventListener( 'focusout', ( e ) => {
			if ( e.relatedTarget && ! formulario.contains( e.relatedTarget ) ) {
				abrir( false );
			}
		} );
	};
	const prepararTodos = () => document.querySelectorAll( '[data-buscador]' ).forEach( preparar );

	prepararTodos();
	// Al quitar lo último del carrito, WooCommerce trae el panel vacío, con su buscador, sin recargar.
	window.jQuery?.( document.body ).on( 'wc_cart_emptied', prepararTodos );

	/* Menú de categorías: se abre con el ratón, el dedo o el teclado */
	const menu = document.querySelector( '[data-menu-categorias]' );
	if ( menu ) {
		const boton = menu.querySelector( 'button' );
		let turno;
		const abrir = ( si, espera = 0 ) => {
			clearTimeout( turno );
			turno = setTimeout( () => boton.setAttribute( 'aria-expanded', String( si ) ), espera );
		};
		// La pequeña espera evita que se abra al cruzarlo y que se cierre si el ratón se sale un momento.
		menu.addEventListener( 'pointerenter', ( e ) => 'mouse' === e.pointerType && abrir( true, 120 ) );
		menu.addEventListener( 'pointerleave', ( e ) => 'mouse' === e.pointerType && abrir( false, 250 ) );
		// Con el ratón ya está abierto: el clic no debe cerrarlo.
		boton.addEventListener( 'click', ( e ) => abrir( 'mouse' === e.pointerType || 'true' !== boton.getAttribute( 'aria-expanded' ) ) );
		menu.addEventListener( 'focusout', ( e ) => e.relatedTarget && ! menu.contains( e.relatedTarget ) && abrir( false ) );
		document.addEventListener( 'pointerdown', ( e ) => ! menu.contains( e.target ) && abrir( false ) );
		document.addEventListener( 'keydown', ( e ) => {
			if ( 'Escape' === e.key && 'true' === boton.getAttribute( 'aria-expanded' ) ) {
				if ( menu.contains( document.activeElement ) ) {
					boton.focus();
				}
				abrir( false );
			}
		} );
	}
} )();
