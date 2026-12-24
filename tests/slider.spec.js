const { test, expect } = require( '@playwright/test' );

// Necesita al menos dos slides publicados.
const actual = ( page ) => page.locator( '.slide:not([inert]) h2' );
// El script ya marcó cuál se ve.
const listo = ( page ) => expect( page.locator( '.slider__punto[aria-current]' ) ).toHaveCount( 1 );

test( 'slider: flechas, puntos y vuelta al principio', async ( { page } ) => {
	await page.goto( '/' );
	const titulos = await page.locator( '.slide h2' ).allTextContents();
	expect( titulos.length ).toBeGreaterThan( 1 );
	await listo( page );
	await expect( actual( page ) ).toHaveText( titulos[ 0 ] );
	await page.getByRole( 'button', { name: 'Slide siguiente' } ).click();
	await expect( actual( page ) ).toHaveText( titulos[ 1 ] );
	await expect( page.locator( '.slider__punto' ).nth( 1 ) ).toHaveAttribute( 'aria-current', 'true' );
	await page.locator( '.slider__punto' ).first().click();
	await expect( actual( page ) ).toHaveText( titulos[ 0 ] );
	await page.getByRole( 'button', { name: 'Slide anterior' } ).click();
	await expect( actual( page ) ).toHaveText( titulos.at( -1 ) );
	// Moverlo a mano detiene el avance.
	await expect( page.getByRole( 'button', { name: 'Avanzar solo' } ) ).toBeVisible();
} );

test( 'slider: avanza solo, se detiene con el ratón encima y con el botón', async ( { page } ) => {
	await page.clock.install();
	await page.goto( '/' );
	const titulos = await page.locator( '.slide h2' ).allTextContents();
	await listo( page );
	await expect( page.locator( '.slider--corre' ) ).toBeVisible();
	await page.clock.runFor( 7500 );
	await expect( actual( page ) ).toHaveText( titulos[ 1 ] );
	await page.locator( '.slider' ).hover();
	await expect( page.locator( '.slider--corre' ) ).toHaveCount( 0 );
	await page.clock.runFor( 20000 );
	await expect( actual( page ) ).toHaveText( titulos[ 1 ] );
	await page.getByRole( 'button', { name: 'Detener el avance' } ).click();
	await page.mouse.move( 5, 5 );
	await page.clock.runFor( 20000 );
	await expect( actual( page ) ).toHaveText( titulos[ 1 ] );
	await page.getByRole( 'button', { name: 'Avanzar solo' } ).click();
	await page.mouse.move( 5, 5 );
	await expect( page.locator( '.slider--corre' ) ).toBeVisible();
} );

test( 'slider: con movimiento reducido no avanza solo', async ( { browser } ) => {
	const page = await browser.newPage( { reducedMotion: 'reduce' } );
	await page.goto( '/' );
	await expect( page.getByRole( 'button', { name: 'Avanzar solo' } ) ).toBeVisible();
	await expect( page.locator( '.slider--corre' ) ).toHaveCount( 0 );
	await page.close();
} );

test( 'slider: el teclado no entra en los slides ocultos', async ( { page } ) => {
	await page.goto( '/' );
	await expect( actual( page ) ).toHaveCount( 1 );
	const ocultos = await page.evaluate( () => [ ...document.querySelectorAll( '.slide[inert] a' ) ].filter( ( a ) => { a.focus(); return document.activeElement === a; } ).length );
	expect( ocultos ).toBe( 0 );
} );

test( 'slider: sin JavaScript se desliza y no hay botones muertos', async ( { browser } ) => {
	const page = await browser.newPage( { javaScriptEnabled: false } );
	await page.goto( '/' );
	await expect( page.locator( '.slider__mando' ) ).toBeHidden();
	await expect( page.locator( '.slide h2' ).first() ).toBeVisible();
	await page.close();
} );

for ( const ancho of [ 320, 390, 800, 1400 ] ) {
	test( `slider a ${ ancho }px: el mando no tapa textos ni botones`, async ( { page } ) => {
		await page.setViewportSize( { width: ancho, height: 850 } );
		await page.goto( '/' );
		await expect( page.locator( '.slider__mando' ) ).toBeVisible();
		const choques = await page.evaluate( () => {
			const m = document.querySelector( '.slider__mando' ).getBoundingClientRect();
			return [ ...document.querySelectorAll( '.slide' ) ].flatMap( ( s ) => {
				const x = s.getBoundingClientRect().left - document.querySelector( '.slider' ).getBoundingClientRect().left;
				return [ ...s.querySelectorAll( 'h2, p, a' ) ].filter( ( e ) => { const r = e.getBoundingClientRect(); return r.left - x < m.right && r.right - x > m.left && r.top < m.bottom && r.bottom > m.top; } ).map( ( e ) => e.textContent );
			} );
		} );
		expect( choques ).toEqual( [] );
		expect( await page.evaluate( () => document.documentElement.scrollWidth - innerWidth ) ).toBeLessThanOrEqual( 0 );
	} );
}
