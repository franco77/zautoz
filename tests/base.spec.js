const { test, expect } = require( '@playwright/test' );

const PAGINAS = {
	inicio: '/',
	tienda: '/?post_type=product',
	busqueda: '/?s=caucho&post_type=product',
	producto: '/?p=593',
	carrito: '/carrito/',
	cuenta: '/mi-cuenta/',
	deseos: '/lista-de-deseos/',
	agotado: '/?p=934',
	'no encontrada': '/?p=99999999',
};

for ( const [ nombre, ruta ] of Object.entries( PAGINAS ) ) {
	for ( const ancho of [ 320, 390, 900, 1400 ] ) {
		test( `${ nombre } a ${ ancho }px`, async ( { page, baseURL } ) => {
			const errores = [];
			const externos = [];
			page.on( 'pageerror', ( e ) => errores.push( e.message ) );
			page.on( 'request', ( r ) => {
				if ( /^https?:/.test( r.url() ) && ! r.url().startsWith( baseURL ) ) {
					externos.push( r.url() );
				}
			} );
			await page.setViewportSize( { width: ancho, height: 900 } );
			await page.goto( ruta );

			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await expect( page.locator( 'main#contenido' ) ).toHaveCount( 1 );
			const desborde = await page.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth );
			expect( desborde, 'desborde horizontal' ).toBeLessThanOrEqual( 0 );
			expect( await page.content() ).not.toMatch( /<b>(Warning|Notice|Deprecated|Fatal error)<\/b>/ );
			expect( await page.evaluate( () => document.fonts.ready.then( () => document.fonts.check( '700 16px Archivo' ) ) ) ).toBe( true );
			expect( errores, 'errores de JavaScript' ).toEqual( [] );
			expect( externos, 'peticiones a otros sitios' ).toEqual( [] );
		} );
	}
}

test( 'el enlace para saltar al contenido es lo primero con teclado', async ( { page } ) => {
	await page.goto( '/' );
	await page.keyboard.press( 'Tab' );
	await expect( page.locator( '.saltar' ) ).toBeFocused();
	await expect( page.locator( '.saltar' ) ).toBeInViewport();
} );

test( 'se puede agregar un producto al carrito', async ( { page } ) => {
	await page.goto( '/?p=593' );
	await page.locator( 'form.cart button[type=submit]' ).click();
	await expect( page.locator( '.aviso' ) ).toContainText( 'Agregado al carrito' );
	await expect( page.locator( '.carrito-cabecera .acceso__cuenta' ) ).toHaveText( '1' );
	const carrito = await page.request.get( '/wp-json/wc/store/v1/cart' );
	expect( ( await carrito.json() ).items_count ).toBe( 1 );
} );

test( 'páginas informativas: el texto suelto es angosto y las secciones usan todo el ancho', async ( { page } ) => {
	await page.route( /^https?:\/\/(?!zzexpress\.test)/, ( r ) => r.abort() );
	await page.setViewportSize( { width: 1400, height: 900 } );
	await page.goto( '/nosotros/' );
	const anchos = await page.evaluate( () => {
		const caja = document.querySelector( '.lectura' );
		caja.innerHTML = '<p>Texto</p><div class="wp-block-columns alignwide historia"><p>Texto</p></div><div>HTML propio</div>';
		return [ ...caja.children ].map( ( e ) => e.getBoundingClientRect().width );
	} );
	expect( anchos ).toEqual( [ 736, 1280, 1280 ] );
} );
