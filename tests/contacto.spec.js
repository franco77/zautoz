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
	for ( const nombre of [ 'Nombre', 'Teléfono', 'Correo electrónico', 'Mensaje' ] ) {
		await expect( page.getByLabel( nombre, { exact: true } ) ).toBeVisible();
	}
	await page.getByRole( 'button', { name: 'Enviar mensaje' } ).click();
	await expect( page.locator( '.wpcf7-not-valid-tip' ) ).toHaveCount( 4 );
	const datos = ( await page.locator( 'script[type="application/ld+json"]' ).allTextContents() ).map( ( t ) => JSON.parse( t ) );
	expect( datos.some( ( d ) => d[ '@type' ] === 'AutoPartsStore' ) ).toBe( true );
} );
