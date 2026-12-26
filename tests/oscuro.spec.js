const { test, expect } = require( '@playwright/test' );
const contraste = require( './apoyo/contraste' );

// Necesita la casilla "Permitir modo oscuro" activada en la tienda local.
const tema = ( page ) => page.evaluate( () => [ document.documentElement.dataset.tema, getComputedStyle( document.body ).backgroundColor ] );
const CLARO = [ 'claro', 'rgb(255, 255, 255)' ];
const OSCURO = [ 'oscuro', 'rgb(29, 32, 35)' ];
const guardar = ( page ) => page.addInitScript( () => localStorage.setItem( 'zautoz-tema', 'oscuro' ) );

test( 'abre en claro aunque el equipo prefiera oscuro, y recuerda la elección', async ( { page } ) => {
	await page.emulateMedia( { colorScheme: 'dark' } );
	await page.goto( '/' );
	expect( await tema( page ) ).toEqual( CLARO );
	const boton = page.locator( '.accesos' ).getByRole( 'button', { name: 'Modo oscuro' } );
	await expect( boton ).toHaveAttribute( 'aria-pressed', 'false' );
	await boton.focus();
	await page.keyboard.press( 'Enter' );
	await expect( boton ).toHaveAttribute( 'aria-pressed', 'true' );
	expect( await tema( page ) ).toEqual( OSCURO );
	await page.goto( '/tienda/' );
	expect( await tema( page ) ).toEqual( OSCURO );
	await boton.click();
	await page.reload();
	expect( await tema( page ) ).toEqual( CLARO );
} );

test( 'el modo se pone antes de pintar la página', async ( { page } ) => {
	await guardar( page );
	await page.addInitScript( () => {
		new MutationObserver( ( _, yo ) => {
			if ( document.body ) {
				window.temaAlEmpezar = document.documentElement.dataset.tema;
				yo.disconnect();
			}
		} ).observe( document, { childList: true, subtree: true } );
	} );
	await page.goto( '/' );
	expect( await page.evaluate( () => window.temaAlEmpezar ) ).toBe( 'oscuro' );
} );

test( 'teléfono: se cambia desde el menú', async ( { page } ) => {
	await page.setViewportSize( { width: 390, height: 844 } );
	await page.goto( '/' );
	await page.locator( '.abrir-menu' ).click();
	const boton = page.locator( '.panel-menu' ).getByRole( 'button', { name: 'Modo oscuro' } );
	await boton.click();
	await expect( boton ).toHaveAttribute( 'aria-pressed', 'true' );
	expect( await tema( page ) ).toEqual( OSCURO );
} );

test( 'sin JavaScript no hay botón', async ( { browser, baseURL } ) => {
	const context = await browser.newContext( { javaScriptEnabled: false, baseURL } );
	const page = await context.newPage();
	await page.goto( '/' );
	await expect( page.locator( '.accesos .cambiar-tema' ) ).toBeHidden();
	await context.close();
} );

for ( const ruta of [ '/', '/tienda/', '/?s=caucho+90/90-18&post_type=product', '/?p=1216', '/nosotros/', '/contactanos/', '/carrito/', '/mi-cuenta/', '/no-existe-xyz/' ] ) {
	test( `en oscuro se lee todo y no desborda: ${ ruta }`, async ( { page } ) => {
		const errores = [];
		page.on( 'pageerror', ( e ) => errores.push( e.message ) );
		await guardar( page );
		for ( const width of [ 390, 1366 ] ) {
			await page.setViewportSize( { width, height: 900 } );
			await page.goto( ruta );
			expect( await tema( page ) ).toEqual( OSCURO );
			expect( await contraste( page ), `a ${ width }px` ).toEqual( [] );
			expect( await page.evaluate( () => document.documentElement.scrollWidth - innerWidth ) ).toBeLessThanOrEqual( 0 );
		}
		expect( errores ).toEqual( [] );
	} );
}

test( 'las fotos conservan su placa clara', async ( { page } ) => {
	await guardar( page );
	await page.goto( '/' );
	const fondo = await page.locator( '.tarjeta__foto:has(img)' ).first().evaluate( ( e ) => getComputedStyle( e ).backgroundColor );
	expect( fondo ).toBe( 'rgb(230, 232, 235)' );
} );
