const { test, expect } = require( '@playwright/test' );

const CARRITO = '/carrito/';
const llenar = async ( page, ids = [ 775, 1216, 856 ] ) => {
	for ( const id of ids ) {
		await page.request.get( `/?add-to-cart=${ id }` );
	}
	await page.goto( '/tienda/' );
	await page.goto( CARRITO );
	await page.waitForLoadState( 'networkidle' );
};
const total = ( page ) => page.locator( '.order-total td' );

for ( const ancho of [ 320, 390, 768, 1024, 1400 ] ) {
	test( `carrito y cuenta a ${ ancho } px: sin errores ni desbordes`, async ( { page } ) => {
		const errores = [];
		page.on( 'pageerror', ( e ) => errores.push( e.message ) );
		page.on( 'console', ( m ) => 'error' === m.type() && errores.push( m.text() ) );
		await page.setViewportSize( { width: ancho, height: 900 } );
		await llenar( page );
		const desborde = () => page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth );
		expect( await desborde() ).toBeLessThanOrEqual( 0 );
		await expect( page.locator( '.cart_item' ) ).toHaveCount( 3 );
		await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
		await expect( page.locator( '.recomendados .product' ) ).toHaveCount( 4 );
		await page.goto( '/mi-cuenta/' );
		expect( await desborde() ).toBeLessThanOrEqual( 0 );
		await expect( page.locator( 'form.login' ) ).toBeVisible();
		expect( errores ).toEqual( [] );
	} );
}

test( 'la cantidad se guarda sola, con el teclado y sin perder el sitio', async ( { page } ) => {
	await llenar( page, [ 775, 1216 ] );
	await expect( total( page ) ).toContainText( '40,00' );
	const linea = page.locator( '.cart_item' ).nth( 1 );
	await linea.getByRole( 'button', { name: 'Agregar uno' } ).focus();
	await page.keyboard.press( 'Enter' );
	await page.keyboard.press( 'Enter' );
	await expect( total( page ) ).toContainText( '50,00' );
	await expect( page.locator( '.aviso' ) ).toContainText( 'Carrito actualizado' );
	await expect( linea.locator( '.product-price' ) ).toContainText( 'cada uno' );
	await expect( linea.getByRole( 'button', { name: 'Agregar uno' } ) ).toBeFocused();
	await expect( page.locator( '.carrito-cabecera' ) ).toHaveAttribute( 'aria-label', /4 productos/ );
	await page.reload();
	await expect( total( page ) ).toContainText( '50,00' );
} );

test( 'quitar uno no borra la línea; quitar sí, y se deshace', async ( { page } ) => {
	await llenar( page, [ 775, 1216 ] );
	await page.locator( '.cart_item' ).first().getByRole( 'button', { name: 'Quitar uno' } ).click();
	await page.waitForTimeout( 900 );
	await expect( page.locator( '.cart_item' ) ).toHaveCount( 2 );
	await page.getByRole( 'button', { name: /^Quitar Tripa/ } ).click();
	await expect( page.locator( '.cart_item' ) ).toHaveCount( 1 );
	await page.locator( '.restore-item' ).click();
	await expect( page.locator( '.cart_item' ) ).toHaveCount( 2 );
} );

test( 'al quitar lo último queda el carrito vacío con salida', async ( { page } ) => {
	await llenar( page, [ 1216 ] );
	await page.getByRole( 'button', { name: /^Quitar Tripa/ } ).click();
	await expect( page.locator( '#contenido' ) ).toContainText( 'Tu carrito está vacío' );
	// El panel llega sin recargar: su buscador también da sugerencias, y se puede deshacer.
	const panel = page.locator( '.carrito-vacio' );
	await expect( page.getByRole( 'link', { name: 'Ver catálogo' } ) ).toBeVisible();
	await expect( page.locator( '.return-to-shop' ) ).toBeHidden();
	await panel.locator( '[type="search"]' ).fill( 'filtro' );
	await expect( panel.locator( '.sugerencia' ).first() ).toBeVisible();
	await expect( page.locator( '.cabecera .sugerencias' ) ).toHaveCount( 1 );
	await page.keyboard.press( 'Escape' );
	await page.locator( '.restore-item' ).click();
	await expect( page.locator( '.cart_item' ) ).toHaveCount( 1 );
} );

test( 'carrito vacío: enlaces que funcionan, un h1 y sin desbordes', async ( { page } ) => {
	for ( const ancho of [ 320, 390, 768, 1024, 1400 ] ) {
		await page.setViewportSize( { width: ancho, height: 900 } );
		await page.goto( CARRITO );
		await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
		await expect( page.locator( '.carrito-vacio h2' ) ).toHaveText( 'Tu carrito está vacío' );
		expect( await page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth ), `a ${ ancho }px` ).toBeLessThanOrEqual( 0 );
	}
	for ( const enlace of await page.locator( '.carrito-vacio a' ).evaluateAll( ( a ) => a.map( ( e ) => e.href ) ) ) {
		expect( ( await page.request.get( enlace ) ).status(), enlace ).toBe( 200 );
	}
	await page.getByRole( 'link', { name: 'Ver ofertas' } ).click();
	await expect( page.locator( 'h1' ) ).toHaveText( 'Ofertas' );
	const tarjetas = await page.locator( 'li.product' ).count();
	expect( tarjetas ).toBeGreaterThan( 0 );
	await expect( page.locator( 'li.product del' ) ).toHaveCount( tarjetas );
	await expect( page.locator( 'meta[name="robots"]' ) ).toHaveAttribute( 'content', /noindex/ );
	// La oferta se conserva al combinar con una marca y se quita con su enlace.
	await page.locator( '.filtros__marcas input' ).first().check();
	await page.getByRole( 'button', { name: 'Aplicar filtros' } ).click();
	await expect( page ).toHaveURL( /oferta=1.*marca/ );
	await page.locator( '.activos a', { hasText: 'Solo ofertas' } ).click();
	await expect( page ).not.toHaveURL( /oferta/ );
	await expect( page ).toHaveURL( /marca/ );
	expect( ( await page.request.get( '/tienda/?oferta[]=1' ) ).status() ).toBe( 200 );
} );

test( 'más de lo que hay: avisa y no deja pagar', async ( { page } ) => {
	await llenar( page, [ 1216 ] );
	const max = Number( await page.locator( '.qty' ).getAttribute( 'max' ) );
	expect( max ).toBeGreaterThan( 0 );
	const formulario = {
		update_cart: '1',
		[ await page.locator( '.qty' ).getAttribute( 'name' ) ]: String( max + 1 ),
		'woocommerce-cart-nonce': await page.locator( '[name="woocommerce-cart-nonce"]' ).inputValue(),
	};
	await page.request.post( CARRITO, { form: formulario } );
	await page.goto( CARRITO );
	await expect( page.locator( '.woocommerce-error' ) ).toBeVisible();
	await page.goto( '/finalizar-compra/' );
	await expect( page.locator( '#place_order' ) ).toHaveCount( 0 );
} );

test( 'agregar un recomendado actualiza el carrito', async ( { page } ) => {
	await llenar( page, [ 1216 ] );
	await page.locator( '.recomendados .add_to_cart_button' ).first().click();
	await expect( page.locator( '.cart_item' ) ).toHaveCount( 2 );
} );

test( 'un cupón falso se explica', async ( { page } ) => {
	await llenar( page, [ 1216 ] );
	await page.locator( '#coupon_code' ).fill( 'no-existe' );
	await page.keyboard.press( 'Enter' );
	await expect( page.locator( '.coupon-error-notice' ) ).toBeVisible();
} );

test( 'sin JavaScript se cambia la cantidad', async ( { browser, baseURL } ) => {
	const context = await browser.newContext( { javaScriptEnabled: false, baseURL } );
	const page = await context.newPage();
	await llenar( page, [ 1216 ] );
	await page.locator( '.qty' ).fill( '3' );
	await page.locator( '[name="update_cart"]' ).click();
	await expect( total( page ) ).toContainText( '15,00' );
	await context.close();
} );

test( 'con solo retiro en tienda no se habla de dirección de envío', async ( { page } ) => {
	await llenar( page, [ 1216 ] );
	// La tienda local no tiene zonas de envío: se añade la fila que pinta WooCommerce cuando las hay.
	await page.locator( '.cart_totals' ).evaluate( ( caja ) => caja.insertAdjacentHTML(
		'beforeend',
		'<ul class="woocommerce-shipping-methods"><li>Retiro</li></ul><p class="woocommerce-shipping-destination">Enviar a Bolívar.</p><form class="woocommerce-shipping-calculator">Cambiar</form>'
	) );
	await expect( page.locator( '.woocommerce-shipping-methods' ) ).toHaveCSS( 'list-style-type', 'none' );
	await expect( page.locator( '.woocommerce-shipping-destination' ) ).toBeHidden();
	await expect( page.locator( '.woocommerce-shipping-calculator' ) ).toBeHidden();
} );
