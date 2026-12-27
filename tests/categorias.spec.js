const { test, expect } = require( '@playwright/test' );

const panel = '.menu-categorias__panel';

test( 'el menú de categorías se abre con el ratón y se cierra al salir', async ( { page } ) => {
	await page.setViewportSize( { width: 1300, height: 800 } );
	await page.goto( '/' );
	await expect( page.locator( panel ) ).toBeHidden();
	await page.getByRole( 'button', { name: 'Categorías' } ).hover();
	await expect( page.locator( panel ) ).toBeVisible();
	// El clic de quien no espera a que se abra solo no lo cierra.
	await page.getByRole( 'button', { name: 'Categorías' } ).click();
	await page.waitForTimeout( 200 );
	await expect( page.locator( panel ) ).toBeVisible();
	const enlaces = await page.locator( `${ panel } a` ).evaluateAll( ( lista ) => lista.map( ( a ) => a.href ) );
	expect( enlaces.length ).toBeGreaterThan( 3 );
	for ( const uno of enlaces ) {
		expect( ( await page.request.get( uno ) ).status() ).toBe( 200 );
	}
	await page.mouse.move( 5, 700 );
	await expect( page.locator( panel ) ).toBeHidden();
} );

test( 'el menú de categorías funciona con el teclado', async ( { page } ) => {
	await page.setViewportSize( { width: 1300, height: 800 } );
	await page.goto( '/' );
	const boton = page.getByRole( 'button', { name: 'Categorías' } );
	await boton.focus();
	await page.keyboard.press( 'Enter' );
	await expect( boton ).toHaveAttribute( 'aria-expanded', 'true' );
	await page.keyboard.press( 'Tab' );
	await expect( page.locator( `${ panel } a` ).first() ).toBeFocused();
	await page.keyboard.press( 'Escape' );
	await expect( page.locator( panel ) ).toBeHidden();
	await expect( boton ).toBeFocused();
} );

test( 'en tableta se abre al tocar y cabe en la pantalla', async ( { browser, baseURL } ) => {
	const contexto = await browser.newContext( { baseURL, hasTouch: true, viewport: { width: 820, height: 1000 } } );
	const page = await contexto.newPage();
	await page.goto( '/' );
	const boton = page.getByRole( 'button', { name: 'Categorías' } );
	await boton.tap();
	await expect( page.locator( panel ) ).toBeVisible();
	const caja = await page.locator( panel ).boundingBox();
	expect( caja.x ).toBeGreaterThanOrEqual( 0 );
	expect( caja.x + caja.width ).toBeLessThanOrEqual( 820 );
	await boton.tap();
	await expect( page.locator( panel ) ).toBeHidden();
	await contexto.close();
} );

test( 'sin JavaScript el menú de categorías se abre al pasar el ratón', async ( { browser, baseURL } ) => {
	const contexto = await browser.newContext( { baseURL, javaScriptEnabled: false, viewport: { width: 1300, height: 800 } } );
	const page = await contexto.newPage();
	await page.goto( '/' );
	await page.locator( '.menu-categorias > button' ).hover();
	await expect( page.locator( panel ) ).toBeVisible();
	await contexto.close();
} );

test( 'la barra lateral lleva a una categoría y vuelve a todas', async ( { page } ) => {
	await page.setViewportSize( { width: 1300, height: 900 } );
	await page.goto( '/tienda/' );
	const lista = page.locator( '.filtros__categorias' );
	expect( await lista.locator( 'li a' ).count() ).toBeGreaterThan( 2 );
	const cantidad = await lista.locator( 'li .opcion__total' ).first().textContent();
	await lista.locator( 'li a' ).first().click();
	await expect( lista.locator( '[aria-current="page"]' ) ).toHaveCount( 1 );
	await expect( page.locator( '.woocommerce-result-count' ) ).toContainText( cantidad );
	await lista.getByRole( 'link', { name: 'Todas las categorías' } ).click();
	await expect( page ).toHaveURL( /\/tienda\/$/ );
	await page.goto( '/?s=caucho&post_type=product' );
	await expect( lista ).toHaveCount( 0 );
} );
