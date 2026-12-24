const { test, expect } = require( '@playwright/test' );

for ( const ancho of [ 320, 800, 1400 ] ) {
	test( `portada completa a ${ ancho }px`, async ( { page } ) => {
		await page.setViewportSize( { width: ancho, height: 900 } );
		await page.goto( '/' );
		await expect( page.locator( '.medidas a' ) ).toHaveCount( 6 );
		expect( await page.locator( '.categoria' ).count() ).toBeGreaterThan( 2 );
		await expect( page.locator( '.bloque-productos' ) ).toHaveCount( 3 );
		await expect( page.locator( '.marcas a' ) ).toHaveCount( 12 );
		await expect( page.locator( '.promo' ) ).toHaveCount( 2 );
		// Nada se corta dentro de su caja.
		const cortes = await page.evaluate( () => [ ...document.querySelectorAll( '.portada :is(h1:not(.screen-reader-text), h2, .categoria strong, .wp-element-button, .medidas a, .marcas a, .promo__boton)' ) ].filter( ( e ) => e.scrollWidth > e.clientWidth + 1 && getComputedStyle( e ).display !== 'inline' ).map( ( e ) => e.textContent ) );
		expect( cortes ).toEqual( [] );
	} );
}

test( 'los enlaces de la portada llevan a productos', async ( { page, request } ) => {
	await page.goto( '/' );
	const enlaces = await page.locator( '.medidas a, .categoria, .marcas a, .slide a, .promo a' ).evaluateAll( ( lista ) => [ ...new Set( lista.map( ( a ) => a.href ) ) ] );
	expect( enlaces.length ).toBeGreaterThan( 20 );
	const vacios = [];
	for ( let i = 0; i < enlaces.length; i += 6 ) {
		await Promise.all( enlaces.slice( i, i + 6 ).map( async ( url ) => {
			const r = await request.get( url );
			// Una medida con un solo resultado abre la ficha.
			if ( ! r.ok() || ! /class="(product |products)|div id="product-/.test( await r.text() ) ) {
				vacios.push( url );
			}
		} ) );
	}
	expect( vacios ).toEqual( [] );
} );

test( 'portada: agrega al carrito y guarda en deseos', async ( { page } ) => {
	await page.goto( '/' );
	await page.locator( '.bloque-productos--ofertas .ajax_add_to_cart' ).first().click();
	await expect( page.locator( '.carrito-cabecera .acceso__cuenta' ) ).toHaveText( '1' );
	await page.locator( '.bloque-productos--destacados .zz-deseo' ).first().click();
	await expect( page.locator( '.cabecera [data-zz-deseos-total]' ) ).toHaveText( '1' );
} );

test( 'portada: la foto principal va primero y nada se mueve al cargar', async ( { page } ) => {
	await page.setViewportSize( { width: 390, height: 844 } );
	await page.addInitScript( () => {
		window.medida = { lcp: 0, cls: 0 };
		new PerformanceObserver( ( l ) => l.getEntries().forEach( ( e ) => ( window.medida.lcp = e.startTime ) ) ).observe( { type: 'largest-contentful-paint', buffered: true } );
		new PerformanceObserver( ( l ) => l.getEntries().forEach( ( e ) => e.hadRecentInput || ( window.medida.cls += e.value ) ) ).observe( { type: 'layout-shift', buffered: true } );
	} );
	await page.goto( '/', { waitUntil: 'networkidle' } );
	const medida = await page.evaluate( () => ( { ...window.medida, bytes: performance.getEntriesByType( 'resource' ).reduce( ( s, r ) => s + r.transferSize, 0 ), peticiones: performance.getEntriesByType( 'resource' ).length } ) );
	console.log( 'MEDIDA', JSON.stringify( medida ) );
	await expect( page.locator( '.slide img' ).first() ).toHaveAttribute( 'fetchpriority', 'high' );
	expect( medida.cls ).toBeLessThan( 0.1 );
} );

for ( const ancho of [ 320, 800, 1100, 1400 ] ) {
	test( `banner de ayuda a ${ ancho }px: la huella no pisa el texto`, async ( { browser } ) => {
		const page = await browser.newPage( { viewport: { width: ancho, height: 900 }, reducedMotion: 'reduce' } );
		await page.goto( '/' );
		const banner = page.locator( '.ayuda' );
		await expect( banner.getByRole( 'link', { name: 'Formulario de contacto' } ) ).toHaveAttribute( 'href', /contactanos/ );
		// Distancia de las esquinas del texto al eje de la huella girada.
		const libre = await banner.evaluate( ( e ) => {
			const h = e.querySelector( '.ayuda__huella' );
			const caja = h.getBoundingClientRect();
			const [ x0, y0 ] = [ caja.left + caja.width / 2, caja.top + caja.height / 2 ];
			const m = new DOMMatrix( getComputedStyle( h ).transform );
			return Math.min( ...[ ...e.querySelectorAll( 'h2, p, a' ) ].flatMap( ( n ) => {
				const r = n.getBoundingClientRect();
				return [ [ r.left, r.top ], [ r.left, r.bottom ], [ r.right, r.top ] ].map( ( [ x, y ] ) => Math.abs( ( x - x0 ) * m.a + ( y - y0 ) * m.b ) - h.offsetWidth / 2 );
			} ) );
		} );
		expect( libre ).toBeGreaterThan( 0 );
		await page.close();
	} );
}
