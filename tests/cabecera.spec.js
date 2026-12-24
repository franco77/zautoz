const { test, expect } = require( '@playwright/test' );

test( 'sugiere productos y se maneja con teclado', async ( { page } ) => {
	await page.goto( '/' );
	const campo = page.locator( '.cabecera [type=search]' );
	await campo.pressSequentially( '90-90-18' );
	const opciones = page.locator( '.sugerencia' );
	await expect( opciones.first() ).toBeVisible();
	await expect( opciones ).toHaveCount( 7 );
	await expect( campo ).toHaveAttribute( 'aria-expanded', 'true' );
	await campo.press( 'ArrowDown' );
	await expect( opciones.first() ).toHaveAttribute( 'aria-selected', 'true' );
	await campo.press( 'Escape' );
	await expect( page.locator( '.sugerencias' ) ).toBeHidden();
	await expect( campo ).toHaveValue( '90-90-18' );
	await campo.press( 'Enter' );
	await expect( page ).toHaveURL( /s=90-90-18/ );
	expect( await page.locator( 'ul.products li.product' ).count() ).toBeGreaterThan( 5 );
} );

test( 'Intro sobre una sugerencia abre el producto', async ( { page } ) => {
	await page.goto( '/' );
	const campo = page.locator( '.cabecera [type=search]' );
	await campo.pressSequentially( 'radiador' );
	await expect( page.locator( '.sugerencia' ).first() ).toBeVisible();
	await campo.press( 'ArrowDown' );
	await campo.press( 'Enter' );
	await expect( page ).toHaveURL( /\/producto\// );
} );

test( 'buscar un código lleva al producto', async ( { page } ) => {
	await page.goto( '/' );
	await page.locator( '.cabecera [type=search]' ).fill( '5BS3' );
	await page.locator( '.cabecera .buscador button' ).click();
	await expect( page ).toHaveURL( /\/producto\// );
	await expect( page.locator( 'h1' ) ).toContainText( 'Aveo' );
} );

test( 'una respuesta con HTML se muestra como texto', async ( { page } ) => {
	await page.route( '**/zautoz/v1/buscar**', ( r ) => r.fulfill( { json: { total: 1, productos: [ { nombre: '<img src=x onerror=window.mal=1>', url: '/', codigo: '1', precio: '$ 1', imagen: '', disponible: true } ] } } ) );
	await page.goto( '/' );
	await page.locator( '.cabecera [type=search]' ).pressSequentially( 'caucho' );
	await expect( page.locator( '.sugerencia__nombre' ) ).toHaveText( '<img src=x onerror=window.mal=1>' );
	expect( await page.evaluate( () => window.mal ) ).toBeUndefined();
} );

test( 'si falla la red, el buscador sigue funcionando', async ( { page } ) => {
	await page.route( '**/zautoz/v1/buscar**', ( r ) => r.abort() );
	await page.goto( '/' );
	const campo = page.locator( '.cabecera [type=search]' );
	await campo.pressSequentially( 'tripa' );
	await campo.press( 'Enter' );
	await expect( page ).toHaveURL( /s=tripa/ );
} );

test( 'el contador del carrito cambia sin recargar', async ( { page } ) => {
	await page.goto( '/?post_type=product' );
	await expect( page.locator( '.carrito-cabecera .acceso__cuenta' ) ).toHaveCount( 0 );
	await page.locator( 'a.ajax_add_to_cart' ).first().click();
	await expect( page.locator( '.carrito-cabecera .acceso__cuenta' ) ).toHaveText( '1' );
	await expect( page.locator( '.carrito-cabecera' ) ).toHaveAttribute( 'aria-label', 'Carrito, 1 producto' );
} );

test( 'móvil: barra inferior, menú y Escape', async ( { page } ) => {
	await page.setViewportSize( { width: 390, height: 800 } );
	await page.goto( '/' );
	await expect( page.locator( '.barra-movil' ) ).toBeVisible();
	await expect( page.locator( '.cabecera .buscador' ) ).toBeVisible();
	for ( const zona of await page.locator( '.barra-movil .acceso' ).all() ) {
		expect( ( await zona.boundingBox() ).height ).toBeGreaterThanOrEqual( 44 );
	}
	const boton = page.locator( '.cabecera .abrir-menu' );
	expect( ( await boton.boundingBox() ).width ).toBeGreaterThanOrEqual( 44 );
	await boton.click();
	await expect( page.locator( '#panel-menu' ) ).toBeVisible();
	await expect( page.locator( '#panel-menu a' ).first() ).toBeVisible();
	await expect( page.locator( '#panel-menu h3' ) ).toHaveText( 'Categorías' );
	for ( const enlace of await page.locator( '#panel-menu a[href*="product"]' ).all() ) {
		expect( ( await enlace.boundingBox() ).height ).toBeGreaterThanOrEqual( 44 );
		expect( ( await page.request.get( await enlace.getAttribute( 'href' ) ) ).status() ).toBe( 200 );
	}
	await expect( page.locator( '.panel-menu__contacto' ) ).toHaveAttribute( 'href', /^(https:\/\/wa\.me\/\d+|tel:)/ );
	await page.keyboard.press( 'Escape' );
	await expect( page.locator( '#panel-menu' ) ).toBeHidden();
	await expect( boton ).toBeFocused();
} );

test( 'sin JavaScript se puede buscar y abrir el menú', async ( { browser, baseURL } ) => {
	const contexto = await browser.newContext( { javaScriptEnabled: false, baseURL, viewport: { width: 390, height: 800 } } );
	const page = await contexto.newPage();
	await page.goto( '/' );
	await page.locator( '.cabecera .abrir-menu' ).click();
	await expect( page.locator( '#panel-menu' ) ).toBeVisible();
	await page.goto( '/?s=tripa&post_type=product' );
	expect( await page.locator( 'ul.products li.product' ).count() ).toBeGreaterThan( 0 );
	await contexto.close();
} );

test( 'el pie se reparte en columnas en computadora', async ( { page } ) => {
	await page.setViewportSize( { width: 1300, height: 800 } );
	await page.goto( '/' );
	const cajas = await Promise.all( ( await page.locator( '.pie__columnas > *' ).all() ).map( ( c ) => c.boundingBox() ) );
	expect( cajas.length ).toBeGreaterThan( 2 );
	expect( new Set( cajas.map( ( c ) => c.y ) ).size ).toBe( 1 );
} );

test( 'con una página de la caché, el contador muestra lo que hay en el carrito', async ( { page } ) => {
	await page.goto( '/tienda/' );
	await page.locator( '.add_to_cart_button' ).first().click();
	await expect( page.locator( 'a.carrito-cabecera .acceso__cuenta' ) ).toHaveText( '1' );
	// La caché del servidor entrega el encabezado sin contador: se quita antes de que corran los scripts.
	await page.addInitScript( () => {
		document.addEventListener( 'readystatechange', () => {
			if ( 'interactive' === document.readyState ) {
				document.querySelectorAll( '.acceso__cuenta:not([data-zz-deseos-total])' ).forEach( ( uno ) => uno.remove() );
				window.quitado = true;
			}
		} );
	} );
	await page.goto( '/' );
	await expect( page.locator( 'a.carrito-cabecera .acceso__cuenta' ) ).toHaveText( '1' );
	expect( await page.evaluate( () => window.quitado ) ).toBe( true );
} );
