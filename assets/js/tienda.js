/**
 * Vista rápida, fotos, cantidad, agregar sin recargar, panel de deseos y avisos.
 * Sin este archivo se puede comprar igual: los formularios y enlaces son normales.
 */
( () => {
	const { vista, agregar, carrito, contador, textos } = window.zautozTienda;
	const $ = window.jQuery;

	const crear = ( etiqueta, clase, texto = '' ) => {
		const nodo = document.createElement( etiqueta );
		nodo.className = clase;
		nodo.textContent = texto;
		return nodo;
	};

	/* Avisos */
	const region = crear( 'div', 'avisos' );
	region.setAttribute( 'role', 'status' );
	document.body.append( region );
	let reloj;
	const avisar = ( texto, conCarrito = false ) => {
		clearTimeout( reloj );
		// Un diálogo abierto taparía el aviso.
		( document.querySelector( 'dialog[open]' ) || document.body ).append( region );
		const aviso = crear( 'div', 'aviso', texto );
		if ( conCarrito ) {
			const enlace = crear( 'a', '', textos.verCarrito );
			enlace.href = carrito;
			aviso.append( enlace );
		}
		region.replaceChildren( aviso );
		reloj = setTimeout( () => region.replaceChildren(), 6000 );
	};
	document.addEventListener( 'zz-deseos:aviso', ( evento ) => avisar( evento.detail.texto ) );
	$?.( document.body ).on( 'added_to_cart', () => avisar( textos.agregado, true ) );

	/* Diálogos */
	const dialogo = ( clase, nombre ) => {
		const caja = crear( 'dialog', clase );
		const cerrar = crear( 'button', 'cerrar' );
		const dentro = crear( 'div', `${ clase }__dentro` );
		cerrar.type = 'button';
		cerrar.setAttribute( 'aria-label', textos.cerrar );
		cerrar.innerHTML = '<svg class="icono" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>';
		cerrar.addEventListener( 'click', () => caja.close() );
		caja.setAttribute( 'aria-label', nombre );
		caja.addEventListener( 'click', ( evento ) => evento.target === caja && caja.close() );
		caja.addEventListener( 'close', () => document.body.append( region ) );
		caja.append( cerrar, dentro );
		document.body.append( caja );
		return { caja, dentro };
	};
	let rapida;
	let deseos;

	const abrirVista = async ( boton ) => {
		rapida ??= dialogo( 'rapida', textos.vista );
		rapida.dentro.replaceChildren( crear( 'p', 'cargando', textos.cargando ) );
		rapida.caja.showModal();
		const turno = ( rapida.turno = Symbol( 'vista' ) );
		try {
			const respuesta = await fetch( `${ vista }&id=${ encodeURIComponent( boton.dataset.vista ) }` );
			if ( ! respuesta.ok ) {
				throw new Error( respuesta.status );
			}
			const html = await respuesta.text();
			if ( turno !== rapida.turno ) {
				return;
			}
			rapida.dentro.innerHTML = html;
			prepararCantidad( rapida.dentro );
			document.dispatchEvent( new Event( 'zz-deseos:pintar' ) );
		} catch {
			if ( turno === rapida.turno ) {
				rapida.dentro.replaceChildren( crear( 'p', 'cargando', textos.error ) );
			}
		}
	};
	const abrirDeseos = () => {
		if ( ! deseos ) {
			deseos = dialogo( 'cajon', textos.deseos );
			deseos.lista = crear( 'div', 'zz-deseos' );
			deseos.lista.dataset.zzDeseosLista = '';
			deseos.lista.tabIndex = -1;
			deseos.dentro.append( crear( 'h2', '', textos.deseos ), deseos.lista );
		}
		deseos.caja.showModal();
		window.zzDeseos.mostrar( deseos.lista );
	};

	/* Cantidad: botones de más y menos */
	const prepararCantidad = ( zona ) => {
		zona.querySelectorAll( 'form.cart .quantity, .woocommerce-cart-form .quantity' ).forEach( ( caja ) => {
			const campo = caja.querySelector( 'input[type="number"]' );
			if ( ! campo || caja.querySelector( 'button' ) ) {
				return;
			}
			[ [ '−', -1, textos.menos ], [ '+', 1, textos.mas ] ].forEach( ( [ signo, paso, nombre ] ) => {
				const boton = crear( 'button', '', signo );
				boton.type = 'button';
				boton.setAttribute( 'aria-label', nombre );
				boton.addEventListener( 'click', () => {
					paso > 0 ? campo.stepUp() : campo.stepDown();
					campo.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				} );
				paso > 0 ? campo.after( boton ) : campo.before( boton );
			} );
		} );
	};
	prepararCantidad( document );

	/* Carrito: la cantidad se guarda sola al cambiarla */
	let guardar;
	let enfocado = '';
	document.addEventListener( 'change', ( evento ) => {
		if ( ! evento.target.matches( '.woocommerce-cart-form .qty' ) || ! evento.target.checkValidity() ) {
			return;
		}
		clearTimeout( guardar );
		guardar = setTimeout( () => {
			const activo = document.activeElement;
			enfocado = activo?.closest( '.woocommerce-cart-form .quantity' ) ? [ activo.closest( '.quantity' ).querySelector( '.qty' ).name, activo.getAttribute( 'aria-label' ) ] : '';
			document.querySelector( '.woocommerce-cart-form [name="update_cart"]' )?.click();
		}, 600 );
	} );
	// El contador del encabezado queda fuera de lo que WooCommerce actualiza en el carrito.
	const contar = async () => {
		try {
			const { fragments } = await ( await fetch( contador, { method: 'POST' } ) ).json();
			[ 'a.carrito-cabecera', 'a.carrito-barra' ].forEach( ( uno ) => {
				if ( fragments?.[ uno ] ) {
					$( uno ).replaceWith( fragments[ uno ] );
				}
			} );
		} catch {
			// Sin conexión, el número se corrige al cargar la siguiente página.
		}
	};
	$?.( document.body ).on( 'updated_wc_div wc_cart_emptied', contar );
	// Una página guardada en la caché del servidor trae el contador vacío. WooCommerce avisa con esta cookie.
	const hayProductos = () => /(?:^|; )woocommerce_items_in_cart=[1-9]/.test( document.cookie );
	const cabecera = document.querySelector( 'a.carrito-cabecera' );
	if ( $ && cabecera && hayProductos() !== !! cabecera.querySelector( '.acceso__cuenta' ) ) {
		contar();
	}
	// Al volver atrás, el navegador muestra la página como estaba.
	window.addEventListener( 'pageshow', ( evento ) => evento.persisted && $ && contar() );
	$?.( document.body ).on( 'updated_wc_div', () => {
		prepararCantidad( document );
		if ( ! enfocado ) {
			return;
		}
		// WooCommerce cambia el formulario entero: el foco vuelve a donde estaba.
		const campo = [ ...document.querySelectorAll( '.woocommerce-cart-form .qty' ) ].find( ( uno ) => uno.name === enfocado[ 0 ] );
		const boton = [ ...( campo?.parentElement.querySelectorAll( 'button' ) || [] ) ].find( ( uno ) => uno.getAttribute( 'aria-label' ) === enfocado[ 1 ] );
		( boton || campo )?.focus();
		enfocado = '';
		if ( ! document.querySelector( '.woocommerce-error' ) ) {
			avisar( textos.carritoListo );
		}
	} );

	document.addEventListener( 'click', ( evento ) => {
		const boton = evento.target.closest( '[data-vista]' );
		if ( boton ) {
			abrirVista( boton );
			return;
		}
		const enlace = evento.target.closest( '[data-abrir-deseos]' );
		if ( enlace && window.zzDeseos?.mostrar && ! evento.ctrlKey && ! evento.metaKey && ! evento.shiftKey ) {
			evento.preventDefault();
			abrirDeseos();
			return;
		}
		const miniatura = evento.target.closest( '.ficha__miniaturas a' );
		if ( miniatura ) {
			evento.preventDefault();
			irAFoto( fotos.indexOf( document.querySelector( miniatura.hash ) ) );
			return;
		}
		const ampliar = evento.target.closest( '.ficha__ampliar' );
		if ( ampliar && ! evento.ctrlKey && ! evento.metaKey && ! evento.shiftKey ) {
			evento.preventDefault();
			abrirFoto( fotos.indexOf( ampliar.parentElement ) );
			return;
		}
		const copiar = evento.target.closest( '[data-copiar]' );
		if ( copiar ) {
			navigator.clipboard.writeText( copiar.dataset.copiar ).then( () => avisar( textos.copiado ), () => avisar( textos.error ) );
		}
	} );

	/* Fotos de la ficha: flechas, miniatura activa y ampliación */
	const tira = document.querySelector( '.ficha__fotos' );
	const fotos = tira ? [ ...tira.children ] : [];
	let actual = 0;
	let ampliada;
	const irAFoto = ( cual ) => tira.scrollTo( { left: fotos[ cual ].offsetLeft - fotos[ 0 ].offsetLeft } );
	const flechas = ( zona, mover ) => [ [ 'anterior', -1, 'm15 5-7 7 7 7' ], [ 'siguiente', 1, 'm9 5 7 7-7 7' ] ].forEach( ( [ nombre, paso, trazo ] ) => {
		const boton = crear( 'button', `flecha flecha--${ nombre }` );
		boton.type = 'button';
		boton.setAttribute( 'aria-label', textos[ nombre ] );
		boton.innerHTML = `<svg class="icono" viewBox="0 0 24 24" aria-hidden="true"><path d="${ trazo }"/></svg>`;
		boton.addEventListener( 'click', () => mover( paso ) );
		zona.append( boton );
	} );
	const mostrarFoto = ( cual ) => {
		actual = ( cual + fotos.length ) % fotos.length;
		const imagen = crear( 'img', '' );
		imagen.src = fotos[ actual ].querySelector( '.ficha__ampliar' ).href;
		imagen.alt = fotos[ actual ].querySelector( 'img' ).alt;
		ampliada.dentro.replaceChildren( imagen );
	};
	const abrirFoto = ( cual ) => {
		if ( ! ampliada ) {
			ampliada = dialogo( 'ampliada', textos.foto );
			if ( fotos.length > 1 ) {
				flechas( ampliada.caja, ( paso ) => mostrarFoto( actual + paso ) );
				ampliada.caja.addEventListener( 'keydown', ( evento ) => {
					const paso = { ArrowLeft: -1, ArrowRight: 1 }[ evento.key ];
					if ( paso ) {
						mostrarFoto( actual + paso );
					}
				} );
			}
			ampliada.caja.addEventListener( 'close', () => irAFoto( actual ) );
		}
		mostrarFoto( cual );
		ampliada.caja.showModal();
	};
	if ( fotos.length > 1 ) {
		const miniaturas = [ ...document.querySelectorAll( '.ficha__miniaturas a' ) ];
		flechas( tira.parentElement, ( paso ) => irAFoto( ( actual + paso + fotos.length ) % fotos.length ) );
		tira.addEventListener( 'scroll', () => {
			actual = Math.min( fotos.length - 1, Math.round( tira.scrollLeft / tira.clientWidth ) );
			miniaturas.forEach( ( una, i ) => ( i === actual ? una.setAttribute( 'aria-current', 'true' ) : una.removeAttribute( 'aria-current' ) ) );
		}, { passive: true } );
	}
	// Copiar solo funciona en páginas seguras (https).
	document.querySelectorAll( '[data-copiar]' ).forEach( ( boton ) => {
		boton.hidden = ! navigator.clipboard;
	} );

	/* Agregar sin recargar. Solo productos simples; el resto usa el formulario normal. */
	document.addEventListener( 'submit', async ( evento ) => {
		const formulario = evento.target;
		const boton = formulario.querySelector( 'button[name="add-to-cart"]' );
		if ( ! $ || ! boton || evento.defaultPrevented || ! formulario.matches( 'form.cart:not(.variations_form, .grouped_form)' ) || formulario.querySelector( '[type="file"]' ) ) {
			return;
		}
		evento.preventDefault();
		if ( boton.getAttribute( 'aria-disabled' ) === 'true' ) {
			return;
		}
		boton.setAttribute( 'aria-disabled', 'true' );
		const datos = new FormData( formulario );
		datos.set( 'product_id', boton.value );
		let respuesta;
		try {
			respuesta = await ( await fetch( agregar, { method: 'POST', body: datos } ) ).json();
		} catch {
			avisar( textos.error );
			return;
		} finally {
			boton.removeAttribute( 'aria-disabled' );
		}
		if ( respuesta.error ) {
			// El envío normal muestra el motivo, por ejemplo que no quedan más unidades.
			const dato = crear( 'input', '' );
			dato.type = 'hidden';
			dato.name = 'add-to-cart';
			dato.value = boton.value;
			formulario.append( dato );
			formulario.submit();
			return;
		}
		$( document.body ).trigger( 'added_to_cart', [ respuesta.fragments, respuesta.cart_hash ] );
	} );

	document.documentElement.classList.add( 'con-js' );
} )();
