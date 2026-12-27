const { test, expect } = require( '@playwright/test' );

for ( const width of [ 320, 800, 1366 ] ) {
	test( `contacto a ${ width } px: columnas sin desbordes`, async ( { page } ) => {
		await page.setViewportSize( { width, height: 900 } );
		await page.goto( '/contactanos/' );
		await expect( page.locator( '.cabecera-pagina h1' ) ).toHaveText( 'Contáctanos' );
		await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
		await expect( page.locator( '.cabecera-pagina__acciones a' ).first() ).toHaveAttribute( 'href', /^(tel:|https:\/\/wa\.me)/ );
		const izquierda = await page.locator( '.contacto__formulario' ).boundingBox();
		const derecha = await page.locator( '.contacto__datos' ).boundingBox();
		if ( width > 1100 ) {
			expect( izquierda.width / ( izquierda.width + derecha.width ) ).toBeCloseTo( 0.7, 1 );
		}
		expect( width > 768 ? derecha.x > izquierda.x : derecha.y > izquierda.y ).toBe( true );
		expect( await page.evaluate( () => document.documentElement.scrollWidth <= innerWidth ) ).toBe( true );
	} );
}

test( 'contacto: cada campo tiene su nombre y los errores se ven', async ( { page } ) => {
	await page.goto( '/contactanos/' );
	for ( const nombre of [ 'Nombre completo', 'Teléfono', 'Correo electrónico', '¿Cómo podemos ayudarte?' ] ) {
		await expect( page.getByLabel( nombre ) ).toBeVisible();
	}
	await page.getByRole( 'button', { name: 'Enviar mensaje' } ).click();
	await expect( page.locator( '.wpcf7-not-valid-tip' ) ).toHaveCount( 4 );
	const datos = ( await page.locator( 'script[type="application/ld+json"]' ).allTextContents() ).map( ( t ) => JSON.parse( t ) );
	expect( datos.some( ( d ) => d[ '@type' ] === 'AutoPartsStore' ) ).toBe( true );
} );

test( 'contacto: el formulario en tarjeta ordena sus campos y se puede enviar', async ( { page } ) => {
	// La respuesta se simula: la prueba no manda correos.
	await page.route( '**/contact-form-7/v1/contact-forms/*/feedback*', ( ruta ) => ruta.fulfill( { json: { status: 'mail_sent', message: 'Gracias por tu mensaje.', posted_data_hash: 'x', into: '#x', invalid_fields: [] } } ) );
	const caja = ( campo ) => page.locator( `[name="${ campo }"]` ).boundingBox();
	await page.setViewportSize( { width: 1366, height: 900 } );
	await page.goto( '/contactanos/' );
	expect( ( await caja( 'your-name' ) ).y ).toBe( ( await caja( 'your-phone' ) ).y );
	await page.setViewportSize( { width: 390, height: 900 } );
	expect( ( await caja( 'your-phone' ) ).y ).toBeGreaterThan( ( await caja( 'your-name' ) ).y );
	await page.getByLabel( 'Nombre completo' ).fill( 'Prueba' );
	await page.getByLabel( 'Teléfono' ).fill( '0414-1234567' );
	await page.getByLabel( 'Correo electrónico' ).fill( 'prueba@example.com' );
	await page.getByLabel( '¿Cómo podemos ayudarte?' ).fill( 'Pastillas de freno' );
	await page.getByRole( 'button', { name: 'Enviar mensaje' } ).click();
	await expect( page.locator( '.wpcf7-response-output' ) ).toHaveText( 'Gracias por tu mensaje.' );
} );
