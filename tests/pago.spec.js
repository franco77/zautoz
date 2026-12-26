const { test, expect } = require( '@playwright/test' );
const contraste = require( './apoyo/contraste' );
const { execFileSync } = require( 'child_process' );
const fs = require( 'fs' );
const path = require( 'path' );

// Solo en la tienda local, con el apoyo instalado:
// cp tests/apoyo/pago-prueba.php ../../mu-plugins/ && npx playwright test pago ; rm ../../mu-plugins/pago-prueba.php
const APOYO = path.join( __dirname, '../../../mu-plugins/pago-prueba.php' );
const CORREO = 'prueba-zautoz@example.com';
const PAGO = '/finalizar-compra/';
const datos = ( ...args ) => execFileSync( 'php', [ path.join( __dirname, 'apoyo/pago-datos.php' ), ...args ] ).toString();

test.describe.configure( { mode: 'serial' } );
test.skip( ! fs.existsSync( APOYO ), 'Falta el apoyo de pago en mu-plugins' );

let sesion;
test.beforeAll( () => {
	sesion = JSON.parse( datos( 'crear' ) );
} );
test.afterAll( () => {
	datos( 'borrar' );
} );
test.beforeEach( async ( { context, baseURL } ) => {
	await context.addCookies( [ { name: 'zautoz_prueba', value: '1', url: baseURL } ] );
} );

async function abrir( page, ids = [ 775, 1216, 856 ] ) {
	for ( const id of ids ) {
		await page.request.get( `/?add-to-cart=${ id }` );
	}
	await page.goto( PAGO );
	await page.waitForLoadState( 'networkidle' );
}
async function llenar( page ) {
	await page.locator( '#billing_first_name' ).fill( 'Ana' );
	await page.getByLabel( 'Apellidos' ).fill( '<img src=x onerror=alert(1)>Pérez' );
	await page.getByLabel( 'Cédula o RIF' ).fill( 'v-12.345.678' );
	await page.getByLabel( 'Teléfono' ).fill( '04141234567' );
	await page.locator( '#billing_email' ).fill( CORREO );
}

for ( const ancho of [ 320, 390, 768, 1024, 1400 ] ) {
	test( `pago a ${ ancho } px: sin errores ni desbordes`, async ( { page } ) => {
		const errores = [];
		page.on( 'pageerror', ( e ) => errores.push( e.message ) );
		page.on( 'console', ( m ) => 'error' === m.type() && errores.push( m.text() ) );
		await page.setViewportSize( { width: ancho, height: 900 } );
		await abrir( page );
		expect( await page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth ) ).toBeLessThanOrEqual( 0 );
		await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
		await expect( page.locator( '#place_order' ) ).toHaveCount( 1 );
		await expect( page.locator( '#place_order' ) ).toHaveText( 'Confirmar pedido' );
		await expect( page.locator( '.resumen .cart_item' ) ).toHaveCount( 3 );
		// La misma cabecera que en el resto de la tienda, y el menú también en el teléfono.
		await expect( page.locator( '.cabecera .buscador' ) ).toBeVisible();
		await expect( page.locator( ancho > 768 ? '.cabecera .menu' : '.barra-movil' ) ).toBeVisible();
		if ( ancho <= 768 ) {
			await page.locator( '.cabecera .abrir-menu' ).click();
			await expect( page.locator( '#panel-menu a' ).first() ).toBeVisible();
			await page.keyboard.press( 'Escape' );
			// La barra no tapa el botón de confirmar.
			await page.evaluate( () => window.scrollTo( 0, document.body.scrollHeight ) );
			const [ boton, barra ] = await Promise.all( [ '#place_order', '.barra-movil' ].map( ( s ) => page.locator( s ).boundingBox() ) );
			expect( boton.y + boton.height ).toBeLessThanOrEqual( barra.y );
		}
		await expect( page.getByLabel( /Dirección|Ciudad|País/ ) ).toHaveCount( 0 );
		expect( errores ).toEqual( [] );
	} );
}

test( 'vacío: dice qué falta, junto a cada campo', async ( { page } ) => {
	await abrir( page, [ 1216 ] );
	await page.locator( '#place_order' ).click();
	await expect( page.locator( '.woocommerce-error li' ) ).toHaveCount( 5 );
	await expect( page.locator( '.woocommerce-error' ) ).not.toContainText( 'Facturación' );
	await expect( page.locator( '#billing_vat_field .checkout-inline-error-message' ) ).toBeVisible();
} );

test( 'cédula imposible: no pasa', async ( { page } ) => {
	await abrir( page, [ 1216 ] );
	await llenar( page );
	await page.getByLabel( 'Cédula o RIF' ).fill( '12' );
	await page.locator( '#place_order' ).click();
	await expect( page.locator( '.woocommerce-error' ) ).toContainText( 'Cédula o RIF no es válido' );
} );

test( 'invitado con transferencia: pedido completo', async ( { page } ) => {
	await abrir( page );
	await llenar( page );
	await page.locator( '#payment_method_bacs' ).check();
	await page.locator( '#place_order' ).click();
	await page.waitForURL( /order-received/ );
	await expect( page.locator( '.woocommerce-thankyou-order-received' ) ).toHaveText( 'Gracias, Ana. Guarda tu número de pedido.' );
	await expect( page.locator( '.woocommerce-order-details' ) ).toContainText( 'Tripa 90/90-17' );
	await expect( page.getByRole( 'heading', { name: 'Tus datos' } ) ).toBeVisible();
	await expect( page.locator( '.woocommerce-order img[src="x"]' ) ).toHaveCount( 0 );
	const pedido = JSON.parse( datos( 'pedido', page.url().match( /order-received\/(\d+)/ )[ 1 ] ) );
	expect( pedido ).toMatchObject( { cedula: 'V12345678', pago: 'bacs', estado: 'on-hold', total: '45.00', cliente: 0 } );
	// El pedido guarda el nombre original.
	expect( pedido.nombres ).toContain( 'TRIPA 90/90-17 / MASAKI' );
	// Sin la clave del pedido, no se ven los datos.
	await page.context().clearCookies();
	await page.goto( page.url().replace( /key=[^&]+/, 'key=otra' ) );
	await expect( page.locator( 'body' ) ).not.toContainText( '04141234567' );
} );

test( 'cliente con sesión, país no admitido y puntos: paga en tienda', async ( { page, context, baseURL } ) => {
	await context.addCookies( [ { name: sesion.name, value: sesion.value, url: baseURL } ] );
	await abrir( page, [ 775 ] );
	await expect( page.locator( '#billing_first_name' ) ).toHaveValue( 'Carmen' );
	await expect( page.locator( '.wcr' ) ).toContainText( '500' );
	await llenar( page );
	await page.locator( '#payment_method_cod' ).check();
	await page.locator( '#place_order' ).click();
	await page.waitForURL( /order-received/ );
	const pedido = JSON.parse( datos( 'pedido', page.url().match( /order-received\/(\d+)/ )[ 1 ] ) );
	expect( pedido ).toMatchObject( { pago: 'cod', estado: 'processing', cliente: sesion.id, cedula_cliente: 'V12345678' } );
	expect( pedido.pais ).not.toBe( 'US' );
} );

test( 'pagar un pedido pendiente: se ve y tiene botón', async ( { page } ) => {
	await page.goto( datos( 'pendiente' ) );
	await expect( page.locator( '#place_order' ) ).toBeVisible();
	await expect( page.locator( '.wc_payment_method' ) ).toHaveCount( 3 );
} );

test( 'cupón: se abre con el teclado', async ( { page } ) => {
	await abrir( page, [ 1216 ] );
	await page.locator( '.showcoupon' ).focus();
	await page.keyboard.press( 'Enter' );
	await expect( page.locator( '#coupon_code' ) ).toBeVisible();
	await page.locator( '#coupon_code' ).fill( 'no-existe' );
	await page.keyboard.press( 'Enter' );
	await expect( page.locator( '.woocommerce-error, .coupon-error-notice' ).first() ).toBeVisible();
} );

test( 'sin JavaScript se puede comprar', async ( { browser, baseURL } ) => {
	const context = await browser.newContext( { javaScriptEnabled: false, baseURL } );
	await context.addCookies( [ { name: 'zautoz_prueba', value: '1', url: baseURL } ] );
	const page = await context.newPage();
	await abrir( page, [ 1216 ] );
	await llenar( page );
	await page.locator( '#payment_method_cod' ).check();
	await page.locator( '#place_order' ).click();
	await page.waitForURL( /order-received/ );
	await expect( page.locator( 'h1' ) ).toHaveText( 'Pedido recibido' );
	await context.close();
} );

test( 'Mi cuenta: menú, último pedido y secciones de los plugins', async ( { page, context, baseURL } ) => {
	await context.addCookies( [ { name: sesion.name, value: sesion.value, url: baseURL } ] );
	await page.goto( '/mi-cuenta/' );
	await expect( page.locator( '.ultimo-pedido' ) ).toContainText( 'Pedido' );
	const menu = page.locator( '.woocommerce-MyAccount-navigation' );
	await expect( menu ).not.toContainText( /Descargas|Direcciones/ );
	const enlaces = await menu.locator( 'a:not([href*="logout"])' ).evaluateAll( ( todos ) => todos.map( ( a ) => a.href ) );
	for ( const seccion of [ 'orders', 'rewards-points', 'edit-account', 'lista-de-deseos' ] ) {
		expect( enlaces.some( ( enlace ) => enlace.includes( seccion ) ), seccion ).toBe( true );
	}
	for ( const enlace of enlaces ) {
		expect( ( await page.goto( enlace ) ).status(), enlace ).toBe( 200 );
		// La lista de deseos abre su propia página.
		await expect( page.locator( '.woocommerce-MyAccount-content, .zz-deseos' ).first() ).toBeVisible();
		await expect( page.locator( 'body' ) ).not.toContainText( /Fatal error|Warning:/ );
	}
	// Resumen: saludo escapado, cifras, un solo enlace para salir y ningún desborde.
	for ( const ancho of [ 320, 390, 768, 1024, 1400 ] ) {
		await page.setViewportSize( { width: ancho, height: 900 } );
		datos( 'nombre' );
		await page.goto( '/mi-cuenta/' );
		await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
		await expect( page.locator( '.cuenta__saludo h2' ) ).toHaveText( 'Hola, Carmen <img src=x>' );
		await expect( page.locator( '.cuenta__saludo img' ) ).toHaveCount( 0 );
		await expect( page.locator( '.cuenta__cifras li' ) ).toHaveCount( 3 );
		await expect( page.locator( 'main a[href*="logout"]' ) ).toHaveCount( 1 );
		expect( await page.evaluate( () => document.documentElement.scrollWidth - innerWidth ), `a ${ ancho }px` ).toBeLessThanOrEqual( 0 );
	}
	await page.goto( '/mi-cuenta/rewards-points/' );
	await expect( page.locator( 'h1' ) ).toHaveText( 'Mis Puntos' );
	const colores = await page.locator( '.wcr-balance .wcr-button--primary' ).evaluateAll( ( b ) => b.map( ( e ) => [ getComputedStyle( e ).color, getComputedStyle( e ).backgroundColor ] ) );
	colores.forEach( ( [ letra, fondo ] ) => expect( letra ).not.toBe( fondo ) );
	await page.goto( '/mi-cuenta/edit-account/' );
	await expect( page.locator( 'h1' ) ).toHaveText( 'Mis datos' );
	await page.goto( '/mi-cuenta/orders/' );
	await expect( page.locator( '.woocommerce-orders-table__row .estado' ).first() ).toBeVisible();
	await expect( page.locator( 'main' ) ).not.toContainText( 'Confirm your' );
	await page.locator( '.woocommerce-orders-table__row a.view' ).first().click();
	await expect( page.locator( '.woocommerce-order-details' ) ).toBeVisible();
} );

test( 'modo oscuro: el pago y Mi cuenta con pedidos se leen bien', async ( { page, context, baseURL } ) => {
	await context.addCookies( [ { name: sesion.name, value: sesion.value, url: baseURL } ] );
	await page.addInitScript( () => localStorage.setItem( 'zautoz-tema', 'oscuro' ) );
	await page.goto( '/mi-cuenta/orders/' );
	const pedido = await page.locator( '.woocommerce-orders-table__row a' ).first().getAttribute( 'href' );
	const pagar = datos( 'pendiente', String( sesion.id ) );
	for ( const width of [ 390, 1366 ] ) {
		await page.setViewportSize( { width, height: 900 } );
		for ( const ruta of [ '/mi-cuenta/', '/mi-cuenta/orders/', pedido, '/mi-cuenta/rewards-points/', '/mi-cuenta/edit-account/', '/mi-cuenta/lista-de-deseos/', pagar ] ) {
			await page.goto( ruta );
			expect( await contraste( page ), `${ ruta } a ${ width }px` ).toEqual( [] );
		}
	}
} );

test( 'registro: crea la cuenta desde Mi cuenta', async ( { browser, baseURL } ) => {
	datos( 'borrar' );
	const context = await browser.newContext( { baseURL } );
	const page = await context.newPage();
	await page.goto( '/mi-cuenta/' );
	await page.locator( '#reg_email' ).fill( CORREO );
	await page.locator( 'form.register [name="register"]' ).click();
	await expect( page.locator( '.woocommerce-MyAccount-navigation' ) ).toBeVisible();
	await expect( page.locator( '.ultimo-pedido' ) ).toContainText( 'Todavía no has hecho ninguno' );
	await context.close();
} );
