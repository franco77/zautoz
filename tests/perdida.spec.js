const { test, expect } = require( '@playwright/test' );

const RUTA = '/producto/esto-no-existe/';

test( '404: estado, un h1, sin desbordes y el número sobre la huella', async ( { page } ) => {
	await page.emulateMedia( { reducedMotion: 'reduce' } );
	for ( const ancho of [ 320, 390, 768, 1024, 1400, 2200 ] ) {
		await page.setViewportSize( { width: ancho, height: 900 } );
		expect( ( await page.goto( RUTA ) ).status() ).toBe( 404 );
		await expect( page.locator( 'h1' ) ).toHaveText( 'Esta página no existe' );
		const m = await page.evaluate( () => {
			const caja = ( s ) => document.querySelector( s ).getBoundingClientRect();
			return { sobra: document.documentElement.scrollWidth - window.innerWidth, numero: caja( '.perdida__numero' ), huella: caja( '.perdida__huella' ), textos: caja( '.perdida__texto' ) };
		} );
		expect( m.sobra, `a ${ ancho }px` ).toBeLessThanOrEqual( 0 );
		expect( m.huella.top - m.numero.bottom, `apoyo a ${ ancho }px` ).toBeGreaterThanOrEqual( 0 );
		expect( m.huella.top - m.numero.bottom, `apoyo a ${ ancho }px` ).toBeLessThan( 12 );
		expect( m.huella.left, `huella a ${ ancho }px` ).toBeLessThanOrEqual( 0 );
		expect( m.huella.right, `huella a ${ ancho }px` ).toBeGreaterThanOrEqual( ancho - 20 );
		expect( m.textos.right <= m.numero.left || m.textos.bottom <= m.numero.top, `texto y número a ${ ancho }px` ).toBe( true );
	}
} );

test( '404: el buscador sugiere y todos los enlaces funcionan', async ( { page, baseURL } ) => {
	await page.goto( RUTA );
	const enlaces = await page.locator( '#contenido a' ).evaluateAll( ( a ) => a.map( ( e ) => e.href ) );
	expect( enlaces.length ).toBeGreaterThan( 5 );
	for ( const enlace of enlaces.filter( ( e ) => e.startsWith( baseURL ) ) ) {
		expect( ( await page.request.get( enlace ) ).status(), enlace ).toBe( 200 );
	}
	await page.locator( '#contenido [type="search"]' ).fill( 'filtro' );
	await expect( page.locator( '#contenido .sugerencia' ).first() ).toBeVisible();
	await page.keyboard.press( 'Escape' );
	await page.locator( '#contenido .buscador button' ).click();
	await expect( page ).toHaveURL( /s=filtro/ );
	await expect( page.locator( 'li.product' ).first() ).toBeVisible();
} );

test( '404: no repite en la página lo que venga en la dirección', async ( { page } ) => {
	// En la ruta, Apache rechaza estos caracteres antes de llegar a WordPress: van en los parámetros.
	const r = await page.request.get( '/zq9ruta/?zq9=%22%3E%3Cscript%3Ezq9%3C/script%3E' );
	expect( r.status() ).toBe( 404 );
	const html = await r.text();
	expect( html ).toContain( 'Esta página no existe' );
	expect( html ).not.toContain( 'zq9' );
} );
