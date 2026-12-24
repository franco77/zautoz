/**
 * Slider de la portada: flechas, puntos y avance solo.
 * Sin este archivo se puede deslizar igual: la pista es una fila con desplazamiento normal.
 */
document.querySelectorAll( '.slider' ).forEach( ( slider ) => {
	const pista = slider.querySelector( '.slider__pista' );
	const mando = slider.querySelector( '.slider__mando' );
	if ( ! mando ) {
		return;
	}
	const slides = [ ...pista.children ];
	const puntos = [ ...mando.querySelectorAll( '[data-ir]' ) ];
	const pausa = mando.querySelector( '.slider__pausa' );
	const quieto = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	const espera = Number( slider.dataset.segundos ) * 1000;
	let actual = -1;
	let detenido = ! espera || quieto.matches;
	let encima = false;
	let visible = true;
	let reloj;

	const programar = () => {
		clearTimeout( reloj );
		const corre = ! detenido && ! encima && visible && ! document.hidden && ! slider.contains( document.activeElement );
		slider.classList.toggle( 'slider--corre', corre );
		if ( corre ) {
			reloj = setTimeout( () => ir( actual + 1 ), espera );
		}
	};

	const marcar = ( indice ) => {
		if ( indice !== actual ) {
			actual = indice;
			puntos.forEach( ( punto, i ) => ( i === indice ? punto.setAttribute( 'aria-current', 'true' ) : punto.removeAttribute( 'aria-current' ) ) );
			// Lo que no se ve no recibe el foco ni lo lee un lector de pantalla.
			slides.forEach( ( slide, i ) => ( slide.inert = i !== indice ) );
		}
		programar();
	};

	const ir = ( indice ) => {
		const destino = ( indice + slides.length ) % slides.length;
		pista.scrollTo( { left: slides[ destino ].offsetLeft, behavior: quieto.matches ? 'instant' : 'smooth' } );
		programar();
	};

	const detener = ( si ) => {
		detenido = si;
		pista.setAttribute( 'aria-live', si ? 'polite' : 'off' );
		if ( pausa ) {
			pausa.setAttribute( 'aria-label', si ? pausa.dataset.seguir : pausa.dataset.pausar );
			pausa.classList.toggle( 'slider__pausa--detenido', si );
		}
		programar();
	};

	mando.addEventListener( 'click', ( evento ) => {
		const boton = evento.target.closest( 'button' );
		if ( ! boton ) {
			return;
		}
		if ( boton === pausa ) {
			detener( ! detenido );
			// El foco del ratón se queda en el botón y frenaría el avance.
			if ( ! detenido && evento.detail ) {
				boton.blur();
			}
			return;
		}
		// Quien lo mueve a mano quiere leer: ya no avanza solo.
		detener( true );
		ir( boton.dataset.ir ? Number( boton.dataset.ir ) : actual + Number( boton.dataset.mover ) );
	} );
	pista.addEventListener( 'touchstart', () => detener( true ), { passive: true } );
	slider.addEventListener( 'pointerenter', ( evento ) => {
		encima = evento.pointerType === 'mouse';
		programar();
	} );
	slider.addEventListener( 'pointerleave', () => {
		encima = false;
		programar();
	} );
	slider.addEventListener( 'focusin', programar );
	slider.addEventListener( 'focusout', () => setTimeout( programar ) );
	document.addEventListener( 'visibilitychange', programar );

	const vigia = new IntersectionObserver( ( entradas ) => entradas.forEach( ( entrada ) => entrada.isIntersecting && marcar( slides.indexOf( entrada.target ) ) ), { root: pista, threshold: 0.6 } );
	slides.forEach( ( slide ) => vigia.observe( slide ) );
	new IntersectionObserver( ( [ entrada ] ) => {
		visible = entrada.isIntersecting;
		programar();
	} ).observe( slider );
	detener( detenido );
	mando.hidden = false;
} );
